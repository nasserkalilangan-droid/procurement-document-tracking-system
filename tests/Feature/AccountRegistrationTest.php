<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_an_end_user_account_pending_approval(): void
    {
        $payload = $this->registrationData([
            'role' => 'administrator',
            'approval_status' => 'approved',
            'is_active' => true,
        ]);

        $this->post(route('register.store'), $payload)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user = User::query()->where('email', $payload['email'])->firstOrFail();

        $this->assertSame('end_user', $user->role);
        $this->assertSame('pending', $user->approval_status);
        $this->assertTrue($user->is_active);
        $this->assertGuest();
    }

    public function test_pending_account_cannot_sign_in_before_administrator_approval(): void
    {
        $payload = $this->registrationData();

        $this->post(route('register.store'), $payload);
        $this->post(route('login.store'), [
            'email' => $payload['email'],
            'password' => $payload['password'],
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_administrator_can_approve_pending_account_and_allow_sign_in(): void
    {
        $payload = $this->registrationData();
        $this->post(route('register.store'), $payload);
        $user = User::query()->where('email', $payload['email'])->firstOrFail();
        $administrator = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($administrator)
            ->get(route('admin.user-approvals.index'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('End-user office')
            ->assertSee('Procurement personnel');

        $this->post(route('admin.user-approvals.approve', $user), [
            'role' => 'procurement',
        ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'procurement',
            'approval_status' => 'approved',
            'is_active' => true,
        ]);

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $payload['email'],
            'password' => $payload['password'],
        ])->assertRedirect(route('dashboard'));
    }

    public function test_administrator_cannot_assign_an_unknown_approval_role(): void
    {
        $pendingUser = User::factory()->create([
            'role' => 'end_user',
            'approval_status' => 'pending',
        ]);
        $administrator = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($administrator)
            ->post(route('admin.user-approvals.approve', $pendingUser), [
                'role' => 'unknown_role',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', [
            'id' => $pendingUser->id,
            'role' => 'end_user',
            'approval_status' => 'pending',
        ]);
    }

    public function test_non_administrator_cannot_review_account_requests(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'end_user']))
            ->get(route('admin.user-approvals.index'))
            ->assertForbidden();
    }

    public function test_registration_validates_duplicate_email_and_password_strength(): void
    {
        $existingUser = User::factory()->create();

        $this->post(route('register.store'), $this->registrationData([
            'email' => $existingUser->email,
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ]))->assertSessionHasErrors(['email', 'password']);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function registrationData(array $overrides = []): array
    {
        return [
            'name' => 'End User',
            'email' => fake()->unique()->safeEmail(),
            'office' => 'Finance Office',
            'password' => 'SecurePdtms123',
            'password_confirmation' => 'SecurePdtms123',
            ...$overrides,
        ];
    }
}
