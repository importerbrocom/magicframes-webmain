<?php

namespace Tests\Feature;

use App\Filament\Resources\Collaborators\Pages\ManageCollaborators;
use App\Models\Collaborator;
use App\Models\HomeSection;
use App\Models\User;
use Database\Seeders\RolesAndAdminSeeder;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CollaboratorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([RolesAndAdminSeeder::class, SiteContentSeeder::class]);
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_uploads_many_logos_edits_deletes_and_home_shows_them_before_get_in_touch(): void
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('editor');
        $this->actingAs($u);

        $keys = HomeSection::orderBy('sort_order')->pluck('key')->all();
        $this->assertSame(array_search('cta', $keys) - 1, array_search('partners', $keys), 'right before Get in Touch');
        $this->assertLessThan(array_search('partners', $keys), array_search('social', $keys), 'after Instagram');
        $this->assertStringNotContainsString('class="section partners"', $this->get('/')->getContent(), 'no logos yet: no block');

        Livewire::test(ManageCollaborators::class)
            ->callAction('upload', data: ['logos' => [UploadedFile::fake()->image('vogue.png', 400, 200), UploadedFile::fake()->image('times-of-india.png', 400, 200)]])
            ->assertHasNoActionErrors();
        $this->assertSame(['Vogue', 'Times Of India'], Collaborator::orderBy('sort_order')->pluck('name')->all());
        $vogue = Collaborator::where('name', 'Vogue')->first();
        Storage::disk('public')->assertExists($vogue->logo_path);

        Livewire::test(ManageCollaborators::class)
            ->callAction(TestAction::make('edit')->table($vogue), data: ['name' => 'VOGUE India', 'url' => 'https://www.vogue.in'])->assertHasNoActionErrors();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('class="section partners"', $html);
        $this->assertStringContainsString('alt="VOGUE India"', $html);
        $this->assertStringContainsString('href="https://www.vogue.in" target="_blank" rel="noopener nofollow"', $html);
        $this->assertLessThan(strpos($html, 'Times Of India'), strpos($html, 'VOGUE India'), 'in the admin order');

        $path = $vogue->logo_path;
        Livewire::test(ManageCollaborators::class)->callAction(TestAction::make('delete')->table($vogue->fresh()));
        Storage::disk('public')->assertMissing($path);
        $this->assertStringNotContainsString('VOGUE India', $this->get('/')->getContent());
    }
}
