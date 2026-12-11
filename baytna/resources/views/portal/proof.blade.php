@php
    use App\Support\Money;
    use App\Models\PaymentSubmission;
@endphp
<x-portal.layout :title="__('Send proof of payment')" active="payments">
    <x-slot:header>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('portal.payments') }}" class="-ms-2 mb-2 inline-flex min-h-11 items-center gap-1 rounded-lg px-2 text-sm font-medium text-teal-50 hover:bg-white/10">
            <x-heroicon-m-chevron-left class="size-4 rtl:-scale-x-100" aria-hidden="true" /> {{ __('Back') }}
        </a>
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Send proof of payment') }}</h1>
        <p class="num mt-1 text-[15px] text-teal-50">
            <bdi>{{ __('Payment :n of :total', ['n' => $payment->sequence, 'total' => $payment->lease->cheque_count]) }}</bdi> · <bdi>{{ $payment->due_date->translatedFormat('j M Y') }}</bdi> · <bdi>{{ Money::format($payment->total) }}</bdi>
        </p>
    </x-slot:header>

    <form method="POST" action="{{ route('portal.payments.proof', $payment) }}" enctype="multipart/form-data" class="card space-y-5 p-5" novalidate>
        @csrf
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-danger-soft p-3 text-sm font-medium text-danger">{{ __('Please fix the highlighted fields.') }}</div>
        @endif

        <div>
            <label for="file" class="label">{{ __('Receipt, transfer screenshot or cheque photo') }}</label>
            <x-portal.file-input id="file" name="file" accept="image/*,application/pdf" required
                                 :describedby="$errors->has('file') ? 'file-error' : 'file-hint'" />
            @error('file')<p id="file-error" class="error">{{ $message }}</p>@else<p id="file-hint" class="hint">{{ __('Photo or PDF, up to 10 MB.') }}</p>@enderror
        </div>

        <div>
            <label for="method" class="label">{{ __('How did you pay?') }}</label>
            <select id="method" name="method" class="field" required>
                @foreach (PaymentSubmission::METHODS as $value => $label)
                    <option value="{{ $value }}" @selected(old('method', 'transfer') === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            @error('method')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="amount" class="label">{{ __('Amount (AED)') }}</label>
                <input id="amount" name="amount" type="text" inputmode="decimal" class="field num" required
                       value="{{ old('amount', number_format($payment->total, 2, '.', '')) }}" @error('amount') aria-invalid="true" @enderror>
                @error('amount')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="paid_on" class="label">{{ __('Date paid') }}</label>
                <input id="paid_on" name="paid_on" type="date" class="field num" required max="{{ today()->toDateString() }}"
                       value="{{ old('paid_on', today()->toDateString()) }}" @error('paid_on') aria-invalid="true" @enderror>
                @error('paid_on')<p class="error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="reference" class="label">{{ __('Reference or cheque number') }} <span class="font-normal text-ink-soft">({{ __('optional') }})</span></label>
            <input id="reference" name="reference" type="text" class="field" value="{{ old('reference') }}" autocomplete="off">
        </div>

        <p class="flex gap-2 rounded-xl bg-brand-tint p-3 text-sm text-brand-strong">
            <x-heroicon-o-information-circle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            {{ __('Your landlord checks this before marking the payment as received.') }}
        </p>

        <button type="submit" class="btn btn-primary w-full">{{ __('Send to landlord') }}</button>
    </form>
</x-portal.layout>
