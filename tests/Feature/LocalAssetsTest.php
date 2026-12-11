<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_do_not_load_files_from_the_internet()
    {
        $user = User::factory()->create();

        foreach (['/dashboard', '/all-product', '/sale-new', '/receiving-new'] as $url) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

            preg_match_all('/(src|href)="https?:\/\/(cdn|cdnjs|code|fonts|stackpath|ajax)\.[^"]*/', $html, $m);
            $this->assertEmpty($m[0], $url . ' ' . implode(', ', $m[0]));
        }
    }
}