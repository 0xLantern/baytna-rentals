<div style="display:flex;justify-content:center;gap:1rem;margin-top:1.5rem;font-size:.875rem">
    @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $name)
        @if ($code === app()->getLocale())
            <span style="font-weight:600">{{ $name }}</span>
        @else
            <a href="{{ route('locale.switch', $code) }}" style="text-decoration:underline">{{ $name }}</a>
        @endif
    @endforeach
</div>
