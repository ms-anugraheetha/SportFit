<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Delivery areas and fees. Owner only. Each area's fee replaces any governorate-level fee. */
class AreaController extends Controller
{
    public function index(): View
    {
        $areas = Area::orderBy('governorate')->orderBy('sort_order')->orderBy('name')->get()->groupBy('governorate');

        return view('admin.areas.index', compact('areas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if (Area::where('governorate', $data['governorate'])->where('name', $data['name'])->exists()) {
            return back()->withInput()->withErrors(['name' => 'That area already exists in this governorate.']);
        }

        Area::create($data);

        return back()->with('success', 'Area added.');
    }

    public function update(Request $request, Area $area): RedirectResponse
    {
        $data = $request->validate([
            'fee' => ['required', 'numeric', 'min:0', 'max:999.999', 'regex:/^\d+(\.\d{1,3})?$/'],
        ]);

        $area->update([
            'fee_minor' => Money::toMinor($data['fee']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "{$area->name} saved.");
    }

    /** Set one fee for every area of a governorate (each area can still be edited afterwards). */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'governorate' => ['required', 'string', Rule::exists('areas', 'governorate')],
            'fee' => ['required', 'numeric', 'min:0', 'max:999.999', 'regex:/^\d+(\.\d{1,3})?$/'],
        ]);

        $count = Area::where('governorate', $data['governorate'])->update(['fee_minor' => Money::toMinor($data['fee'])]);

        return back()->with('success', "Fee updated for {$count} areas in {$data['governorate']}.");
    }

    public function destroy(Area $area): RedirectResponse
    {
        $area->delete();

        return back()->with('success', 'Area deleted. Past orders keep their address.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'governorate' => ['required', 'string', 'max:100'],
            'governorate_ar' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'fee' => ['required', 'numeric', 'min:0', 'max:999.999', 'regex:/^\d+(\.\d{1,3})?$/'],
        ]);

        $data['fee_minor'] = Money::toMinor($data['fee']);
        unset($data['fee']);
        $data['is_active'] = true;

        return $data;
    }
}
