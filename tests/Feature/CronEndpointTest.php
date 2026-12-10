<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CronEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_needs_the_key_and_runs_each_job_only_when_due(): void
    {
        Http::fake();
        config(['backup.enabled' => false, 'app.cron_key' => 'k3y']);

        $this->get('/cron/run')->assertNotFound();
        $this->get('/cron/run?key=wrong')->assertNotFound();

        $this->get('/cron/run?key=k3y')->assertOk()
            ->assertSee('crm:push')->assertSee('instagram:sync')->assertSee('reviews:sync')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/cron/run?key=k3y')->assertOk()->assertSee('nothing due');

        config(['app.cron_key' => null]);
        $this->get('/cron/run?key=')->assertNotFound();
    }
}
