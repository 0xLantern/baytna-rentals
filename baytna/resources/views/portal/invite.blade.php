<x-portal.layout :title="__('Set your password')" :nav="false">
    <x-slot:header>
        @if ($tenant)
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('Welcome, :name', ['name' => \Illuminate\Support\Str::of($tenant->name)->before(' ')]) }}</h1>
            <p class="mt-1 text-[15px] text-teal-50">{{ __('Choose a password for your tenant portal.') }}</p>
        @else
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('This link has expired') }}</h1>
        @endif
    </x-slot:header>

    @if ($tenant)
        <form method="POST" action="{{ route('portal.invite', $token) }}" class="card space-y-5 p-5" novalidate>
            @csrf
            <div>
                <p class="label">{{ __('Email') }}</p>
                <p class="text-[15px]">{{ $tenant->email }}</p>
            </div>
            <div>
                <label for="password" class="label">{{ __('New password') }}</label>
                <input id="password" name="password" type="password" class="field" autocomplete="new-password" required
                       @error('password') aria-invalid="true" aria-describedby="password-error" @else aria-describedby="password-hint" @enderror>
                @error('password')<p id="password-error" class="error" role="alert">{{ $message }}</p>@else<p id="password-hint" class="hint">{{ __('At least 8 characters.') }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">{{ __('Type it again') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary w-full">{{ __('Save and open my portal') }}</button>
        </form>
    @else
        <div class="card p-5 text-[15px] text-ink-soft">
            <p>{{ __('Invite links work for :days days. Ask your landlord to send a new one.', ['days' => \App\Models\Tenant::INVITE_DAYS]) }}</p>
            <a href="{{ route('portal.login') }}" class="btn btn-quiet mt-4">{{ __('Go to sign in') }}</a>
        </div>
    @endif
</x-portal.layout>
