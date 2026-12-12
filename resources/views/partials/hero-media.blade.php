{{--
    Hero background. Today this is always a picture:
      1. the banner's own desktop/mobile images (Admin > Homepage banners), else
      2. the stock gym image in public/images/hero/ (temporary, replace the two files to change it).
    To switch to video later, set HERO_VIDEO=true (config sportfit.hero_video_enabled); a banner with a video
    then plays it over this same picture, which stays as the poster and the data-saver fallback.
    Replace gym-hero.webp (about 2000x1000) and gym-hero-mobile.webp (about 900x1200) to change the stock image.
--}}
@php
    $desktopSrc = $slide?->desktop_url ?: asset('images/hero/gym-hero.webp');
    $mobileSrc = $slide?->mobile_url ?: ($slide?->desktop_url ? null : asset('images/hero/gym-hero-mobile.webp'));
    $videoOn = $slide && config('sportfit.hero_video_enabled') && $slide->video_url;
@endphp
<picture>
    @if ($mobileSrc)<source media="(max-width: 767px)" srcset="{{ $mobileSrc }}">@endif
    <img src="{{ $desktopSrc }}" alt="" width="2000" height="1000"
         class="hero-zoom absolute inset-0 w-full h-full object-cover object-center md:object-[65%_center]"
         @if ($first) fetchpriority="high" @else loading="lazy" @endif decoding="async">
</picture>
@if ($videoOn)
    {{-- The file is attached by the hero script only when the slide is on screen, never on data-saver or reduced motion. --}}
    <video class="absolute inset-0 w-full h-full object-cover" muted playsinline
           @if ($total > 1) @ended="videoEnded({{ $index }})" @else loop @endif
           preload="none" aria-hidden="true" tabindex="-1" disablepictureinpicture disableremoteplayback
           poster="{{ $desktopSrc }}"
           data-src="{{ $slide->video_url }}" @if ($slide->video_mobile_url) data-src-mobile="{{ $slide->video_mobile_url }}" @endif></video>
@endif
