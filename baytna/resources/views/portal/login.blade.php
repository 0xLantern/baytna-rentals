<x-portal.layout :title="__('Sign in')" :nav="false">
    <x-slot:header>
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Tenant sign in') }}</h1>
        <p class="mt-1 text-[15px] text-teal-50">{{ __('See your cheques, send payment proof and report repairs.') }}</p>
    </x-slot:header>

    <form method="POST" action="{{ route('portal.login') }}" class="card space-y-5 p-5" novalidate>
        @csrf
        <div>
            <label for="email" class="label">{{ __('Email') }}</label>
            <input id="email" name="email" type="email" class="field" autocomplete="email" inputmode="email" required autofocus
                   value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="label">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" class="field" autocomplete="current-password" required>
        </div>
        <label class="flex min-h-11 items-center gap-3 text-[15px]">
            <input type="checkbox" name="remember" value="1" class="size-5 rounded border-slate-400 accent-brand">
            {{ __('Keep me signed in') }}
        </label>
        <button type="submit" class="btn btn-primary w-full">{{ __('Sign in') }}</button>
        <p class="text-sm text-ink-soft">{{ __('No password yet, or forgot it? Ask your landlord to send you a new invite.') }}</p>
    </form>
</x-portal.layout>
