<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityDemoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_it_adds_posts_under_existing_accounts_without_creating_logins_and_removes_only_those(): void
    {
        $this->seed(DemoSeeder::class);
        $users = DB::table('users')->count();
        $existing = DB::table('posts')->count();

        $this->artisan('community:demo add')->assertSuccessful();

        $this->assertSame($users, DB::table('users')->count());
        $this->assertSame($existing + 8, DB::table('posts')->count());

        $this->artisan('community:demo add')->assertFailed();
        $this->artisan('community:demo remove')->assertSuccessful();

        $this->assertSame($existing, DB::table('posts')->count());
    }

    public function test_it_refuses_when_there_are_no_approved_accounts(): void
    {
        $this->artisan('community:demo add')->assertFailed();

        $this->assertSame(0, DB::table('posts')->count());
    }
}
