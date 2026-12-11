<?php

use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\StripeController;
use App\Http\Middleware\SetLocale;
use App\Models\PaymentSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::view('/', 'landing')->middleware(SetLocale::class)->name('home');

Route::get('/locale/{locale}', function (Request $request, string $locale) {
    abort_unless(isset(SetLocale::LOCALES[$locale]), 404);

    $request->session()->put('locale', $locale);
    $request->user()?->update(['locale' => $locale]);
    $request->user('tenant')?->forceFill(['locale' => $locale])->save();

    return redirect()->back(fallback: '/app');
})->name('locale.switch');

// Landlord staff open a tenant's uploaded proof, only within their own accounts.
Route::get('/app-files/proof/{submission}', function (Request $request, PaymentSubmission $submission) {
    abort_unless($request->user()?->accounts()->whereKey($submission->account_id)->exists(), 404);

    return Storage::disk('local')->response($submission->file_path);
})->middleware('auth')->name('landlord.proof');

Route::get('/app-files/repair/{maintenanceRequest}/{index}', function (Request $request, App\Models\MaintenanceRequest $maintenanceRequest, int $index) {
    abort_unless($request->user()?->accounts()->whereKey($maintenanceRequest->account_id)->exists(), 404);
    $path = $maintenanceRequest->photos[$index] ?? abort(404);

    return Storage::disk('local')->response($path);
})->middleware('auth')->name('landlord.repair-photo');

// Card payments (Stripe Connect).
Route::middleware('auth')->group(function () {
    Route::get('/stripe/connect/{account}/return', [StripeController::class, 'connectReturn'])->name('stripe.connect.return');
    Route::get('/billing/{account}/return', [StripeController::class, 'billingReturn'])->name('billing.return');
    Route::get('/stripe/connect/{account}/refresh', [StripeController::class, 'connectRefresh'])->name('stripe.connect.refresh');
});
Route::post('/stripe/webhook', [StripeController::class, 'webhook'])->name('stripe.webhook');

Route::prefix('portal')->name('portal.')->middleware(SetLocale::class)->group(function () {
    Route::middleware('guest:tenant')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('invite/{token}', [AuthController::class, 'showInvite'])->name('invite');
        Route::post('invite/{token}', [AuthController::class, 'acceptInvite'])->middleware('throttle:10,1');
    });

    Route::middleware('auth:tenant')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [PortalController::class, 'home'])->name('home');
        Route::get('payments', [PortalController::class, 'payments'])->name('payments');
        Route::get('payments/{payment}/proof', [PortalController::class, 'proofForm'])->name('payments.proof');
        Route::post('payments/{payment}/proof', [PortalController::class, 'storeProof']);
        Route::post('payments/{payment}/card', [StripeController::class, 'start'])->name('card')->middleware('throttle:10,1');
        Route::get('payments/{payment}/card/return', [StripeController::class, 'return'])->name('card.return');
        Route::get('repairs', [PortalController::class, 'repairs'])->name('repairs');
        Route::post('repairs', [PortalController::class, 'storeRepair']);
        Route::get('documents', [PortalController::class, 'documents'])->name('documents');
        Route::get('documents/lease/{lease}', [PortalController::class, 'leaseSummary'])->name('documents.lease');
        Route::get('documents/receipt/{payment}', [PortalController::class, 'receipt'])->name('documents.receipt');
        Route::get('files/{path}', [PortalController::class, 'file'])->where('path', '.*')->name('file');
    });
});
