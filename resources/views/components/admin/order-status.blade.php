@props(['status'])
@php
    $tone = match ($status) {
        \App\Enums\OrderStatus::Delivered => 'adm-badge-ok',
        \App\Enums\OrderStatus::Cancelled => 'adm-badge-bad',
        \App\Enums\OrderStatus::PendingPayment, \App\Enums\OrderStatus::Confirmed => 'adm-badge-warn',
        default => 'adm-badge-muted',
    };
@endphp
<span {{ $attributes->merge(['class' => 'adm-badge '.$tone]) }}>{{ $status->label() }}</span>
