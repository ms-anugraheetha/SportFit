<?php

namespace App\Http\Controllers;

use App\Mail\NewEnquiryStaffMail;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Input;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Contact, callback and quote requests from the public site. Quotes only while the Owner has them switched on. */
class EnquiryController extends Controller
{
    public function create(Request $request)
    {
        $product = $request->filled('product')
            ? Product::where('slug', $request->input('product'))->where('is_hidden', false)->first()
            : null;

        $type = $request->input('type');
        $special = Setting::quotesEnabled() ? ['callback', 'quote'] : ['callback'];

        return view('enquiries.create', [
            'product' => $product,
            'type' => in_array($type, $special, true) ? $type : 'general',
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'name' => Input::tidy($request->input('name')),
            'company' => Input::tidy($request->input('company')),
            'phone' => Input::cleanPhone($request->input('phone')),
            'email' => trim((string) $request->input('email')) ?: null,
        ]);

        $data = $request->validate([
            'type' => ['required', Setting::quotesEnabled() ? 'in:general,callback,quote' : 'in:general,callback'],
            'name' => Input::nameRules(),
            'company' => ['nullable', 'string', 'max:150', 'regex:'.Input::ADDRESS_PATTERN],
            'phone' => ['required', 'string', 'regex:'.Input::INTERNATIONAL_PHONE_PATTERN],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'website' => ['nullable', 'max:0'],   // honeypot: real people leave this empty
        ], [
            'phone.regex' => __('Please enter a valid phone number.'),
            'name.regex' => __('Please enter a valid name.'),
            'company.regex' => __('Please enter a valid company name.'),
        ]);

        // A general enquiry or a quote needs something written; a callback only needs the number.
        if ($data['type'] !== 'callback' && blank($data['message'] ?? null)) {
            throw ValidationException::withMessages([
                'message' => $data['type'] === 'quote' ? __('Please tell us what you need.') : __('Please write your message.'),
            ]);
        }

        // A quote is for a business: we need to know which one.
        if ($data['type'] === 'quote' && blank($data['company'] ?? null)) {
            return back()->withInput()->withErrors(['company' => __('Please enter your company name.')]);
        }

        if ($data['type'] !== 'quote') {
            $data['company'] = null;
        }

        unset($data['website']);
        $enquiry = Enquiry::create($data + ['locale' => app()->getLocale()]);

        if ($staff = Setting::staffEmail()) {
            Mail::to($staff)->queue(new NewEnquiryStaffMail($enquiry));
        }

        // The form in the support menu posts in the background and shows this message itself.
        if ($request->expectsJson()) {
            return response()->json(['message' => __('Thank you! We will get back to you soon.')]);
        }

        return redirect()->route('enquiries.create', $enquiry->type === 'general' ? [] : ['type' => $enquiry->type])
            ->with('success', __('Thank you! We will get back to you soon.'));
    }
}
