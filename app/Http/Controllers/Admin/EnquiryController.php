<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Enquiry and callback inbox for Owner and Order Staff. */
class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Enquiry::with('product')->latest('id');

        if (in_array($request->input('status'), Enquiry::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }
        if (in_array($request->input('type'), \App\Models\Enquiry::TYPES, true)) {
            $query->where('type', $request->input('type'));
        }

        return view('admin.enquiries.index', ['enquiries' => $query->paginate(20)->withQueryString()]);
    }

    public function show(Enquiry $enquiry): View
    {
        $enquiry->load(['product', 'handler']);

        return view('admin.enquiries.show', compact('enquiry'));
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Enquiry::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $enquiry->forceFill($data + ['handled_by' => $request->user()->id])->save();

        return back()->with('success', 'Enquiry updated.');
    }
}
