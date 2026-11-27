<x-layouts::app :title="__('My links')">
    <div class="links-dashboard">
        <header class="links-dashboard-header">
            <div>
                <p class="links-eyebrow">YOUR WORKSPACE</p>
                <h1>My links</h1>
                <p class="links-subtitle">Create and keep track of the links you share.</p>
            </div>
            <div class="links-total" aria-label="{{ $links->total() }} total links">
                <strong>{{ $links->total() }}</strong>
                <span>{{ Str::plural('link', $links->total()) }}</span>
            </div>
        </header>

        @if (session('status'))
            <p class="links-status-message" role="status">{{ session('status') }}</p>
        @endif

        <section class="links-create-section" aria-labelledby="create-link-heading">
            <div class="links-section-heading">
                <div>
                    <p class="links-eyebrow">NEW LINK</p>
                    <h2 id="create-link-heading">Create a short link</h2>
                </div>
            </div>
            <form method="POST" action="{{ route('links.store') }}" class="links-create-form">
                @csrf
                <label class="links-field links-field-destination">
                    Destination URL
                    <input name="destination_url" type="url" required maxlength="2048" value="{{ old('destination_url') }}" placeholder="https://example.com/page">
                    @error('destination_url')<span class="links-field-error">{{ $message }}</span>@enderror
                </label>
                <label class="links-field">
                    Expires at <span class="links-optional">(optional)</span>
                    <input name="expires_at" type="datetime-local" value="{{ old('expires_at') }}">
                    @error('expires_at')<span class="links-field-error">{{ $message }}</span>@enderror
                </label>
                <label class="links-field">
                    Custom code <span class="links-optional">(optional)</span>
                    <input name="custom_code" type="text" minlength="8" maxlength="8" pattern="[A-Za-z0-9]{8}" value="{{ old('custom_code') }}" placeholder="8 letters or numbers">
                    @error('custom_code')<span class="links-field-error">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="links-primary-button">Create link <span aria-hidden="true">↗</span></button>
            </form>
        </section>

        <section class="links-list-section" aria-labelledby="links-heading">
            <header class="links-section-heading links-list-heading">
                <div>
                    <p class="links-eyebrow">LIBRARY</p>
                    <h2 id="links-heading">Your links</h2>
                </div>
                <span>Last 7 days</span>
            </header>
            <div class="links-list">
                @forelse ($links as $link)
                    <article class="links-row">
                        <div class="links-primary-info">
                            <div class="links-url-line">
                                <a class="links-short-url" href="{{ route('short.redirect', ['code' => $link->code]) }}" target="_blank" rel="noreferrer">{{ route('short.redirect', ['code' => $link->code]) }}</a>
                                <span class="links-state {{ $link->status === \App\Models\ShortLink::STATUS_ACTIVE ? 'is-active' : 'is-disabled' }}">{{ ucfirst($link->status) }}</span>
                            </div>
                            <p class="links-destination">{{ $link->destination_url }}</p>
                            <p class="links-click-total"><strong>{{ number_format((int) $link->daily_analytics_sum_total_clicks) }}</strong> total clicks</p>
                            @php
                                $analyticsByDate = $link->dailyAnalytics->keyBy(fn ($analytics) => $analytics->date->toDateString());
                                $dailyClicks = $analyticsDates->map(fn (string $date): int => (int) ($analyticsByDate->get($date)?->total_clicks ?? 0));
                                $maxDailyClicks = max(1, (int) $dailyClicks->max());
                            @endphp
                            <div class="links-sparkline" role="img" aria-label="Daily clicks over the last seven days: {{ $dailyClicks->join(', ') }}">
                                <div class="links-sparkline-bars" aria-hidden="true">
                                    @foreach ($analyticsDates as $date)
                                        @php($clickCount = (int) ($analyticsByDate->get($date)?->total_clicks ?? 0))
                                        <span class="links-sparkline-bar" style="--bar-height: {{ $clickCount === 0 ? 4 : max(12, (int) round(($clickCount / $maxDailyClicks) * 100)) }}%" title="{{ $date }}: {{ $clickCount }} clicks"></span>
                                    @endforeach
                                </div>
                            </div>
                            @if ($link->expires_at)
                                <p class="links-expiration">Expires {{ $link->expires_at->toDayDateTimeString() }}</p>
                            @endif
                        </div>

                        <div class="links-row-controls">
                            @if ($link->status === \App\Models\ShortLink::STATUS_ACTIVE)
                                <form method="POST" action="{{ route('links.update', $link) }}" class="links-edit-form">
                                    @csrf
                                    @method('PATCH')
                                    <label class="sr-only" for="destination-{{ $link->id }}">Update destination URL</label>
                                    <input id="destination-{{ $link->id }}" name="destination_url" type="url" required maxlength="2048" value="{{ $link->destination_url }}">
                                    <label class="sr-only" for="expires-{{ $link->id }}">Update expiration</label>
                                    <input id="expires-{{ $link->id }}" name="expires_at" type="datetime-local" value="{{ $link->expires_at?->format('Y-m-d\TH:i') }}">
                                    <button type="submit" class="links-row-button links-save-button">Save</button>
                                </form>
                                <div class="links-action-row">
                                    <button type="button" data-qr-code-url="{{ route('short.redirect', ['code' => $link->code]) }}" aria-label="Show QR code for {{ $link->code }}" class="links-row-button links-qr-button">QR code</button>
                                    <form method="POST" action="{{ route('links.disable', $link) }}">
                                        @csrf
                                        <button type="submit" class="links-row-button links-disable-button">Disable</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="links-empty-state">No links yet. Create your first one above.</p>
                @endforelse
            </div>
            <div class="links-pagination">{{ $links->links() }}</div>
        </section>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
</x-layouts::app>