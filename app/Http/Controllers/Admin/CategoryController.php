<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        // Main categories, each followed by its subcategories (two levels only).
        $categories = Category::topLevel()->ordered()->withCount('products')
            ->with(['children' => fn ($q) => $q->ordered()->withCount('products')])
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(Request $request): View
    {
        return view('admin.categories.create', [
            'category' => new Category(['status' => true, 'sort_order' => 0, 'parent_id' => $request->integer('parent') ?: null]),
            'parents' => $this->parentOptions(),
        ]);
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
        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => $this->parentOptions($category),
        ]);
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
        if ($category->children()->exists()) {
            return back()->with('error', 'This category still has subcategories. Move or delete them first.');
        }

        if ($category->products()->exists()) {
            return back()->with('error', 'This category still has products. Move or delete them first.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer',
                // Two levels only: the parent must be a main category (and not this category).
                Rule::exists('categories', 'id')->whereNull('parent_id')->whereNull('deleted_at'),
                Rule::notIn(array_filter([$category?->id])),
            ],
            'name' => ['required', 'string', 'max:150'],
            'name_ar' => ['nullable', 'string', 'max:150'],
            'slug' => ['nullable', 'alpha_dash', 'max:200', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('sportfit.images.max_kb')],
        ]);

        $data['parent_id'] = ($data['parent_id'] ?? null) ?: null;

        if ($data['parent_id'] && $category?->children()->exists()) {
            throw ValidationException::withMessages([
                'parent_id' => 'This category has its own subcategories, so it must stay a main category. Move them first.',
            ]);
        }

        $data['status'] = $request->boolean('status');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    /** Main categories a category can be placed under (never itself). */
    private function parentOptions(?Category $category = null)
    {
        return Category::topLevel()->ordered()
            ->when($category?->exists, fn ($q) => $q->whereKeyNot($category->id))
            ->get(['id', 'name']);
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
