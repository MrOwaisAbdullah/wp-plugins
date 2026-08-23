=== Octively – AI Chatbot, Live Chat & Lead Capture ===
Contributors: mrowaisabdullah
Tags: ai chatbot, live chat, chatbot, lead generation, customer support
Requires at least: 6.3
Tested up to: 7.0
Stable tag: 0.2.0
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add an AI chatbot, live chat launcher, and lead capture form to every page — Octively has a permanent free plan, no theme editing required.

== Description ==

[Octively](https://octively.com) is a white-label AI chatbot builder for freelancers and agencies — build an agent, train it on your own documents/FAQs/website, capture leads into a built-in pipeline, and give clients a branded portal to see their own conversations, leads, and analytics. Octively has a **permanent free plan** (no credit card, no trial timer) to build and try your first bot.

This plugin is the fastest way to install your Octively chatbot widget on a WordPress site: paste your embed key once, and the widget loads on every front-end page — no header/footer plugin, no theme editing, no Custom HTML block.

Features:

* One settings field for the widget itself: your Octively embed key, with a **Test key** button that confirms the key is valid and checks it's actually domain-locked to this site (not just "a" real bot)
* Optional one-click **Connect to Octively** — see your bot's status (active/inactive, today's conversation and lead counts, quick links to the dashboard's Conversations and Leads pages) right in wp-admin, and turn the bot on or off without opening the dashboard. Read-only plus that one toggle; nothing else about the bot — no conversation or lead content — is ever visible to or stored by WordPress
* AI chatbot + live human handoff, lead capture forms, and quick-question chips — all configured in your Octively dashboard, none of it in WordPress
* Loads the widget script deferred, in the footer, so it never slows down your page's own render
* No other plugin settings to configure — the widget's appearance (color, position, welcome message, etc.) is controlled entirely from your Octively dashboard, so it stays in sync automatically
* Clean removal: deactivating keeps your key and connection (in case you re-activate later); deleting the plugin removes everything, including revoking the connection on Octively's side

You need an [Octively](https://octively.com) account and a bot's embed key to use this plugin — it does not create an account or a bot for you. Octively's free plan covers your first bot at no cost.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/octively-chat-widget/`, or install the plugin through the WordPress admin's Plugins screen.
2. Activate the plugin through the "Plugins" screen in WordPress.
3. In your Octively dashboard, open your bot's **Overview** page, find the Embed Script panel, and click **Copy key** (starts with `pk_`) — not Copy script, which copies the full HTML tag instead.
4. In WordPress, go to Octively (in the admin menu) and paste the key into the Embed Key field, then Save Changes.
5. Visit your site — the chat launcher should appear within a second or two.
6. Optional: scroll to **Bot Status & Control** and click **Connect to Octively** to see live status and get an on/off toggle for the bot right in wp-admin. Requires this site to be served over HTTPS; the embed key above works regardless.

== Frequently Asked Questions ==

= Do I need an Octively account? =

Yes. This plugin only installs the widget script for a bot you've already created at octively.com — it doesn't sign you up or create a bot.

= Why doesn't the widget appear after I save my key? =

The most common cause is a domain mismatch: each bot is locked to the Store URL set in its Octively settings, and the widget refuses to load anywhere else. Confirm this site's domain matches that Store URL. See the Settings page in this plugin for the full troubleshooting list.

= Can I change the widget's color, position, or welcome message here? =

No — those are configured in your Octively dashboard, not in this plugin. This plugin only handles installing the script; everything else the widget shows is fetched live from your Octively account, so a change there appears on your site without touching WordPress again.

= What does Connect actually give WordPress access to? =

Exactly two things, for exactly one bot: reading its status (active/inactive, today's conversation and lead counts) and toggling it active/inactive. It cannot read conversations, export leads, or change any other setting. You can disconnect from either WordPress (the Disconnect link) or your Octively dashboard at any time.

= I turned the bot off from WordPress — why did it go offline on my other site too? =

The on/off toggle applies to the bot itself, not just this WordPress site — if that same bot is embedded elsewhere (another site, a Shopify store, etc.), turning it off here turns it off everywhere it's embedded. The toggle asks for confirmation before submitting for exactly this reason.

= What does the plugin store in my database? =

Two options: `octively_embed_key` (the widget's public key) and, only if you use Connect, `octively_status_token` (a separate, private credential — never shown in your site's HTML, unlike the embed key). Nothing else.

== Screenshots ==

1. The Octively settings page — embed key field, active/inactive status, and troubleshooting list.
2. Bot Status & Control after connecting — live status, on/off toggle, and a link to full details in the dashboard.

== Changelog ==

= 0.2.0 =
* Added: optional OAuth-style Connect flow — bot status widget (active/inactive, today's conversations/leads) and an active/inactive toggle, both read/write via a separate, revocable, HTTPS-only credential distinct from the public embed key. Connect also syncs the bot's Store URL to the connected site automatically.
* Added: **Test key** button next to the Embed Key field — confirms the key resolves to a real bot and checks whether its Store URL actually matches this site's domain.
* Added: **View recent conversations** / **View leads** links in the connected status card, deep-linking to the Octively dashboard — no conversation or lead content is ever exposed to or stored by WordPress.

= 0.1.0 =
* Initial release: settings page for the embed key, front-end widget script injection via `wp_enqueue_script()` + `wp_script_attributes`, activation redirect to Settings.

== Upgrade Notice ==

= 0.2.0 =
Adds an optional Connect flow for bot status + on/off control. No action needed — the existing embed key keeps working exactly as before.

= 0.1.0 =
Initial release.
