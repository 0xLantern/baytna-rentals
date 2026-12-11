@php
    use App\Models\MaintenanceRequest;
    $pill = ['open' => 'bg-warning-soft text-warning', 'in_progress' => 'bg-sky-50 text-sky-800', 'done' => 'bg-success-soft text-success'];
    $open = $errors->any() || $requests->isEmpty();
@endphp
<x-portal.layout :title="__('Repairs')" active="repairs">
    <x-slot:header>
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Repairs') }}</h1>
        <p class="mt-1 text-[15px] text-teal-50">{{ __('Tell your landlord what needs fixing.') }}</p>
    </x-slot:header>

    @if ($units->isNotEmpty())
        <details class="card group mb-6" @if ($open) open @endif>
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-5 text-[16px] font-semibold [&::-webkit-details-marker]:hidden">
                <span class="flex items-center gap-2"><x-heroicon-o-plus-circle class="size-6 text-brand" aria-hidden="true" /> {{ __('Report a repair') }}</span>
                <x-heroicon-m-chevron-down class="size-5 text-ink-soft transition-transform duration-200 group-open:rotate-180" aria-hidden="true" />
            </summary>

            <form method="POST" action="{{ route('portal.repairs') }}" enctype="multipart/form-data" class="space-y-5 border-t border-line p-5" novalidate>
                @csrf
                @if ($units->count() > 1)
                    <div>
                        <label for="unit_id" class="label">{{ __('Where') }}</label>
                        <select id="unit_id" name="unit_id" class="field" required>
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}" @selected(old('unit_id') == $u->id)>{{ $u->path(' · ') }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="unit_id" value="{{ $units->first()->id }}">
                @endif

                <div>
                    <label for="category" class="label">{{ __('What kind of problem?') }}</label>
                    <select id="category" name="category" class="field" required>
                        @foreach (MaintenanceRequest::CATEGORIES as $value => $label)
                            <option value="{{ $value }}" @selected(old('category', 'ac') === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="title" class="label">{{ __('Short description') }}</label>
                    <input id="title" name="title" type="text" class="field" maxlength="120" required value="{{ old('title') }}"
                           placeholder="{{ __('e.g. Kitchen tap leaking') }}" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                    @error('title')<p id="title-error" class="error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="description" class="label">{{ __('Details') }} <span class="font-normal text-ink-soft">({{ __('optional') }})</span></label>
                    <textarea id="description" name="description" rows="3" class="field py-2.5" placeholder="{{ __('When did it start? Best time to visit?') }}">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="photos" class="label">{{ __('Photos') }} <span class="font-normal text-ink-soft">({{ __('optional') }})</span></label>
                    <x-portal.file-input id="photos" name="photos[]" accept="image/*" :multiple="true" describedby="photos-hint" />
                    @error('photos')<p class="error">{{ $message }}</p>@enderror
                    @error('photos.*')<p class="error">{{ $message }}</p>@enderror
                    <p id="photos-hint" class="hint">{{ __('Up to 5 photos.') }}</p>
                </div>

                <button type="submit" class="btn btn-primary w-full">{{ __('Send to landlord') }}</button>
            </form>
        </details>
    @endif

    <h2 class="mb-2.5 px-1 text-base font-semibold">{{ __('Your requests') }}</h2>
    @forelse ($requests as $r)
        <article class="card mb-2.5 p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="text-[15px] font-semibold">{{ $r->title }}</h3>
                    <p class="num mt-0.5 text-sm text-ink-soft">{{ __(MaintenanceRequest::CATEGORIES[$r->category] ?? $r->category) }} · <bdi>{{ $r->created_at->translatedFormat('j M Y') }}</bdi></p>
                </div>
                <span class="pill shrink-0 {{ $pill[$r->status] ?? '' }}">{{ __(MaintenanceRequest::STATUSES[$r->status] ?? $r->status) }}</span>
            </div>
            @if ($r->description)
                <p class="mt-2 text-[15px] leading-relaxed text-ink-soft">{{ $r->description }}</p>
            @endif
            @if ($r->photos)
                <div class="mt-3 flex gap-2 overflow-x-auto">
                    @foreach ($r->photos as $i => $photo)
                        <a href="{{ route('portal.file', $photo) }}" target="_blank" rel="noopener" class="shrink-0">
                            <img src="{{ route('portal.file', $photo) }}" alt="{{ __('Photo :n', ['n' => $i + 1]) }}" loading="lazy" class="size-20 rounded-lg object-cover">
                        </a>
                    @endforeach
                </div>
            @endif
        </article>
    @empty
        <p class="card p-5 text-[15px] text-ink-soft">{{ __('No repair requests yet.') }}</p>
    @endforelse
</x-portal.layout>
