@props(['status'])

@php
    $label = is_object($status) && method_exists($status, 'label') ? $status->label() : (string) $status;
    $tone = is_object($status) && method_exists($status, 'tone') ? $status->tone() : 'neutral';
    $class = match ($tone) {
        'success' => 'badge-success',
        'warning' => 'badge-warning',
        'danger' => 'badge-danger',
        'info' => 'badge-info',
        default => 'badge-neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => $class]) }}>{{ $label }}</span>
