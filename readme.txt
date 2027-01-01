=== Zinn® Connector ===
Contributors: zinndigital
Plugin URI: https://zinndigital.com/wordpress-plugins/zinn-connector
Author: Neil Lock — CEO, Zinn Digital® Ltd
Author URI: https://zinndigital.com
Tags: auto post, publishing, backup, application passwords, seo
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.5.36
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Auto-publish articles from Zinn Digital® to this WordPress site, with optional off-site backups. Pair once with a code — no password to copy.

== Description ==

**Zinn® Connector links a WordPress site hosted anywhere to Zinn Digital®, so the articles you write and schedule there are published here automatically — with their images, in the category and under the author you choose — and, if you want it, the whole site is backed up off-site.**

If you write your articles in Zinn Digital® and this WordPress site is hosted somewhere else, this plugin is how the two are introduced.

Paste a pairing code from your Zinn Digital® dashboard and the plugin creates a WordPress **application password** for itself and hands it to Zinn Digital®. You never see or copy the credential, so it cannot be pasted into the wrong window or left in a support ticket.

The plugin does not change your site. It adds no endpoint, no shortcode and nothing to your public pages, and it makes no outbound request at all until you pair it or switch on Post to Zinn® Social.

Everything it sends is listed under **External services** below. In short: one request when you press Connect, a connection-status check for its own screen, and — only if you switch scheduled backups on in your Zinn Digital® dashboard — an hourly check for a due backup, plus the upload itself when one is due — and, only if you switch on Post to Zinn® Social, one request per newly published post — and one request each time you press Ask on the Ask Zinn® tab.

= What you can do with it =

* **Pair in one step.** A single-use pairing code replaces copying an application password between two browser tabs.
* **Publish scheduled articles automatically.** Articles go live straight away, or arrive as drafts if you would rather read everything first.
* **Decide what may happen on your site.** Choose the author shown on each article and the category it lands in, and switch image uploads, edits to earlier articles and a per-article email notification on or off.
* **See whether the connection works.** The status panel says whether the site is paired and, when something is wrong, what is wrong and what to do about it — with a button to check again.
* **Disconnect for real.** "Disconnect this site" deletes the application password, so the credential Zinn Digital® holds stops working at once.
* **Back the site up off-site (optional).** Files and database are archived and streamed in fixed-size chunks straight to object storage, so memory use does not grow with the site. Leave folders out, set a size limit, and a backup is skipped rather than started when the disk has no room for it.
* **Post new articles to social media (optional).** Switch on Post to Zinn® Social, paste a hook address from your Zinn® Social dashboard, and each new post of the types and categories you pick is sent once to Zinn® Social, which drafts, queues or posts it on the channels you chose there.
* **Ask for help without exposing secrets.** A support report shows you the exact, already-redacted payload before anything is sent.
* **Use it in your language.** Every screen is translated into 58 languages, right-to-left included.

= Who it is for =

Anyone who writes, schedules or commissions articles in Zinn Digital® for a WordPress site that Zinn Digital® does not host — a client's site, a brand site on another host, or a network of sites. Sites hosted with Zinn Digital® are connected for you and do not need it.

= What it needs =

* WordPress application passwords must be enabled (they are, by default, on any site served over HTTPS).
* The WordPress user connecting the site must be able to publish posts. The credential inherits that user's permissions.

= Disconnecting =

Press **Disconnect this site** on the plugin's Connection tab, or revoke the "Zinn Digital® (publishing)" application password under Users → Profile → Application Passwords. Deactivating the plugin does **not** revoke it, deliberately — deactivating a connector to test something should not silently stop your publishing.

= Compatibility =

* Works with most well-built WordPress themes and plugins.

= Zinn® Pro Membership =

Everything described above is free and stays free. If you want more, one Zinn® Pro Membership gives you the Pro versions of Page Builder Sandwich, Tranzly™, Zinn® SEO, Zinn® Cache and Zinn® Backups, and every Pro plugin we release next, from $149 a year: https://zinndigital.com/pro-membership

