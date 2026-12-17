<x-layouts.public title="Choose a new password" :noindex="true">
    <div class="mx-auto max-w-md px-4 py-16 sm:px-6">
        <div class="card p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Set new password</h1>

            <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="input-field mt-1">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">New password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="input-field mt-1">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input-field mt-1">
                </div>

                <button type="submit" class="btn-primary w-full">Reset password</button>
            </form>
        </div>
    </div>
</x-layouts.public>
