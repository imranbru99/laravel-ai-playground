<x-layouts.public title="Log in" :noindex="true">
    <div class="mx-auto max-w-md px-4 py-16 sm:px-6">
        <div class="card p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Log in</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Access your playground, API keys, and run history.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input-field mt-1">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Forgot password?</a>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="input-field mt-1">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                    <input type="checkbox" name="remember" value="1" class="rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-900">
                    <span>Remember me</span>
                </label>

                <button type="submit" class="btn-primary w-full">Log in</button>
            </form>

            <p class="mt-6 text-center text-sm text-zinc-600 dark:text-zinc-400">
                New here?
                <a href="{{ route('register') }}" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Create an account</a>
            </p>
        </div>
    </div>
</x-layouts.public>
