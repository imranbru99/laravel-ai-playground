<x-layouts.public title="Contact" description="Get in touch with the Laravel AI Playground team.">
    <div class="mx-auto max-w-2xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="card p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Contact Us</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Questions, bug reports, or feedback? Send us a message below.</p>

            <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-4">
                @csrf
                <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                <input type="hidden" name="captcha_token" value="{{ $challenge['token'] }}">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="input-field mt-1">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required class="input-field mt-1">
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="subject" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Subject</label>
                    <input id="subject" name="subject" type="text" value="{{ old('subject') }}" required class="input-field mt-1">
                    @error('subject') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="message" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Message</label>
                    <textarea id="message" name="message" rows="5" required class="input-field mt-1">{{ old('message') }}</textarea>
                    @error('message') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="captcha_answer" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Spam check: {{ $challenge['question'] }}</label>
                    <input id="captcha_answer" name="captcha_answer" type="text" required class="input-field mt-1 w-40 font-mono">
                    @error('captcha_answer') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn-primary">Send message</button>
            </form>
        </div>
    </div>
</x-layouts.public>
