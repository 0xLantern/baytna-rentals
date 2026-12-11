<?php

namespace App\Http\Controllers\Portal;

use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\PaymentSubmission;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Portal\NeedsYou;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Everything here is scoped through the signed-in tenant; another tenant's ids return 404. */
class PortalController
{
    private function tenant(Request $request): Tenant
    {
        return $request->user('tenant');
    }

    /** Landlord's plan lapsed: the portal is view-only until they renew. */
    private function paused(Request $request)
    {
        return $this->tenant($request)->account->canWrite() ? null
            : back()->with('status', __("Your landlord's account is paused, so this cannot be sent right now. Please contact them directly."));
    }

    private function ownPayment(Request $request, RentPayment $payment): RentPayment
    {
        abort_unless($this->tenant($request)->leases()->whereKey($payment->lease_id)->exists(), 404);

        return $payment;
    }

    public function home(Request $request)
    {
        $tenant = $this->tenant($request);
        $lease = $tenant->leases()->where('status', 'active')->with('unit.property', 'unit.parent')->orderByDesc('start_date')->first();

        $next = $lease?->payments()->whereIn('status', ['pending', 'deposited'])->whereDate('due_date', '>=', today())->orderBy('due_date')->first();
        $waiting = PaymentSubmission::where('tenant_id', $tenant->id)->where('status', 'pending')->count();

        return view('portal.home', [
            'tenant' => $tenant,
            'lease' => $lease,
            'next' => $next,
            'waiting' => $waiting,
            'items' => NeedsYou::for($tenant),
        ]);
    }

    public function payments(Request $request)
    {
        $leases = $this->tenant($request)->leases()
            ->with(['unit.property', 'unit.parent', 'payments' => fn ($q) => $q->where('status', '!=', 'replaced')->with(['submissions' => fn ($q) => $q->latest()])])
            ->orderByDesc('start_date')->get();

        return view('portal.payments', ['leases' => $leases]);
    }

    public function proofForm(Request $request, RentPayment $payment)
    {
        $this->ownPayment($request, $payment);
        abort_if(in_array($payment->status, ['cleared', 'cancelled', 'replaced']), 404);

        return view('portal.proof', ['payment' => $payment->load('lease')]);
    }

    public function storeProof(Request $request, RentPayment $payment)
    {
        $this->ownPayment($request, $payment);
        abort_if(in_array($payment->status, ['cleared', 'cancelled', 'replaced']), 404);
        if ($paused = $this->paused($request)) {
            return $paused;
        }

        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(PaymentSubmission::METHODS))],
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:100'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:10240'],
        ]);

        $tenant = $this->tenant($request);
        $path = $request->file('file')->store("portal/{$tenant->account_id}/proofs", 'local');

        PaymentSubmission::create([
            'account_id' => $tenant->account_id,
            'rent_payment_id' => $payment->id,
            'tenant_id' => $tenant->id,
            'amount' => $data['amount'],
            'paid_on' => $data['paid_on'],
            'method' => $data['method'],
            'reference' => $data['reference'] ?? null,
            'file_path' => $path,
        ]);

        return redirect()->route('portal.home')->with('status', __('Thanks. Your landlord will check it and mark the payment as received.'));
    }

    public function repairs(Request $request)
    {
        $tenant = $this->tenant($request);
        $units = $tenant->leases()->where('status', 'active')->with('unit.property', 'unit.parent')->get()->pluck('unit');

        return view('portal.repairs', [
            'requests' => MaintenanceRequest::where('tenant_id', $tenant->id)->with('unit.property')->latest()->get(),
            'units' => $units,
        ]);
    }

    public function storeRepair(Request $request)
    {
        if ($paused = $this->paused($request)) {
            return $paused;
        }
        $tenant = $this->tenant($request);
        $unitIds = $tenant->leases()->where('status', 'active')->pluck('unit_id');

        $data = $request->validate([
            'unit_id' => ['required', Rule::in($unitIds)],
            'category' => ['required', Rule::in(array_keys(MaintenanceRequest::CATEGORIES))],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'max:8192'],
        ]);

        $photos = collect($request->file('photos', []))
            ->map(fn ($f) => $f->store("portal/{$tenant->account_id}/repairs", 'local'))->all();

        MaintenanceRequest::create([
            'account_id' => $tenant->account_id,
            'tenant_id' => $tenant->id,
            'unit_id' => $data['unit_id'],
            'category' => $data['category'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => 'medium',
            'status' => 'open',
            'photos' => $photos,
        ]);

        return redirect()->route('portal.repairs')->with('status', __('Repair reported. Your landlord has been told.'));
    }

    public function documents(Request $request)
    {
        $leases = $this->tenant($request)->leases()
            ->with(['unit.property', 'unit.parent', 'payments' => fn ($q) => $q->where('status', 'cleared')])
            ->orderByDesc('start_date')->get();

        return view('portal.documents', ['leases' => $leases]);
    }

    public function leaseSummary(Request $request, Lease $lease)
    {
        abort_unless($lease->tenant_id === $this->tenant($request)->id, 404);

        return view('portal.print.lease', ['lease' => $lease->load('unit.property', 'unit.parent', 'tenant', 'account', 'payments')]);
    }

    public function receipt(Request $request, RentPayment $payment)
    {
        $this->ownPayment($request, $payment);
        abort_unless($payment->status === 'cleared', 404);

        return view('portal.print.receipt', ['payment' => $payment->load('lease.unit.property', 'lease.unit.parent', 'lease.tenant', 'lease.account')]);
    }

    /** Tenant's own uploaded files (proof, repair photos). */
    public function file(Request $request, string $path)
    {
        $tenant = $this->tenant($request);
        $owned = PaymentSubmission::where('tenant_id', $tenant->id)->where('file_path', $path)->exists()
            || MaintenanceRequest::where('tenant_id', $tenant->id)->whereJsonContains('photos', $path)->exists();
        abort_unless($owned && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
