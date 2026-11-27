<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f6f8">
    <meta name="description" content="Create and manage short links with Link Slash.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Link Slash | Short links, simply</title>
    @vite(['resources/js/app.js'])
</head>
<body data-small-lnk-landing>
    <header class="site-header">
        <div class="nav-wrap">
            <a class="brand" href="#top" aria-label="Link Slash home">
                <img class="brand-mark" src="{{ asset('favicon.svg') }}" alt="">
                <span>link slash</span>
            </a>
            <button class="menu-toggle" aria-label="Open menu" aria-expanded="false" type="button">
                Menu
            </button>
            <nav class="nav-links" aria-label="Main navigation">
                <a href="#shorten">Shorten</a>
                <a href="#details">Details</a>
            </nav>
            <div class="nav-actions">
                @auth
                    <a class="button button-subtle" href="{{ route('dashboard') }}">My links</a>
                @else
                    <a class="nav-login" href="{{ route('login') }}">Sign in</a>
                    <a class="button button-dark" href="{{ route('register') }}">Create account</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <section class="home-hero" id="top" aria-labelledby="page-title">
            <div class="hero-inner">
                <p class="eyebrow"><span class="status-dot" aria-hidden="true"></span> LINK MANAGEMENT, MADE SIMPLE</p>
                <h1 id="page-title">Short links.<br><span>Clear sharing.</span></h1>
                <p class="hero-lede">Turn any long URL into a clean link you can share anywhere.</p>

                <section class="shortener-panel" id="shorten" aria-label="Create short links">
                    <div class="mode-switch" role="group" aria-label="Shortening mode">
                        <button class="mode-button" data-mode="single" aria-pressed="true" type="button">Single link</button>
                        <button class="mode-button" data-mode="bulk" aria-pressed="false" type="button">Bulk links</button>
                    </div>
                    <form class="shortener" id="shortener-form" action="{{ route('shorten.public') }}" method="POST" novalidate>
                        <div id="single-fields">
                            <label class="field-label" for="long-url">Destination URL</label>
                            <div class="url-field">
                                <span class="url-prefix" aria-hidden="true">https://</span>
                                <input id="long-url" name="url" type="url" placeholder="example.com/your-long-link" autocomplete="url">
                            </div>
                            @auth
                                <div class="alias-row">
                                    <label class="field-label" for="custom-code">Custom code <span>(optional)</span></label>
                                    <input class="alias-input" id="custom-code" name="custom_code" minlength="8" maxlength="8" pattern="[A-Za-z0-9]{8}" autocomplete="off" placeholder="8 letters or numbers">
                                </div>
                            @else
                                <p class="account-hint">Want a custom code? <a href="{{ route('register') }}">Create a free account</a></p>
                            @endauth
                            <!--<button class="advanced-toggle" type="button" aria-expanded="false" aria-controls="advanced-panel">
                                <span class="toggle-mark" aria-hidden="true">+</span> Tracking options
                            </button>-->
                            <div class="advanced-panel" id="advanced-panel" hidden>
                                <p class="panel-hint">Add campaign tags to the destination URL.</p>
                                <div class="utm-grid">
                                    <label class="text-field"><span>Source</span><input name="utm_source" placeholder="newsletter"></label>
                                    <label class="text-field"><span>Medium</span><input name="utm_medium" placeholder="email"></label>
                                    <label class="text-field"><span>Campaign</span><input name="utm_campaign" placeholder="spring-launch"></label>
                                    <label class="text-field"><span>Term</span><input name="utm_term" placeholder="optional"></label>
                                    <label class="text-field"><span>Content</span><input name="utm_content" placeholder="optional"></label>
                                </div>
                            </div>
                            <button class="button button-dark full-width shorten-button" type="submit">Create short link <span aria-hidden="true">↗</span></button>
                        </div>
                        <div id="bulk-fields" hidden>
                            <label class="field-label" for="bulk-urls">Paste URLs, one per line</label>
                            <textarea class="bulk-area" id="bulk-urls" placeholder="https://example.com/page-one&#10;https://example.com/page-two&#10;https://example.com/page-three"></textarea>
                            <p class="helper">Up to 10 links per batch.</p>
                            <button class="button button-dark full-width shorten-button" type="submit">Create short links <span aria-hidden="true">↗</span></button>
                        </div>
                        <p class="form-error" id="shortener-error" role="alert" hidden></p>
                        <div class="result-list" id="results" aria-live="polite"></div>
                        <p class="demo-note" id="demo-note" role="status" hidden>Your short links are live and ready to share.</p>
                    </form>
                    <p class="panel-footnote"><span aria-hidden="true">⌁</span> No account needed to get started</p>
                </section>
            </div>
        </section>

        <section class="details-section" id="details" aria-label="Link Slash features">
            <div class="details-inner">
                <div class="section-heading">
                    <p class="eyebrow">A SIMPLE TOOLKIT</p>
                    <h2>Everything you need.<br><span>Nothing in the way.</span></h2>
                </div>
                <div class="details-grid">
                    <article class="detail-item">
                        <span class="detail-number">01</span>
                        <h3>Fast by default</h3>
                        <p>Paste a destination and get a shareable link in a moment.</p>
                    </article>
                    <article class="detail-item">
                        <span class="detail-number">02</span>
                        <h3>Your links, together</h3>
                        <p>Sign in to update destinations, set expiry dates, and view click totals.</p>
                    </article>
                    <article class="detail-item">
                        <span class="detail-number">03</span>
                        <h3>Ready to share</h3>
                        <p>Copy a short URL or create a QR code for print and in-person sharing.</p>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <a class="footer-brand" href="#top">link slash</a>
            <p>© 2026 Link Slash. All rights reserved.</p>
            <a href="{{ route('login') }}">Account</a>
        </div>
    </footer>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
</body>
</html>