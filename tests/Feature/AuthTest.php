<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_screen_is_reachable_by_a_guest(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk', false);
    }

    public function test_a_valid_password_signs_the_user_in(): void
    {
        $user = $this->admin();
        $user->update(['password' => Hash::make('lixicon2026')]);

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'lixicon2026',
        ])->assertRedirect(route('sops.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $user = $this->admin();

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_an_unknown_username_is_refused(): void
    {
        $this->post(route('login'), [
            'username' => 'nobody',
            'password' => 'lixicon2026',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_requires_a_username_and_a_password(): void
    {
        $this->post(route('login'), ['username' => '', 'password' => ''])
            ->assertSessionHasErrors(['username', 'password']);
    }

    /**
     * Every route but the login screen sits behind auth. `/` redirecting a guest
     * is the designed behaviour, not a fault — the stock ExampleTest that
     * expects 200 predates the login screen.
     */
    public function test_a_guest_is_sent_to_the_login_screen(): void
    {
        foreach ([route('sops.index'), route('records.index'), route('search'), route('activity')] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_a_signed_in_user_is_kept_off_the_login_screen(): void
    {
        $this->actingAs($this->admin())->get(route('login'))->assertRedirect();
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->actingAs($this->admin())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /** Ten failures a minute, per the throttle on the login route. */
    public function test_repeated_failures_are_rate_limited(): void
    {
        $user = $this->admin();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post(route('login'), ['username' => $user->username, 'password' => 'wrong']);
        }

        $this->post(route('login'), ['username' => $user->username, 'password' => 'wrong'])
            ->assertStatus(429);
    }

    public function test_the_intended_destination_survives_the_login(): void
    {
        $user = $this->admin();
        $user->update(['password' => Hash::make('lixicon2026')]);

        $this->get(route('records.index'))->assertRedirect(route('login'));

        $this->post(route('login'), ['username' => $user->username, 'password' => 'lixicon2026'])
            ->assertRedirect(route('records.index'));
    }

    public function test_passwords_are_hashed_not_stored(): void
    {
        $user = User::factory()->create(['password' => 'plain-text-secret']);

        $this->assertNotSame('plain-text-secret', $user->fresh()->password);
        $this->assertTrue(Hash::check('plain-text-secret', $user->fresh()->password));
    }
}
