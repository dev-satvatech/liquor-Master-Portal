@props(['title', 'actions' => null])

<div class="page-head">
    <div class="page-head__text">
        <h1 class="page-head__title">{{ $title }}</h1>
        @if ($slot->isNotEmpty())
            <p class="page-head__meta">{{ $slot }}</p>
        @endif
    </div>
    @if ($actions)
        <div class="page-head__actions">{{ $actions }}</div>
    @endif
</div>
