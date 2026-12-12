@csrf
<div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="adm-label" for="title">Title (English)</label>
        <input id="title" name="title" type="text" value="{{ old('title', $banner->title) }}" class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="title_ar">Title (Arabic)</label>
        <input id="title_ar" name="title_ar" type="text" dir="rtl" value="{{ old('title_ar', $banner->title_ar) }}" class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="subtitle">Subtitle (English)</label>
        <textarea id="subtitle" name="subtitle" rows="2" class="mt-1 w-full adm-input">{{ old('subtitle', $banner->subtitle) }}</textarea>
    </div>
    <div>
        <label class="adm-label" for="subtitle_ar">Subtitle (Arabic)</label>
        <textarea id="subtitle_ar" name="subtitle_ar" rows="2" dir="rtl" class="mt-1 w-full adm-input">{{ old('subtitle_ar', $banner->subtitle_ar) }}</textarea>
    </div>
    <div>
        <label class="adm-label" for="button_text">Button text (English)</label>
        <input id="button_text" name="button_text" type="text" value="{{ old('button_text', $banner->button_text) }}" class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="button_text_ar">Button text (Arabic)</label>
        <input id="button_text_ar" name="button_text_ar" type="text" dir="rtl" value="{{ old('button_text_ar', $banner->button_text_ar) }}" class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="button_url">Button link</label>
        <input id="button_url" name="button_url" type="text" placeholder="/products" value="{{ old('button_url', $banner->button_url) }}" class="mt-1 w-full adm-input">
        <p class="adm-help">A path like <code>/products</code> (the language is added automatically) or a full https:// link.</p>
    </div>
    <div>
        <label class="adm-label" for="sort_order">Sort order</label>
        <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $banner->sort_order ?? 0) }}" class="mt-1 w-full adm-input">
        <p class="adm-help">The homepage shows one banner: the active one with the lowest number.</p>
    </div>
    <div>
        <label class="adm-label" for="desktop_image">Desktop image</label>
        @if ($banner->desktop_url)<img src="{{ $banner->desktop_url }}" alt="" class="h-20 rounded mb-2">@endif
        <input id="desktop_image" name="desktop_image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm">
    </div>
    <div>
        <label class="adm-label" for="mobile_image">Mobile image (optional)</label>
        @if ($banner->mobile_url)<img src="{{ $banner->mobile_url }}" alt="" class="h-20 rounded mb-2">@endif
        <input id="mobile_image" name="mobile_image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm">
    </div>
    @if (config('sportfit.hero_video_enabled'))
    <div class="md:col-span-2 border-t pt-4">
        <h3 class="font-semibold text-sm">Video (optional)</h3>
        <p class="adm-help">Turns this slide into a looping, silent video. The desktop image above is shown while the video loads, so always add one. MP4 (H.264) or WebM, up to 20 MB. About 8 to 15 seconds, no sound, 1280 px wide works well.</p>
    </div>
    <div>
        <label class="adm-label" for="video">Video</label>
        @if ($banner->video_url)<video src="{{ $banner->video_url }}" muted playsinline controls preload="metadata" class="h-24 rounded mb-2"></video>@endif
        <input id="video" name="video" type="file" accept="video/mp4,video/webm" class="text-sm">
    </div>
    <div>
        <label class="adm-label" for="video_mobile">Phone video (optional)</label>
        @if ($banner->video_mobile_url)<video src="{{ $banner->video_mobile_url }}" muted playsinline controls preload="metadata" class="h-24 rounded mb-2"></video>@endif
        <input id="video_mobile" name="video_mobile" type="file" accept="video/mp4,video/webm" class="text-sm">
        <p class="adm-help">A smaller or portrait cut. Phones use the desktop video if this is empty.</p>
    </div>
    @if ($banner->video)
        <label class="inline-flex items-center gap-2 md:col-span-2">
            <input type="checkbox" name="remove_video" value="1" class="adm-check">
            <span class="text-sm">Remove the video (keep the image)</span>
        </label>
    @endif
    @endif
</div>
<label class="mt-4 inline-flex items-center gap-2">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active)) class="adm-check">
    <span class="text-sm">Active</span>
</label>
<div class="mt-6 flex gap-3">
    <button type="submit" class="adm-btn adm-btn-primary">Save</button>
    <a href="{{ route('admin.banners.index') }}" class="adm-btn text-gray-600 hover:text-ink">Cancel</a>
</div>
