<x-layouts.public title="Create account" :noindex="true">
    <div class="mx-auto max-w-md px-4 py-16 sm:px-6">
        <div class="card p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Create your account</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Start testing OpenAI, Anthropic Claude, and Google Gemini.</p>

            <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" class="input-field mt-1">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" class="input-field mt-1">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="input-field mt-1">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input-field mt-1">
                </div>

                <button type="submit" class="btn-primary w-full">Create account</button>
            </form>

            <p class="mt-6 text-center text-sm text-zinc-600 dark:text-zinc-400">
                Already have an account?
                <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Log in</a>
            </p>
        </div>
    </div>
</x-layouts.public>
