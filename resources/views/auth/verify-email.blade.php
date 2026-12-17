<x-layouts.app title="Verify your email">
    <div class="mx-auto max-w-lg py-10">
        <div class="card p-6 sm:p-8">
            <h1 class="text-xl font-bold text-zinc-900 dark:text-white">Verify your email address</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                Before using the playground, please confirm your email address using the link we sent to
                <span class="font-mono font-medium text-zinc-900 dark:text-zinc-100">{{ auth()->user()?->email }}</span>.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="btn-primary">Resend verification email</button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary">Log out</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
