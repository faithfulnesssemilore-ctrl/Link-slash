@php
    $features = [
        ['bolt', 'Lightning Fast', 'Shorten any URL in seconds with an optimized redirect experience.'],
        ['shield', 'Safe & Secure', 'Links are checked and unsafe protocols are rejected.'],
        ['qr', 'QR Codes Built-in', 'Create a scannable QR code for any short link.'],
        ['chart', 'Click Analytics', 'Understand link performance with click and device insights.'],
        ['spark', 'Custom Aliases', 'Registered users can reserve an available eight-character code.'],
        ['check', '100% Free', 'Every feature is free to use, with no hidden fees.'],
    ];

    $useCases = [
        ['globe', 'Social Media', 'Clean up long links for social posts.'],
        ['mail', 'Email Marketing', 'Measure clicks from newsletters and campaigns.'],
        ['qr', 'QR Codes', 'Turn any link into a scannable code for print.'],
        ['message', 'SMS & Chat', 'Keep messages tidy with short links in texts.'],
    ];

    $steps = [
        ['Paste your URL', 'Enter any long http:// or https:// URL into the shortener.'],
        ['Click Shorten', 'Get a preview of your short link, with no signup required.'],
        ['Share anywhere', 'Copy the link or generate a QR code. Connect an account backend for link management.'],
    ];

    $faqs = [
        ['Is Small Lnk really free?', 'Yes. You can shorten links without an account. Registered users can also manage their links and reserve custom codes.'],
        ['Do I need an account to shorten URLs?', 'No. Guests can create live short links. An account is required to manage links or reserve a custom code.'],
        ['What\'s the difference between guests and registered users?', 'Guests can create and share live links. Registered users can see click totals, update destinations, disable links, and reserve custom codes.'],
        ['Can I customize my short links?', 'Registered users can reserve an available eight-character code when creating one link.'],
        ['Does Small Lnk offer QR codes?', 'Yes. The QR button creates a code for the generated demo URL in your browser.'],
        ['Can I track how many people click my links?', 'Click tracking requires redirect and event storage on a backend; this static version does not collect analytics.'],
        ['Can I edit or delete my links after creating them?', 'Registered users can update or disable links from the dashboard. Guest-created links are not currently manageable.'],
        ['Can links expire automatically?', 'Registered users can set an expiry time from the dashboard. Expired and disabled links return 410 Gone.'],
        ['What types of URLs can I shorten?', 'Use a valid http:// or https:// address. Other protocols are rejected by the form.'],
        ['Is Small Lnk safe to use?', 'Only use links you trust. This demo validates URL format but does not replace server-side abuse and malware checks.'],
    ];
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="Create short, simple and shareable links in seconds.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>link-slash | Free URL Shortener</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/js/app.js'])
</head>
<body data-small-lnk-landing>
    <header class="site-header">
        <div class="nav-wrap">
            <a class="brand" href="#top" aria-label="Small Lnk home">
                <span class="brand-mark" data-icon="link"></span>link-slash
            </a>
            <button class="menu-toggle" aria-label="Open menu" aria-expanded="false" type="button">
                <span data-icon="menu"></span>
            </button>
            <nav class="nav-links" aria-label="Main navigation">
                <a href="#top">Home</a>
                <a href="#features">Features</a>
                <a href="#how-it-works">How it works</a>
                <a href="#faq">FAQ</a>
            </nav>
            <div class="nav-actions">
                @auth
                    <a class="button button-dark" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="nav-login" href="{{ route('login') }}">Log In</a>
                    <a class="button button-dark" href="{{ route('register') }}">Sign Up</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <section class="home-hero" id="top">
            <div class="hero-inner">
                <h1>Shorten Your Links. Share Them Anywhere.</h1>
                <p class="hero-lede">Create short, simple and shareable links in seconds.</p>
                <div class="mode-switch" role="group" aria-label="Shortening mode">
                    <button class="mode-button" data-mode="single" aria-pressed="true" type="button">Single Link</button>
                    <button class="mode-button" data-mode="bulk" aria-pressed="false" type="button">Bulk Links</button>
                </div>
                <form class="shortener" id="shortener-form" action="{{ route('shorten.public') }}" method="POST" novalidate>
                    <div id="single-fields">
                        <label class="field-label" for="long-url">Paste your long URL here</label>
                        <div class="url-field">
                            <span data-icon="link"></span>
                            <input id="long-url" name="url" type="url" placeholder="https://example.com/your-long-link" autocomplete="url">
                        </div>
                        <div class="account-row">
                            <label class="field-label">Custom alias</label>
                            <div class="account-actions">
                                @auth
                                    <label class="text-field"><input name="custom_code" minlength="8" maxlength="8" pattern="[A-Za-z0-9]{8}" autocomplete="off" placeholder="8 letters or numbers"></label>
                                @else
                                    <div class="locked-alias"><span data-icon="lock"></span><span>Available with a free account</span></div>
                                    <a class="button" href="{{ route('register') }}"><span data-icon="spark"></span>Create Free Account</a>
                                    <a class="button button-quiet" href="{{ route('login') }}">Log In</a>
                                @endauth
                            </div>
                        </div>
                        <button class="advanced-toggle" type="button" aria-expanded="false" aria-controls="advanced-panel">
                            <span data-icon="chevron"></span>Advanced options
                        </button>
                        <div class="advanced-panel" id="advanced-panel" hidden>
                            <p>UTM Parameters (optional)<br>Track campaign clicks in your analytics tools.</p>
                            <div class="utm-grid">
                                <label class="text-field"><input name="utm_source" placeholder="utm_source (e.g. newsletter)"></label>
                                <label class="text-field"><input name="utm_medium" placeholder="utm_medium (e.g. email)"></label>
                                <label class="text-field"><input name="utm_campaign" placeholder="utm_campaign (e.g. summer_sale)"></label>
                                <label class="text-field"><input name="utm_term" placeholder="utm_term (optional)"></label>
                                <label class="text-field"><input name="utm_content" placeholder="utm_content (optional)"></label>
                            </div>
                        </div>
                        <button class="button button-dark full-width shorten-button" type="submit">Shorten URL</button>
                    </div>
                    <div id="bulk-fields" hidden>
                        <label class="field-label" for="bulk-urls">Paste your URLs (one per line)</label>
                        <textarea class="bulk-area" id="bulk-urls" placeholder="https://example.com/page1&#10;https://example.com/page2&#10;https://example.com/page3"></textarea>
                        <p class="helper">One URL per line. Up to 10 at once.</p>
                        <button class="button button-dark full-width shorten-button" type="submit"><span data-icon="layers"></span>Shorten All URLs</button>
                    </div>
                    <p class="form-error" id="shortener-error" hidden></p>
                    <div class="result-list" id="results" aria-live="polite"></div>
                    <p class="demo-note" id="demo-note" hidden>Your short links are live and ready to share.</p>
                </form>
            </div>
        </section>

        <section class="section" id="features">
            <div class="section-inner feature-grid">
                @foreach ($features as [$icon, $title, $copy])
                    <article class="feature-item">
                        <span class="feature-icon" data-icon="{{ $icon }}"></span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $copy }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="section usecase-section" id="use-cases">
            <div class="section-inner">
                <h2 class="section-title">Perfect For Every Use Case</h2>
                <div class="usecase-grid">
                    @foreach ($useCases as [$icon, $title, $copy])
                        <article class="usecase">
                            <span class="feature-icon" data-icon="{{ $icon }}"></span>
                            <h3>{{ $title }}</h3>
                            <p>{{ $copy }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section steps-section" id="how-it-works">
            <div class="section-inner">
                <h2 class="section-title">How It Works</h2>
                <div class="steps-grid">
                    @foreach ($steps as $index => [$title, $copy])
                        <article class="step">
                            <span class="step-number">{{ $index + 1 }}</span>
                            <h3>{{ $title }}</h3>
                            <p>{{ $copy }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section">
            <div class="section-inner">
                <div class="stats-strip">
                    <div class="stat"><strong>100%</strong><span>Free Forever</span></div>
                    <div class="stat"><strong>0s</strong><span>Setup Time</span></div>
                    <div class="stat"><strong>&infin;</strong><span>Links Created</span></div>
                    <div class="stat"><strong>24/7</strong><span>Always Available</span></div>
                </div>
            </div>
        </section>

        <section class="section faq-section" id="faq">
            <div class="section-inner">
                <div class="faq-head">
                    <span class="feature-icon" data-icon="message"></span>
                    <h2 class="section-title">Frequently Asked Questions</h2>
                    <p>Everything you need to know about link shortening.</p>
                </div>
                <div class="faq-list">
                    @foreach ($faqs as [$question, $answer])
                        <details>
                            <summary>{{ $question }}</summary>
                            <p>{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section seo-section" id="about">
            <div class="section-inner">
                <div class="benefit-pills">
                    <span><span data-icon="check"></span>No signup required</span>
                    <span><span data-icon="spark"></span>Custom aliases</span>
                    <span><span data-icon="chart"></span>Click analytics</span>
                    <span><span data-icon="qr"></span>QR codes</span>
                    <span><span data-icon="layers"></span>Link management</span>
                </div>
                <div class="seo-copy">
                    <h2>The Free URL Shortener</h2>
                    <p>Turn long links into live, shareable URLs. Create links without an account, or sign in to manage destinations, reserve custom codes, and review click totals.</p>
                    <div class="seo-actions">
                        <a class="button button-dark" href="#top">Shorten a URL</a>
                        <a class="button" href="{{ route('register') }}">Create Free Account</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <a class="footer-brand" href="#top"><span class="brand-mark" data-icon="link"></span>Small Lnk — Free URL Shortener</a>
            <nav class="footer-links" aria-label="Footer navigation">
                <a href="#about">About</a>
                <a href="#features">Features</a>
                <a href="#faq">FAQ</a>
                <a href="{{ route('login') }}">Log in</a>
            </nav>
        </div>
    </footer>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
</body>
</html>