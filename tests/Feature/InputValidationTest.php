<?php

namespace Tests\Feature;

use App\Support\Input;
use PHPUnit\Framework\TestCase;

class InputValidationTest extends TestCase
{
    public function test_kuwait_phone_pattern(): void
    {
        foreach (['55512345', '+96555512345', '96560001111', '22345678', '99887766'] as $ok) {
            $this->assertSame(1, preg_match(Input::KUWAIT_PHONE_PATTERN, $ok), $ok);
        }
        foreach (['12345678', '5551234', '555123456', '+9655551234', 'abcdefgh', '4555 1234', ''] as $bad) {
            $this->assertSame(0, preg_match(Input::KUWAIT_PHONE_PATTERN, $bad), $bad);
        }
    }

    public function test_clean_phone_and_local_number(): void
    {
        $this->assertSame('+96555512345', Input::cleanPhone('+965 (555) 12-345'));
        $this->assertSame('55512345', Input::kuwaitLocal('+965 5551 2345'));
    }

    public function test_name_pattern_allows_real_names_and_blocks_markup_and_numbers(): void
    {
        foreach (['Fatima Ali', 'ليلى الحسن', "Sinéad O'Connor", 'Jean-Luc', 'A B', 'Dr. Smith'] as $ok) {
            $this->assertSame(1, preg_match(Input::NAME_PATTERN, $ok), $ok);
        }
        foreach (['<b>x</b>', '12345', 'Bob; DROP TABLE', '-Bob', ''] as $bad) {
            $this->assertSame(0, preg_match(Input::NAME_PATTERN, $bad), $bad);
        }
    }

    public function test_address_pattern(): void
    {
        foreach (['Block 5, Street 12', 'شارع الخليج العربي', "House 7/B (2nd floor)", '5A'] as $ok) {
            $this->assertSame(1, preg_match(Input::ADDRESS_PATTERN, $ok), $ok);
        }
        foreach (['<script>', 'a{b}', 'x=1;y'] as $bad) {
            $this->assertSame(0, preg_match(Input::ADDRESS_PATTERN, $bad), $bad);
        }
    }

    public function test_tidy_collapses_spaces(): void
    {
        $this->assertSame('A B C', Input::tidy("  A   B\t C  "));
        $this->assertSame('', Input::tidy(null));
    }
}
