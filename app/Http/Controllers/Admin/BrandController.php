<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Support\Slug;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        return view('admin.brands.index', ['brands' => Brand::withCount('products')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.brands.create', ['brand' => new Brand()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Brand::create($data + ['slug' => Slug::unique(Brand::class, $data['name'])]);

        return redirect()->route('admin.brands.index')->with('success', 'Brand created.');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.edit', compact('brand'));
    }

    /** The slug stays as it was, so shared links to a brand's products keep working after a rename. */
    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $brand->update($this->validated($request, $brand));

        return redirect()->route('admin.brands.index')->with('success', 'Brand saved.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        // Deleted products count too: they can be restored and would come back with this brand.
        if ($brand->products()->withTrashed()->exists()) {
            return back()->with('error', 'This brand is used by products (deleted products count too). Change their brand first.');
        }

        $brand->delete();

        return redirect()->route('admin.brands.index')->with('success', 'Brand deleted.');
    }

    private function validated(Request $request, ?Brand $brand = null): array
    {
        // Same name in other capitals counts as the same brand: the product import finds brands by name.
        $unique = function (string $attribute, mixed $value, Closure $fail) use ($brand) {
            $taken = Brand::query()->when($brand, fn ($q) => $q->whereKeyNot($brand->id))->pluck('name')
                ->contains(fn ($name) => mb_strtolower($name) === mb_strtolower(trim((string) $value)));
            if ($taken) {
                $fail('This brand already exists.');
            }
        };

        return $request->validate([
            'name' => ['required', 'string', 'max:100', $unique],
            'name_ar' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
