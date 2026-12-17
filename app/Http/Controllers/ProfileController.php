<?php

namespace App\Http\Controllers;

use App\Actions\Auth\DeleteUserAccount;
use App\Http\Requests\Profile\DeleteAccountRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactor,
        private readonly DeleteUserAccount $deleteUserAccount,
    ) {}

    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $qrCodeDataUri = null;
        $secret = null;
        /** @var list<string> $recoveryCodes */
        $recoveryCodes = [];

        if (filled($user->two_factor_secret)) {
            $secret = (string) $user->two_factor_secret;
            $qrCodeDataUri = $this->twoFactor->getQrCodeSvgDataUri($user, $secret);
            $recoveryCodes = $user->two_factor_recovery_codes ?? [];
        }

        return view('profile.edit', [
            'user' => $user,
            'qrCodeDataUri' => $qrCodeDataUri,
            'twoFactorSecret' => $user->hasTwoFactorEnabled() ? null : $secret,
            'recoveryCodes' => $user->hasTwoFactorEnabled() ? $recoveryCodes : [],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('profile.edit')->with('status', 'Profile updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password' => $request->string('password')->toString(),
        ])->save();

        return redirect()->route('profile.edit')->with('status', 'Password updated.');
    }

    public function enableTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->twoFactor->enablePending($user);

        return redirect()->route('profile.edit')->with('status', 'Scan the QR code and confirm with a 6-digit code to finish enabling 2FA.');
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! $this->twoFactor->confirm($user, $request->string('code')->toString())) {
            return redirect()->route('profile.edit')->withErrors([
                'code' => 'Invalid authenticator code. Please try again.',
            ]);
        }

        return redirect()->route('profile.edit')->with('status', 'Two-factor authentication is now enabled.');
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->twoFactor->disable($user);

        return redirect()->route('profile.edit')->with('status', 'Two-factor authentication has been disabled.');
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            $this->twoFactor->regenerateRecoveryCodes($user);
        }

        return redirect()->route('profile.edit')->with('status', 'Recovery codes regenerated.');
    }

    public function destroy(DeleteAccountRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->deleteUserAccount->handle($user, $request);

        return redirect()->route('home')->with('status', 'Your account has been deleted.');
    }
}
