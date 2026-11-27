<x-layouts::app :title="__('My links')">
    <div class="mx-auto w-full max-w-6xl space-y-8 p-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-neutral-900 dark:text-white">My links</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Create, update, and disable your short links.</p>
            </div>
            <span class="text-sm text-neutral-600 dark:text-neutral-400">{{ $links->total() }} total</span>
        </header>

        @if (session('status'))
            <p class="rounded border border-green-300 bg-green-50 p-3 text-sm text-green-900" role="status">{{ session('status') }}</p>
        @endif

        <section class="border-b border-neutral-200 pb-8 dark:border-neutral-700">
            <h2 class="text-lg font-medium text-neutral-900 dark:text-white">Create a short link</h2>
            <form method="POST" action="{{ route('links.store') }}" class="mt-4 grid gap-4 md:grid-cols-[minmax(0,1fr)_12rem_12rem_auto] md:items-end">
                @csrf
                <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                    Destination URL
                    <input name="destination_url" type="url" required maxlength="2048" value="{{ old('destination_url') }}" placeholder="https://example.com/page" class="mt-1 block w-full rounded border-neutral-300 shadow-sm dark:border-neutral-600 dark:bg-neutral-900">
                    @error('destination_url')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                    Expires at (optional)
                    <input name="expires_at" type="datetime-local" value="{{ old('expires_at') }}" class="mt-1 block w-full rounded border-neutral-300 shadow-sm dark:border-neutral-600 dark:bg-neutral-900">
                    @error('expires_at')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                    Custom code (optional)
                    <input name="custom_code" type="text" minlength="8" maxlength="8" pattern="[A-Za-z0-9]{8}" value="{{ old('custom_code') }}" placeholder="8 letters or numbers" class="mt-1 block w-full rounded border-neutral-300 shadow-sm dark:border-neutral-600 dark:bg-neutral-900">
                    @error('custom_code')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="inline-flex justify-center rounded bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-700 dark:bg-white dark:text-neutral-900">Create link</button>
            </form>
        </section>

        <section aria-labelledby="links-heading">
            <h2 id="links-heading" class="sr-only">Your links</h2>
            <div class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($links as $link)
                    <article class="grid gap-4 py-6 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,0.8fr)_auto] lg:items-start">
                        <div class="min-w-0">
                            <a class="font-medium text-blue-700 underline underline-offset-2 dark:text-blue-300" href="{{ route('short.redirect', ['code' => $link->code]) }}" target="_blank" rel="noreferrer">{{ route('short.redirect', ['code' => $link->code]) }}</a>
                            <p class="mt-1 break-all text-sm text-neutral-600 dark:text-neutral-400">{{ $link->destination_url }}</p>
                            <p class="mt-2 text-xs text-neutral-500">{{ number_format((int) $link->daily_analytics_sum_total_clicks) }} clicks · {{ ucfirst($link->status) }}</p>
                            @if ($link->expires_at)
                                <p class="mt-1 text-xs text-neutral-500">Expires {{ $link->expires_at->toDayDateTimeString() }}</p>
                            @endif
                        </div>

                        @if ($link->status === \App\Models\ShortLink::STATUS_ACTIVE)
                            <form method="POST" action="{{ route('links.update', $link) }}" class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_12rem_auto]">
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="destination-{{ $link->id }}">Update destination URL</label>
                                <input id="destination-{{ $link->id }}" name="destination_url" type="url" required maxlength="2048" value="{{ $link->destination_url }}" class="min-w-0 rounded border-neutral-300 text-sm shadow-sm dark:border-neutral-600 dark:bg-neutral-900">
                                <label class="sr-only" for="expires-{{ $link->id }}">Update expiration</label>
                                <input id="expires-{{ $link->id }}" name="expires_at" type="datetime-local" value="{{ $link->expires_at?->format('Y-m-d\TH:i') }}" class="rounded border-neutral-300 text-sm shadow-sm dark:border-neutral-600 dark:bg-neutral-900">
                                <button type="submit" class="rounded border border-neutral-300 px-3 py-2 text-sm hover:bg-neutral-100 dark:border-neutral-600 dark:hover:bg-neutral-800">Save</button>
                            </form>
                            <form method="POST" action="{{ route('links.disable', $link) }}">
                                @csrf
                                <button type="submit" class="rounded border border-red-300 px-3 py-2 text-sm text-red-700 hover:bg-red-50 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-950">Disable</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <p class="py-8 text-sm text-neutral-600 dark:text-neutral-400">No links yet. Create your first one above.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $links->links() }}</div>
        </section>
    </div>
</x-layouts::app>