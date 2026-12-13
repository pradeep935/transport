<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_renders_the_vue_page(): void
    {
        $this->withoutVite()->get('/')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Home'));
    }
}
