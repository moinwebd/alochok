<?php

namespace Tests\Feature;

/**
 * Auth regression tests — added after Moin reported on 11 Dec 2026 that
 * login and registration did not work on his PC.
 *
 * Root cause found: FortifyServiceProvider never called
 * Fortify::createUsersUsing(CreateNewUser::class), so POST /nibondhon
 * threw "Target [CreatesNewUsers] is not instantiable" (HTTP 500).
 * The registration page loaded fine (200) — only submitting it failed,
 * which is why the smoke checks missed it.
 *
 * Also locks in the intended URL split: registration lives at
 * /nibondhon (not /register), the admin login is a separate page under
 * the ADMIN_PATH slug (not /admin/login, not /login), and admins are
 * rejected at the public /login by design.
 */
class AuthFlowTest extends AlochokTestCase
{
    public function test_registration_page_loads_and_registration_creates_an_organiser(): void
    {
        $this->get(route('register'))->assertOk();

        $this->post(route('register.store'), [
            'name' => 'পরীক্ষা আয়োজক',
            'email' => 'ayojok@test.local',
            'password' => 'Porikkha123',
            'password_confirmation' => 'Porikkha123',
            'role' => 'organiser',
        ])->assertRedirect(route('organiser.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'ayojok@test.local', 'role' => 'organiser']);
        $this->assertAuthenticated();
    }

    public function test_registration_as_speaker_redirects_to_the_speaker_dashboard(): void
    {
        $this->post(route('register.store'), [
            'name' => 'পরীক্ষা বক্তা',
            'email' => 'bokta@test.local',
            'password' => 'Porikkha123',
            'password_confirmation' => 'Porikkha123',
            'role' => 'speaker',
        ])->assertRedirect(route('speaker.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'bokta@test.local', 'role' => 'speaker']);
        $this->assertAuthenticated();
    }

    public function test_registration_requires_a_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'পরীক্ষা আয়োজক',
            'email' => 'norole@test.local',
            'password' => 'Porikkha123',
            'password_confirmation' => 'Porikkha123',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'norole@test.local']);
    }

    public function test_public_login_works_for_an_organiser(): void
    {
        $user = $this->organiser();
        $user->update(['password' => bcrypt('Porikkha123')]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Porikkha123',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_is_rejected_at_the_public_login(): void
    {
        $admin = $this->admin();
        $admin->update(['password' => bcrypt('Porikkha123')]);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'Porikkha123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_login_page_is_separate_and_works(): void
    {
        $admin = $this->admin();
        $admin->update(['password' => bcrypt('Porikkha123')]);

        $this->get(route('admin.login'))->assertOk();

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'Porikkha123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_register_and_admin_login_urls_are_not_the_obvious_ones(): void
    {
        $this->get('/register')->assertNotFound();
        // The admin login is under the hidden ADMIN_PATH slug — never
        // /admin/login and never the public /login.
        $this->assertNotSame('/admin/login', route('admin.login', [], false));
        $this->assertNotSame('/login', route('admin.login', [], false));
    }
}