= Free support, 24/7 =

Help is free for everyone, free and Pro alike, around the clock. Ask on this plugin's wordpress.org support forum or at https://zinndigital.com/contact and Zinn Digital® answers.

= Source code =

The complete source is public at https://github.com/Zinn-Digital/zinn-connector

== Installation ==

1. In wp-admin, open Plugins → Add New Plugin, search for **Zinn® Connector**, then choose Install Now and Activate.
2. In Zinn Digital®, open Content → Other sites and press "Get a pairing code".
3. In WordPress, open Zinn Digital® → Connector, paste the code, and press Connect this site.

== Screenshots ==

1. Pairing: paste the code from your Zinn Digital® dashboard and press Connect — the plugin creates and hands over its own credential.
2. Publishing controls: live or draft, the author and category to use, whether images and edits are allowed, and an email per published article.
3. Off-site backups: choose the plugin connection on the site's Backups tab in your Zinn Digital® dashboard, paste the backup token it shows into Backup token, leave folders out, and set a size limit so a large site stops with a message instead of failing silently.
4. The Zinn Digital® overview in wp-admin shows whether each Zinn® plugin on the site is working.
5. Every screen is translated — here the Connection tab in Arabic, right to left.

== External services ==

This plugin connects your WordPress site to Zinn Digital® so that articles scheduled there are
published to this site. It is useless without that service, and it only ever talks to it.

**What is sent, and when**

* **Pairing (once, when you paste a pairing code and click Connect).** The plugin posts the code
  to `https://api.zinndigital.com/v1/connector/claim` together with your site URL, and — this is
  the part to be clear about — **it creates a WordPress application password for the connecting
  administrator and sends that password to Zinn Digital®.** That credential is what lets the
  service publish posts to this site through the WordPress REST API. It is created by
  `WP_Application_Passwords`, is scoped to one user, and is visible and revocable at any time
  under **Users → Profile → Application Passwords**.
* **Disconnecting.** Removing the connection deletes that application password from this site, so
  the credential Zinn Digital® holds stops working immediately.
* **Scheduled backups — only after you connect them in your Zinn Digital® dashboard and paste the backup token here.** A
  WordPress cron event then asks `https://api.zinndigital.com/v1/connector/backup/claim`, once
  an hour, whether a backup is due; the answer is normally "no" and nothing else happens. When
  one *is* due the plugin builds a `.tar.gz` of this site's files and database, **uploads it
  straight to object storage** using a short-lived, single-use URL the previous answer supplied
  — the archive never passes through Zinn Digital®'s own servers — and then posts the outcome
  to `/v1/connector/backup/complete`. Until you paste a backup token, that hourly event finds no
  token and returns without contacting anything.
* **Malware scanning — only scans when the site has the malware-scan add-on in your Zinn Digital®
  account.** Once the site is connected, a daily WordPress cron event asks
  `https://api.zinndigital.com/v1/connector/malware/claim` whether a scan is due, presenting the
  site token it received when you connected (and your site URL). Without the add-on the answer is
  always "no" and nothing else happens. When a scan is due the answer carries the list of patterns
  to look for; the plugin reads this site's code files (PHP, JavaScript, HTML and a few file types often used to hide code) **on your own server** and
  posts only the result to `https://api.zinndigital.com/v1/connector/malware/report`: how many
  files were read, which top-level folders, and for each match its path and the pattern it
  matched. File contents never leave your site. Disconnecting deletes the token and stops the poll.
* **Reading your plugin and theme list.** With the same application password, Zinn Digital®
  reads (never changes) this site's installed plugins, themes and WordPress version, so your
  dashboard can show which updates are available. The plugin refuses any request made with that
  credential that would install, activate, update or remove a plugin or theme, or change your
  settings or users: those changes are yours to make in wp-admin.
