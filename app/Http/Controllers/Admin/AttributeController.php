<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductAttribute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Attributes (Size, Colour, Weight...) and their values.
 * Values are typed one per line: "English" or "English | Arabic".
 */
class AttributeController extends Controller
{
    public function index(): View
    {
        $attributes = ProductAttribute::with('values')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.attributes.index', compact('attributes'));
    }

    public function create(): View
    {
        return view('admin.attributes.create', ['attribute' => new ProductAttribute(['sort_order' => 0]), 'valuesText' => '']);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $valuesText] = $this->validated($request);

        $attribute = ProductAttribute::create($data);
        $this->syncValues($attribute, $valuesText);

        return redirect()->route('admin.attributes.index')->with('success', 'Attribute created.');
    }

    public function edit(ProductAttribute $attribute): View
    {
        $valuesText = $attribute->values
            ->map(fn ($value) => $value->value_ar ? "{$value->value} | {$value->value_ar}" : $value->value)
            ->join("\n");

        return view('admin.attributes.edit', compact('attribute', 'valuesText'));
    }

    public function update(Request $request, ProductAttribute $attribute): RedirectResponse
    {
        [$data, $valuesText] = $this->validated($request);

        $attribute->update($data);
        $this->syncValues($attribute, $valuesText);

        return redirect()->route('admin.attributes.index')->with('success', 'Attribute saved.');
    }

    public function destroy(ProductAttribute $attribute): RedirectResponse
    {
        $inUse = $attribute->values()->whereHas('variants')->exists();

        if ($inUse) {
            return back()->with('error', 'Some values of this attribute are used by product variations.');
        }

        $attribute->delete();

        return redirect()->route('admin.attributes.index')->with('success', 'Attribute deleted.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'values' => ['nullable', 'string', 'max:5000'],
        ]);

        $valuesText = (string) ($validated['values'] ?? '');
        unset($validated['values']);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        return [$validated, $valuesText];
    }

    /**
     * Make the attribute's values match the typed lines. A value that variations
     * still use is never removed.
     */
    private function syncValues(ProductAttribute $attribute, string $text): void
    {
        $keep = [];

        $lines = collect(preg_split('/\R/', $text))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();

        foreach ($lines as $position => $line) {
            [$english, $arabic] = array_pad(array_map('trim', explode('|', $line, 2)), 2, null);

            if ($english === '' || in_array($english, array_column($keep, 'value'), true)) {
                continue;
            }

            $value = $attribute->values()->firstOrNew(['value' => $english]);
            $value->fill(['value_ar' => $arabic ?: null, 'sort_order' => $position])->save();

            $keep[] = ['id' => $value->id, 'value' => $english];
        }

        $attribute->values()
            ->whereNotIn('id', array_column($keep, 'id'))
            ->whereDoesntHave('variants')
            ->delete();
    }
}
