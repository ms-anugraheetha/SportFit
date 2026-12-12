<?php

namespace Tests\Unit;

use App\Support\Money;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_fils_as_kwd_with_three_decimals(): void
    {
        $this->assertSame('KWD 12.500', Money::format(12500));
        $this->assertSame('KWD 0.750', Money::format(750));
        $this->assertSame('KWD 1,250.000', Money::format(1250000));
        $this->assertSame('12.500', Money::format(12500, withCurrency: false));
    }

    public function test_arabic_puts_the_currency_after_the_amount(): void
    {
        app()->setLocale('ar');

        $this->assertSame('12.500 د.ك', Money::format(12500));
    }

    public function test_converts_admin_input_to_fils(): void
    {
        $this->assertSame(12500, Money::toMinor('12.5'));
        $this->assertSame(750, Money::toMinor(0.75));
        $this->assertSame(1, Money::toMinor('0.001'));
        $this->assertSame(19990, Money::toMinor(19.99));
    }

    public function test_to_input_gives_a_plain_three_decimal_number(): void
    {
        config(['sportfit.currency.minor_units' => 1000, 'sportfit.currency.decimals' => 3]);

        $this->assertSame('12.500', \App\Support\Money::toInput(12500));
        $this->assertSame('1234.567', \App\Support\Money::toInput(1234567));
        $this->assertSame('0.000', \App\Support\Money::toInput(null));
    }
}
