<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\NewEnquiryStaffMail;
use App\Models\Enquiry;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\AdminTestCase;

class QuoteRequestTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Setting::put('quotes_enabled', '1');
    }

    public function test_quotes_are_off_until_the_owner_switches_them_on(): void
    {
        Setting::where('setting_key', 'quotes_enabled')->delete();
        \App\Support\StorefrontCache::flush();
        $this->variant($this->product('Treadmill'));

        foreach (['/en', '/en/products/treadmill', '/en/contact', '/en/login'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('type=quote')->assertDontSee('Get a quote')->assertDontSee('ommercial facility')->assertDontSee('Commercial gym solutions');
        }
        $this->get('/en/products/treadmill')->assertSee('Request a callback');
        $this->get('/en/contact?type=quote')->assertOk()->assertDontSee('name="company"', false);
        $this->post('/en/contact', $this->payload())->assertSessionHasErrors('type');
        $this->assertSame(0, Enquiry::count());

        $this->actingAs($this->staff(Role::Owner))->put('/admin/settings', ['max_product_images' => 8, 'quotes_enabled' => 1])->assertSessionHasNoErrors();
        $this->get('/en')->assertSee('Get a quote')->assertSee('Commercial gym solutions');
    }

    public function test_shop_never_mentions_gym_setup_or_commercial_work_while_quotes_are_off(): void
    {
        Setting::put('quotes_enabled', '0');
        $this->variant($this->product('Treadmill'));

        foreach (['en', 'ar'] as $locale) {
            foreach (['', '/products', '/products/treadmill', '/cart', '/track-order', '/contact', '/contact?type=callback', '/login', '/register'] as $path) {
                // Words the customer reads only: file names such as commercial-gym.webp do not count.
                $html = preg_replace('#<(script|style)\b.*?</\1>#si', ' ', $this->get("/{$locale}{$path}")->assertOk()->getContent());
                $text = html_entity_decode(strip_tags($html));
                $this->assertDoesNotMatchRegularExpression('/commercial|\bquotes?\b|setting up|your business|facilit|منشأ|تجاري(?!ة:)|عرض سعر|تجهيز صالة|صالات/iu', $text, "/{$locale}{$path}");
            }
        }
        $this->get('/en/contact')->assertSee('Questions about equipment or delivery? Write to us.');
        $this->get('/ar/contact')->assertSee('أسئلة عن المعدات أو التوصيل؟ راسلنا.');
    }

    public function test_old_quote_requests_stay_in_the_inbox_when_quotes_are_off(): void
    {
        Mail::fake();
        $this->post('/en/contact', $this->payload());
        Setting::put('quotes_enabled', '0');

        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin/enquiries')->assertSee('Layla Hassan');
        $this->get('/admin')->assertOk()->assertSee('Open quote requests');
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'type' => 'quote', 'name' => 'Layla Hassan', 'company' => 'Peak Fitness W.L.L.',
            'phone' => '9988 7766', 'email' => 'layla@peak.test', 'message' => 'Twenty treadmills and ten racks for a new gym.',
        ];
    }

    public function test_quote_page_renders_with_company_field_in_both_languages(): void
    {
        $this->get('/en/contact?type=quote')->assertOk()->assertSee('name="company"', false)->assertSee('Get a quote');
        $this->get('/ar/contact?type=quote')->assertOk()->assertSee('name="company"', false);
        $this->get('/en/contact')->assertDontSee('name="company"', false);
    }

    public function test_quote_is_saved_and_staff_are_emailed(): void
    {
        Mail::fake();
        Setting::put('staff_order_email', 'orders@shop.test');

        $this->post('/en/contact', $this->payload())->assertSessionHas('success')->assertRedirect('/en/contact?type=quote');

        $enquiry = Enquiry::firstOrFail();
        $this->assertSame('quote', $enquiry->type);
        $this->assertSame('Peak Fitness W.L.L.', $enquiry->company);
        $this->assertSame('Quote request', $enquiry->type_label);
        Mail::assertQueued(NewEnquiryStaffMail::class, fn ($m) => $m->hasTo('orders@shop.test'));
    }

    public function test_quote_needs_company_and_a_description(): void
    {
        Mail::fake();

        $this->post('/en/contact', $this->payload(['company' => '']))->assertSessionHasErrors('company');
        $this->post('/en/contact', $this->payload(['message' => '']))->assertSessionHasErrors('message');
        $this->assertSame(0, Enquiry::count());
    }

    public function test_company_is_ignored_for_general_enquiries(): void
    {
        Mail::fake();

        $this->post('/en/contact', $this->payload(['type' => 'general']));

        $this->assertNull(Enquiry::firstOrFail()->company);
    }

    public function test_contact_form_validates_names_and_phones(): void
    {
        Mail::fake();

        $this->post('/en/contact', $this->payload(['name' => '<b>Bob</b>']))->assertSessionHasErrors('name');
        $this->post('/en/contact', $this->payload(['phone' => '12']))->assertSessionHasErrors('phone');
        $this->post('/en/contact', $this->payload(['email' => 'not-an-email']))->assertSessionHasErrors('email');
        $this->post('/en/contact', $this->payload(['name' => 'ليلى الحسن']))->assertSessionHasNoErrors();
        $this->post('/en/contact', $this->payload(['name' => "Sinéad O'Connor-Smith", 'phone' => '+44 20 7946 0958']))->assertSessionHasNoErrors();
        $this->assertSame(2, Enquiry::count());   // the contact form allows 5 posts a minute, so keep this test to 5
    }

    public function test_staff_see_quote_company_in_the_inbox(): void
    {
        Mail::fake();
        $this->post('/en/contact', $this->payload());
        $enquiry = Enquiry::firstOrFail();
        $staff = $this->staff(Role::OrderStaff);

        $this->actingAs($staff)->get('/admin/enquiries?type=quote')->assertOk()->assertSee('Quote request')->assertSee('Layla Hassan');
        $this->actingAs($staff)->get('/admin/enquiries/'.$enquiry->id)->assertOk()->assertSee('Peak Fitness');
    }
}
