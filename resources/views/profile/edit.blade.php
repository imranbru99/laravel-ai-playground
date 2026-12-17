<x-layouts.app title="Profile & Security">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Profile &amp; Security</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Manage your account details, password, two-factor authentication, and data.</p>
        </div>

        <section class="card p-6">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Profile information</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="name" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="input-field mt-1">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="input-field mt-1">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary">Save changes</button>
            </form>
        </section>

        <section class="card p-6">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Update password</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Current password</label>
                    <input id="current_password" name="current_password" type="password" required class="input-field mt-1">
                    @error('current_password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">New password</label>
                    <input id="password" name="password" type="password" required class="input-field mt-1">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="input-field mt-1">
                </div>

                <button type="submit" class="btn-primary">Update password</button>
            </form>
        </section>

        <section class="card p-6">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Two-factor authentication (2FA)</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Protect your account and API keys with a TOTP authenticator app.</p>

            @if($user->hasTwoFactorEnabled())
                <div class="mt-4 space-y-4">
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">
                        Two-factor authentication is active since {{ $user->two_factor_confirmed_at?->format('Y-m-d H:i') }} UTC.
                    </div>

                    @if($recoveryCodes !== [])
                        <div>
                            <p class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Recovery codes (store these securely):</p>
                            <div class="mt-2 grid grid-cols-2 gap-2 rounded-lg border border-zinc-200 bg-zinc-50 p-3 font-mono text-xs sm:grid-cols-4 dark:border-zinc-800 dark:bg-zinc-950">
                                @foreach($recoveryCodes as $recoveryCode)
                                    <span>{{ $recoveryCode }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('profile.two-factor.recovery-codes') }}">
                            @csrf
                            <button type="submit" class="btn-secondary">Regenerate recovery codes</button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('profile.two-factor.disable') }}" class="mt-4 flex flex-col gap-3 border-t border-zinc-200 pt-4 sm:flex-row sm:items-end dark:border-zinc-800">
                        @csrf
                        @method('DELETE')
                        <div class="flex-1">
                            <label for="disable_2fa_password" class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">Confirm password to disable 2FA</label>
                            <input id="disable_2fa_password" name="password" type="password" required class="input-field mt-1">
                        </div>
                        <button type="submit" class="btn-danger">Disable 2FA</button>
                    </form>
                </div>
            @elseif($qrCodeDataUri && $twoFactorSecret)
                <div class="mt-4 space-y-4">
                    <p class="text-sm text-zinc-700 dark:text-zinc-300">Scan this QR code with your authenticator app or enter the setup key manually:</p>
                    <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                        <img src="{{ $qrCodeDataUri }}" alt="Two-factor authentication QR code" class="h-40 w-40 rounded-lg border border-zinc-200 bg-white p-2 dark:border-zinc-700">
                        <div class="space-y-2">
                            <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Setup key</p>
                            <code class="block rounded-md bg-zinc-100 px-3 py-1.5 font-mono text-xs text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100">{{ $twoFactorSecret }}</code>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('profile.two-factor.confirm') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        <div class="flex-1">
                            <label for="two_factor_code" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Enter 6-digit code to confirm</label>
                            <input id="two_factor_code" name="code" type="text" inputmode="numeric" required placeholder="123456" class="input-field mt-1 font-mono">
                            @error('code')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="btn-primary">Confirm &amp; enable</button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('profile.two-factor.enable') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="btn-secondary">Enable two-factor authentication</button>
                </form>
            @endif
        </section>

        <section class="card border-red-200 p-6 dark:border-red-900/60">
            <h2 class="text-lg font-semibold text-red-700 dark:text-red-400">Delete account</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Permanently delete your account, stored API keys, conversations, and run history. This action cannot be undone.</p>

            <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                @method('DELETE')
                <div class="flex-1">
                    <label for="delete_account_password" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Confirm password</label>
                    <input id="delete_account_password" name="password" type="password" required class="input-field mt-1">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn-danger">Delete account</button>
            </form>
        </section>
    </div>
</x-layouts.app>