* **Ask Zinn® — only when you press Ask on the plugin's Ask Zinn® tab.** The plugin posts your
  question to `https://api.zinndigital.com/v1/connector/assistant/ask` with the site token it
  received when you connected, your WordPress language, and this site's WordPress facts:
  WordPress and PHP versions, the active theme's name and version, and the name, version and any
  waiting update of each active plugin. Zinn Digital® answers it. If the answer suggests a change
  inside WordPress (deactivating one named plugin, or re-saving permalinks), the tab shows it as a
  preview with Apply and Dismiss buttons: the change is made on this site, by WordPress itself,
  only when you press Apply. Zinn Digital® never makes it.
* **Update checks.** The plugin asks Zinn Digital® whether a newer version of itself exists.
  Only the plugin's own slug and version are sent.
* **Post to Zinn® Social on publish — only after you switch it on and paste a hook address on the
  plugin's Zinn® Social tab.** When you then publish a new post of a type (and, if you chose
  some, a category) you selected, a WordPress cron event sends that post's **title, a short
  excerpt and its address** to `https://api.zinndigital.com/v1/social/hooks/<your hook>`, once.
  Zinn® Social then makes a draft, queues it or posts it to the social channels you chose for
  that hook. Updates to a post, password-protected posts, imported posts and back-dated posts
  are never sent.

**No visitor data or analytics are transmitted, and no post content leaves your site unless you
switch on Post to Zinn® Social.** The plugin makes no outbound request of any kind until you pair
it or switch that on.

Service terms: https://zinndigital.com/legal/terms
Privacy policy: https://zinndigital.com/legal/privacy

* **Support diagnostics (only when you press send).** If you ask us for help, the plugin can send
  a support report to `https://api.zinndigital.com/v1/connector/diagnostics`. **You are shown the
  exact payload first, already redacted, and nothing leaves your site until you press send.**
  Credentials are excluded by declaration rather than by matching key names, and render as
  `[not sent — credential]`. The plugin never sends this on its own initiative.

* **Connection status.** `https://api.zinndigital.com/v1/connector/status` reports whether this
  site's pairing is still live, for the connection state shown on the plugin's own screen.

== Translations ==

**Every string this plugin adds to your admin is translated into 58 languages** — labels, notices,
errors and settings, not a subset. The catalogues are bundled in the plugin, so they work as soon
as you set your site language; there is no separate language pack to install.

They are bundled rather than left to translate.wordpress.org because that service can only offer
the languages volunteers have got to, and Zinn Digital® sells its platform in all 58 of these — a
customer whose site is in Amharic or Khmer would otherwise read an English admin screen
indefinitely. A community translation is always preferred where one exists: WordPress loads a
language pack ahead of a bundled catalogue, so contributing on translate.wordpress.org replaces
ours rather than competing with it.

Every user-visible string is complete in each of the 53 languages WordPress can serve today:

Amharic (am), Arabic (ar), Azerbaijani (az), Bulgarian (bg_BG), Bengali (Bangladesh)
(bn_BD), Czech (cs_CZ), German (de_DE), Greek (el), Spanish (Spain) (es_ES), Persian
(fa_IR), French (France) (fr_FR), Gujarati (gu), Hebrew (he_IL), Hindi (hi_IN), Croatian
(hr), Hungarian (hu_HU), Armenian (hy), Indonesian (id_ID), Italian (it_IT), Japanese
(ja), Georgian (ka_GE), Kazakh (kk), Khmer (km), Kannada (kn), Korean (ko_KR), Lao (lo),
Malayalam (ml_IN), Mongolian (mn), Marathi (mr), Malay (ms_MY), Myanmar (Burmese)
(my_MM), Nepali (ne_NP), Dutch (nl_NL), Panjabi (India) (pa_IN), Polish (pl_PL), Pashto
(ps), Portuguese (Brazil) (pt_BR), Romanian (ro_RO), Russian (ru_RU), Sinhala (si_LK),
Albanian (sq), Serbian (sr_RS), Swahili (sw), Tamil (ta_IN), Telugu (te), Thai (th),
Tagalog (tl), Turkish (tr_TR), Ukrainian (uk), Urdu (ur), Uzbek (uz_UZ), Vietnamese
(vi), Chinese (China) (zh_CN)

