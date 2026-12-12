<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.create', ['category' => new Category(['status' => true, 'sort_order' => 0])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Slug::unique(Category::class, ($data['slug'] ?? null) ?: $data['name']);
        $data = $this->withImage($request, $data);

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request, $category);
        $data['slug'] = Slug::unique(Category::class, ($data['slug'] ?? null) ?: $data['name'], $category->id);
        $data = $this->withImage($request, $data, $category);

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'This category still has products. Move or delete them first.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_ar' => ['nullable', 'string', 'max:150'],
            'slug' => ['nullable', 'alpha_dash', 'max:200', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('sportfit.images.max_kb')],
        ]);

        $data['status'] = $request->boolean('status');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    /** Stores a newly uploaded image (replacing the old one) or removes it when asked. */
    private function withImage(Request $request, array $data, ?Category $category = null): array
    {
        $disk = config('sportfit.images.disk');
        unset($data['image']);

        if ($request->hasFile('image')) {
            if ($category?->image) {
                Storage::disk($disk)->delete($category->image);
            }
            $data['image'] = $request->file('image')->store('categories', $disk);
        } elseif ($category?->image && $request->boolean('remove_image')) {
            Storage::disk($disk)->delete($category->image);
            $data['image'] = null;
        }

        return $data;
    }
}
