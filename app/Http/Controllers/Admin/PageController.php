<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Support pages. Owner only. The set of pages is fixed; only their text can be edited. */
class PageController extends Controller
{
    public function index(): View
    {
        $pages = Page::whereIn('slug', array_keys(Page::SLUGS))->orderBy('id')->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'title_ar' => ['nullable', 'string', 'max:150'],
            'content' => ['nullable', 'string', 'max:20000'],
            'content_ar' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', 'in:draft,published'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        // Publishing an empty page would show customers a blank screen.
        if ($data['status'] === 'published' && blank($data['content'] ?? null) && blank($data['content_ar'] ?? null)) {
            return back()->withInput()->withErrors(['status' => 'Write some text before publishing this page.']);
        }

        $page->update($data);

        return redirect()->route('admin.pages.index')->with('success', 'Page saved.');
    }
}
