{{-- Inline styles: Filament's compiled CSS has no custom Tailwind classes without a theme build. --}}
@php
    use App\Reminders\WhatsAppReminders as R;
    $colors = ['bounced' => 'danger', 'due_soon' => 'warning', 'proof_rejected' => 'danger', 'proof_approved' => 'success', 'lease_ending' => 'info'];
@endphp
<x-filament-panels::page>
    <p style="font-size:.875rem;color:#6b7280;max-width:60ch">
        {{ __('Tap Open WhatsApp: it opens a chat with the tenant and the message already written, in their language. Press send in WhatsApp. The reminder then leaves this list.') }}
    </p>

    @forelse ($this->reminders as $r)
        <x-filament::section wire:key="{{ $r['key'] }}">
            <div style="display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:1rem">
                <div style="min-width:0;flex:1 1 18rem">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
                        <x-filament::badge :color="$colors[$r['kind']]">{{ __(R::KINDS[$r['kind']]) }}</x-filament::badge>
                        <span style="font-weight:600">{{ $r['tenant']->name }}</span>
                        <span style="color:#6b7280;font-size:.875rem" dir="ltr">{{ $r['tenant']->phone }}</span>
                    </div>
                    <div dir="{{ ($r['tenant']->locale ?: 'en') === 'ar' ? 'rtl' : 'ltr' }}"
                         style="margin-top:.75rem;white-space:pre-line;font-size:.875rem;line-height:1.6;padding:.75rem 1rem;border-radius:.75rem;background:rgba(37,211,102,.08);border:1px solid rgba(37,211,102,.25)">{{ $r['message'] }}</div>
                </div>
                <div style="display:flex;flex-direction:column;gap:.5rem;min-width:11rem">
                    @if ($r['url'])
                        <x-filament::button tag="a" :href="$r['url']" target="_blank" rel="noopener" color="success" icon="heroicon-o-chat-bubble-left-right"
                                            wire:click="markSent('{{ $r['key'] }}')">
                            {{ __('Open WhatsApp') }}
                        </x-filament::button>
                    @else
                        <p style="font-size:.875rem;color:#b45309;max-width:16rem">{{ __('This phone number cannot be used for WhatsApp. Edit the tenant and add the full number, e.g. +971 50 123 4567.') }}</p>
                    @endif
                    <x-filament::button color="gray" outlined wire:click="skip('{{ $r['key'] }}')">{{ __('Skip') }}</x-filament::button>
                </div>
            </div>
        </x-filament::section>
    @empty
        <x-filament::section>
            <div style="display:flex;align-items:center;gap:.75rem">
                <x-filament::icon icon="heroicon-o-check-circle" style="width:1.5rem;height:1.5rem;color:#16a34a" />
                <span>{{ __('No reminders to send right now.') }}</span>
            </div>
        </x-filament::section>
    @endforelse
</x-filament-panels::page>
