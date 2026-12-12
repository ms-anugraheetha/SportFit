@props(['what' => 'This chart'])
<div role="alert" class="adm-alert bg-red-50 border-brand text-ink">
    {{ $what }} could not be loaded. The problem has been logged.
    <a class="adm-link ms-1" href="{{ request()->fullUrl() }}">Try again</a>
</div>
