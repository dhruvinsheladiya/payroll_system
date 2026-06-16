@props(['column', 'label', 'sort'])

@php
    $isActive = ($sort['key'] ?? null) === $column;
    $currentDir = $sort['direction'] ?? 'asc';
    $nextDir = ($isActive && $currentDir === 'asc') ? 'desc' : 'asc';
    $arrow = $isActive ? ($currentDir === 'asc' ? '▲' : '▼') : '';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $nextDir, 'page' => 1]);
@endphp

<a href="{{ $url }}" class="text-decoration-none text-reset">
    {{ $label }}<span class="text-muted small ms-1">{{ $arrow }}</span>
</a>
