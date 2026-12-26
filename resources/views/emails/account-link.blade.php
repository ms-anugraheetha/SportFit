{{-- An account email with one button: verify email, reset password --}}
<div dir="{{ in_array(app()->getLocale(), config('sportfit.rtl_locales'), true) ? 'rtl' : 'ltr' }}" style="font-family:Arial,sans-serif;color:#111827">
    <h2>{{ $heading }}</h2>
    <p>{{ $intro }}</p>
    <p><a href="{{ $url }}" style="display:inline-block;background:#E31E3F;color:#ffffff;font-weight:bold;text-decoration:none;padding:12px 24px;border-radius:6px">{{ $button }}</a></p>
    <p>{{ $expiry }}</p>
    <p>{{ $ignore }}</p>
    <p style="color:#6b7280;font-size:12px">{{ __('If the button does not work, copy this link into your browser:') }}<br><a href="{{ $url }}" dir="ltr" style="color:#6b7280;word-break:break-all">{{ $url }}</a></p>
</div>
