<x-admin-layout :title="'Edit page: '.$page->title">
    <a href="{{ route('admin.pages.index') }}" class="adm-link text-sm inline-flex items-center gap-1"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All pages</a>
    <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="mt-4 adm-card p-4 space-y-4">
        @csrf @method('PUT')
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="adm-label" for="title">Title (English)</label>
                <input id="title" name="title" required maxlength="150" value="{{ old('title', $page->title) }}" class="mt-1 w-full adm-input">
                @error('title')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="adm-label" for="title_ar">Title (Arabic)</label>
                <input id="title_ar" name="title_ar" dir="rtl" maxlength="150" value="{{ old('title_ar', $page->title_ar) }}" class="mt-1 w-full adm-input">
            </div>
            <div>
                <label class="adm-label" for="content">Text (English)</label>
                <textarea id="content" name="content" rows="14" maxlength="20000" class="mt-1 w-full adm-input">{{ old('content', $page->content) }}</textarea>
                <p class="adm-help">Plain text. Leave a blank line between paragraphs.</p>
                @error('content')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="adm-label" for="content_ar">Text (Arabic)</label>
                <textarea id="content_ar" name="content_ar" dir="rtl" rows="14" maxlength="20000" class="mt-1 w-full adm-input">{{ old('content_ar', $page->content_ar) }}</textarea>
            </div>
            <div>
                <label class="adm-label" for="meta_title">Search engine title (optional)</label>
                <input id="meta_title" name="meta_title" maxlength="255" value="{{ old('meta_title', $page->meta_title) }}" class="mt-1 w-full adm-input">
            </div>
            <div>
                <label class="adm-label" for="meta_description">Search engine description (optional)</label>
                <input id="meta_description" name="meta_description" maxlength="500" value="{{ old('meta_description', $page->meta_description) }}" class="mt-1 w-full adm-input">
            </div>
        </div>
        <div>
            <label class="adm-label" for="status">Status</label>
            <select id="status" name="status" class="mt-1 adm-input">
                <option value="draft" @selected(old('status', $page->status) === 'draft')>Draft (hidden)</option>
                <option value="published" @selected(old('status', $page->status) === 'published')>Published</option>
            </select>
            @error('status')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3">
            <button class="adm-btn adm-btn-primary">Save</button>
            <a href="{{ route('admin.pages.index') }}" class="adm-btn text-gray-600 hover:text-ink">Cancel</a>
        </div>
    </form>
</x-admin-layout>
