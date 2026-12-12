<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeroBanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Homepage hero banners. Owner only. */
class HeroBannerController extends Controller
{
    public function index(): View
    {
        return view('admin.banners.index', ['banners' => HeroBanner::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.banners.create', ['banner' => new HeroBanner(['is_active' => true, 'sort_order' => 0])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $banner = HeroBanner::create($this->validated($request));

        return redirect()->route('admin.banners.index')->with('success', 'Banner created.');
    }

    public function edit(HeroBanner $banner): View
    {
        return view('admin.banners.edit', compact('banner'));
    }

    public function update(Request $request, HeroBanner $banner): RedirectResponse
    {
        $banner->update($this->validated($request, $banner));

        return redirect()->route('admin.banners.index')->with('success', 'Banner saved.');
    }

    public function destroy(HeroBanner $banner): RedirectResponse
    {
        $disk = Storage::disk(config('sportfit.images.disk'));
        foreach ([$banner->desktop_image, $banner->mobile_image, $banner->video, $banner->video_mobile] as $path) {
            if ($path) {
                $disk->delete($path);
            }
        }
        $banner->delete();

        return redirect()->route('admin.banners.index')->with('success', 'Banner deleted.');
    }

    private function validated(Request $request, ?HeroBanner $banner = null): array
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'title_ar' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:1000'],
            'subtitle_ar' => ['nullable', 'string', 'max:1000'],
            'button_text' => ['nullable', 'string', 'max:100'],
            'button_text_ar' => ['nullable', 'string', 'max:100'],
            'button_url' => ['nullable', 'string', 'max:255', 'regex:/^(\/(?!\/)|https?:\/\/)/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'desktop_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('sportfit.images.max_kb')],
            'mobile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('sportfit.images.max_kb')],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:'.config('sportfit.hero_video_max_kb')],
            'video_mobile' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:'.config('sportfit.hero_video_max_kb')],
            'remove_video' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $disk = config('sportfit.images.disk');
        foreach (['desktop_image', 'mobile_image', 'video', 'video_mobile'] as $field) {
            if ($request->hasFile($field)) {
                if ($banner?->{$field}) {
                    Storage::disk($disk)->delete($banner->{$field});
                }
                $data[$field] = $request->file($field)->store('banners', $disk);
            } else {
                unset($data[$field]);
            }
        }

        // "Remove video" clears both cuts and their files; a new upload replaces them as above.
        if ($banner && $request->boolean('remove_video')) {
            foreach (['video', 'video_mobile'] as $field) {
                if ($banner->{$field} && ! isset($data[$field])) {
                    Storage::disk($disk)->delete($banner->{$field});
                    $data[$field] = null;
                }
            }
        }
        unset($data['remove_video']);

        return $data;
    }
}
