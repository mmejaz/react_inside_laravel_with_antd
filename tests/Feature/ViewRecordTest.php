<?php

namespace Tests\Feature;

use App\Models\Permission;
use Tests\ModuleTestCase;

class ViewRecordTest extends ModuleTestCase
{
    public function test_every_record_has_a_view(): void
    {
        $user = $this->superAdmin();
        $urls = [
            "/api/users/{$user->id}",
            "/api/roles/{$this->administrator()->id}",
            '/api/permissions/'.Permission::first()->id,
            "/api/portals/{$this->home->id}",
        ];

        foreach ($urls as $url) {
            $this->getJson($url)->assertUnauthorized();
        }

        $this->actingAs($user);
        foreach ($urls as $url) {
            $this->getJson($url)->assertOk()->assertJsonStructure([
                'data' => ['id', 'name', 'created_at', 'updated_at', 'can' => ['update', 'delete']],
            ]);
        }
        $this->getJson('/api/users/9999')->assertNotFound();

        $this->actingAs($this->member());
        foreach ($urls as $url) {
            $this->getJson($url)->assertForbidden();
        }
    }
}
