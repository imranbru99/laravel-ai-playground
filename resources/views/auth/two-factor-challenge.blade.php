<x-layouts.public title="Two-Factor Challenge" :noindex="true">
    <div class="mx-auto max-w-md px-4 py-16 sm:px-6">
        <div class="card p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Two-factor authentication</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Enter the 6-digit code from your authenticator app or a one-time recovery code.</p>

            <form method="POST" action="{{ route('two-factor.challenge') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="code" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Authenticator code</label>
                    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" class="input-field mt-1 font-mono">
                    @error('code')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="recovery_code" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Or recovery code</label>
                    <input id="recovery_code" name="recovery_code" type="text" placeholder="XXXXX-XXXXX" class="input-field mt-1 font-mono">
                    @error('recovery_code')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full">Verify and continue</button>
            </form>
        </div>
    </div>
</x-layouts.public>
