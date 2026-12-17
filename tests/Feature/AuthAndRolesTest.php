<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use PragmaRX\Google2FA\Google2FA;

it('allows registration and requires email verification before accessing the dashboard', function (): void {
    Notification::fake();

    $response = $this->post('/register', [
        'name' => 'Jane Developer',
        'email' => 'jane@example.com',
        'password' => 'SecurePass123!',
        'password_confirmation' => 'SecurePass123!',
    ]);

    $response->assertRedirect(route('verification.notice'));

    $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::User)
        ->and($user->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, VerifyEmail::class);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)
        ->get($verificationUrl)
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('returns 403 on /admin for normal users and 200 for active admins', function (): void {
    $user = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $suspendedAdmin = User::factory()->admin()->suspended()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();

    $this->actingAs($suspendedAdmin)
        ->get('/admin')
        ->assertForbidden();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertSuccessful();
});

it('prevents suspended users from logging in', function (): void {
    $user = User::factory()->suspended()->create([
        'password' => 'Password123!',
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'Password123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('supports password reset flow', function (): void {
    $user = User::factory()->create([
        'password' => 'OldPassword123!',
    ]);

    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])->assertRedirect(route('login'));

    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue();
});

it('supports enabling, confirming, challenging, and disabling TOTP two-factor authentication', function (): void {
    $user = User::factory()->create([
        'password' => 'Password123!',
    ]);

    $this->actingAs($user)
        ->post(route('profile.two-factor.enable'))
        ->assertRedirect(route('profile.edit'));

    $user->refresh();
    expect($user->two_factor_secret)->not->toBeEmpty()
        ->and($user->hasTwoFactorEnabled())->toBeFalse();

    $google2fa = new Google2FA;
    $otp = $google2fa->getCurrentOtp((string) $user->two_factor_secret);

    $this->actingAs($user)
        ->post(route('profile.two-factor.confirm'), ['code' => $otp])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();

    $this->post(route('logout'));

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'Password123!',
    ])->assertRedirect(route('two-factor.challenge'));

    $this->assertGuest();

    $freshOtp = $google2fa->getCurrentOtp((string) $user->fresh()->two_factor_secret);

    $this->post('/two-factor-challenge', [
        'code' => $freshOtp,
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);

    $this->actingAs($user)
        ->delete(route('profile.two-factor.disable'), ['password' => 'Password123!'])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('allows login with a one-time recovery code and consumes it', function (): void {
    $user = User::factory()->create([
        'password' => 'Password123!',
    ]);

    $service = app(TwoFactorService::class);
    $service->enablePending($user);
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();

    $recoveryCode = $user->two_factor_recovery_codes[0];

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'Password123!',
    ])->assertRedirect(route('two-factor.challenge'));

    $this->post('/two-factor-challenge', [
        'recovery_code' => $recoveryCode,
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->two_factor_recovery_codes)->not->toContain($recoveryCode);
});

it('allows users to update profile, change password, and delete their account', function (): void {
    $user = User::factory()->create([
        'password' => 'Password123!',
    ]);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => $user->email,
        ])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->name)->toBe('Updated Name');

    $this->actingAs($user)
        ->put(route('profile.password'), [
            'current_password' => 'Password123!',
            'password' => 'BrandNewPass456!',
            'password_confirmation' => 'BrandNewPass456!',
        ])
        ->assertRedirect(route('profile.edit'));

    expect(Hash::check('BrandNewPass456!', $user->fresh()->password))->toBeTrue();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'BrandNewPass456!',
        ])
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect(User::query()->find($user->id))->toBeNull();
});
