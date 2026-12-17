<?php

namespace App\Services\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

class CaptchaVerifier
{
    /**
     * Generate a stateless signed math challenge (expires in 15 minutes).
     *
     * @return array{question: string, token: string}
     */
    public function generateChallenge(): array
    {
        $a = random_int(2, 9);
        $b = random_int(1, 9);

        $token = Crypt::encryptString((string) json_encode([
            'answer' => $a + $b,
            'expires' => now()->addMinutes(15)->timestamp,
        ]));

        return [
            'question' => "What is {$a} + {$b}?",
            'token' => $token,
        ];
    }

    /**
     * Verify honeypot + either Turnstile (if configured) or signed math challenge.
     */
    public function verify(Request $request): bool
    {
        // Honeypot check: bots filling hidden "website" field are rejected.
        if (filled($request->input('website'))) {
            return false;
        }

        $turnstileSecret = config('services.turnstile.secret_key');

        if (is_string($turnstileSecret) && trim($turnstileSecret) !== '') {
            $token = $request->string('cf-turnstile-response')->toString();

            if ($token === '') {
                return false;
            }

            try {
                $response = Http::asForm()
                    ->timeout(5)
                    ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                        'secret' => $turnstileSecret,
                        'response' => $token,
                        'remoteip' => $request->ip(),
                    ]);

                return (bool) $response->json('success', false);
            } catch (Throwable) {
                return false;
            }
        }

        $challengeToken = $request->string('captcha_token')->toString();
        $answer = trim($request->string('captcha_answer')->toString());

        if ($challengeToken === '' || $answer === '' || ! is_numeric($answer)) {
            return false;
        }

        try {
            $payload = json_decode(Crypt::decryptString($challengeToken), true);

            if (! is_array($payload)) {
                return false;
            }

            $expires = (int) ($payload['expires'] ?? 0);
            $expected = (int) ($payload['answer'] ?? -1);

            if ($expires < now()->timestamp) {
                return false;
            }

            return (int) $answer === $expected;
        } catch (Throwable) {
            return false;
        }
    }
}
