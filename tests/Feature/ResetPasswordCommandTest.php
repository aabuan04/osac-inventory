<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResetPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sets_a_new_password_and_writes_an_audit_log()
    {
        $u = User::factory()->create(['email' => 'a@a.com', 'password' => bcrypt('oldpass123'), 'is_admin' => 1]);

        $this->artisan('osac:reset-password', ['email' => 'a@a.com'])
            ->expectsQuestion('New password (at least 8 characters, you will not see what you type)', 'newpass456')
            ->expectsQuestion('Type the new password again', 'newpass456')
            ->assertExitCode(0);

        $this->assertTrue(Hash::check('newpass456', $u->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'reset_password', 'model_id' => $u->id]);
    }

    public function test_it_changes_nothing_when_passwords_do_not_match_or_are_short()
    {
        $u = User::factory()->create(['email' => 'a@a.com', 'password' => bcrypt('oldpass123')]);

        $this->artisan('osac:reset-password', ['email' => 'a@a.com'])
            ->expectsQuestion('New password (at least 8 characters, you will not see what you type)', 'newpass456')
            ->expectsQuestion('Type the new password again', 'different999')
            ->assertExitCode(1);
        $this->artisan('osac:reset-password', ['email' => 'a@a.com'])
            ->expectsQuestion('New password (at least 8 characters, you will not see what you type)', 'short')
            ->assertExitCode(1);

        $this->assertTrue(Hash::check('oldpass123', $u->fresh()->password));
    }

    public function test_unknown_email_changes_nothing()
    {
        $this->artisan('osac:reset-password', ['email' => 'nobody@x.com'])->assertExitCode(1);
    }
}
