<?php

namespace Tests\Feature;

use Tests\ModuleTestCase;

class PagesTest extends ModuleTestCase
{
    public function test_react_shows_every_page(): void
    {
        foreach (['/', '/login', '/users', '/apiary', '/a/b/api/c'] as $url) {
            $this->get($url)->assertOk()->assertSee('id="app"', false);
        }
    }

    public function test_an_unknown_api_address_is_not_a_page(): void
    {
        $this->get('/api')->assertNotFound();
        $this->getJson('/api/nope')->assertNotFound();
    }
}
