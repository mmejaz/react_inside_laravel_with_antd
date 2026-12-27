<?php

namespace Tests\Feature;

use App\Models\Portal;
use Database\Seeders\PortalSeeder;
use Tests\ModuleTestCase;

class PortalsTest extends ModuleTestCase
{
    private const FORM = [
        'name' => 'Human Resources',
        'slug' => 'hr',
        'portal_link' => 'https://hr.example.com',
        'maintenance_message' => 'Back soon',
    ];

    public function test_adding_a_portal(): void
    {
        $this->actingAs($this->superAdmin());

        // A new portal starts online, with a key of its own.
        $portal = $this->postJson('/api/portals', self::FORM + ['is_down' => true, 'maintenance_secret_key' => 'mine'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'HR')
            ->assertJsonPath('data.status', Portal::ACTIVE)
            ->assertJsonPath('data.is_down', false)
            ->json('data');

        $this->assertSame(32, strlen($portal['maintenance_secret_key']));
        $this->assertSame(
            "https://hr.example.com?maintenance_key={$portal['maintenance_secret_key']}",
            $portal['bypass_link'],
        );
    }

    public function test_wrong_values_are_refused(): void
    {
        $this->actingAs($this->superAdmin());
        $this->postJson('/api/portals', self::FORM)->assertCreated();

        $this->postJson('/api/portals', self::FORM)->assertJsonValidationErrors(['name', 'slug']);
        $this->postJson('/api/portals', ['name' => 'X', 'slug' => 'A B'])->assertJsonValidationErrorFor('slug');

        foreach (['javascript:alert(1)', 'hr.example.com', 'ftp://x.test'] as $link) {
            $this->postJson('/api/portals', ['name' => 'X', 'slug' => 'X1', 'portal_link' => $link])
                ->assertJsonValidationErrorFor('portal_link');
        }
    }

    public function test_the_time_of_maintenance_is_kept(): void
    {
        $id = Portal::create(self::FORM)->id;
        $this->actingAs($this->superAdmin());

        $down = $this->putJson("/api/portals/{$id}", self::FORM + ['is_down' => true, 'status' => Portal::INACTIVE])
            ->assertOk()
            ->json('data');
        $this->assertNotNull($down['down_at']);
        $this->assertNull($down['up_at']);

        // Saving something else later does not start it again.
        $this->travel(5)->minutes();
        $this->putJson("/api/portals/{$id}", ['name' => 'HR 2', 'is_down' => true] + self::FORM)
            ->assertJsonPath('data.down_at', $down['down_at']);

        $up = $this->putJson("/api/portals/{$id}", self::FORM + ['is_down' => false])->json('data');
        $this->assertNotNull($up['up_at']);
    }

    public function test_a_new_bypass_key(): void
    {
        $portal = Portal::create(self::FORM);

        $key = $this->actingAs($this->superAdmin())
            ->postJson("/api/portals/{$portal->id}/regenerate-key")
            ->assertOk()
            ->json('data.maintenance_secret_key');

        $this->assertNotSame($portal->maintenance_secret_key, $key);
    }

    public function test_search_and_filters(): void
    {
        Portal::create(self::FORM + ['is_down' => true, 'status' => Portal::INACTIVE]);
        $this->actingAs($this->superAdmin());

        $expected = [
            'search=hr' => 1,
            'is_down=1' => 1,
            'is_down=0' => 1,
            'is_down=' => 2,
            'status=inactive' => 1,
            'status=inactive&is_down=0' => 0,
        ];
        foreach ($expected as $query => $count) {
            $this->getJson("/api/portals?{$query}")->assertOk()->assertJsonCount($count, 'data');
        }

        $this->getJson('/api/portals?status=x')->assertStatus(422);
    }

    public function test_deleting_a_portal_needs_its_roles_deleted_first(): void
    {
        $portal = Portal::create(self::FORM);
        $role = $this->role([], $portal);
        $this->actingAs($this->superAdmin());

        $this->deleteJson("/api/portals/{$portal->id}")->assertStatus(422);
        $role->delete();
        $this->deleteJson("/api/portals/{$portal->id}")->assertOk();
        $this->assertModelMissing($portal);
    }

    public function test_this_app_cannot_switch_itself_off(): void
    {
        $this->actingAs($this->superAdmin());
        $url = "/api/portals/{$this->home->id}";
        $form = ['name' => 'College', 'slug' => $this->home->slug];

        $this->putJson($url, ['slug' => 'OTHER'] + $form)->assertJsonValidationErrorFor('slug');
        $this->putJson($url, $form + ['is_down' => true, 'status' => Portal::INACTIVE])
            ->assertJsonValidationErrors(['is_down', 'status']);
        $this->deleteJson($url)->assertStatus(422);

        $this->putJson($url, $form + ['is_down' => false, 'status' => Portal::ACTIVE])
            ->assertOk()
            ->assertJsonPath('data.is_this_app', true)
            ->assertJsonPath('data.can.delete', false);
    }

    public function test_only_those_who_may_edit_see_the_key(): void
    {
        $url = "/api/portals/{$this->home->id}";
        $this->getJson('/api/portals')->assertUnauthorized();
        $this->actingAs($this->userWith([$this->administrator()]))->getJson('/api/portals')->assertForbidden();

        $this->actingAs($this->userWhoCan('portals.view'));
        $this->getJson('/api/portals')
            ->assertOk()
            ->assertJsonMissingPath('data.0.maintenance_secret_key')
            ->assertJsonMissingPath('data.0.bypass_link');
        $this->postJson('/api/portals', [])->assertForbidden();
        $this->putJson($url, [])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
        $this->postJson("{$url}/regenerate-key")->assertForbidden();
    }

    public function test_seeding_again_adds_nothing(): void
    {
        $this->seed(PortalSeeder::class);

        $this->assertSame(1, Portal::count());
    }
}
