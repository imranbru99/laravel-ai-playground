<?php

namespace App\Livewire\Keys;

use App\Actions\Keys\SaveUserApiKey;
use App\Models\AiProvider;
use App\Models\User;
use App\Models\UserApiKey;
use App\Services\Registry\ProviderConnectionTester;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('API Keys')]
class ApiKeyManager extends Component
{
    /**
     * Write-only input buffer keyed by provider ID; cleared immediately after saving.
     *
     * @var array<int, string>
     */
    public array $inputs = [];

    /**
     * Status feedback per provider ID.
     *
     * @var array<int, array{ok: bool, message: string}>
     */
    public array $feedback = [];

    public function saveKey(int $providerId, SaveUserApiKey $action): void
    {
        /** @var User $user */
        $user = Auth::user();
        $provider = AiProvider::query()->where('enabled', true)->findOrFail($providerId);

        $plainKey = (string) ($this->inputs[$providerId] ?? '');
        $this->inputs[$providerId] = '';

        try {
            $action->handle($user, $provider, $plainKey);
            $this->feedback[$providerId] = [
                'ok' => true,
                'message' => "{$provider->name} key saved and encrypted. Click Verify to test it.",
            ];
        } catch (InvalidArgumentException $exception) {
            $this->feedback[$providerId] = [
                'ok' => false,
                'message' => $exception->getMessage(),
            ];
        }
    }

    public function verifyKey(int $providerId, ProviderConnectionTester $tester): void
    {
        /** @var User $user */
        $user = Auth::user();

        $record = UserApiKey::query()
            ->with('provider')
            ->where('user_id', $user->id)
            ->where('provider_id', $providerId)
            ->first();

        if (! $record instanceof UserApiKey) {
            $this->feedback[$providerId] = [
                'ok' => false,
                'message' => 'Save an API key first before verifying.',
            ];

            return;
        }

        Gate::authorize('update', $record);

        $result = $tester->test($record->provider, $record->key);

        if ($result['ok']) {
            $record->forceFill(['verified_at' => now()])->save();
        }

        $this->feedback[$providerId] = [
            'ok' => $result['ok'],
            'message' => $result['message'].($result['latency_ms'] > 0 ? " ({$result['latency_ms']} ms)" : ''),
        ];
    }

    public function deleteKey(int $providerId): void
    {
        /** @var User $user */
        $user = Auth::user();

        $record = UserApiKey::query()
            ->where('user_id', $user->id)
            ->where('provider_id', $providerId)
            ->first();

        if (! $record instanceof UserApiKey) {
            return;
        }

        Gate::authorize('delete', $record);
        $record->delete();

        $this->inputs[$providerId] = '';
        $this->feedback[$providerId] = [
            'ok' => true,
            'message' => 'API key removed.',
        ];
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $providers = AiProvider::query()->enabled()->get();

        $storedKeys = UserApiKey::query()
            ->where('user_id', $user->id)
            ->get(['id', 'user_id', 'provider_id', 'last_four', 'verified_at', 'last_used_at'])
            ->keyBy('provider_id');

        return view('livewire.keys.api-key-manager', [
            'providers' => $providers,
            'storedKeys' => $storedKeys,
            'canUsePlatformKeys' => $user->allow_platform_keys || $user->isAdmin(),
        ]);
    }
}
