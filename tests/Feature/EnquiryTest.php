<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\NewEnquiryStaffMail;
use App\Models\Enquiry;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\AdminTestCase;

class EnquiryTest extends AdminTestCase
{
    private function payload(array $extra = []): array
    {
        return $extra + ['type' => 'general', 'name' => 'Omar', 'phone' => '+965 5551 2345', 'message' => 'Do you install gym equipment?'];
    }

    public function test_contact_page_renders_in_both_languages(): void
    {
        $this->get('/en/contact')->assertOk();
        $this->get('/ar/contact')->assertOk();
    }

    public function test_general_enquiry_is_saved_and_staff_are_emailed(): void
    {
        Mail::fake();
        Setting::put('staff_order_email', 'orders@shop.test');

        $this->post('/en/contact', $this->payload())->assertSessionHas('success');

        $this->assertSame('new', Enquiry::firstOrFail()->status);
        Mail::assertQueued(NewEnquiryStaffMail::class, fn ($m) => $m->hasTo('orders@shop.test'));
    }

    public function test_general_needs_a_message_but_a_callback_does_not(): void
    {
        Mail::fake();

        $this->post('/en/contact', $this->payload(['message' => '']))->assertSessionHasErrors('message');
        $this->post('/en/contact', $this->payload(['type' => 'callback', 'message' => '']))->assertSessionHas('success');

        $this->assertSame(1, Enquiry::count());
        $this->assertSame('callback', Enquiry::first()->type);
    }

    public function test_callback_from_a_product_records_the_product(): void
    {
        Mail::fake();
        $product = $this->product('Callback Rack');

        $this->get('/en/contact?type=callback&product='.$product->slug)->assertOk()->assertSee('Callback Rack');
        $this->post('/en/contact', $this->payload(['type' => 'callback', 'product_id' => $product->id]));

        $this->assertSame($product->id, Enquiry::firstOrFail()->product_id);
    }

    public function test_bad_phone_and_honeypot_are_rejected(): void
    {
        Mail::fake();

        $this->post('/en/contact', $this->payload(['phone' => 'abc']))->assertSessionHasErrors('phone');
        $this->post('/en/contact', $this->payload(['website' => 'http://spam.example']))->assertSessionHasErrors('website');
        $this->assertSame(0, Enquiry::count());
    }

    public function test_order_staff_work_the_inbox_and_product_managers_cannot(): void
    {
        Mail::fake();
        $this->post('/en/contact', $this->payload());
        $enquiry = Enquiry::firstOrFail();

        $this->actingAs($this->staff(Role::ProductManager))->get('/admin/enquiries')->assertForbidden();

        $staff = $this->staff(Role::OrderStaff);
        $this->actingAs($staff)->get('/admin/enquiries')->assertOk()->assertSee('Omar');
        $this->actingAs($staff)->get('/admin/enquiries/'.$enquiry->id)->assertOk()->assertSee('Do you install');
        $this->actingAs($staff)->put('/admin/enquiries/'.$enquiry->id, ['status' => 'contacted', 'notes' => 'Called back'])->assertSessionHas('success');

        $enquiry->refresh();
        $this->assertSame('contacted', $enquiry->status);
        $this->assertSame($staff->id, $enquiry->handled_by);
        $this->actingAs($staff)->put('/admin/enquiries/'.$enquiry->id, ['status' => 'bogus'])->assertSessionHasErrors('status');
    }
}
