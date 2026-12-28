{{-- Shown once after an expired form sent the visitor back (App\Support\ErrorPages). --}}
@if (session('form_expired'))
    <div {{ $attributes }}>
        <div class="rounded-xl bg-red-50 text-red-800 px-4 py-3 text-sm" role="alert">{{ __('This page was open for too long, so nothing was sent. Please check the details and send it again.') }}</div>
    </div>
@endif
