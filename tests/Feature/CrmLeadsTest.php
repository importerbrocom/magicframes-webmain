<?php

namespace Tests\Feature;

use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Models\Enquiry;
use App\Models\User;
use Database\Seeders\RolesAndAdminSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class CrmLeadsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://crm.example.test/integrations/website/leads';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['services.crm.leads_url' => self::URL, 'services.crm.token' => 'site-secret']);
    }

    private function submit(): void
    {
        $this->postJson('/api/v1/enquiries', [
            'name' => 'Akhila', 'phone' => '9778074303', 'message' => 'Wedding packages please',
            'source_page' => '/contact',
            'events' => [['type' => 'Wedding', 'custom' => false, 'date' => now()->addMonth()->format('Y-m-d'), 'place' => 'Kochi']],
        ])->assertCreated();
    }

    public function test_each_enquiry_is_sent_to_the_crm_as_a_lead(): void
    {
        Http::fake([self::URL => Http::response(['lead_id' => 901, 'created' => true], 201)]);
        $this->submit();

        Http::assertSent(function (Request $r) {
            $d = $r->data();

            return $r->url() === self::URL && $r->hasHeader('X-Website-Token', 'site-secret') && str_starts_with($r->header('User-Agent')[0], 'MagicFramesWebsite/')
                && $d['name'] === 'Akhila' && $d['phone'] === '9778074303' && $d['enquiry_id'] === Enquiry::first()->id
                && $d['events'][0]['type'] === 'Wedding' && $d['events'][0]['place'] === 'Kochi' && $d['message'] === 'Wedding packages please';
        });
        $e = Enquiry::first();
        $this->assertSame(901, $e->crm_lead_id);
        $this->assertNotNull($e->crm_synced_at);
        $this->assertNull($e->crm_error);
    }

    public function test_crm_down_keeps_the_enquiry_and_crm_push_retries(): void
    {
        Http::fakeSequence(self::URL)->push(['message' => 'Server error'], 500)->push(['lead_id' => 902], 201);
        $this->submit();

        $e = Enquiry::first();
        $this->assertNull($e->crm_synced_at, 'the visitor still got a success and the enquiry is saved');
        $this->assertStringContainsString('Server error', $e->crm_error);

        $this->artisan('crm:push')->assertSuccessful();
        $this->assertSame(902, $e->fresh()->crm_lead_id);

        $this->artisan('crm:push')->assertSuccessful();
        Http::assertSentCount(2);   // already in the CRM: not sent again
    }

    public function test_nothing_is_sent_when_not_configured(): void
    {
        config(['services.crm.token' => null]);
        Http::fake();
        $this->submit();
        Http::assertNothingSent();
        $this->artisan('crm:push')->assertSuccessful();
    }

    public function test_old_enquiries_can_be_sent_from_the_admin(): void
    {
        Http::fake([self::URL => Http::response(['lead_id' => 903], 201)]);
        $this->seed(RolesAndAdminSeeder::class);
        Filament::setCurrentPanel('admin');
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);

        $old = Enquiry::create(['name' => 'Earlier', 'phone' => '9000000001', 'email' => 'e@example.test', 'message' => 'Before the CRM link', 'event_type' => 'Engagement']);
        Livewire::test(ListEnquiries::class)->assertSee('Waiting')
            ->selectTableRecords([$old->getKey()])
            ->callAction(TestAction::make('send_to_crm')->table()->bulk());

        $this->assertSame(903, $old->fresh()->crm_lead_id);
        Http::assertSent(fn (Request $r) => $r->data()['events'][0]['type'] === 'Engagement' && $r->data()['email'] === 'e@example.test');
    }
}
