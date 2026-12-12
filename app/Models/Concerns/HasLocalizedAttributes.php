<?php

namespace App\Models\Concerns;

/**
 * For models with an English column and an Arabic twin (name / name_ar).
 * Arabic pages show the Arabic text when it exists, otherwise the English text.
 */
trait HasLocalizedAttributes
{
    public function localized(string $field): ?string
    {
        if (in_array(app()->getLocale(), config('sportfit.rtl_locales'), true)) {
            $arabic = $this->getAttribute($field.'_ar');

            if (filled($arabic)) {
                return $arabic;
            }
        }

        return $this->getAttribute($field);
    }
}