A further 4 ship complete in the plugin — Hausa (ha), Somali (so_SO), Tajik (tg), Yoruba (yo) — but
WordPress core does not currently provide a locale for them, so WordPress cannot load them.

= Right-to-left =

Arabic, Persian, Hebrew, Pashto and Urdu are right-to-left. Every screen this plugin adds was
rendered in a real WordPress install in each of those languages and checked, not assumed.

= For translators =

`languages/` holds the `.pot` template plus a `.po`, `.mo` and `.l10n.php` for every language, so
corrections and new languages can be contributed directly.

== Frequently Asked Questions ==

= Is the plugin free? =

Yes. The plugin is free and GPL-licensed. It connects your site to a Zinn Digital® account, which is where articles are written and scheduled; there is no paid version of the plugin and nothing in it is locked.

= Does it work with any host? =

Yes. It runs on any WordPress 6.6 or later with PHP 8.2 or later, wherever the site is hosted. The only requirement is that WordPress application passwords are enabled, which they are by default on any site served over HTTPS.

= Can articles arrive as drafts instead of going live? =

Yes. On the Publishing tab, set "Publish articles as" to a draft and every article waits for you to review and publish it yourself.

= Does it send my content anywhere? =

No. It sends the site's address, the WordPress username, and a credential it creates for Zinn Digital®. Nothing else leaves the site.

= Can I connect without the plugin? =

Yes. Create an application password yourself under Users → Profile and enter it in your Zinn Digital® dashboard. The plugin exists so you do not have to handle the credential.

= Does it slow my site down? =

No. Pairing and every screen it adds are in wp-admin, and it adds nothing at all to your public
pages — no script, no stylesheet, no markup.

If you switch scheduled backups on, WordPress's own cron runs the hourly "is a backup due?"
check, and WordPress cron is triggered by a visit. That check is one short request to Zinn
Digital® and it happens **after** the page has been sent to the visitor, so it does not delay
anybody. With backups off, the plugin never runs on a front-end request.

== Changelog ==

= 1.5.36 =
* The Zinn® Deploy line in our product list says what is free: your first app.

= 1.5.35 =
* Ask Zinn®: applying a prepared plugin deactivation now needs the activate_plugins capability as well.

= 1.5.34 =
* New Ask Zinn® tab: ask about this site (slow, down, an error, DNS, SSL, how to do something) and get the same assistant as your Zinn® dashboard, for this site only. It may prepare a change inside WordPress (deactivate one plugin to test a conflict, or re-save permalinks); you see a preview and nothing changes until you press Apply.

= 1.5.33 =
* The AI visibility link in the Zinn® panel now goes straight to its page.

= 1.5.32 =
* The Zinn® panel lists our other products (SEO Autopilot, AI visibility, RankLume, Zinn® Campaigns, Zinn® Social, Zinn® Deploy, cloud servers, domains, Best Launch Directories) and the Zinn Hub® offer is named for the page it opens: buy and sell websites.

= 1.5.31 =
* Translation template refreshed.

= 1.5.30 =
* A backup now tells your Zinn® dashboard whether it includes the database, so the backup list can say so.

= 1.5.29 =
* Translation template references refreshed.

= 1.5.28 =
* Malware scanning now works on any connected site that has the malware-scan add-on, without plugin backups: the site keeps its own token from pairing. The readme lists the scan endpoints.

= 1.5.27 =
* New: Daily malware scan for sites hosted elsewhere (with the Zinn Digital® malware scan add-on). It reads the first 1 MB of each code file, matches it against signatures sent by Zinn Digital® and reports only the file path and the signature that matched. It never changes or deletes a file.

= 1.5.26 =
* The marketplace offer in the Zinn® panel now opens Zinn Hub®, where the marketplace lives.

