@props(['route', 'label', 'parameters' => []])

@if (Route::has($route))
    @php
        $isActive = request()->routeIs($route)
            && collect($parameters)->every(function ($value, $key) {
                $routeValue = request()->route($key);

                // A route-bound model has never matched a slug here. It used to be
                // cast to a string to find that out, which serialised it and its
                // loaded relations to JSON: ~28ms per link on every loan page.
                if ($routeValue instanceof \Illuminate\Database\Eloquent\Model) {
                    return false;
                }

                // A bound enum is compared by the segment in the URL: its value,
                // or a public slug such as BureauName::slug()'s "exp".
                $routeValue = $routeValue instanceof \BackedEnum ? request()->route()->originalParameter($key) : $routeValue;

                return (string) $routeValue === (string) $value;
            });
    @endphp
    <a
        href="{{ route($route, $parameters) }}"
        @if ($isActive) aria-current="page" @endif
        {{ $attributes->class([
            'text-sm font-medium transition-colors',
            'text-accent font-semibold' => $isActive,
            'text-ink-muted hover:text-ink' => ! $isActive,
        ]) }}
    >
        {{ $label }}
    </a>
@else
    <span {{ $attributes->class('text-sm font-medium text-ink-faint/70 cursor-default select-none') }} title="{{ __('Coming soon') }}">
        {{ $label }}
    </span>
@endif
