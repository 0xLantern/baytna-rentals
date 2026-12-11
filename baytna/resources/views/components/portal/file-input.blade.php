@props(['name', 'id', 'accept', 'multiple' => false, 'required' => false, 'describedby' => null])
{{-- Native file inputs show browser-language text ("Choose File"); this keeps the input but draws a translated control. --}}
<div class="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-ground p-2">
    <input id="{{ $id }}" name="{{ $name }}" type="file" accept="{{ $accept }}" class="peer sr-only"
           @if ($multiple) multiple @endif @if ($required) required @endif
           @if ($describedby) aria-describedby="{{ $describedby }}" @endif
           {{ $attributes }}
           onchange="var o=this.parentNode.querySelector('[data-files]');o.textContent=this.files.length>1?this.files.length+' {{ e(__('files selected')) }}':(this.files[0]?this.files[0].name:o.dataset.empty)">
    <label for="{{ $id }}" class="btn btn-primary shrink-0 cursor-pointer peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand">
        <x-heroicon-o-camera class="size-5" aria-hidden="true" />
        {{ $multiple ? __('Choose photos') : __('Choose file') }}
    </label>
    <span data-files data-empty="{{ __('Nothing chosen yet') }}" class="min-w-0 truncate text-sm text-ink-soft" aria-live="polite">{{ __('Nothing chosen yet') }}</span>
</div>
