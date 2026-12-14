<?php

namespace Tests\Feature\Binnacle;

use App\Livewire\Admin\Binnacle\UrlLogComponent;
use App\Models\BinnacleEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Log de URLs visitadas (binnacle_entries, event_type = access).
 */
class BinnacleUrlLogTest extends TestCase
{
    use DatabaseTransactions;

    private function accessEntry(User $user, string $url, ?string $method = 'GET'): BinnacleEntry
    {
        return BinnacleEntry::forceCreate([
            'uuid' => fake()->uuid(),
            'event_type' => 'access',
            'event_category' => 'user_action',
            'event_severity' => 'info',
            'title' => 'Acceso a ruta protegida',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'subject_identifier' => $user->username,
            'request_url' => $url,
            'request_method' => $method,
            'created_at' => now(),
        ]);
    }

    public function test_url_log_page_loads(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get('/admin/binnacle/log/url')->assertOk();
    }

    public function test_url_log_aggregates_visits_by_path(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $token = 'probeagg'.uniqid();

        $this->accessEntry($userA, "https://probe.test/{$token}/timetable");
        $this->accessEntry($userA, "https://probe.test/{$token}/timetable?x=1");
        $this->accessEntry($userB, "https://probe.test/{$token}/binnacle");

        $component = Livewire::actingAs($admin)
            ->test(UrlLogComponent::class)
            ->set('search', $token);

        $urls = $component->viewData('urls')->getCollection();

        $timetable = $urls->firstWhere('path', "/{$token}/timetable");
        $this->assertNotNull($timetable);
        $this->assertSame(2, $timetable->visits);
        $this->assertSame(1, $timetable->users);

        $this->assertSame(3, $component->viewData('summary')['visits']);
        $this->assertSame(2, $component->viewData('summary')['urls']);

        // El chart usa las rutas agregadas.
        $chart = collect($component->get('chartData'))->pluck('x')->all();
        $this->assertContains("/{$token}/timetable", $chart);
    }

    public function test_url_log_search_filters_paths(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $token = 'probesearch'.uniqid();

        $this->accessEntry($user, "https://probe.test/{$token}/timetable");
        $this->accessEntry($user, "https://probe.test/{$token}/binnacle");

        $component = Livewire::actingAs($admin)
            ->test(UrlLogComponent::class)
            ->set('search', $token.'/timetable');

        $urls = $component->viewData('urls')->getCollection();
        $this->assertCount(1, $urls);
        $this->assertSame("/{$token}/timetable", $urls->first()->path);
    }

    public function test_url_log_paginates_listing(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $token = 'probepage'.uniqid();

        foreach (['a', 'b', 'c'] as $suffix) {
            $this->accessEntry($user, "https://probe.test/{$token}/{$suffix}");
        }

        $component = Livewire::actingAs($admin)
            ->test(UrlLogComponent::class)
            ->set('search', $token)
            ->set('paginate', 2);

        $this->assertSame(3, $component->viewData('urls')->total());
        $this->assertCount(2, $component->viewData('urls')->getCollection());

        $component->call('gotoPage', 2);
        $this->assertCount(1, $component->viewData('urls')->getCollection());
    }

    public function test_live_toggle_controls_polling(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $component = Livewire::actingAs($admin)->test(UrlLogComponent::class);

        $component->assertSet('live', true);
        $this->assertStringContainsString('wire:poll', $component->html());

        $component->set('live', false);
        $this->assertStringNotContainsString('wire:poll', $component->html());
    }

