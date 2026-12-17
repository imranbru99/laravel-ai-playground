<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorChallengeRequest;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactor,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('two_factor.login.id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(TwoFactorChallengeRequest $request): RedirectResponse
    {
        $userId = $request->session()->get('two_factor.login.id');
        $remember = (bool) $request->session()->get('two_factor.login.remember', false);

        $user = is_int($userId) ? User::query()->find($userId) : null;

        if (! $user instanceof User || ! $user->hasTwoFactorEnabled()) {
            return redirect()->route('login');
        }

        $code = $request->string('code')->trim()->toString();
        $recoveryCode = $request->string('recovery_code')->trim()->toString();

        $verified = false;

        if ($code !== '') {
            $secret = (string) $user->two_factor_secret;
            $verified = $this->twoFactor->verifyCode($secret, $code);
        } elseif ($recoveryCode !== '') {
            $verified = $this->twoFactor->consumeRecoveryCode($user, $recoveryCode);
        }

        if (! $verified) {
            throw ValidationException::withMessages([
                'code' => 'The provided two-factor authentication code is invalid.',
            ]);
        }

        $request->session()->forget(['two_factor.login.id', 'two_factor.login.remember']);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_active_at' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }
}
