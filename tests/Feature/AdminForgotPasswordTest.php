<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_gets_a_reset_link_by_email()
    {
        Notification::fake();
        $admin = User::factory()->create(['email' => 'boss@x.com', 'is_admin' => 1]);

        $this->post('/forgot-password', ['email' => 'boss@x.com'])->assertSessionHas('status');

        Notification::assertSentTo($admin, ResetPassword::class);
    }

    public function test_staff_and_unknown_emails_get_no_email_but_the_same_answer()
    {
        Notification::fake();
        $staff = User::factory()->create(['email' => 'staff@x.com', 'is_admin' => 0]);

        $a = $this->post('/forgot-password', ['email' => 'staff@x.com']);
        $b = $this->post('/forgot-password', ['email' => 'nobody@x.com']);

        Notification::assertNothingSent();
        $this->assertEquals(session('status'), $a->getSession()->get('status'));
        $b->assertSessionHas('status');
    }

    public function test_the_link_sets_a_new_password_for_an_admin()
    {
        $admin = User::factory()->create(['email' => 'boss@x.com', 'is_admin' => 1, 'password' => bcrypt('oldpass123')]);
        $token = Password::createToken($admin);

        $this->get('/reset-password/' . $token)->assertOk();
        $this->post('/reset-password', ['token' => $token, 'email' => 'boss@x.com', 'password' => 'brandnew99', 'password_confirmation' => 'brandnew99'])
            ->assertRedirect('/login');

        $this->assertTrue(Hash::check('brandnew99', $admin->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'reset_password', 'model_id' => $admin->id]);
    }

    public function test_a_staff_token_cannot_reset_a_password()
    {
        $staff = User::factory()->create(['email' => 'staff@x.com', 'is_admin' => 0, 'password' => bcrypt('oldpass123')]);
        $token = Password::createToken($staff);

        $this->post('/reset-password', ['token' => $token, 'email' => 'staff@x.com', 'password' => 'brandnew99', 'password_confirmation' => 'brandnew99'])
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('oldpass123', $staff->fresh()->password));
    }

    public function test_short_new_password_is_refused()
    {
        $admin = User::factory()->create(['email' => 'boss@x.com', 'is_admin' => 1]);
        $token = Password::createToken($admin);

        $this->post('/reset-password', ['token' => $token, 'email' => 'boss@x.com', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
    }

    public function test_when_mail_fails_the_user_sees_a_friendly_message()
    {
        User::factory()->create(['email' => 'boss@x.com', 'is_admin' => 1]);
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 2]);

        $this->post('/forgot-password', ['email' => 'boss@x.com'])->assertSessionHasErrors('email');
    }
}
