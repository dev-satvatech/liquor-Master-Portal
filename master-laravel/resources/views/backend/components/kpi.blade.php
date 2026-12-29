@props(['label', 'value' => null, 'note' => null, 'href' => null])

<article class="card kpi">
    @if ($href)
        <a class="kpi__label" href="{{ $href }}">{{ $label }}</a>
    @else
        <span class="kpi__label">{{ $label }}</span>
    @endif
    <div class="kpi__row"><span class="kpi__value">{{ $value ?? '—' }}</span></div>
    @if ($note)
        <span class="kpi__note">{{ $note }}</span>
    @endif
</article>
