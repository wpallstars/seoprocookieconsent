![WPALLSTARS SEO Pro Cookie Consent: Nicer notices. Faster setup.](admin/images/banner.svg)

# SEO Pro Cookie Consent

<!-- aidevops:badges:start -->
<!-- On GitHub only: the Read Me tab skips this block. scripts/rename-plugin.sh rewrites it. -->
[![CI](https://github.com/wpallstars/seoprocookieconsent/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/wpallstars/seoprocookieconsent/actions/workflows/ci.yml)
[![Quality Gate Status](https://sonarcloud.io/api/project_badges/measure?project=wpallstars_seoprocookieconsent&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=wpallstars_seoprocookieconsent)
[![Codacy Badge](https://app.codacy.com/project/badge/Grade/c086ddeb6e9e401a9e07e309b4ce88d9)](https://app.codacy.com/gh/wpallstars/seoprocookieconsent/dashboard)
[![CodeFactor](https://www.codefactor.io/repository/github/wpallstars/seoprocookieconsent/badge)](https://www.codefactor.io/repository/github/wpallstars/seoprocookieconsent)
[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/wpallstars/seoprocookieconsent/badge)](https://scorecard.dev/viewer/?uri=github.com/wpallstars/seoprocookieconsent)
[![License: GPL v3 or later](https://img.shields.io/badge/License-GPL%20v3%20or%20later-blue.svg)](LICENSE)
[![Latest release](https://img.shields.io/badge/release-v1.1.1-blue.svg)](https://github.com/wpallstars/seoprocookieconsent/releases)

[![Requires WordPress](https://img.shields.io/badge/WordPress-6.2%2B-21759B.svg?logo=wordpress)](readme.txt)
[![Tested up to](https://img.shields.io/badge/tested%20up%20to-7.2-21759B.svg?logo=wordpress)](readme.txt)
[![Requires PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4.svg?logo=php)](readme.txt)
[![Lines of code](docs/metrics/badges/loc.svg)](docs/metrics/repo-metrics.md)
[![Dependencies](docs/metrics/badges/dependencies.svg)](docs/metrics/repo-metrics.md)

[![Languages by lines of code](docs/metrics/badges/languages.svg)](docs/metrics/repo-metrics.md)
<!-- aidevops:badges:end -->

Simple, light cookie consent: blocks scripts until consent, asks only where the law and the page need it, and fits your theme.

SEO Pro Cookie Consent is a free cookie consent plugin for WordPress that you switch on rather than set up. It finds the scripts and embeds on your pages that set cookies (Google Analytics, ad pixels, YouTube, maps and more), holds them back until visitors allow them, and shows a short, theme-matched banner only on pages that have them, only as strictly as each visitor's region needs. There is nothing to scan, no wizard to finish, no account to open and no visitor data sent to outside services.

**Compliance notices shouldn't be a tax on your website.** So there is no spyware and no phoning home: the plugin never contacts our servers or any tracking service, and nothing about your visitors leaves your site (its only outside requests are video thumbnails, sending just the video ID, and, in the GitHub build, update checks with GitHub). There is no slowdown either: no third-party script for pages to wait on, and page caches keep working. That makes it much better for SEO and conversions than hosted consent platforms: no outside script dragging down Core Web Vitals, no banner at all on pages with nothing to hold back, and a slim bar at the foot of the screen in your theme's style instead of a pop-up wall over your content, so visitors keep reading and buying. And every feature is free, now and always: no paid tier, no locked features, no per-site or per-visit pricing.

**Who it is for:** site owners, agencies and developers who want consent done properly without a subscription, a cookie-scanning service or a long set-up: business sites, blogs, shops and multisite networks. It moves sites over from Complianz, CookieYes, Cookiebot and nine other consent plugins in a few clicks, with a dry run first and undo after.

**Why it differs:**

- **Light.** One script and one stylesheet with no libraries (about 65 KB in all before compression), no banner on pages with nothing to hold back, and page caches keep working: regions are told apart in the browser, never by looking up IP addresses.
- **Fair.** Accept all and Reject all look the same, and the banner names what the page actually uses.
- **Yours.** Optional consent records, the cookie policy, privacy policy and terms all stay on your own site; nothing depends on a third-party dashboard.
- **Complete.** Placeholders with Load buttons for videos, maps, players and posts, Google Consent Mode v2, the WP Consent API, Global Privacy Control, a cookie policy that keeps itself current, and a privacy policy and terms and conditions without a paid generator.

It is a tool, not legal advice: check its defaults and your policy text with whoever advises you on privacy law.

Built and maintained with [aidevops](https://aidevops.sh), made from [WP Plugin Starter](https://github.com/wpallstars/wp-plugin-starter-template-for-ai-coding) and at its best alongside [SEO Pro Stack](https://github.com/wpallstars/seoprostack): see **Built with AI** below.

If this saves you time, headaches and costs, feel free to [buy me a coffee](https://buymeacoffee.com/marcusquinn), or whatever you like, to invest in making more things open-source.

Version: 1.1.1

<!-- github-only:start -->
## Screenshots

**The banner** on a visitor's first page, naming what the page uses. The video and map wait behind placeholders with their own Load buttons; nothing reaches YouTube, Google or Spotify yet.

![A bakery site's home page with the cookie banner along the bottom and held-back YouTube and Google Maps placeholders](.wordpress-org/screenshot-1.png)

**Cookie settings**: one switch per kind of cookie, only for kinds the page uses, each naming its services. Reject all and Accept all look the same.

![The Cookie settings dialog with Necessary, Statistics and Embedded content switches](.wordpress-org/screenshot-2.png)

**Settings → SEO Pro Cookie Consent → Consent**: one switch to turn it on, a live banner preview and the services found on your pages.

![The Consent tab with Cookie consent on, its options open, the banner preview and Found on your pages](.wordpress-org/screenshot-3.png)

**The Cookie policy block** lists the cookies the site uses, by kind, with what each does, how long it is kept and a Cookie settings button. It updates itself.

![A cookie policy page listing Google Analytics, YouTube, Google Maps and Spotify cookies](.wordpress-org/screenshot-4.png)

**On a phone**: the banner's buttons stack and stay full width, and held-back embeds shrink their notice to fit.

![The banner and a held-back video on a phone screen](.wordpress-org/screenshot-5.png)

**Updates from GitHub** (GitHub build): each GitHub release is offered on the Plugins screen as a normal WordPress update. Shown here for WP Plugin Starter, whose updater this plugin shares.

![The Plugins screen offering a WP Plugin Starter update from GitHub](docs/images/github-update.png)
<!-- github-only:end -->

## What you get

SEO Pro Cookie Consent replaces **15 plugins**, some of them in part, with free and Pro editions counted separately. The 11 that can be downloaded come to 31.6 MB zipped; SEO Pro Cookie Consent is under 300 KB (under 600 KB for the GitHub build, which adds its updater and screenshots).

It replaces the consent features of Complianz, CookieYes, Cookie Notice & Compliance, CookieAdmin, GDPR Cookie Compliance, WPConsent, Real Cookie Banner, Cookiebot, iubenda, Termly, Borlabs Cookie and Ultimate GDPR & CCPA, and provides starting text in place of Complianz Terms & Conditions; review the limits below before switching.

- **Holds back what sets cookies.** Scripts and embeds from Google Analytics, Google Tag Manager, Google Ads, Meta Pixel, TikTok, LinkedIn, Pinterest, Microsoft Clarity and Advertising, Hotjar, HubSpot, X, YouTube, Vimeo, Google Maps, Spotify, SoundCloud, Instagram, Facebook and live chats (Tawk.to, Crisp, Intercom) wait until visitors allow them. Nothing to scan or list by hand: the plugin recognises them in each page as it is sent.
- **Asks only where needed.** No banner on pages with nothing held back. Visitors in Europe (EU, EEA, UK, Switzerland), Quebec, or anywhere their browser does not make clear, are asked before anything loads; everyone else gets the site as usual with a short notice, or no notice at all if you prefer. The browser's time zone decides, so nothing is looked up, nothing is sent anywhere and page caches keep working.
- **A short, fair banner.** Accept all and Reject all look the same, Settings opens a dialog with one switch per kind of cookie, and the message names what is on the page ("This page uses YouTube and Google Analytics…"). A bar along the bottom, or a box at the bottom left or right.
- **Videos and maps with a Load button.** A held-back YouTube video, map, player or post shows a placeholder the same size, with a generic picture of what it is and a button that loads just that one. On small embeds, such as compact music players or videos on phones, the notice shrinks to fit, down to the Load button alone.
- **Catches lightboxes too.** Recognised script and iframe addresses added after page load through common DOM APIs wait for the same consent choice. Keep the consent head script excluded from script-delay optimizers. This is not a network firewall: inline-only injected code, shadow roots and unusual parser APIs need integration with the browser consent API.
- **Local video thumbnails.** YouTube and Vimeo placeholders show a locally stored thumbnail. WP-Cron fetches it once per video, not during a visitor's page request; until it is ready (or if unavailable), a generic video picture shows instead. Cached pages show it after their next refresh. No visitor data is sent to the video service for the thumbnail.
- **Fits your theme.** Colours, fonts and buttons come from Kadence's palette, light and dark mode included, or your block theme's colours. Text follows your theme's base font size, and buttons side by side share one size. Comfortable on phones, keyboard friendly, with real switches and a proper dialog for screen readers.
- **Easy to change your mind.** A Cookie settings link joins your footer menu, just after your cookie policy link or before your privacy policy link, including footer menus shown by widgets. To place it yourself, tick Cookie settings in Appearance → Menus; the automatic link then steps aside. The Cookie settings button block or any link to `#cookie-settings` opens it too, and an optional floating button can show after visitors choose. Taking consent back removes those services' cookies and reloads the page so they stop.
- **Global Privacy Control** turns marketing off where visitors are not asked first.
- **Works with Google and WordPress.** Google Consent Mode v2 signals (denied by default where visitors are asked first) and the WP Consent API, so plugins that read it follow the visitor's choice. Meta's own plugin, Meta Pixel for WordPress, sends no server events and sets no `_fbp`/`_fbc` cookies until Meta Pixel is allowed.
- **Optional consent records.** Keep anonymous choice snapshots on your own site, export them as CSV and delete them automatically after your chosen period, never shorter than the consent lifetime. Off by default; no requests on ordinary page views.
- **A cookie policy that keeps itself current.** The Cookie policy block (or `[spcc_cookie_policy]`) lists the cookies your site uses, by kind, with what each does, how long it is kept and the service's privacy policy, plus the Cookie settings button. The block's settings turn the introduction, the button and the last-updated date on or off and choose the heading level. Write the rest of the page as you like; the list updates itself. Suggested text is added to Settings → Privacy → Policy guide.
- **Security and payment services listed, never blocked.** Cloudflare Turnstile, Google reCAPTCHA, hCaptcha, Stripe and PayPal load as usual (blocking them breaks forms and checkouts). Once seen on your pages they are listed under Necessary in the cookie policy and the Cookie settings dialog, and named in the Policy guide's suggested privacy text. A site served through Cloudflare's network (its `CF-Ray` header) lists Cloudflare and the cookies its bot protection and security checks can set.
- **Shows what it found.** The settings card lists the services found on your pages, and any other third-party scripts that load as usual, so you can hold back one it does not know.
- **Replaces Complianz, CookieYes, Cookie Notice, CookieAdmin, GDPR Cookie Compliance, WPConsent, Real Cookie Banner, Cookiebot, iubenda, Termly, Borlabs Cookie and Ultimate GDPR & CCPA.** The Import tab previews, then imports their settings, script rules, policy pages and, where their format is verified, visitors' explicit choices, with undo and leftover cleanup. While one of them is active this waits, so two banners never show. The Plugins screen's **Redundant** view (WordPress 6.3 or later) lists those installed, active or not.
- **A privacy policy without a paid generator.** An optional block or `[spcc_privacy_policy]` shortcode turns your business name and contact details into a general plain-English privacy policy: what you collect and why, the use of AI, cookies, optional privacy-first technology choices, sharing, transfers, retention, security, rights, complaints and children. Optional answers add your data protection registration (with verification and certificate links), complaints page and main service providers. Use your own wording instead if needed.
- **Personal data requests (DSAR) with anti-spoofing workflow.** An optional block or `[spcc_data_request]` shortcode provides a page-cache-safe data rights request form (access, erasure, rectification, portability, restriction/objection and consent withdrawal) backed by signed one-time email verification, a **Tools → Personal Data Requests** queue with 4-week SLA tracking, identity-check clock pauses, site-records checks, third-party authority and fabricated-takedown safeguards, optional Consent ID lookup, WordPress Core Export/Erase actions (never automatic erasure) and automatic retention scrubbing.
- **Terms and conditions without a paid generator.** An optional block or `[spcc_terms]` shortcode turns your business name, country, offering, returns policy and contact details into plain-English starting text, with a section on AI-assisted services. Use your own wording instead if needed. Imports matching identity/contact answers from Complianz Terms & Conditions once, without changing its options or your pages.

For statistics with no cookies and no banner at all, use SEO Pro Analytics: it needs no consent, so pages that only use it show no banner.

## Set it up

1. Go to **Settings → SEO Pro Cookie Consent → Consent** and switch on **Cookie consent**.
2. Choose **Scan now** and check **Found on your pages** on the card. It checks the home page, privacy page and up to three recent posts and three pages, without running scripts or contacting the embedded services. This is a sample, not a full audit or a browser scan: services inserted only by JavaScript are not discovered. Pages are also checked as visitors browse. If loopback requests are blocked, open a few pages yourself instead.
3. Optional: switch on **Cookie policy** (Policies tab) and add the Cookie policy block to your privacy policy page, under a "Cookies" heading.
4. Optional: under **Policies → Privacy policy**, enter your answers, switch the feature on and add the Privacy policy block (or `[spcc_privacy_policy]`) to your privacy policy page (Settings → Privacy). Review the whole page before publishing.
5. Optional: under **Policies → Terms and conditions**, enter your answers, switch the feature on and add the Terms and conditions block (or `[spcc_terms]`) to a page. Review the whole page before publishing.

That is all. **Preview the banner**, at the top of the card's options, shows your home page with the banner as a visitor who is asked first, or one shown a notice, sees it, on a desktop or phone screen; it updates after each change, and choices made in it are not saved. Under Options you can choose who is asked first, where the banner sits, its message, the policy page it links to (start typing a page title to pick one), and whether a floating Cookie settings button shows (off by default; the footer menu link is usually enough). The banner sits above other floating bars; to change its layer, set `--spcc-z` on `:root` in your theme's CSS. Troubleshooting has **Also hold back** (for a script the plugin does not know: part of its address, with `statistics:`, `preferences:` or `embeds:` in front for another kind), **Never hold back**, Google Consent Mode advanced, and how long choices are remembered.

## Multilingual sites

Bundled translations cover Dutch (`nl_BE`, `nl_NL`), German (`de_DE`, `de_AT`, `de_CH`), French (`fr_FR`, `fr_BE`, `fr_CA`), Spanish (`es_ES`, `es_MX`), Italian (`it_IT`), Portuguese (`pt_PT`, `pt_BR`), Polish (`pl_PL`), Czech (`cs_CZ`), Romanian (`ro_RO`), Latvian (`lv`), Estonian (`et`) and American English (`en_US`, US spelling over the UK source text): the banner, preferences, placeholders, policy and terms blocks, editor controls and settings. Choose **Settings → General → Site Language**; administrators can use a different **Language** in their profile. English stays the fallback. Your own messages, business answers and page content are not translated automatically. Clear page caches after changing language.

The banner, dialog and placeholders use the page's WordPress translations. With WPML String Translation or Polylang, open the site's admin after enabling consent, then translate `consent_message` and, if needed, `consent_policy_url` in the **SEO Pro Cookie Consent** string group. Saving settings refreshes the registered source strings. An empty message keeps the automatic translated message.

Policy links use the current language's published policy-page translation when available, including the default privacy policy page; otherwise they keep the original link. TranslatePress translates ordinary page output and uses its string translation API for a custom banner message. Supply your own text and other languages in your multilingual plugin; this plugin does not translate text automatically. Clear each language's page cache after changing text or translations. Language follows the page, not browser preferences, cookies or IP. Without a multilingual plugin, the saved message and policy link work as before.

Developers: `languages/seoprocookieconsent.pot` is the source template. Run `bash scripts/update-translations.sh` before each release to refresh it, merge its new strings into every PO, and compile the PO sources into MO and script JSON catalogs; commit all generated files. It uses WP-CLI 2.12.0 (`wp i18n make-pot`, `update-po`, `make-mo`, `make-json`), or the pinned WordPress CLI Docker image when that version is unavailable (WP-CLI 3 writes different catalogs). With GNU gettext installed, it also runs `msgfmt --check --check-format`. Release preflight runs the same script with `--check` against the actual packaged source: it fails on stale or missing catalogs, including a PO that lacks a string in the POT, and prints each locale's untranslated count as a warning, so translation gaps show without blocking a release. New machine translations carry a `# machine translation` comment. Editor and front-end scripts receive translated labels from PHP; only the admin colour-mode script needs a JavaScript catalog.

## Consent records

Under Consent → Options, turn on **Keep consent records** only if you need a history. Each explicit choice (including Reject, a later withdrawal, a dismissed opt-out notice and a single-service Load) sends one small, best-effort request to your own site. Ordinary page views, automatic regional defaults and banner previews send none. A random anonymous ID in the consent cookie joins a visitor's choices until the cookie expires or is removed. No IP address, user agent, page URL or WordPress user ID is stored.

Records contain categories, individually allowed services, the choice model, whether the banner still needs an answer, browser choice time, server receipt time, **Policy version** (up to 100 characters), and a **Snapshot** hash. The matching private snapshot archives the banner message templates, button labels, category descriptions and service catalogue, policy URL, local policy page source and modification/revision details, and plugin version: evidence of what was shown. Identical content shares one SHA-256 hash; changing the banner message or saving the policy creates a new snapshot only when its content changes. Settings/admin work creates snapshots, never visitor requests. This does not ask visitors again on a version change. Clear page caches after changing settings, policy text or translations.

Snapshots describe the available wording and services, not the exact page-specific list or final regional message a browser rendered. An old cached page can still submit its known older hash. Missing, malformed or unknown hashes are stored as empty without losing the choice. A translated or filtered presentation not yet archived by admin work also sends an empty hash, never a hash for different wording. External policy URLs have no local page source or revision; keep those documents separately. Local page source does not freeze external embeds or dynamically rendered blocks.

**Keep records for (days)** sets how long you need evidence of consent, up to 3,650 days. The default **0** follows **Remember choices for (days)**, as before. A positive value keeps records for the longer of the two periods, never less than the choice lifetime; for example, 1,095 keeps evidence for three years without remembering visitors' choices for longer. Choose the period appropriate for your site and explain it in your privacy policy.

Reload the settings screen after enabling to see **Export consent records (CSV)** and **Export consent snapshots (CSV)**. Join the exports by their Snapshot column; snapshot content is JSON in one spreadsheet cell. Only site administrators can export. Record exports omit expired records and protect spreadsheet formula prefixes; snapshot text stays inside a JSON object, not an executable cell. Treat the ID and exports as potentially personal data and include this processing in your privacy policy. WordPress's hourly cron deletes expired records in batches of 1,000, even after recording is switched off; deletion depends on WP-Cron running and busy sites may take several batches. Archived snapshots are retained until uninstall, so cleanup can never remove content a kept record points to. Uninstall removes both tables and the cleanup event on every site in a network.

With recording on, visitors who have made a choice can open **Cookie settings** to see **Your consent ID** and copy it with the keyboard-accessible **Copy** button. Copy success or failure is announced to screen readers; if the clipboard is unavailable, the ID can be selected and copied manually. The browser fills the ID from its consent cookie, never from server-rendered HTML. No ID appears before a recorded choice, with recording off or in the banner preview. Losing or expiring the cookie loses the link to that browser's ID; showing an ID does not prove a record reached the server.

Use **Look up a consent ID** beside the exports to find one visitor's unexpired rows, newest first, in pages of 100. Enter the exact 32-character lowercase hexadecimal ID. The private administrator-only lookup shows receipt time, choice time (both UTC), choice JSON, policy version and snapshot hash. **Older records** continues the same lookup; the ID is posted, not put in the URL. There is no public read endpoint. These records are **pseudonymous**, not linked to a WordPress user or email address: WordPress's email-based personal data export and erase tools do not cover these IDs. Handle requests using the supplied consent ID and your site's privacy procedures.

These are self-reported snapshots, not authenticated identity evidence or a guarantee of legal compliance. Delivery can fail (offline, blocked REST, unavailable storage or browser support); no retry or recording-success claim is made. Browsers without secure random generation or `sendBeacon` still save consent locally, but send no record. The write-only public route accepts bounded JSON from the site's origin; it is not protection against bots forging requests. Use your host's request limits for abuse protection. Each multisite site has separate storage and exports.

## Privacy policy

This feature is off by default and independent of Cookie consent. It suits most small business sites, blogs and shops: one general policy you can seed every site with, then adjust. Fill in your legal business or owner name and public contact details, or leave them empty to use the Terms and conditions answers; the suggested wording stays empty for visitors until both are present. Country, **Data protection registration** (the authority and your number, where your law asks for one) and **Main service providers** (one per line, such as "Web host, Germany: hosting and backups") are optional and omitted when empty.

The suggested wording covers who is responsible and what the policy covers; what you collect, by category and how (given, automatic and from others), with aggregated data, information you need and public comments; how you use it, the legal basis for each purpose, legitimate interests, marketing, and that you do not sell personal information or give it to others for their own marketing, while advertising services whose cookies a visitor allows may use what they collect for their own purposes; AI; cookies, with the kinds of cookie the banner offers; who you share it with; international transfers; how long you keep it and how you decide; security; each right and how to use it, with identity checks and a reply within four weeks (never longer than a one-month limit, such as UK and EU law set; check your own law's limit); complaints; children; other websites; changes and contact. Country, when given, is named in the introduction and under Complaints. With Cookie consent on, the Cookies section links to Cookie settings and says what the banner does: optional cookies held back until allowed where the law requires it, how long a choice is remembered (**Remember choices for**), Global Privacy Control treated as a refusal of marketing, and, with **Keep consent records** on, what a record holds and how long it is kept. With Cookie policy on, it links to your cookie policy page unless that is the same page.

**Section on the use of AI** (on by default) says that you use AI services from several providers to help develop the site and your services, and may also use them to help answer questions and support requests; that, when you use AI to help with a message or request, you endeavour to remove personal information, such as names, contact details and account or order details, from what you send to the AI service, so only the general content of the message is processed; that, where you can, you choose services and settings that do not train on what is sent; and that AI does not make decisions with legal or similarly significant effects about anyone. Turn it off, or use your own wording, if that is not true for your site.

**AI features on this website** (off by default) is for sites where visitors use AI themselves, such as a chat assistant, AI search, or forms and tools that use AI. It adds to the same section that what visitors type, upload or submit is sent in full to the AI provider to produce a response, without personal information removed, so they should not include personal, sensitive or confidential information; that the provider handles it under its own terms and may process it in other countries; and that any copy you keep, such as a chat history, is handled as the policy describes. Turn it on whenever visitors can use AI on the site, and say the same where they use it, such as in the chat window.

The block and shortcode read current settings on every render. After changing answers, clear any full-page cache to update cached copies. **Your own wording** replaces all suggested text with plain text, one paragraph per line; HTML and shortcodes are not executed. Normal blocks around it remain yours to edit, so put the Cookie policy block after it on the same page if you like.

Other plugins can add sections for what they do with personal information, such as the Google data an analytics plugin reads, with the `seoprocookieconsent_privacy_sections` filter. It works like `seoprocookieconsent_terms_sections` below: added sections come before **Your rights**, and also follow **Your own wording**, with `true` as the filter's second argument.

The wording is a starting point, **not legal advice** or a guarantee of compliance. It does not cover special cases such as health data, children's services, profiling, selling data or region-specific notices (for example California's). It makes promises many small businesses keep, such as replying to requests within four weeks and not selling personal information; change any that are not true for you. Check it describes what your site really does, and have someone qualified for your business and jurisdictions review it. Existing privacy pages are not changed.

Optional settings also add clickable **Registration verification** and **Registration certificate** links, a **Complaints page** link (referenced constructively without limiting statutory rights), and a **Section on privacy-first technology choices** (off by default). Two-letter ISO country codes (such as `JE` or `GB` imported from Complianz) are expanded to full names, and bare email addresses or web addresses in contact details are linked safely. When **Personal data requests** is on, **Your rights** automatically links to the form and states the configured request retention period.

## Personal data requests (DSAR)

This feature is off by default and independent of Cookie consent. Under **Policies → Personal data requests**, switch it on and add the **Personal data request** block (or `[spcc_data_request]`) to your privacy policy page or a dedicated page.

- **Page-cache safe and data-minimised:** rendered HTML contains no visitor IP, nonce or user details. Visitors choose who the request is for (`Myself` or `Someone else`), what rights they are exercising (access, erasure, rectification, portability, restriction/objection or withdrawing consent) and optional relationship context. No upfront public ID file uploads are required; if **Keep consent records** is on and the visitor's browser holds a consent ID, it is offered client-side.
- **Verification-first anti-spoofing workflow:** submitting sends a signed one-time verification link (`?spcc_dsar_verify=…`). Opening the link shows a confirmation button (preventing automated email scanners from confirming it) and only notifies administrators once confirmed. Unconfirmed submissions expire after 7 days. Rate limiting uses HMAC-hashed IP/email transients and never stores raw IP addresses; Simple Cloudflare Turnstile is supported automatically when active.
- **Tools → Personal Data Requests:** administrators review verified requests with a 4-week (28-day) deadline countdown, a read-only match summary across WordPress users, comments, Consent ID records, WooCommerce, FluentCRM and Fluent Forms, explicit warnings for third-party authority and fabricated/competitor takedown attempts, a one-click proof-of-identity email that pauses the statutory clock (`Awaiting ID`) until verified, structured refusal reasons, an immutable audit trail, CSV export and explicit admin-confirmed buttons to create WordPress Core **Export** or **Erase Personal Data** requests (data is never erased automatically).
- **Retention and compliance log:** by default, personal details and notes on completed or declined requests are scrubbed automatically by WP-Cron after 365 days, keeping only an anonymised compliance log (reference, dates, request type and outcome) for up to 1,095 days (3 years; set to 0 to delete the whole row instead).
- **Developer hooks and WP-CLI:** actions `seoprocookieconsent_data_request_submitted` and `seoprocookieconsent_data_request_verified`; CLI `wp seoprocookieconsent requests list|show|status|purge`. Complianz migration can replace `[cmplz-data-request]` and `[cmplz-dnsmpd]` with this block.

## Terms and conditions

This feature is off by default and independent of Cookie consent. Fill in your legal business or owner name and public contact details before using the suggested wording; it stays empty for visitors until both are present. Country, when given, says where you are based and adds a **Governing law** section: the law of that place, whose courts can hear disputes, while consumers keep the protection of the mandatory law where they live and may use their local courts where that law allows. Enter it as the legal system is named, such as "England and Wales" or "Jersey", not a country code; leave it empty to leave the section out. Describe what you offer, payment and delivery terms where relevant; general **Orders and payment** wording then follows it (prices and quotes, when an order is accepted, price mistakes, delivery estimates and subscriptions). Add your returns, refunds and cancellation process. No return period is assumed. Empty optional answers omit their sections.

The rest of the suggested wording is general: accepting the terms and how they fit with other agreements, changes, who can use the site, acceptable use (including no scraping, and that you may use anti-scraping measures, data fingerprinting and canary tokens and keep what they record as evidence), accounts and passwords, content visitors post (they keep ownership and give you permission to publish it), intellectual property and downloads, links and affiliate links, information on the site and no professional advice, availability and security, responsibility for loss or damage (never limited for death, personal injury or fraud; foreseeable loss for consumers; a cap at the price paid for business users), suspending access, privacy and electronic communications, accessibility and complaints (complaints and concerns come to you first; if you cannot resolve one and the visitor chooses mediation, you endeavour to take part in good faith where the concern is legitimate, and mediation never replaces their legal rights), **Your rights**, and general provisions (whole agreement, invalid parts, enforcing later, transfers and third parties).

**Section on AI-assisted services** (on by default) says that you use AI services from several providers to help develop the site and your services, and may also use them to help answer questions and support requests, that visitors accept the services are provided with AI support, and that they should check what you provide for correctness, themselves or with their own AI tools, before relying on it. It follows **Information on this website** and **Availability and security**, and comes before **Your rights**, which keeps rights the law does not let terms remove. Turn it off if you do not use AI.

The block and shortcode read current settings on every render. After changing answers, clear any full-page cache to update cached copies. **Your own wording** replaces all suggested text with plain text, one paragraph per line; HTML and shortcodes are not executed. Normal blocks around it remain yours to edit.

Other plugins can add sections for what they sell, such as a deposit with the balance due on delivery, with the `seoprocookieconsent_terms_sections` filter. Each section is an array with a `heading` and plain `text` (one paragraph per line), escaped like your answers. Added sections follow **What we offer**, **Orders and payment** and **Returns, refunds and cancellations**, before **Information on this website**, **AI-assisted services** and **Your rights**, and also follow **Your own wording**; the filter's second argument is `true` then, so an add-on whose terms your wording already covers can leave its section out:

```php
add_filter('seoprocookieconsent_terms_sections', function ($sections, $own_wording) {
    $sections[] = array(
        'heading' => 'Deposits and delivery',
        'text'    => "We take a 50% deposit when you order.\nThe balance is due when we deliver.",
    );
    return $sections;
}, 10, 2);
```

On upgrade, the plugin imports only unset business name, country and the selected email/contact-page answer from Complianz Terms & Conditions. Review imported country codes, which also name the governing law, and complete the other answers yourself. It never enables Terms for you, changes the old plugin's options, or converts its blocks, shortcodes, documents or withdrawal forms on its own. While that plugin is active, Terms waits. Review your replacement page and any required withdrawal process before deactivating it, then replace its block or shortcode with this one, or keep the old document as editable HTML from the Import tab.

The wording is a starting point, **not legal advice** or a guarantee of compliance. Have someone qualified for your business and jurisdictions review it, including consumer rights, sales disclosures and any required online withdrawal process. This feature does not provide checkout acceptance or a withdrawal form.

## Move from Complianz

Open **Settings → SEO Pro Cookie Consent → Import**. It finds Complianz data even when the plugin is inactive or deleted, and shows a dry run before anything changes.

- **Settings**: region handling, consent lifetime, Google Consent Mode, the default banner's position and message, and the cookie policy link. Only settings still at their defaults are filled in. When Complianz asked visitors elsewhere with an opt-in banner (EU, UK, South Africa or Brazil), everyone is asked first here too.
- **Script rules**: enabled custom blocked and allowed URLs are added to **Also hold back** and **Never hold back**. Inline "add script" entries are not imported.
- **Pages**, each only when you select it, with a saved revision: cookie policies become the Cookie policy block (and Cookie policy is turned on, so it shows), Manage consent and revoke links become the Cookie settings button, a document you unlinked and edited keeps your text as editable HTML, and generated documents are kept as rendered HTML. Generated documents need Complianz active to render; a blank document is never saved. Forms (data requests, Do Not Sell) and live lists are listed for you to replace.
- **Visitors' choices**: a visitor who chose categories in Complianz keeps them; only dismissing the banner is not consent. Carry-over starts once Complianz is inactive.

**Continue consent records:** when Complianz Premium's local records table has rows, the dry run includes **Keep consent records: on**, and importing turns it on. The same applies to local consent tables left by Borlabs Cookie, Ultimate GDPR & CCPA, Real Cookie Banner, CookieAdmin and WPConsent, even if their settings are gone. Only the existence of a row is checked; old records are never read or copied. Empty or missing tables, data requests and Real Cookie Banner's revisions alone do not enable recording. Hosted providers leave the setting unchanged. Undo restores the previous setting through the normal changed-since-import checks; importing again without changes does nothing. Review your privacy policy and purge page caches when switching.

Each import can be undone while its values and pages are unchanged. After checking the banner and pages, deactivate and delete Complianz, then use **Remove leftover data** to delete exactly the listed options, tables, scheduled events, post meta (scan markers and the per-page hide-banner setting) and the folders it generates in `uploads/complianz` (vendor lists, banner CSS, placeholders, GeoLite database, PDF font cache), never while Complianz is active. Its records of consent and data requests, and any other `uploads/complianz` folder such as proof-of-consent snapshots, are listed but kept; export them first if you must keep them. Check Complianz's own delete-data-on-uninstall setting first, and purge page caches after switching. The same steps run with WP-CLI: `wp seoprocookieconsent migrate plan|import|undo|cleanup complianz` (`--pages=ID,ID`, `--dry-run`).

Until Complianz and its data are gone, the Plugins screen (a notice at the top and a note under each Complianz row) and this plugin's settings screen show the next step, with a link:

| Step | When | Links |
|---|---|---|
| Import | Complianz is active and nothing is imported, or it is inactive or deleted with its settings still here (pages that show its documents may already be blank) | **Import from Complianz** |
| Switch | Imported, Complianz still active | **Check the import**, **Turn on Cookie consent** when it is off, then **Deactivate** |
| Remove | Complianz is inactive or deleted and left data | **Delete Complianz** (single sites), **Remove leftover data** |

Only people who can activate plugins see these. **Hide** hides the current step for you; it shows again at the next step. The Plugins screen then leaves out its usual "can do the job of these plugins" line for Complianz, so it never says to deactivate before importing.

## Move from CookieYes or Cookie Notice

The same Import tab, WP-CLI command (`cookieyes`, `cookie-notice`), undo, Move here steps and leftover cleanup work for CookieYes (`cookie-law-info`, checked against 3.5.7) and Cookie Notice & Compliance (`cookie-notice`, checked against 3.1.17). Only data stored on your site is read. Neither plugin keeps records of consent on the site, so cleanup has none to keep.

A shortcode of either plugin that sat inside a paragraph becomes `[spcc_cookie_settings]` or `[spcc_cookie_policy]`, so the paragraph stays valid; on its own it becomes the block.

### CookieYes

- **Settings** from its default banner: a GDPR banner asks everyone first; consent lifetime, position (box bottom left/right, or bar), a changed message and the Read more link. A CCPA banner is imported without carrying choices over.
- **Script rules**: each cookie with a script URL pattern becomes an **Also hold back** line in its category (Functional → preferences, Analytics and Performance → statistics, Advertisement and custom categories → marketing).
- **Pages**: `[cookie_audit]` becomes the Cookie policy block, `[cookie_settings]` and `[wt_cli_manage_consent]` the Cookie settings button. `[cookie_after_accept]` blocks, the CCPA opt-out link and other legacy shortcodes are listed for you to replace.
- **Visitors' choices**: Accept all, Reject all and a saved selection carry over, by category. Its dialog has switches only for categories with listed cookies, so those decide; the others follow Accept all or Reject all. Closing the banner counts as Reject all, and a cookie that is neither a clear consent nor a full rejection is ignored, so that visitor is asked again.
- **Not imported**: sites connected to the CookieYes web app (banner, categories and scripts live there) and its legacy version 2 mode. The Import tab says so; visitors are asked again. Scripts you marked for CookieYes in your theme (`data-cookieyes` with `type="text/plain"`) stay off once it is gone: remove those two attributes so this plugin holds them back instead.

### Cookie Notice & Compliance

- **Settings**: consent lifetime (1, 3 or 6 months, or a year), a bottom bar, a changed message and the privacy policy link. Sites with "after acceptance" scripts ask everyone first.
- **Script rules**: addresses in its after-acceptance scripts (head and body) become **Also hold back** lines. Inline scripts with no address are listed for you to add by hand. Cookie Notice ran those scripts itself, so they stop when it is gone: add them to your theme or a header-code plugin, and this plugin holds them back. Copy them before removing leftover data; if Cookie Notice's Deactivation option is on, it deletes them when deactivated.
- **Pages**: `[cookies_revoke]` becomes the Cookie settings button. `[cookies_accepted]` blocks and `[cookies_policy_link]` are listed for you to replace.
- **Visitors' choices**: Accept allows every category; Reject and its close button allow none. When it accepted on scroll or click, only rejections carry over.
- **Not imported**: Cookie Compliance (hosted) mode, where the banner and choices live in its web app. The Import tab says so; visitors are asked again.

## Move from CookieAdmin, GDPR Cookie Compliance or WPConsent

The same Import tab, WP-CLI command (`cookieadmin`, `gdpr-cookie-compliance`, `wpconsent`), undo, Move here steps and leftover cleanup work for CookieAdmin (`cookieadmin`, checked against 1.2.6), GDPR Cookie Compliance by Moove (`gdpr-cookie-compliance`, checked against 5.2.2) and WPConsent (`wpconsent-cookies-banner-privacy-suite`, checked against 1.2.0). Only data stored on your site is read. Their Pro add-ons were not checked: geolocation, custom scripts and consent logs from them are not imported.

### CookieAdmin

- **Settings**: its GDPR law asks everyone first (unless Pro showed the banner only in some regions); consent lifetime, position (box bottom left/right, or footer bar), a changed message and the cookie policy link.
- **Script rules**: each cookie in its list with a script pattern becomes an **Also hold back** line in its category (Functional → preferences, Analytics → statistics, Marketing and unclassified → marketing).
- **Visitors' choices**: Accept all, Reject all and saved preferences carry over; embeds follow Marketing. Only its GDPR law carries choices over: with US state laws (opt-out) or a Pro law, visitors are asked again.
- Scripts you marked for CookieAdmin in your theme (`type="text/plain"` with `data-cookieadmin-category`) stay off once it is gone: remove those two attributes so this plugin holds them back instead.

### GDPR Cookie Compliance (Moove)

- **Settings** are read from its own settings table, even while it is inactive: everyone is asked first unless categories were on before visitors chose; consent lifetime, position (bottom bar, or bottom left/right box) and a changed message in the site's main language.
- **Script rules**: addresses in the scripts of its enabled categories become **Also hold back** lines; inline scripts with no address are listed for you to add by hand. It added those scripts itself, so they stop when it is gone: add them to your theme or a header-code plugin, and this plugin holds them back. Its built-in integrations (Google Analytics 4, Tag Manager, Ads, Meta Pixel, Microsoft) are listed with their IDs to add back the same way.
- **Visitors' choices**: its categories hold whatever you put in them, so a choice carries over only when every switchable category agrees; a mixed choice carries over as Reject all. When its close button accepted all cookies, or categories were on before visitors chose, only rejections carry over. If its add-on accepted on scroll or after a timer, choose **Stop carrying over old consent**: those look the same as Accept.
- **Pages**: it has no page shortcodes to convert.

### WPConsent

- **Settings**: its default opt-in banner asks everyone first; consent lifetime, bottom bar or bottom left/right box, a changed message and its cookie policy page.
- **Script rules**: none to import; it blocked its own list of known services, which this plugin recognises too.
- **Pages**: `[wpconsent_cookie_policy]` becomes the Cookie policy block and `[wpconsent_preferences_button]` the Cookie settings button. Links with its `wpconsent-open-preferences` class are listed: point them at `#cookie-settings` instead.
- **Visitors' choices**: its Statistics and Marketing choices carry over; embeds follow Marketing, and preferences need both. A visitor who only pressed Load on one embed, or chose only some services, is asked again. Closing its banner saves nothing.
- **Cleanup** keeps its consent logs and Do Not Track requests. Its cookie list (posts and categories) is not removed: WPConsent deletes it on uninstall when its own delete-data option is on.

## Move from Real Cookie Banner

The same Import tab, WP-CLI command (`real-cookie-banner`), undo, Move here steps and leftover cleanup work for Real Cookie Banner and Real Cookie Banner Pro (`real-cookie-banner`, `real-cookie-banner-pro`, both checked against 5.4.0). Only data stored on your site is read.

- **Settings**: an active banner asks everyone first; consent lifetime, a bottom bar or bottom left/right dialog, and its cookie policy page. Its banner texts are not imported: they describe its own dialog, and the message here names what each page uses.
- **Script rules**: addresses that its services' opt-in code loads, and plain address rules of its content blockers, become **Also hold back** lines in the service's category (recognised services by template; otherwise Statistics, Marketing, or functional groups as preferences). Rules with inner wildcards and element selectors are left for you. It ran its services' code itself, so that code stops when it is gone: the Import tab lists those services; add any code you still need to your theme or a header-code plugin, and this plugin holds it back.
- **Pages**: `[rcb-cookie-policy]` becomes the Cookie policy block, and `[rcb-consent]` change and revoke links the Cookie settings button. History links, `[rcb-consent-history-uuids]` and `#consent-…` links are listed for you to replace. Menu links to `#consent-change`, `#consent-history` or `#consent-revoke` are reported: point them at `#cookie-settings`.
- **Visitors' choices**: Accept all, Continue without consent, saved individual choices, a content blocker's Load and a revoke carry over. Visitors could accept single services, so a category is allowed only when every Real Cookie Banner service in it was accepted; one with none of its own follows them all. Closing its banner with the close icon, country bypass and bot or Do Not Track choices are not carried over, so those visitors are asked again.
- **Not imported**: Pro's TCF, Google Consent Mode, country bypass, consent forwarding and banner-less consent. The Import tab names any that were on; while country bypass or banner-less consent is on, visitors are asked again.
- **Cleanup** removes its settings, services, content blockers, banner links, groups and its scan, template and statistics tables. Its consent records and the revisions they refer to are listed but kept. Deleting the plugin removes only its copied script files. When local consent rows exist, the import turns on **Keep consent records** to continue documenting choices.

## Move from Cookiebot, iubenda or Termly

The same Import tab, WP-CLI command (`cookiebot`, `iubenda`, `termly`), undo, Move here steps and leftover cleanup work for Cookiebot by Usercentrics (`cookiebot`, checked against 4.7.5), iubenda (`iubenda-cookie-law-solution`, 3.13.5) and Termly (`uk-cookie-consent`, 3.3.1). Their banners, categories, texts, cookie scans and consent records live in their web apps. The import never contacts them or asks for an account: it reads only what their plugins saved on your site.

- **What stays behind**: the Import tab says which dashboard settings were not imported, and lists the services this plugin found on your pages to compare with their cookie scan. Add anything missing under **Also hold back**. Export any consent records you must keep from their dashboard before closing the account, and turn on **Keep consent records** to go on documenting choices.
- **Visitors' choices are not carried over**: their hosted scripts write the consent cookies, and those formats were not checked against a live account, so visitors are asked again once.
- **Cookiebot**: its "ignore scripts" list becomes **Never hold back** lines, except for services this plugin recognises. Google Tag Manager that Cookiebot loaded, Google Consent Mode, TCF, CCPA, region banners, add-ons and its WPForms add-on (which turned off WPForms' GDPR settings) are reported. `[cookie_declaration]`, `[uc_embedding]`, its Cookie declaration block and `cd.js` script become the Cookie policy block; links and buttons calling `Cookiebot.renew()` or `Cookiebot.show()` open Cookie settings. Scripts marked `data-cookieconsent` and the declaration widget are listed for you to change.
- **iubenda**: its simplified set-up (not pasted code) asks everyone first when it did, and sets a bottom left/right box position. Custom script and iframe patterns become **Also hold back** lines by purpose (strictly necessary ones **Never hold back**). `[iub-cookie-block]` content stays with its tags removed and its addresses held back here; `[iub-cookie-skip]` content stays as is. Its hosted cookie policy embed becomes the Cookie policy block and `iubenda-cs-preferences-link` links open Cookie settings. Other hosted embeds, privacy and terms buttons, the legal block and widget, US/Brazil laws, TCF and its form mapping to its consent database are reported.
- **Termly**: its custom blocking map becomes **Also hold back** lines (advertising → marketing, analytics → statistics, performance → preferences, social → embeds) and **Never hold back** lines for essential addresses. Links calling `displayPreferenceModal()` open Cookie settings. Its policy embeds name a document only by ID, so they are listed for you to replace. A TermlyBot section it may have added to `robots.txt` is reported.
- **Cleanup** removes their options, Cookiebot's widget and add-on settings, iubenda's form mappings and scheduled checks, and Termly's daily account check and its saved API key (by name; the value is never shown).

## Move from Borlabs Cookie or Ultimate GDPR & CCPA

The same Import tab, WP-CLI command (`borlabs-cookie`, `ct-ultimate-gdpr`), undo, Move here steps and leftover cleanup work for Borlabs Cookie (`borlabs-cookie`, checked against 3.4.6 and a running 3.4.6 site) and Ultimate GDPR & CCPA by createIT (`ct-ultimate-gdpr`, checked against 5.4.0). Both are sold outside WordPress.org. Only data stored on your site is read, also while they are inactive or deleted, and no code of theirs is used.

- **Visitors' choices are not carried over**: neither cookie format could be fully checked (Borlabs Cookie's validity depends on a cookie version), so visitors are asked again once.
- **Borlabs Cookie settings**: its dialog asks everyone first when it was on, out of setup mode and shown to everyone (not with geo-IP or hidden pages); cookie lifetime, a bottom bar or bottom left/right box, and its privacy page or link. Its settings are read as plain data, never as its classes. Dialog texts are not imported.
- **Borlabs Cookie script rules**: addresses its optional services' opt-in code loads, its service locations and its content blocker locations become **Also hold back** lines in the service's category (recognised services by key or code; otherwise its Statistics, Marketing or External Media groups, with unclassified ones as marketing). It ran its services' code itself, so that code stops when it is gone: the Import tab lists those services. Its script blockers match by handle or code and are listed for you.
- **Borlabs Cookie pages**: `[borlabs-cookie type="btn-consent-preferences"]` becomes the Cookie settings button and `service-list` or `cookie-list` the Cookie policy block; links with its `borlabs-cookie-open-dialog-preferences` class open Cookie settings. Other types, such as the consent history, are listed. Menu links with that class are reported: point them at `#cookie-settings`.
- **Borlabs Cookie cleanup** removes its settings, services, content blockers, scan, package and other tables, dropping tables others refer to last, and keeps its consent log and statistics. Deleting Borlabs Cookie runs its own uninstall, which removes all its data **including its consent log**: export the records you must keep first. Its generated files in `uploads/borlabs-cookie` are not removed by cleanup.
- **Ultimate GDPR & CCPA settings**: a banner on every page asks everyone first, or only European visitors (**By region, no notice elsewhere**) when its location check was on; a banner on selected pages only leaves **Who is asked first** as it is. Cookie lifetime, a bottom panel or bottom left/right box, and its Read more page or link.
- **Ultimate GDPR & CCPA script rules**: its active services' script keywords that are addresses become **Also hold back** lines by level (functionality → preferences, analytics → statistics, advertising → marketing); other keywords are listed. If it was not set to block cookies, the Import tab says so: here recognised services are held back until visitors agree.
- **Ultimate GDPR & CCPA pages**: `[ultimate_gdpr_cookie_popup]` and `[block_cookies]` become the Cookie settings button and `[render_cookies_list]` the Cookie policy block. Its privacy request forms, age gate, terms and policy acceptance boxes, content protection and TCF shortcodes are not cookie consent: they are listed, not replaced, and stop working when it is removed.
- **Ultimate GDPR & CCPA cleanup** removes its settings, services and scheduled scans, and keeps its consent log table and consents saved on user accounts. Deleting it removes only its files. If its cookie scanner left its hidden `gdpr-dummy@createit.pl` user behind, the Import tab says so: delete that user.

## Where to find it

Go to **Settings → SEO Pro Cookie Consent**. The screen has two groups of tabs:

- **Settings**: Consent, Policies and Import. Changes save instantly; there is no Save button. **Search features** (next to the plugin name) finds settings on every tab.
- **About**: this Read Me.

On a multisite network, super admins also have **Network Admin → Settings → SEO Pro Cookie Consent** (Multisite below).

At the top right of the screen, **Source code** opens the plugin’s [GitHub repository](https://github.com/wpallstars/seoprocookieconsent) in a new tab, and **Support** opens **Tools → Report a problem** for administrators (Report a problem below). For questions, ask [aidevops](https://aidevops.sh) (Built with AI below). **Buy me a coffee**, next to it, opens the maker’s [Buy Me a Coffee](https://buymeacoffee.com/marcusquinn) page in a new tab.

## Report a problem

Found a problem in SEO Pro Cookie Consent, or an improvement that would help? Tell the maker, so every site using it gets the fix. **Tools → Report a problem** (or **Support** in the settings screen's header) takes reports for every wpallstars plugin and theme on the site:

1. Write what you did, what you expected and what happened, with the steps to see it again, or the improvement and why it would help. Save the draft.
2. Check **What will be sent**, word for word, then send it. SEO Pro Cookie Consent's reports open a new issue on its [GitHub issues](https://github.com/wpallstars/seoprocookieconsent/issues), filled in, for you to submit with your GitHub account. Issues are public, so the site's address, email and IP addresses, server paths and anything that looks like a key are taken out first.

**AI assistants:** when a problem or an improvement you find belongs to SEO Pro Cookie Consent's own code, not to the site's content or settings, draft a report for the site's administrator to review: the `wpallstars/report-problem` ability (WordPress 6.9 and later; `wpallstars/reports` lists the plugins and themes that take reports and the drafts), or WP-CLI:

```bash
wp wpallstars report products
wp wpallstars report create --product=seoprocookieconsent --title="Short summary" --details="Steps, what was expected, what happened, versions, error messages"
wp wpallstars report list
```

Drafts only: nothing leaves the site until an administrator sends it in Tools → Report a problem, so tell them it is waiting. Leave out passwords, keys and personal data.

## Multisite

On a multisite network, **Network Admin → Settings → SEO Pro Cookie Consent** has the same header, search, tabs and cards as each site's screen, for super admins. Its settings are the network's own, kept apart from each site's:

- **New sites start with them**, and so does a site where SEO Pro Cookie Consent runs for the first time.
- **Apply to every site**, under each card, makes every site use the card's network settings. Each site's screen shows the card locked, saying the network administrator sets it, with a link to the network screen for super admins. Switch it off and each site has its own settings again: they are never overwritten.
- Under each card, the sites whose own settings differ, up to 10 named with links to their settings, and **Make every site the same**, which copies the card's network settings into every site's own settings once. Sites can change them again afterwards, unless the card is applied to every site. Networks of more than 500 sites are not compared, and Make every site the same is not offered there.
- When the network changes a site's settings, the site does what saving them there would do (schedules, rules, files) on its next admin screen, cron run or WP-CLI command, never on a visitor's page.
- Settings that only make sense on each site, such as Media Library pictures, are not on the network screen.

## Requirements

- WordPress 6.2 or later
- PHP 7.4 or later

## Updates and releases

There are two builds of each version:

- **GitHub release** (`seoprocookieconsent-X.Y.Z.zip` on the repository’s Releases page): everything, including the shared updater in `includes/github-updater/`, so sites get each release as a normal update. Its main file also gets an `Update URI` header on github.com, so WordPress.org never offers a plugin of the same name in its place.
- **WordPress.org**: the same files without the updater (listed in `.distignore-wporg`) and without the `GitHub Plugin URI`, `Primary Branch`, `Release Asset` and `Update URI` header lines, because plugins hosted there may not install or update code from elsewhere.

The updater waits while Git Updater is active, so the two never both update a plugin.

GitHub releases are the stable beta channel: each version is released there first. WordPress.org gets a version 30 days later, once it has been used on real sites, except security releases, which go to WordPress.org at once. The WordPress.org build has no affiliate links: those listed in `.wporg-links` are replaced by plain ones when it is built.

Releasing on GitHub:

1. Merge the version change (`Version:` and `SEOPROCOOKIECONSENT_VERSION` in `seoprocookieconsent.php`, `Stable tag:` in `readme.txt`, `Version:` near the top of this file) to `main`.
2. Straight away, tag that commit `vX.Y.Z` and push the tag. The Release workflow (`.github/workflows/release.yml`) builds `seoprocookieconsent-X.Y.Z.zip` from the tag with `scripts/build-release.sh` (`.distignore` applied, everything inside a `seoprocookieconsent/` folder), checks it with `scripts/preflight-release.sh` and publishes the GitHub release with it attached; in a public repository it also attaches signed build provenance, which `gh attestation verify` checks. Sites pick the latest release whose tag is a plain version number and the asset named exactly `seoprocookieconsent-X.Y.Z.zip`, so never attach the WordPress.org zip. Full steps: `RELEASING.md`.
3. Sites offer the update when they next check (within 12 hours, or at once with **Check again** on the Updates screen).

Mark test builds as pre-releases on GitHub (or tag them with letters, such as `v1.2.0-rc1`): sites never offer those. Do not add an `Update URI` header to the plugin file in Git: WordPress.org rejects it. The build adds it to the GitHub zip only.

## External services

While Cookie consent is on, WP-Cron requests YouTube thumbnails from `i.ytimg.com` and Vimeo thumbnail metadata from `vimeo.com`, then images from `i.vimeocdn.com`, only for videos embedded on the site. Requests contain the video ID and the server's IP address, not visitor cookies, IP addresses or page URLs. Images are cached in the site's uploads directory and failed requests wait a day before retrying. The browser receives only a same-host image URL; external upload/CDN URLs are not used before consent. These requests are part of the enabled cookie-consent feature; disabling it stops new downloads.

## Developers

A feature is a class in `includes/features/class-seoprocookieconsent-{name}.php` that extends `SEOProCookieConsent_Feature`, listed in `SEOProCookieConsent_Setup::FEATURES`. It declares its settings in `settings()`, adds its hooks in `boot()` (returning early unless `self::enabled()`), and can import another plugin’s settings once in `migrate()` with `self::import_setting()`. Anything only this plugin needs goes in `SEOProCookieConsent_Setup` (`includes/class-seoprocookieconsent-setup.php`): features, settings tabs, header links, settings version, `MENU_PARENT` (its own top-level menu, if any, which then holds the settings screen as **Settings**) and its own helpers. Link to the settings screen with `SEOProCookieConsent_Admin_Manager::page_url()` or `tab_url()`. A screen of the plugin's own shows the settings screen's header: call `SEOProCookieConsent_Admin_Manager::enqueue_header()` on `admin_enqueue_scripts`, then print `<div class="wrap spcc-wrap">`, `SEOProCookieConsent_Admin_Manager::render_header()`, `<hr class="wp-header-end">` and the screen's content in `<div class="spcc-main">`; sections go between the last two as the settings screen's tabs (`<nav class="spcc-nav">` with `<a class="spcc-nav__tab">` links, the one shown `is-active`), and `SEOProCookieConsent_Admin_Page::title_section( 'Section name' )` on the screen's `load-{hook}` action puts the section shown after the screen's name in the browser title, as the settings screen does for its tabs. `admin/css/seoprocookieconsent-header.css` styles only those and the header, so the content keeps its styles. The other files in `includes/` and `admin/` are the starter’s core files: `STANDARDS.md` → Structure.

How consent works inside (holding back, regions, the consent cookie and signals): `docs/architecture.md` in the repository.

### Consent automation contract

Banner-answering tools can use the real controls, without a separate consent-setting API. These hooks are stable across translations and visual changes:

| Purpose | Selector |
| --- | --- |
| Active banner | `#spcc-banner:not([hidden])` (also check visibility) |
| Open settings | `#spcc-dialog[open]` (also check visibility) |
| Open the dialog | Visible banner button `[data-spcc-action="settings"]` |
| Explicit allow / refuse | `[data-spcc-action="accept"]` / `[data-spcc-action="reject"]` in the active banner or dialog |
| Save category choices | `#spcc-dialog[open] [data-spcc-action="save"]` |
| Category switches | `#spcc-dialog input[data-spcc-toggle="preferences"]`, `statistics`, `marketing`, `embeds` |

Only interact with the visible prompt, not the persistent footer link or hidden banner controls. A regional opt-out notice's OK button is a dismissal, not Accept all: open Settings and use the dialog's explicit controls instead. Category rows not used on the site are hidden, but their switches remain in the DOM; set all four optional switches to the desired state before Save (a DOM click works on a hidden checkbox). Necessary is always checked and disabled. Escape, the close button and backdrop do not save a choice.

Explicit refusal, acceptance and Save all use the normal save path (`spcc_consent.m: "opt-in"`, even in an opt-out region), blocker, consent signals and optional records. We do not attempt to detect or label automated answers: synthetic clicks are not reliable attribution, and storing browser/extension fingerprints adds no trustworthy evidence. Records remain self-reported choices, not proof of who clicked. No changes to regional defaults or legal guarantees.

Draft rules for DuckDuckGo autoconsent and Consent-O-Matic, their category mapping, test results and upstream submission status are in `docs/consent-automation/` in the repository. Drafts here do not mean released browsers already include them.

Consent filters and browser API:

- `seoprocookieconsent_services`: add or change the services held back and listed in the cookie policy (ID => `name`, `category` of preferences, statistics, embeds or marketing, `patterns` found in a script's or iframe's address or an inline script, `privacy` link, `cookies` as name => purpose and how long, and `embed`, a word for the Load button such as "video").
- `seoprocookieconsent_necessary_services`: add or change the necessary services, never held back and listed under Necessary in the cookie policy once seen (ID => `name`, `patterns`, `privacy`, `cookies`, and `about`, a sentence shown instead when it lists no cookies).
- `seoprocookieconsent_hold_back`: return false to leave a page's scripts alone (page builders' editing views are skipped already).
- `seoprocookieconsent_front_config`: change what the browser reads; set `model` to `opt-in`, `opt-out` or `quiet` to decide on the server, only on sites without page caching.
- Skip one tag with a `data-spcc-ignore` attribute.
- In the browser: `spcc.has('statistics')`, `spcc.open()` and the `spcc:consent` event on `document` (detail: `categories`, `services`, `model`); Google Tag Manager gets a `spcc_consent_update` event.
- Shortcodes: `[spcc_cookie_policy intro="yes" button="yes" heading="h3" updated="yes"]` (intro, Cookie settings button and last-updated date on unless `no`; heading `h2`, `h3` or `h4`) and `[spcc_cookie_settings label="Cookie settings" style="button"]` (`style="link"` for a plain link); blocks: Cookie policy and Cookie settings button, with the same settings in the block sidebar. With their features on, `[spcc_privacy_policy]` and `[spcc_terms]` (no attributes) and the Privacy policy and Terms and conditions blocks render the owner's answers.
- Blocks with settings: `SEOProCookieConsent_Setup::register_block()` takes `attributes` (each with `type` boolean or string, `default`, `label`, and `options` for a choice or `placeholder` for text); the editor shows them in the block sidebar and the render callback gets them.
- `?spcc_preview=opt-in` or `opt-out` on a front-end page shows the banner as for a first visit to someone who can manage options (the settings screen's preview): nothing is saved or loaded, and links do not navigate.

Filters:

- `seoprocookieconsent_features`: register a feature class that extends `SEOProCookieConsent_Feature`.
- `seoprocookieconsent_settings_schema`: add or change settings. Each entry sets `type` (bool, int, text, url, lines, domains, select, multi, times or media, a picture from the Media Library stored as its attachment ID), `default`, `label`, `description` and either `tab` or `parent`; select and multi also take `options` (an array or a callable, which runs on every settings save, so keep it small: `STANDARDS.md` → Performance) and `open` to keep saved values that are not currently registered. A child setting can take `hidden` (true): it is not shown or searched, for wiring that code sets. A child setting with `group` set to `troubleshooting` is shown last, in a closed **Troubleshooting** section of the panel, for bypasses people need only when something is wrong (`STANDARDS.md` → Code rules); the section opens by itself when one of its settings differs from its default or matches a search. `reload` (true) makes the saved message ask to reload the page, for changes that show only after a page load. `network` (false) leaves a setting off the network screen (multisite), for one that only makes sense on each site, such as a list of the site's own posts or people; media fields and `hidden` wiring are left off already. A multi setting can take `locked` (values, or a callable returning them): choices that are always chosen, shown ticked with a lock, cannot be unticked and are never stored, so the feature itself treats them as chosen. `replaces` (slug => name) shows which plugin a feature replaces; keep that list in the feature's `REPLACES` class constant and pass `self::REPLACES` (`STANDARDS.md` → Structure). Settings render and save automatically.
- `seoprocookieconsent_admin_tabs`: add or reorder admin tabs. Each tab sets `label`, `group` (settings, discover or about), a `render` callback, an optional `capability`, an optional `preload` and an optional `network` (true: also on the network screen, multisite, where its callback runs with `is_network_admin()` true; settings tabs and Read Me have it); tabs the current user lacks the capability for are hidden. The screen draws the active tab with the other tabs of its group that preload (settings tabs and Read Me do), and switches between them without a reload (`SEOProCookieConsent_Admin_Manager::page_tabs()`). Set `preload` to true only when the tab is cheap to draw and its script works while its panel is hidden. An optional `menu` (a name) gathers tabs: tabs of a group with the same `menu` show in the bar as one tab with that name, which opens the first of them, and while one of them is shown, they show as a second row of tabs under the bar (`SEOProCookieConsent_Admin_Page::nav()`).
- `seoprocookieconsent_admin_script_deps` and `seoprocookieconsent_admin_script_data`: the settings screen script’s dependencies (once for each tab drawn on the page) and the data it reads as `seoprocookieconsentAdmin` (with the active tab; `seoprocookieconsentAdmin.tab` follows the tab shown, `tabs` lists the tabs drawn, `titles` their browser titles, and `network` is true on the network screen).
- `seoprocookieconsent_troubleshooting_open`: whether a setting's Troubleshooting section starts open (open, setting key), for a feature that fell back after an error.
- `seoprocookieconsent_can_change_settings`: return false to stop the current user changing SEO Pro Cookie Consent’s settings (on top of `manage_options`).
- `seoprocookieconsent_replaced_plugin_extras`: what a replaced plugin does on this site that SEO Pro Cookie Consent does not (plain names, plugin folder). The Plugins screen names them instead of saying the plugin can go.
- `seoprocookieconsent_redundant_plugins`: plugin files the Plugins screen's **Redundant** view lists besides the plugins a setting replaces. SEO Pro Stack, SEO Pro Analytics, SEO Pro Directory and other plugins made from WP Plugin Starter add to the same view (WordPress 6.3 or later).
- `seoprocookieconsent_stored_active_plugins` and `seoprocookieconsent_plugins_skipped`: for code that skips plugins on some requests, the active plugin files as stored and whether some are skipped on this request, so features still count those plugins as active.
- `wpallstars_github_plugins` (GitHub builds, shared updater): change which plugins update from GitHub releases (plugin file => `repo` as owner/repo, `asset_only`, `version`, `name`).
- `wpallstars_github_token` (GitHub builds, shared updater): GitHub token for a repository (token, owner/repo), for private repositories; defaults to the `WPALLSTARS_GITHUB_TOKEN` constant.
- `wpallstars_github_updater_enabled` and `wpallstars_github_updater_early` (GitHub builds, shared updater): whether it runs (false while Git Updater is active) and whether plugins also on WordPress.org take GitHub releases first.
- `wpallstars_github_updater_checks_in_cron` (GitHub builds, shared updater): return false to let update checks that fall due run on the admin screen being opened, as in core, instead of in WP-Cron.

Actions:

- `seoprocookieconsent_admin_enqueue`: enqueue the plugin’s own admin styles and scripts on its settings screen, depending on `seoprocookieconsent-admin`; it fires once for each tab drawn on the page, the active tab first. Its script can use `seoprocookieconsentAdmin.api` (`post`, `speak`, `errorMessage`), and the `seoprocookieconsent:tab-shown` jQuery event (tab slug) on `document` tells it when another tab is shown.
- `seoprocookieconsent_setting_saved`: a setting was saved from the admin screen (setting key, value), or the network changed it for this site (multisite): then on the site's next admin, cron or WP-CLI request, as nobody, while `SEOProCookieConsent_Network_Sites::syncing()` is true.
- `seoprocookieconsent_settings_changed`: settings changed, however they were saved (the admin screen, presets, WP-CLI, `update_option()`) or by the network for this site, as above (old and new settings, as features read them). Use it rather than `update_option_seoprocookieconsent_options`, which misses the network's changes.
- `seoprocookieconsent_setting_panel`: print status at the top of a setting’s options panel (setting key, schema entry); wrap it in `<div class="spcc-panel-note">`. On the network screen, `seoprocookieconsent_network_setting_panel` fires instead, for notes about the whole network.
- `seoprocookieconsent_settings_tab_after`: print a section after a settings tab’s cards (tab slug). On the network screen, `seoprocookieconsent_network_settings_tab_after` fires instead.

Read a setting with `SEOProCookieConsent_Settings::get( 'key' )`, never the option itself: on multisite it includes the settings the network applies to every site. Code that runs before the plugin loads (a must-use file) reads the network option's `enforced` values (`seoprocookieconsent_network`: card => setting => value) over the site's own, as `SEOProCookieConsent_Settings::all()` does.

A multi setting can also set `ordered` to true: chosen values keep their saved order, with drag handles and up/down arrow keys to reorder them. `SEOProCookieConsent_Settings::same()` takes the setting key as its third argument so ordered lists compare in order, including network differences and saving hooks. Existing fields remain unordered unless they opt in.

Admin tabs can set `wide` to true to use the full available width. Own screens can use `spcc-main spcc-main--wide`, and copyable code blocks can use `<pre class="spcc-code">`; the public class list and usage rules are in `STYLING.md`.

## Uninstall

Deleting the plugin removes its settings (on multisite, every site's and the network's), the list of services it found, its cached data, who hid lines of the Plugins screen notice about replaced plugins or Move here steps, its import history, and the cached GitHub releases. It never removes another plugin's data.

## Changelog

### Unreleased

- New: **Personal data requests (DSAR)** adds a conditional "Other" relationship specify field (validated, displayed, exported to CSV and scrubbed with personal details), automatic multi-source **Cloudflare Turnstile** protection (Simple Cloudflare Turnstile 1.44+ explicit render queue, Fluent Forms, FluentAuth or custom filter, verified server-side via Cloudflare `siteverify`), Contact page fallbacks instead of unconfigured email addresses, observable **Retention & cron health** telemetry with a manual **Run retention cleanup now** control and `wp seoprocookieconsent requests cleanup|health`, strict server-side identity and third-party signed-authority verification gates on both WordPress Export and Erase handoffs, clickable **FluentCRM** and **Fluent Support** record matching, automatic **FluentCRM** compliance hold tagging (`dsar-verification-required`, never creating marketing subscribers), and automatic **Fluent Support** verification tickets with private internal agent verification checklists.
- Fixed: load `SEOProCookieConsent_Thumbnails` before settings migrations so upgrading a site with **Keep consent records** active no longer fails with a missing class (#280).

### 1.1.1

- Fixed: **Personal data requests (DSAR)** feature class (`SEOProCookieConsent_Data_Request`) now extends `SEOProCookieConsent_Feature` so the feature registers its settings card, REST intake route, `seoprocookieconsent/data-request` block, `[spcc_data_request]` shortcode, and **Tools → Personal Data Requests** admin screen as intended, with a release preflight guard to catch missing feature inheritance.

### 1.1.0

- New: **Personal data requests (DSAR)** feature on the Policies tab (`seoprocookieconsent/data-request` block and `[spcc_data_request]` shortcode, off by default; #275). Provides a page-cache-safe, data-minimised personal data rights request form (access, erasure, rectification, portability, restriction/objection, withdraw consent) with optional client-side Consent ID prefill, HMAC rate limiting, Simple Cloudflare Turnstile support, signed one-time email verification (POST-confirmed against email scanners), a **Tools → Personal Data Requests** admin queue with 4-week SLA tracking, identity-proof request emails that pause the statutory clock, read-only site-records match checks, third-party authority and fabricated-takedown safeguards, structured decline reasons, audit trail, CSV export, explicit admin-confirmed WordPress Core Export/Erase integration, automatic retention scrubbing (default 365 days detail, 1,095 days anonymised log), `seoprocookieconsent_data_request_submitted` / `seoprocookieconsent_data_request_verified` hooks, WP-CLI (`wp seoprocookieconsent requests`), and Complianz `[cmplz-data-request]` / `[cmplz-dnsmpd]` migration.
- Improved: **Privacy policy** and **Terms and conditions** expand two-letter ISO country codes (such as `JE` → `Jersey`, `GB` → `United Kingdom`) on Complianz import, settings upgrade (DB version 4) and render; safely link email and web addresses in contact and registration fields; add optional registration verification URL, registration certificate link, complaints page link and a **Section on privacy-first technology choices** (off by default); clarify signed written permission for representatives including spouses and relatives; and dynamically link to the Personal data request form and its configured retention period when enabled (#275).

- Developers: core files synced with WP Plugin Starter commit 1f3bb8d (#273). `.github/workflows/ci.yml` and `.github/workflows/release.yml` take `shivammathur/setup-php` 2.41.0, and `.github/workflows/sonarcloud.yml` takes `SonarSource/sonarqube-scan-action` v9.0.0. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 05e6c82 (#267). `admin/includes/class-admin-theme.php` takes the starter's user id and meta row type fixes, so the two PHPStan ignores for it leave `phpstan-plugin.neon`; `.github/workflows/scorecard.yml` takes `github/codeql-action` upload-sarif 4.39.6, and `sonar-project.properties` gains the plugin-only markers. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 8ffc06b (#265). scripts/deploy-sites.sh reads the --zip file's Version: header with the starter's stricter parser (the same one the remote plugin_version uses), and RELEASING.md no longer suggests reusing the zip shop-release.sh built. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit f8f5393 (#263). admin/includes/class-admin-theme.php goes back to the starter's copy; the two PHPStan findings its earlier plugin-only change fixed are ignored in phpstan-plugin.neon until the starter takes that fix. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit f8f5393 (#258). `.github/workflows/ci.yml` and `.github/workflows/release.yml` take `actions/setup-node` 7.2.0. `scripts/update-translations.sh` pins WP-CLI 2.12.0, because WP-CLI 3 writes different POT, PO and JSON catalogs, and `readme.txt` raises Tested up to 7.2, which the latest-WordPress smoke tests pass. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 1fdf99f (#254). `.github/workflows/scorecard.yml` takes `github/codeql-action` upload-sarif 4.39.5 and `.github/workflows/sonarcloud.yml` `SonarSource/sonarqube-scan-action` 8.5.1. No change to the plugin's behaviour.
- Developers: every core file matches WP Plugin Starter commit 7d210b8 again (#252). `.github/workflows/sonarcloud.yml` goes back to the starter's `SonarSource/sonarqube-scan-action` 8.5.0 pin: its 8.5.1 bump (Dependabot, #247) is a core-file change this plugin made alone, and a core file changes in the starter first (`STANDARDS.md` → Structure), so no core file keeps a change only this plugin has. The starter's own Dependabot update brings 8.5.1 there, and the daily Starter sync then brings it back here. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 7d210b8 (#248). `CONTRIBUTING.md` and `DEVELOPMENT.md` follow the starter (reasons for n/a checklist items and dependency PR checks; the pull request template is filled in). No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 7363e11 (#240). `scripts/deploy-sites.sh` clears `CDPATH` before `cd`, so a `CDPATH` set in the shell can no longer change where the script runs. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 1567c82 (#237). `scripts/deploy-sites.sh` takes the starter's `--zip` hardening, `RELEASING.md` its deploy-step fixes (`scripts/build-release.sh` named, consistent indent), and the Starter sync workflow the starter's own retry of transient `gh` API errors in place of this plugin's copy. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 55531c6 (#234). `scripts/deploy-sites.sh`, the Scorecard workflow (ossf/scorecard-action 2.6.0, upload-sarif 4.39.4), `DEVELOPMENT.md` and `RELEASING.md` follow the starter. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit f3c249d (#231). The shared licence library, the deploy and shop-release scripts, `scripts/preflight-release.sh`, `DEVELOPMENT.md` and `RELEASING.md` take the starter's review fixes. `.codacy.yml` is back to the starter's copy, so its two plugin-only exclusions (the licence library and `scripts/lib/shop-release-remote.php`) are gone; if Codacy reports their complexity as new issues, the exclusions need to go into the starter. No change to the plugin's behaviour.
- New: American English (`en_US`) translation (#226). A site set to English (United States) now shows US spelling (personalize, unauthorized, organization, license, color, canceled, endeavor, recognize, anonymize) in the banner and in the Privacy and Terms texts; every other string keeps the source text, and English (UK) sites are unchanged.
- Developers: core files synced with WP Plugin Starter commit 7f15ab5 (#229). The shared licence library takes the starter's save-lock fix, `scripts/lib/shop-release-remote.php` its review fixes, and `scripts/deploy-sites.sh` and its deploy libraries the `{host}`/`{host_}` placeholders in `--web-error-log`. `.codacy.yml` keeps its two plugin-only exclusions (the licence library and `scripts/lib/shop-release-remote.php`): dropping them made Codacy report 4 new complexity issues on this PR, so they must go into the starter before a sync can drop them. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit c093ffa (#225). The shared licence library, `scripts/shop-release.sh` and `scripts/lib/shop-release-remote.php` take the starter's fixes (including `--check-site` restoring the shared update transients), CI, `STANDARDS.md` and `DEVELOPMENT.md` follow the starter; `.codacy.yml` keeps this plugin's two Codacy exclusions for the licence library and `scripts/lib/shop-release-remote.php`, which the starter does not have yet (Codacy reports their complexity as new issues without them), so they need to go into the starter before a later sync can drop them. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 520f394 (#220). Adds the shared licence library (`includes/wpallstars-licence/`), which stays idle here because this plugin updates from GitHub and has no Update URI on wpallstars.com; adds `scripts/shop-release.sh` and `scripts/lib/shop-release-remote.php`; `scripts/preflight-release.sh`, `scripts/deploy-sites.sh`, `scripts/readme-badges.sh`, `scripts/lib/plugin.sh`, `scripts/test-site.sh`, CI, `phpstan.neon.dist`, `STANDARDS.md` and `DEVELOPMENT.md` follow the starter. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 40762c0 (#216). The deploy library's cron retry keeps the kill when the killed one-off is no longer listed, `scripts/preflight-release.sh` and the SonarCloud workflow follow the starter, and `STANDARDS.md` adds the rule that an update channel's icon and banner load from the plugin's own folder and from other sites. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit c7fb99b (#214). `scripts/check-hooks.js` and `scripts/lib/plugin.sh` read the plugin's `_VERSION` define only where PHP code starts it, so a `define(` inside a string or heredoc is skipped; the deploy library's cron retry keeps retrying a killed one-off whose output shows a PHP fatal or database error, and the recheck of an install updates its home status and cache. No change to the plugin's behaviour.
- Developers: core files synced with WP Plugin Starter commit 1de9f7b (1.0.67; #209). The deploy library (`scripts/lib/deploy-remote-*.sh`) takes the starter's `scripts/deploy-sites.sh --apply` hardening: a cron retry runs only a killed one-off that is still listed, a timed-out event that printed a PHP fatal or database error fails, the deploy lock's takeover guard is never removed by age, an unreadable PHP log fails the install, and backup names include an id of the install's path. `scripts/check-hooks.js` accepts `define (` with a space, `scripts/lib/plugin.sh` ignores a `define(` inside a string literal, and `DEVELOPMENT.md` and `RELEASING.md` follow the starter. No change to the plugin's behaviour.
- Developers: `scripts/migrate-sites.sh` sends the deploy library to the host as `scripts/deploy-sites.sh` does, now that `scripts/lib/deploy-remote.sh` is split into `deploy-remote-*.sh` modules. The dry run gets one stream (the modules, then `deploy-remote.sh`); `--apply` copies that bundle as `deploy-remote.sh`. Sending `deploy-remote.sh` alone would stop on the host at the first missing module (#207).
- Developers: core files synced with WP Plugin Starter commit 575b24c (after 1.0.66; #207). `scripts/lib/deploy-remote.sh` is split into `scripts/lib/deploy-remote-*.sh` modules (listed in `scripts/core-files.txt`); `scripts/deploy-sites.sh --apply` no longer fails an install only because the host killed one of the plugin's cron events (exit 137), says "Nothing installed" when it finds none, waits while another plugin made from the starter is deploying on the same host, takes its PHP log baseline after the load wait, handles a host-killed WP-CLI (exit 137) with a recheck, and has `--ignore-log-line`; `scripts/lib/plugin.sh` reads a multi-line `_VERSION` define for the shell scripts; `scripts/check-hooks.js` reads joined hook names; `scripts/release-bump.sh` stops when the README heading is not exactly `### X.Y.Z`; the Starter sync workflow keeps a `no-auto-dispatch` hold when replacing an issue. The Release workflow uses `actions/setup-node` 7.1.0, as CI does. No change to the plugin's behaviour.

### 1.0.25

- Developers: core files synced with WP Plugin Starter 1.0.64 at 5494b8b (#198). The Starter sync workflow can close an issue its own token wrote and open the maintainer's in its place when `STARTER_SYNC_TOKEN` is set. `scripts/deploy-sites.sh` retries only a killed (exit 137) cron event that is a hook's lone one-off still listed, forwards `DEPLOY_MAX_ACCOUNT_PROCS` and `DEPLOY_LOAD_RETRY_DELAY` to the host, and sends an ssh keep-alive so a dropped connection fails in about 2 minutes. `scripts/release-bump.sh` stops when `README.md` has no Unreleased section; `scripts/build-release.sh` no longer repeats code after a file's opening comment in its `.min` copy; `scripts/check-hooks.js` ignores calls in PHP comments and checks each hook's type; CI's lint job sets up Node 22. No change to the plugin's behaviour.

### 1.0.24

- Improved: visitors get the minified copies of the plugin's own files (#195). Release builds carry them since 1.0.23, but the head script (printed into every page), `spcc.js` and `spcc.css` were still the readable files, so PageSpeed Insights listed the plugin under Minify JavaScript. Every page's HTML is now about 15 KB smaller before compression (head script 13,120 bytes instead of 28,616), and `spcc.js` (13,780 instead of 31,166) and `spcc.css` (11,103 instead of 16,962) are smaller downloads. With `SCRIPT_DEBUG` on, and in a Git checkout, the readable files load as before.

### 1.0.23

- Improved: no forced style recalculation from the button text colour check (#192). On long pages PageSpeed Insights still listed the script under Forced reflow (72 ms on a phone): the check read the page's styles before the browser had worked them out, at start-up and after every class change on the page. It now reads them in a `ResizeObserver` callback, just after the browser's own style and layout pass and before the frame is drawn, at most once a frame, so a changed colour also shows in that same frame (other browsers as before). Same colours. Lighthouse on a phone, long Kadence page with the banner, 5 runs each (medians): forced reflow 63 ms instead of 137 ms and Total Blocking Time 23 ms instead of 50 ms; the largest paint is unchanged.
- Developers: core files synced from WP Plugin Starter 1.0.62, including the hooks and changelog checks in `scripts/lint.sh` and minified asset copies in release builds. No change to the plugin's behaviour (#186).

### 1.0.22

- Improved: no forced reflow at start-up (#188). PageSpeed Insights listed the script under Forced reflow (up to 57 ms). The button text colour check now runs after the browser's first style pass, and small embed placeholders are fitted only when their size changes (after layout, including when a web font loads) in browsers with `ResizeObserver`. Results are the same, except that a placeholder on a narrow screen is no longer stepped down one step further than it needs (seen at 320 px with a 560 × 315 YouTube embed: level 1 instead of 2).

### 1.0.21

- Developers: core files synced with WP Plugin Starter at 836feb5 (#179). Adds `scripts/check-deploy-log.sh` (the deploy log classifier) and `scripts/release-bump.sh X.Y.Z` (sets the version everywhere and renames each Unreleased block); `scripts/deploy-sites.sh` purges only the updated hosts at Cloudflare (`--cloudflare-purge zone` keeps the whole-zone purge) and, with `scripts/update-test.sh`, retries a GitHub release read that gh defers or GitHub rate limits; `scripts/lib/deploy-remote.sh`, `scripts/plugin-check.sh`, `scripts/sync-core.sh` and `scripts/rename-plugin.sh` take the starter's newer fixes; `scripts/smoke-test.sh`, the issue template config and `CONTRIBUTING.md` get empty own blocks; `DEVELOPMENT.md` and `RELEASING.md` follow the starter (release coordination). Plugin-own blocks and consent defaults are unchanged.

### 1.0.20

- Improved: less work on each page view (#181). The check that keeps button text readable in the theme's light and dark modes (#68) read every colour by drawing it on a small canvas, and a page's first canvas read is slow. Hex and plain `rgb()` colours, which theme palettes almost always are, are now read directly; others still use the canvas. Same results. Lighthouse on a phone, Kadence site with the banner: the plugin's script took 4–5 ms of script time instead of 34–65 ms (up to 232 ms in a slower run).

### 1.0.19

- Fixed: translators see one comment per string (#176). The held-embed notice and the migration note "Add by hand to Also hold back" each had two different translator comments, so the translation template kept both and every catalog refresh warned. Wording and translations are unchanged.

### 1.0.18

- New: Czech (`cs_CZ`) translation (#154), in formal Czech. The admin screens' strings are machine translations marked `# machine translation`; review them before relying on them. With TranslatePress, Czech strings it stored as machine translations before this release keep its text until they are updated to the catalog.
- Fixed: Meta Pixel for WordPress no longer stays held after a visitor allows it when a `held` state cookie was set on a parent domain (for example with `COOKIE_DOMAIN` defined, or by another tool) (#169). The browser now expires that cookie on the host and every parent domain; Meta's PHP never renders its held page (`facebook_signals_held` returns false, as Meta's JS reads the cookie itself), so cached pages stay the same for every visitor; and a `held` state cookie header Meta sent is taken back.
- Fixed: the Terms and conditions and Privacy policy wording added in 1.0.16 (196 strings) is now translated in all 17 bundled languages; before, sites in those languages showed those sections in English (#157). The new translations are machine translations marked `# machine translation`; review them before relying on the legal wording.
- Developers: `scripts/update-translations.sh` merges the POT into every bundled PO (`wp i18n update-po`), keeps the machine translation comments, and with `--check` prints each locale's untranslated count as a warning.
- Developers: core files synced with WP Plugin Starter at d67bfaf (#147). `scripts/deploy-sites.sh` deploys by folder swap, purges each site's Cloudflare zone with `--cloudflare-token-env NAME`, pins the home fetch to the origin when LiteSpeed Cache knows its IP, removes older run folders on the host after a successful `--apply` (`--keep-releases N`), reads a replaced or rotated log from its top, and treats cron races and cron-save contention lines as warnings; `scripts/build-release.sh` and `scripts/test-site.sh` support licensed add-ons; `scripts/sync-core.sh` finds the starter beside the main checkout; the issue triage gate and CodeQL SARIF upload pins move to the starter's newer ones. Plugin-own blocks and consent defaults are unchanged.

### 1.0.17

- New: The Privacy policy's "Who we share it with" list adds analytics and advertising providers (#162). When the site was seen using a Statistics or Marketing service, it says data goes to them only if the visitor allows those cookies, and that some, such as social networks and advertising platforms, also use it for their own purposes. Omitted otherwise; Your own wording is unchanged.
- Fixed: Meta Pixel for WordPress (Meta's own plugin, 5.2 and later) is held properly with Cookie consent on (#158). It set the `_fbp` and `_fbc` marketing cookies from the server on a visitor's first page, before any choice; its server events (Conversions API) were not held; and the pixel never started, even after consent, because its new inline start-up code ran before the held loader. Now the browser sets Meta's own state cookie (`wc_facebook_signals_state`) to `active` only while Meta Pixel is allowed and removes it otherwise; for a visitor without `active` the server sends no server events and takes back the `_fbp` and `_fbc` cookies Meta set before this plugin loaded; and the pixel's inline start-up and tracking code is held with its loader, so it runs after it once allowed. Pages look the same to every visitor, so page caches keep working. Withdrawing marketing deletes `_fbc` as well as `_fbp`. Sites without Meta's plugins are unchanged.

### 1.0.16

- New: Privacy policy, an optional block and `[spcc_privacy_policy]` shortcode on the Policies tab that turns your business name and contact details into a general plain-English privacy policy, with a section on the use of AI (on by default): AI services from several providers help develop the site and may also help answer questions, and personal information is removed, as far as you can, from what you send to AI. **AI features on this website** (off by default) adds, for chat assistants, AI search and other AI visitors use on the site, that what they submit is sent in full to the AI provider, so they should leave out personal information. It covers what you collect by category, the legal basis for each use, marketing (no selling; advertising services whose cookies a visitor allows may use what they collect for their own purposes), cookies (and, with Cookie consent on, what the banner does with choices and any consent records), sharing, transfers, retention, security, each right and how to use it with a reply within four weeks, complaints (naming your country), children, other websites and changes. Optional registration and service provider answers; name, country and contact fall back to the Terms and conditions answers. Other plugins can add sections with the `seoprocookieconsent_privacy_sections` filter.
- New: Terms and conditions has a section on AI-assisted services (on by default): AI helps develop the site and services and may also help answer questions; visitors accept that the site and services are provided with AI support and should check what you provide for correctness, themselves or with their own AI tools, before relying on it. Turn it off under Policies → Terms and conditions if you do not use AI.
- Improved: Terms and conditions suggested wording is much fuller, drawing on what established small-business terms cover: accepting the terms, changes, who can use the site, acceptable use (no scraping; you may use anti-scraping measures, data fingerprinting and canary tokens as evidence), accounts, content visitors post, intellectual property, links, orders and payment (when you describe what you offer), information and no professional advice, availability, responsibility for loss or damage with consumer protections, suspending access, communications, accessibility and complaints (contact you first; if the visitor chooses mediation, you endeavour to take part in good faith where the concern is legitimate, without affecting their legal rights; no arbitration clause), and general provisions. Country now adds a Governing law section, keeping consumers' protection where they live; enter it as "England and Wales" or "Jersey", not a code. Sites with Terms on show the new wording after updating: review it, and Your own wording if you use it, before relying on it.

### 1.0.15

- Improved: the banner shows at the first paint, instead of after `spcc.js` loads at the end of the page (#150). On phones the banner text is often the page's Largest Contentful Paint, which came late because of it. The page now notes on the banner what it held back (`data-spcc-held`), and a one-line script straight after the banner (`spcc.early()`) shows it for visitors who are asked; the buttons work once `spcc.js` has loaded, as before. Visitors with a stored choice, pages with nothing held back and the settings preview are unchanged.
- Developers: PHPStan 2.3.4 and updated GitHub Actions (#146, #148).

### 1.0.14

- Developers: all 83 starter core files match WP Plugin Starter at 2580267 (#140). `scripts/deploy-sites.sh --apply` runs the plugin's own WP-Cron events (the hourly consent records cleanup, and any pending embed thumbnail fetch) once on each site after its full load, shown as `cron=N/M`, and fails the install on a PHP fatal error in one; it fetches a home page that gave 5xx or no answer once more before failing, and counts an unfinished fetch as no answer. `scripts/update-test.sh` run straight after a release waits for GitHub to list the new release before failing. Plugin-own blocks and consent defaults are unchanged.

### 1.0.13

- Improved: the front-end stylesheet (5 KB) no longer holds up the first paint: WordPress prints it in the page (`<style id="seoprocookieconsent-inline-css">`) while its inline-style budget allows, and loads it as a normal link when the budget is used up (#137). Sites whose Content-Security-Policy `style-src` allows no inline styles can keep the link with `add_filter('styles_inline_size_limit', '__return_zero')`.
- Developers: all 83 starter core files match WP Plugin Starter at 8a43928 (#136): `scripts/replaced-plugins.php` runs within PHP's default 128 MB, and `scripts/deploy-sites.sh` reports `cache=redirected:HOST` instead of a cache hit when a redirect drops the home check's unique query string.

### 1.0.12

- Fixed: the "Light" appearance label in the French, Italian, Portuguese (Brazil), Polish, Romanian and Estonian translations reads as the colour mode (Clair, Chiaro, Claro, Jasny, Lumină, Hele) instead of the word for light as in lamp light (#134).
- Developers: all 83 starter core files match WP Plugin Starter at 9f8f3f8 (#132): CI's optional Docker Hub login uses an isolated config, the Google image mirror pull has a time limit before falling back to Docker Hub, and `scripts/deploy-sites.sh` handles and reports a deploy lock without an owner file more safely.

### 1.0.11

- Added: bundled translations for every language a multilingual site in the fleet publishes (#130): French (`fr_FR`, `fr_BE`), Spanish (`es_ES`, `es_MX`), Italian, Portuguese (`pt_PT`, `pt_BR`), Polish, Romanian, Latvian, Estonian, Dutch (`nl_NL`) and German (`de_AT`, `de_CH`), beside the existing `nl_BE`, `de_DE` and `fr_CA`. With TranslatePress, the banner on `/fr/` and the other language pages now follows the page's language instead of staying English. The visitor-facing strings (banner, buttons, Cookie settings dialog, categories, placeholders) were reviewed by hand; admin strings are machine translations marked for review. English and owner-written text are unchanged.
- Developers: `scripts/update-translations.sh` compiles every bundled PO instead of a fixed list.

### 1.0.10

- Added: bundled Belgian Dutch (`nl_BE`), German (`de_DE`) and Canadian French (`fr_CA`) for the banner, preferences, policy and terms, blocks and settings. No language-pack download needed; English and owner-written text stay unchanged.
- Developers: refresh catalogs with `bash scripts/update-translations.sh`; release preflight rejects stale POT, PO, MO and JavaScript JSON files without changing shared starter core files.

### 1.0.9

- Changed: the Cookie settings dialog's Necessary row reads, for example, "Used by: login, security, Cloudflare, Turnstile.": what the site's own necessary cookies are for, then short names of the necessary services seen, Cloudflare first. The cookie policy keeps the full names.

### 1.0.8

- Fixed: Settings and Save choices have a light grey fill and a firmer edge, so they look as big as Reject all and Accept all beside them, in dark mode too.

### 1.0.7

- New: security and payment services the site uses (Cloudflare Turnstile, Google reCAPTCHA, hCaptcha, Stripe, PayPal, and Cloudflare's network on sites it serves) are listed under Necessary in the cookie policy, the Cookie settings dialog and the Policy guide's suggested privacy text. They still always load.
- Fixed: the banner and Cookie settings dialog follow the theme's base font size (Kadence's included) instead of a fixed size, and buttons side by side share one width, so none looks bigger than another.
- New: installed plugins SEO Pro Cookie Consent replaces (such as Complianz, CookieYes and Cookie Notice & Compliance) are listed under the Plugins screen's **Redundant** view (WordPress 6.3 or later), together with those SEO Pro Stack and our other plugins replace. The Starter sync runs daily (#115).
- Developers: all 82 starter core files match WP Plugin Starter 1.0.49. `deploy-sites.sh --apply` refuses an installed version it cannot read without `--allow-downgrade`, and only one run at a time takes over a stale lock (#113).
- Developers: all 82 starter core files match WP Plugin Starter `main` after 1.0.48. CI runs the release build and smoke tests when a commit is pushed as the pull request is marked ready for review, `deploy-sites.sh --apply` holds a per-plugin lock and refuses downgrades without `--allow-downgrade`, and the shared problem reports are 1.0.4 (#111).

### 1.0.6

- Report a problem: Tools → Report a problem drafts problem reports and improvements for the plugin's maker; an administrator reviews them and opens a prefilled GitHub issue, with the site's details left out. AI assistants can draft (`wpallstars/report-problem` ability, `wp wpallstars report create`); only an administrator sends (#106).

### 1.0.5

- Terms and conditions: other plugins can add sections for what they sell, such as a deposit with the balance due on delivery, with the `seoprocookieconsent_terms_sections` filter.
- Sync 78 shared core files with WP Plugin Starter at `d27c538`: `deploy-sites.sh --apply` says why a single-site install failed (#95).
- Sync 79 shared core files with WP Plugin Starter at `4fc5c4c`: the Read Me tab leaves out the managed README block, `preflight-release.sh` checks the README ending, long ordered lists stay one column, and the weekly `star-history.yml` is new. README.md now ends with the managed Star History and Built with aidevops block (#97).

### 1.0.4

- Sync 78 shared core files with WP Plugin Starter at `211e389`: optional ordered multi settings, order-aware network comparisons, public code-block and wide-layout classes, and deployment and preflight fixes. Plugin-own styling, migration notes and consent defaults are preserved.

### 1.0.3

- The Cookie policy links in the banner and Cookie settings open in a new tab, with an arrow after them (and "opens in a new tab" for screen readers), so reading the policy keeps the visitor's choices.
- Sync the shared admin components and developer tooling with WP Plugin Starter, preserving this plugin's own styling and migration notes. Consent defaults are unchanged.
- The cookie-free statistics plugin recommended for pages without a banner is named by its new name, SEO Pro Analytics (formerly SEO Pro Stats).

### 1.0.2

- The repository is now public, so sites get updates from GitHub without a token.
- Security review of the code-scanning findings: nothing exploitable; one name clash in the head script fixed, and each flagged line now explains why it is safe.
- Maintainability review of the code-scanning findings: simpler code in places, with no change to what the plugin does.

### 1.0.1

- No code changes to the plugin since 1.0.0.
- New banner words: "Nicer notices. Faster setup." and "User-friendly notices & settings, only shown when needed."
- The Read Me's intro explains why compliance notices shouldn't be a tax on your website: no spyware or phoning home, no slowdown, better for SEO and conversions, and every feature free for good.

### 1.0.0

- First stable release. Everything in 0.1.0 to 0.1.5, now with this plugin's own banner and icon (a cookie on the wpallstars tile stack) and screenshots of the banner, Cookie settings, the Consent tab, the cookie policy and a phone.
- The Read Me opens with who the plugin is for and why it differs, and lists the Import tab with the other settings tabs.
- Owner tooling (not in either zip): `scripts/migrate-sites.sh` moves the owner's own single sites from another consent plugin over SSH, with a database and plugin backup first. It and `scripts/deploy-sites.sh` check each site's stored active plugins before and after every change and stop that site on any unexpected difference.

### 0.1.5

- Every held-back embed shows a generic picture behind its notice: video (until a YouTube or Vimeo thumbnail is cached), music player, social post, map, or a browser window for anything else. No request reaches the service before consent.
- The notice fits small embeds: compact music players keep their real height, and on phones or short embeds the notice shrinks step by step, down to the Load button alone, instead of being cut off.
- Consent buttons keep readable text in Kadence's dark mode (and any theme whose button colours clash in one mode): the theme's colours are kept when they reach 4.5:1, otherwise the theme's own light or dark text is used.
- Visitors can view and copy their consent ID in Cookie settings when recording is on; administrators can look up that ID's unexpired history, including policy and snapshot references.

### 0.1.4

- A held-back embed's blank iframe stays hidden when theme or site styles set `display: block` on iframes, so the notice keeps its full width. Before, the empty iframe took the placeholder's space and the notice became a narrow column.
- Stable language-independent consent controls and local draft rules for autoconsent and Consent-O-Matic; automated answers use the same consent and recording path as other choices.

### 0.1.3

- Imports continue consent recording when local record rows exist for Complianz Premium, Borlabs Cookie, Ultimate GDPR & CCPA, Real Cookie Banner, CookieAdmin or WPConsent. Dry run and undo include the setting; hosted providers and empty tables leave it unchanged.
- A selected page whose newest revision is an old autosave no longer stops the import; the newest saved revision is the undo point.
- An import that puts the Cookie policy block on a page also turns on Cookie policy, which the block needs to show anything; undo turns it off again.
- Placeholders for held-back embeds sized in percentages, such as Kadence's Google Maps block (`width="100%" height="100%"`) or Google's embed code (`width="100%" height="450"`), fill their space instead of shrinking to 100px.
- Google Maps placeholders show a generic map picture behind the notice. It ships with the plugin, so nothing reaches Google before consent.

### 0.1.2

- Cookie settings in Appearance → Menus adds a ready-made `#cookie-settings` link. The automatic footer link now sits after the cookie policy link, or before the privacy policy link, and also reaches footer menus shown by widgets; it is skipped once a menu has a saved Cookie settings link.
- Keep consent records for a separate period (up to 3,650 days), never shorter than visitors' choice lifetime. The default 0 keeps the existing retention behaviour.
- Consent records link to deduplicated banner and local policy snapshots, with a separate administrator CSV export: evidence of what was shown. Old cached pages without a known hash still record choices.
- Leftover cleanup after Complianz also removes its post meta and generated `uploads/complianz` folders (other folders are kept), and after Real Cookie Banner its update-checker option.

### 0.1.1

- A video or map a visitor clicks that needs a category they have not allowed, such as a YouTube lightbox (Kadence video popups), now opens Cookie settings with a note naming the service and category, instead of staying blank. Nothing is ticked for them; allowing it loads the video. A second click on the same video asks again; loading a page on its own never opens it.

### 0.1.0

- Import from Complianz on the Import tab or with WP-CLI: dry run, default-only settings, script rules, selected policy pages with revisions, visitors' explicit choices, undo and confirmed leftover cleanup that keeps records of consent.
- Import from CookieYes and Cookie Notice & Compliance in their local modes: banner settings, script rules from CookieYes's cookie list and Cookie Notice's after-acceptance scripts, settings and policy shortcodes in selected pages, and visitors' explicit choices by category; hosted (web app) and legacy modes are reported, not guessed. Source shortcodes inside a paragraph become this plugin's shortcodes instead of invalid nested blocks.
- Import from CookieAdmin, GDPR Cookie Compliance (Moove) and WPConsent: banner settings, script rules, WPConsent's policy and preferences shortcodes, and visitors' explicit choices; Pro add-on behaviour is reported, not guessed.
- Import from Real Cookie Banner and Real Cookie Banner Pro: banner settings, script rules from its services' opt-in code and content blockers, policy and privacy-settings shortcodes, and visitors' explicit service choices mapped to categories; Pro-only features are reported, and cleanup removes its services, blockers and groups but keeps its consent records.
- Import from Cookiebot, iubenda and Termly without contacting their web apps: script rules, iubenda's simplified banner set-up, cookie declarations and policy embeds, preferences links and leftover cleanup; dashboard-only settings are reported and visitors are asked again. A source link or embed inside a paragraph becomes this plugin's shortcode.
- Import from Borlabs Cookie and Ultimate GDPR & CCPA, also while inactive or deleted: banner settings, script rules from their services, settings and cookie-list shortcodes and links in selected pages, and leftover cleanup that keeps their consent logs; visitors are asked again. Ultimate GDPR & CCPA's privacy forms and acceptance boxes are listed, not replaced.
- Move here notices on the Plugins and settings screens: one next step per source, from import through switching to removing leftovers, with links and a per-person Hide.
- Multilingual custom banner messages and policy links with WPML and Polylang, plus TranslatePress custom-text translation.
- Optional consent records: anonymous choice snapshots, policy labels, administrator CSV export and automatic batched retention, with uninstall cleanup.
- Consent card: Scan now samples up to eight public pages, refreshes findings in place and reports blocked loopbacks; a short guide explains the first-run steps.
- Cookie consent: hold back recognised scripts and iframes added after page load, including lightboxes, and update the banner and settings when they appear.
- Optional Terms and conditions block and `[spcc_terms]` shortcode, five owner answers, a plain-text wording override and a one-time non-overwriting import of Complianz Terms & Conditions identity/contact answers.
- Local YouTube and Vimeo thumbnails in held-back video placeholders, fetched in cron without contacting video services from visitors' browsers.
- Cookie consent: holds back scripts and embeds from 23 services until visitors allow them, with a banner only on pages that have them, asking first by region (time zone), Global Privacy Control, Google Consent Mode v2, the WP Consent API, embed placeholders with a Load button, a Cookie settings dialog, footer menu link and button, and a one-off import of Complianz's region and expiry settings.
- Cookie policy block and shortcode that list the cookies the site uses and stay up to date, and suggested privacy policy text.
- Settings screen: a banner preview on the Consent card (home page, asked-first or notice visitor, desktop or phone, updates after each change) and a page picker for the Cookie policy page.
- Blocks: the Cookie policy block's sidebar turns the introduction, Cookie settings button and last-updated date on or off and sets the heading level; the Cookie settings block takes its text and shows as a button or a link. The shortcodes take the same options.
- Cookie consent: the floating Cookie settings button is optional and off by default; the banner shows above floating language switchers and chat buttons; the dialog's close button and the banner buttons keep their colours on hover and focus in themes that style every button.
- First version, made from WP Plugin Starter 1.0.39.

## Built with AI

SEO Pro Cookie Consent is built and maintained with [aidevops](https://aidevops.sh), the same developer's open-source AI harness for creating and managing anything online with AI, plugins like this one included. It is free on [GitHub](https://github.com/marcusquinn/aidevops).

Questions about using, changing or building on SEO Pro Cookie Consent: ask aidevops. Open this repository, or the site it runs on, with aidevops and ask; it reads the plugin's docs and code to answer, and can report a problem for you.

aidevops is also the recommended way to run the sites this plugin goes on: it releases, tests and rolls out updates across many WordPress sites, checks their logs afterwards, and keeps the work in Git, as it does for this plugin.

Made from [WP Plugin Starter](https://github.com/wpallstars/wp-plugin-starter-template-for-ai-coding), the wpallstars starter plugin. Its shared standards and the daily Starter sync keep this plugin up to date.

Works well with [SEO Pro Stack](https://github.com/wpallstars/seoprostack), the wpallstars base plugin for every site: it speeds WordPress up and keeps the admin organised, each job a switch you turn on.

## License

GPL-3.0-or-later (the full text is in `LICENSE`), with the additional terms in `ATTRIBUTION.txt` (GPL-3.0 section 7(b)): keep the copyright notices and the "Made from" credit.

Copying, renaming or adapting this plugin or part of it, by hand or with an AI assistant: read `ATTRIBUTION.txt` first. It says what every copy keeps, with a section for AI assistants.

Copyright (C) 2026 Marcus Quinn

Parts copyright (C) 2026 Marcus Quinn, from [WP Plugin Starter](https://github.com/wpallstars/wp-plugin-starter-template-for-ai-coding).

<!-- aidevops:managed-readme:start -->
<!-- managed by aidevops; refresh with managed-readme-helper.sh sync -->
## Star History

![wpallstars/seoprocookieconsent stars over time](docs/assets/star-history.svg)

## Built with aidevops

This project was created and is maintained with
[aidevops.sh](https://aidevops.sh).

[View wpallstars on GitHub](https://github.com/wpallstars) ·
[aidevops repository](https://github.com/marcusquinn/aidevops)
<!-- aidevops:managed-readme:end -->
