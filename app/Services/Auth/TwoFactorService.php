<?php

namespace App\Services\Auth;

use App\Models\User;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public function __construct(
        private readonly Google2FA $google2fa = new Google2FA,
    ) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(5).'-'.Str::random(5));
        }

        return $codes;
    }

    public function getQrCodeSvgDataUri(User $user, string $secret): string
    {
        $company = (string) config('app.name', 'Laravel AI Playground');
        $otpAuthUrl = $this->google2fa->getQRCodeUrl($company, $user->email, $secret);

        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'scale' => 5,
            'addQuietzone' => true,
        ]);

        return (string) (new QRCode($options))->render($otpAuthUrl);
    }

    public function verifyCode(string $secret, string $code): bool
    {
        $normalized = preg_replace('/\s+/', '', trim($code)) ?? '';

        if ($normalized === '') {
            return false;
        }

        return (bool) $this->google2fa->verifyKey($secret, $normalized);
    }

    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $normalized = strtoupper(trim($code));
        $codes = $user->two_factor_recovery_codes ?? [];

        $remaining = [];
        $matched = false;

        foreach ($codes as $existing) {
            if (! $matched && hash_equals($existing, $normalized)) {
                $matched = true;

                continue;
            }

            $remaining[] = $existing;
        }

        if ($matched) {
            $user->forceFill(['two_factor_recovery_codes' => $remaining])->save();
        }

        return $matched;
    }

    public function enablePending(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => $this->generateSecret(),
            'two_factor_recovery_codes' => $this->generateRecoveryCodes(),
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function confirm(User $user, string $code): bool
    {
        $secret = $user->two_factor_secret;

        if (! is_string($secret) || $secret === '') {
            return false;
        }

        if (! $this->verifyCode($secret, $code)) {
            return false;
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
        ])->save();

        return true;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    /**
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_recovery_codes' => $codes,
        ])->save();

        return $codes;
    }
}
