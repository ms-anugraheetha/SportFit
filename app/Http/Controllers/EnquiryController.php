<?php

namespace App\Http\Controllers;

use App\Mail\NewEnquiryStaffMail;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** Contact and callback requests from the public site. */
class EnquiryController extends Controller
{
    public function create(Request $request)
    {
        $product = $request->filled('product')
            ? Product::where('slug', $request->input('product'))->where('is_hidden', false)->first()
            : null;

        return view('enquiries.create', [
            'product' => $product,
            'type' => $request->input('type') === 'callback' ? 'callback' : 'general',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:general,callback'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s\-()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'website' => ['nullable', 'max:0'],   // honeypot: real people leave this empty
        ], [
            'phone.regex' => __('Please enter a valid phone number.'),
        ]);

        // A general enquiry needs something written; a callback only needs the number.
        if ($data['type'] === 'general' && blank($data['message'] ?? null)) {
            return back()->withInput()->withErrors(['message' => __('Please write your message.')]);
        }

        unset($data['website']);
        $enquiry = Enquiry::create($data + ['locale' => app()->getLocale()]);

        if ($staff = Setting::staffEmail()) {
            Mail::to($staff)->queue(new NewEnquiryStaffMail($enquiry));
        }

        return redirect()->route('enquiries.create')->with('success', __('Thank you! We will get back to you soon.'));
    }
}
