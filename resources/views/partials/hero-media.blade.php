{{--
    Hero background.
      Picture: the banner's own desktop/mobile images (Admin > Homepage banners), else a stock picture in public/images/hero/.
      Video (when HERO_VIDEO is on, the default): a banner's own video, or, when the banner has no picture or video
      of its own (or there is no active banner), the built-in stock clip in public/videos/ (hero.mp4 1280x720, hero-mobile.mp4 600x800, about 10 s, silent).
      The picture is painted first and stays as the poster; the hero script attaches the video file only when the
      slide is on screen, and never on data-saver or reduced motion.
    Replace the stock clip by overwriting the two MP4s and the two hero-video-poster images (first frame of the clip).
--}}
@php
    $videoEnabled = (bool) config('sportfit.hero_video_enabled');
    $ownMedia = $slide && ($slide->video || $slide->desktop_image || $slide->mobile_image);
    $stockVideo = $videoEnabled && ! $ownMedia && is_file(public_path('videos/hero.mp4'));

    if ($stockVideo) {
        $bust = fn (string $path) => asset($path).'?v='.filemtime(public_path($path));
        $videoSrc = $bust('videos/hero.mp4');
        $videoMobileSrc = is_file(public_path('videos/hero-mobile.mp4')) ? $bust('videos/hero-mobile.mp4') : null;
        $desktopSrc = asset('images/hero/hero-video-poster.webp');
        $mobileSrc = asset('images/hero/hero-video-poster-mobile.webp');
    } else {
        $videoSrc = $videoEnabled ? $slide?->video_url : null;
        $videoMobileSrc = $videoSrc ? $slide?->video_mobile_url : null;
        $desktopSrc = $slide?->desktop_url ?: asset('images/hero/gym-hero.webp');
        $mobileSrc = $slide?->mobile_url ?: ($slide?->desktop_url ? null : asset('images/hero/gym-hero-mobile.webp'));
    }
@endphp
<picture>
    @if ($mobileSrc)<source media="(max-width: 767px)" srcset="{{ $mobileSrc }}">@endif
    <img src="{{ $desktopSrc }}" alt="" width="{{ $stockVideo ? 1600 : 2000 }}" height="{{ $stockVideo ? 900 : 1000 }}"
         class="{{ $videoSrc ? '' : 'hero-zoom' }} absolute inset-0 w-full h-full object-cover object-center md:object-[65%_center]"
         @if ($first) fetchpriority="high" @else loading="lazy" @endif decoding="async">
</picture>
@if ($videoSrc)
    {{-- The file is attached by the hero script only when the slide is on screen, never on data-saver or reduced motion. --}}
    <video class="absolute inset-0 w-full h-full object-cover object-center md:object-[65%_center]" muted playsinline
           @if ($total > 1) @ended="videoEnded({{ $index }})" @else loop @endif
           preload="none" aria-hidden="true" tabindex="-1" disablepictureinpicture disableremoteplayback
           poster="{{ $desktopSrc }}"
           data-src="{{ $videoSrc }}" @if ($videoMobileSrc) data-src-mobile="{{ $videoMobileSrc }}" @endif></video>
@endif