= 1.5.25 =
* New: Post to Zinn® Social on publish. Each new post of the types and categories you pick is sent once to a Zinn® Social inbound hook (draft, queue or post now on the channels chosen there).

= 1.5.24 =
* Tested up to WordPress 7.2.

= 1.5.23 =
* The readme states 58 bundled languages (pt_PT, ANS-259; W012).

= 1.5.22 =
* European Portuguese (pt_PT) translation (ANS-259).

= 1.5.21 =
* Fixed: the translation template matches the current source.

= 1.5.20 =
* Security: the connection may now make only the requests Zinn Digital® needs (read plugins, themes, categories, posts, pages and media; publish articles and images). Every other request with its credential is refused, however the address is spelled, and the credential cannot sign in over XML-RPC.

= 1.5.19 =
* The connection is read-only for plugins, themes, settings and users: Zinn Digital® can list them to show available updates, and the plugin refuses any change to them made with its credential.

= 1.5.18 =
* The translation template is refreshed so every message the plugin shows can be translated.

= 1.5.17 =
* When your account cannot publish, the plugin now says so in your site's language, under a white-label provider's name where one applies.

= 1.5.16 =
* Dependency security update (Renovate).

= 1.5.15 =
* A site connected through a white-label hosting provider shows that provider's name in the plugin, links to its dashboard, and carries no Zinn® offers.

= 1.5.14 =
* Improved the plugin description: free 24/7 support for everyone, the Zinn® Pro Membership, and clearer English (UK) text.

= 1.5.13 =
* The WordPress.org package no longer carries translation strings from files it does not ship.

= 1.5.12 =
* The readme links the plugin's public source repository.

= 1.5.11 =
* Shows the Zinn® Pro Membership offer in the plugin's Zinn® panel.

= 1.5.10 =
* Fix: no longer crashes on hosts that disable PHP functions such as disk_free_space, getmypid, ignore_user_abort, gzopen or stream_socket_client; each call is checked first and falls back safely.

