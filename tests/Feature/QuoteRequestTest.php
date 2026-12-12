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
