<x-admin-layout title="Settings">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="adm-card p-5 md:p-6 max-w-xl space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="adm-label" for="staff_order_email">New-order notification email</label>
            <input id="staff_order_email" name="staff_order_email" type="email" value="{{ old('staff_order_email', $staffEmail) }}" class="mt-1 w-full adm-input">
            <p class="adm-help">New orders are emailed here. Leave empty to use the Owner's login email ({{ $fallbackEmail ?? 'none yet' }}).</p>
        </div>
        <div>
            <label class="adm-label" for="max_product_images">Maximum images per product</label>
            <input id="max_product_images" name="max_product_images" type="number" min="1" max="30" value="{{ old('max_product_images', $maxImages) }}" class="mt-1 w-24 adm-input">
        </div>
        <h2 class="font-semibold pt-2">Free delivery</h2>
        <div><label class="adm-label" for="free_delivery_from">Free delivery from (KWD)</label>
            <input id="free_delivery_from" name="free_delivery_from" type="text" inputmode="decimal" value="{{ old('free_delivery_from', $freeDeliveryFrom ? \App\Support\Money::toInput($freeDeliveryFrom) : '') }}" class="mt-1 w-40 adm-input" aria-describedby="free_delivery_from_help">
            <p id="free_delivery_from_help" class="adm-help">When the products total reaches this amount, delivery is free in every area. Below it, the area fee applies. Leave empty to turn free delivery off.</p></div>
        <h2 class="font-semibold pt-2">Quote requests</h2>
        <div>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="hidden" name="quotes_enabled" value="0">
                <input type="checkbox" name="quotes_enabled" value="1" @checked(old('quotes_enabled', $quotesEnabled)) class="adm-check">
                Offer quotes for gyms and businesses
            </label>
            <p class="adm-help">Off hides "Get a quote", the Commercial links and the home and commercial gym panels on the homepage. The contact form and callbacks stay.</p>
        </div>
        <h2 class="font-semibold pt-2">Shop details (on invoices, in the footer and on the contact page)</h2>
        <div><label class="adm-label" for="shop_name">Legal / shop name</label>
            <input id="shop_name" name="shop_name" value="{{ old('shop_name', $shop['name']) }}" class="mt-1 w-full adm-input"></div>
        <div><label class="adm-label" for="shop_address">Address</label>
            <textarea id="shop_address" name="shop_address" rows="2" class="mt-1 w-full adm-input">{{ old('shop_address', $shop['address']) }}</textarea></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="adm-label" for="shop_phone">Phone</label>
                <input id="shop_phone" name="shop_phone" value="{{ old('shop_phone', $shop['phone']) }}" class="mt-1 w-full adm-input"></div>
            <div><label class="adm-label" for="shop_email">Email</label>
                <input id="shop_email" name="shop_email" type="email" value="{{ old('shop_email', $shop['email']) }}" class="mt-1 w-full adm-input"></div>
        </div>
        <h2 class="font-semibold pt-2">WhatsApp (on the contact page)</h2>
        <div><label class="adm-label" for="shop_whatsapp">WhatsApp number</label>
            <input id="shop_whatsapp" name="shop_whatsapp" type="tel" value="{{ old('shop_whatsapp', $whatsapp) }}" class="mt-1 w-full adm-input" aria-describedby="shop_whatsapp_help">
            <p id="shop_whatsapp_help" class="adm-help">Opens a WhatsApp chat with this number. Leave empty to hide WhatsApp.</p></div>
        <h2 class="font-semibold pt-2">Opening hours (on the contact page)</h2>
        <div><label class="adm-label" for="shop_hours">Opening hours in English</label>
            <textarea id="shop_hours" name="shop_hours" rows="2" maxlength="300" class="mt-1 w-full adm-input" aria-describedby="shop_hours_help">{{ old('shop_hours', $hours) }}</textarea>
            <p id="shop_hours_help" class="adm-help">For example "Saturday to Thursday: 9:00 to 21:00". Leave empty to hide the hours.</p></div>
        <div><label class="adm-label" for="shop_hours_ar">Opening hours in Arabic</label>
            <textarea id="shop_hours_ar" name="shop_hours_ar" rows="2" maxlength="300" dir="rtl" class="mt-1 w-full adm-input" aria-describedby="shop_hours_ar_help">{{ old('shop_hours_ar', $hoursAr) }}</textarea>
            <p id="shop_hours_ar_help" class="adm-help">Leave empty to show the English text on the Arabic page.</p></div>
        <button type="submit" class="adm-btn adm-btn-primary">Save</button>
    </form>
</x-admin-layout>