= 1.5.9 =
* Improved: the shared settings framework is updated (no change to this plugin's settings screen).

= 1.5.8 =
* Plural forms in every language now follow that language's own plural rules (Russian, Polish, Czech, Croatian, Serbian, Arabic, Hebrew, French and others), re-filled by the translator with a human check on the forms it could not tell apart.

= 1.5.7 =
* Security hardening: a database value of any size, with any quotes, backslashes or semicolons, can never turn into SQL when a backup is restored, whatever the server's SQL mode; a restore never runs server-wide or account settings from a backup file.

= 1.5.6 =
* The Zinn® panel now appears only on this plugin's own screens, never on the WordPress dashboard (WordPress.org guideline 11).

= 1.5.5 =
* Serbian: quotation marks are now „…“ throughout, as the Serbian WordPress translation team writes them.

= 1.5.4 =
* Translations follow each language's WordPress.org translation team style guide: its quotation marks, spacing before punctuation, apostrophes and ellipsis, and the forms of address it uses.

= 1.5.3 =
* Japanese follows the WordPress.org Japanese team's style guide: a half-width space around Latin text, half-width colons and question marks.

= 1.5.2 =
* New: two wp-config.php switches for the Zinn Digital® panel. define( 'ZINN_CONNECTOR_PROMO', false ); removes the panel (dashboard widget, settings block and footer), and define( 'ZINN_CONNECTOR_PROMO_HOSTING_URL', 'https://…' ); points its hosting offer at another https address.

= 1.5.1 =
* Every bundled translation is redone with the current Google model: each locale in its own script (Serbian in Cyrillic), in the register its WordPress translation team uses, with the original spacing, placeholders and entities preserved.

= 1.5.0 =
* On sites hosted by Zinn Digital®, this plugin is now installed from WordPress.org, so it updates from WordPress.org like any directory plugin. No change to what it does.

= 1.4.0 =
* Smaller download: the editable translation sources (.po) are no longer shipped; WordPress only ever loads the compiled .mo and .l10n.php files, which are unchanged.

= 1.3.0 =
* Updates install whenever you click Update, even months later: the download link is fetched fresh at install time instead of expiring in WordPress's saved update data.

= 1.2.10 =
* Security hardening: the design-token stylesheet validates every component id and strips anything that could close the inline style.

= 1.2.9 =
* Translations: a word written in the wrong alphabet (for example a Korean word inside a Malayalam sentence, or an Urdu word ending a Punjabi one) is corrected in every language that had one. Each affected string was translated again and checked.

= 1.2.8 =
* Tested up to: 7.1 — the major version only, as WordPress.org's Plugin Check requires (7.1.1 was refused as invalid_tested_upto_minor).

= 1.2.7 =
* Tested up to WordPress 7.1.1.

= 1.2.6 =
* In a right-to-left admin language, the Zinn Digital® menu entry showed its trademark symbol on the wrong side of the name. The name is now isolated so it reads correctly in Arabic, Hebrew, Persian, Pashto and Urdu.
* Number fields on the settings screen are now wide enough to show the whole value; a long value was cut off to its first few digits.

= 1.2.5 =
* Backups: the Backup token setting now says where the token comes from — the site's Backups tab in your Zinn Digital® dashboard, where it is shown once when you choose the plugin connection. It previously said the token was set for you, which it never was.

= 1.2.4 =
* The admin screens' styles and scripts are now enqueued through WordPress rather than printed into the page, so they can be dequeued, deferred or optimised by your site like any other asset — and they still work on a site whose security policy forbids inline code.

= 1.2.3 =
* Translations: every string this plugin's admin shows is now translated in every bundled language. A few strings the machine translator refused were shipping in English; they are now translated by hand.

= 1.2.2 =
* Fixed: when Zinn Digital® could not finish a connection, the plugin said your pairing code had been refused and told you to generate a new one. It now says the problem is on our side and that the same code still works.
* Fixed: the "not connected" notice on the Zinn Digital® overview told you to paste the code "below", where there is no field. It now points to this plugin’s settings.
* Fixed three translations: Arabic showed "ثلاث0" instead of "thirty" minutes, Amharic showed a garbled label for Backups, and Thai carried a stray digit in the settings-import message.
* Now listed in the WordPress.org plugin directory, so you can install it from Plugins → Add New Plugin by searching for "Zinn® Connector".

= 1.2.1 =
* Hardening: a settings rule can no longer be mistaken for a PHP function with the same name. The same shared settings code is what stopped Zinn® Translate saving its settings. Nothing about how this plugin behaves changes.

= 1.2.0 =
A real connection status that says what is wrong and what to do about it, a Disconnect button that actually revokes the credential, and full control over what may be published to your site — status, author, category, images, edits and email notifications. Backups gain an on/off switch, exclusions and a size limit.
= 1.1.3 =
* Fixed: a scheduled backup could exhaust PHP's memory on a large site. The archive is now compressed and uploaded in fixed-size chunks, so peak memory no longer depends on how big the site is.
* Added: a backup is not attempted unless there is room on disk for it, rather than filling the disk and taking the site down.
* Corrected the description of what the plugin sends and when — it listed one outbound request and made several.

= 1.1.2 =
* Fixed: a new release of this plugin could not reach a site that already had it, so no update ever appeared on the Plugins screen.
* Added: automatic updates from the Zinn Digital® control plane — the same signed, checksum-verified update path the other Zinn® plugins use.

= 1.1.0 =
* Added the Zinn® panel: links to Zinn Digital® hosting, the Zinn® marketplace, Zinn Hub® and this plugin's user guide, from inside the WordPress admin.
* Removed an unreachable dashboard screen that no menu entry pointed at.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.2.5 =
Corrects the instructions for connecting off-site backups.

= 1.2.2 =
Clearer messages when a connection cannot be completed, and three translation fixes. Recommended for everyone.
