@props(['label', 'value' => null, 'note' => null])

<article class="card kpi">
    <span class="kpi__label">{{ $label }}</span>
    <div class="kpi__row"><span class="kpi__value">{{ $value ?? '—' }}</span></div>
    @if ($note)
        <span class="kpi__note">{{ $note }}</span>
    @endif
</article>
