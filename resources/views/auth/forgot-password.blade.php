<x-layouts.public title="Forgot password" :noindex="true">
    <div class="mx-auto max-w-md px-4 py-16 sm:px-6">
        <div class="card p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Reset your password</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Enter your email address and we will send you a password reset link.</p>

            <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input-field mt-1">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full">Send reset link</button>
            </form>
        </div>
    </div>
</x-layouts.public>
