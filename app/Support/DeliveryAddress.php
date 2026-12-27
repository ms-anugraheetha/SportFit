<?php

namespace App\Support;

use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The delivery address fields shared by checkout and the saved addresses, so both check them the same way. */
class DeliveryAddress
{
    /** Tidy what the customer typed before validating (phone numbers come with spaces or dashes). */
    public static function tidy(Request $request): void
    {
        $request->merge([
            'phone' => Input::cleanPhone($request->input('phone')),
            'full_name' => Input::tidy($request->input('full_name')),
            'block' => Input::tidy($request->input('block')),
            'street' => Input::tidy($request->input('street')),
            'building' => Input::tidy($request->input('building')),
            'landmark' => Input::tidy($request->input('landmark')) ?: null,
        ]);
    }

    public static function rules(): array
    {
        return [
            'full_name' => Input::nameRules(),
            'phone' => ['required', 'string', 'regex:'.Input::KUWAIT_PHONE_PATTERN],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where('is_active', true)],
            'block' => Input::addressRules(50),
            'street' => Input::addressRules(),
            'building' => Input::addressRules(),
            'landmark' => Input::addressRules(255, false),
        ];
    }

    public static function messages(): array
    {
        return [
            'area_id.exists' => __('Please choose a delivery area.'),
            'phone.regex' => __('Please enter a valid Kuwait phone number (8 digits).'),
            'full_name.regex' => __('Please enter a valid name.'),
            'block.regex' => __('Please use letters and numbers only.'),
            'street.regex' => __('Please use letters and numbers only.'),
            'building.regex' => __('Please use letters and numbers only.'),
            'landmark.regex' => __('Please use letters and numbers only.'),
        ];
    }

    /** Settings for the `checkout` Alpine component (area search box and inline messages). `$freeDelivery`: the order qualifies, so every area is free. */
    public static function formConfig(int|string|null $areaId, array $errors, bool $freeDelivery = false): array
    {
        $arabic = app()->getLocale() === 'ar';

        return [
            'areas' => Area::active()->orderBy('governorate')->orderBy('sort_order')->orderBy('name')->get()->map(fn (Area $a) => [
                'id' => $a->id,
                'name' => $a->localized('name'),
                'alt' => $arabic ? $a->name : ($a->name_ar ?: $a->name),
                'gov' => $a->localized('governorate'),
                'fee' => $freeDelivery ? 0 : $a->fee_minor,
                'feeText' => $freeDelivery ? __('Free') : Money::format($a->fee_minor),
            ])->values(),
            'area' => $areaId,
            'errors' => (object) array_map(fn ($messages) => $messages[0], $errors),
            'messages' => [
                'required' => __('This field is required.'),
                'email' => __('Enter a valid email address.'),
                'phone' => __('Enter an 8-digit Kuwait number starting with 2, 5, 6 or 9.'),
                'format' => __('Please check this field.'),
                'short' => __('This is too short.'),
                'area' => __('Choose your area from the suggestions.'),
            ],
        ];
    }
}