    public function test_users_modal_displays_and_filters_associated_users(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $userA = User::factory()->create(['username' => 'alice_probe_'.uniqid(), 'email' => 'alice_'.uniqid().'@example.test']);
        $userB = User::factory()->create(['username' => 'bob_probe_'.uniqid(), 'email' => 'bob_'.uniqid().'@example.test']);
        $token = 'probeusers'.uniqid();

        $this->accessEntry($userA, "https://probe.test/{$token}/one");
        $this->accessEntry($userA, "https://probe.test/{$token}/one?q=1");
        $this->accessEntry($userA, "https://probe.test/{$token}/two");
        $this->accessEntry($userB, "https://probe.test/{$token}/one");

        $component = Livewire::actingAs($admin)
            ->test(UrlLogComponent::class)
            ->set('search', $token);

        $component->assertSet('showUsersModal', false);
        $this->assertCount(0, $component->viewData('associatedUsers'));

        $component->call('openUsersModal')
            ->assertSet('showUsersModal', true)
            ->assertSee('Usuarios asociados')
            ->assertSee($userA->username)
            ->assertSee($userB->username);

        $associatedUsers = $component->viewData('associatedUsers');
        $this->assertCount(2, $associatedUsers);
        $this->assertSame($userA->id, $associatedUsers[0]->id);
        $this->assertSame(3, $associatedUsers[0]->visits);
        $this->assertSame(2, $associatedUsers[0]->urls);
        $this->assertSame($userB->id, $associatedUsers[1]->id);
        $this->assertSame(1, $associatedUsers[1]->visits);
        $this->assertSame(1, $associatedUsers[1]->urls);

        $component->set('userModalSearch', $userB->username);
        $filtered = $component->viewData('associatedUsers');
        $this->assertCount(1, $filtered);
        $this->assertSame($userB->id, $filtered->first()->id);

        $component->call('closeUsersModal')
            ->assertSet('showUsersModal', false)
            ->assertSet('userModalSearch', '');
    }

    public function test_visits_modal_displays_and_filters_associated_visits(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $userA = User::factory()->create(['username' => 'visit_a_'.uniqid()]);
        $userB = User::factory()->create(['username' => 'visit_b_'.uniqid()]);
        $token = 'probevisits'.uniqid();

        $this->accessEntry($userA, "https://probe.test/{$token}/alpha", 'GET');
        $this->accessEntry($userB, "https://probe.test/{$token}/beta", 'POST');

        $component = Livewire::actingAs($admin)
            ->test(UrlLogComponent::class)
            ->set('search', $token);

        $component->assertSet('showVisitsModal', false);
        $this->assertCount(0, $component->viewData('associatedVisits'));

        $component->call('openVisitsModal')
            ->assertSet('showVisitsModal', true)
            ->assertSee('Visitas registradas')
            ->assertSee("/{$token}/alpha")
            ->assertSee("/{$token}/beta");

        $this->assertCount(2, $component->viewData('associatedVisits'));
        $this->assertSame(2, $component->viewData('associatedVisitsTotal'));

        $component->set('visitsModalSearch', 'POST');
        $filtered = $component->viewData('associatedVisits');
        $this->assertCount(1, $filtered);
        $this->assertSame("/{$token}/beta", $filtered->first()->path);

        $component->call('closeVisitsModal')
            ->assertSet('showVisitsModal', false)
            ->assertSet('visitsModalSearch', '');
    }

    public function test_urls_modal_displays_and_filters_distinct_urls(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $token = 'probeurls'.uniqid();

        $this->accessEntry($user, "https://probe.test/{$token}/first", 'GET');
        $this->accessEntry($user, "https://probe.test/{$token}/first?page=2", 'GET');
        $this->accessEntry($user, "https://probe.test/{$token}/second", 'POST');

        $component = Livewire::actingAs($admin)
            ->test(UrlLogComponent::class)
            ->set('search', $token);

        $component->assertSet('showUrlsModal', false);
        $this->assertCount(0, $component->viewData('associatedUrls'));

        $component->call('openUrlsModal')
            ->assertSet('showUrlsModal', true)
            ->assertSee("/{$token}/first")
            ->assertSee("/{$token}/second");

        $associatedUrls = $component->viewData('associatedUrls');
        $this->assertCount(2, $associatedUrls);
        $this->assertSame("/{$token}/first", $associatedUrls[0]->path);
        $this->assertSame(2, $associatedUrls[0]->visits);

        $component->set('urlsModalSearch', 'second');
        $filtered = $component->viewData('associatedUrls');
        $this->assertCount(1, $filtered);
        $this->assertSame("/{$token}/second", $filtered->first()->path);

        $component->call('closeUrlsModal')
            ->assertSet('showUrlsModal', false)
            ->assertSet('urlsModalSearch', '');
    }
}
