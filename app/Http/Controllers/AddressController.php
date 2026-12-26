<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Services\AddressService;
use App\Support\DeliveryAddress;
use App\Support\Input;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "My addresses" in the customer account. Addresses are always looked up through the logged-in customer. */
class AddressController extends Controller
{
    public function __construct(private AddressService $addresses)
    {
    }

    public function index(Request $request): View
    {
        return view('addresses.index', [
            'addresses' => $request->user()->addresses()->with('area')->orderByDesc('is_default')->latest('id')->get(),
            'limit' => $this->addresses->limit(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->addresses->canAdd($request->user())) {
            return $this->atLimit();
        }

        return $this->form(new Address(['full_name' => $request->user()->name, 'phone' => $request->user()->phone]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $address = $this->addresses->create($request->user(), $data, $data['label'] ?? null, $request->boolean('is_default'));

        return $address
            ? redirect()->route('addresses.index')->with('success', __('Address saved.'))
            : $this->atLimit();
    }

    public function edit(Request $request, int $address): View
    {
        return $this->form($this->find($request, $address));
    }

    public function update(Request $request, int $address): RedirectResponse
    {
        $address = $this->find($request, $address);
        $data = $this->validated($request);

        $this->addresses->update($address, $data, $data['label'] ?? null, $request->boolean('is_default'));

        return redirect()->route('addresses.index')->with('success', __('Address saved.'));
    }

    public function makeDefault(Request $request, int $address): RedirectResponse
    {
        $this->addresses->makeDefault($this->find($request, $address));

        return redirect()->route('addresses.index')->with('success', __('Default address changed.'));
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $this->addresses->delete($this->find($request, $address));

        return redirect()->route('addresses.index')->with('success', __('Address deleted.'));
    }

    /** Someone else's address is a 404, the same as one that does not exist. */
    private function find(Request $request, int $id): Address
    {
        return $request->user()->addresses()->with('area')->findOrFail($id);
    }

    private function form(Address $address): View
    {
        return view('addresses.form', ['address' => $address]);
    }

    private function atLimit(): RedirectResponse
    {
        return redirect()->route('addresses.index')
            ->with('error', __('You can save up to :count addresses. Delete one to add another.', ['count' => $this->addresses->limit()]));
    }

    private function validated(Request $request): array
    {
        DeliveryAddress::tidy($request);
        $request->merge(['label' => Input::tidy($request->input('label')) ?: null]);

        $data = $request->validate(
            DeliveryAddress::rules() + ['label' => Input::addressRules(30, false)],
            DeliveryAddress::messages() + ['label.regex' => __('Please use letters and numbers only.')],
        );
        $data['phone'] = Input::kuwaitLocal($data['phone']);

        return $data;
    }
}
