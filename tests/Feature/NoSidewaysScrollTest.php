<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Pages must never be wider than the phone screen.
 *
 * A CSS grid with columns only from a breakpoint up (`grid md:grid-cols-2`) gets an automatic column on
 * phones, and that column grows to fit its widest content (a sideways-scrolling tab row, a long word),
 * pushing the whole page off the right edge. `grid-cols-1` (one column that may shrink) prevents it.
 */
class NoSidewaysScrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_grids_have_a_phone_column(): void
    {
        $offenders = [];

        $files = Finder::create()->files()->in(resource_path('views'))->name('*.blade.php')
            ->notPath(['admin', 'emails', 'invoices']);

        foreach ($files as $file) {
            preg_match_all('/class="([^"]*)"/', $file->getContents(), $matches);
            foreach ($matches[1] as $class) {
                $tokens = preg_split('/\s+/', trim($class));
                $responsive = (bool) preg_grep('/^(sm|md|lg|xl):grid-cols-/', $tokens);
                $base = (bool) preg_grep('/^grid-cols-/', $tokens);
                if (in_array('grid', $tokens, true) && $responsive && ! $base) {
                    $offenders[] = $file->getRelativePathname().': '.$class;
                }
                // A bare 1fr column cannot shrink below its content either; use minmax(0,1fr).
                if (preg_grep('/grid-cols-\[(?:[^\]]*_)?1fr/', $tokens)) {
                    $offenders[] = $file->getRelativePathname().': '.$class;
                }
            }
        }

        $this->assertSame([], $offenders, "Add grid-cols-1 to these grids so they cannot push the page wider than a phone:\n".implode("\n", $offenders));
    }

    public function test_long_words_wrap_instead_of_widening_the_page(): void
    {
        $this->get('/en')->assertOk()->assertSee('flex flex-col break-words', false);
    }
}
