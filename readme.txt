=== Hupuna Live Chat ===
Contributors: nducduydev
Tags: live chat, chatbot, ai chat, woocommerce, customer support
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live chat for your website: an AI assistant answers visitors 24/7 and your team takes over from the Hupuna Care inbox.

== Description ==

Hupuna Live Chat adds a chat bubble to your website and connects it to your Hupuna Care workspace.

* **AI assistant first** — answers questions, prices and product details with the bot you configured for this website in Hupuna Care.
* **Hand-over to people** — visitors can ask for staff at any time; staff reply from the same Hupuna Care inbox used for other channels.
* **Many websites, one inbox** — install the plugin on your main site and every satellite site; each one has its own bot and appears separately in Hupuna Care.
* **WooCommerce aware** — on product pages the assistant knows which product the visitor is looking at (can be turned off).
* **Display rules** — hide the chat for administrators, on page types (cart, checkout…), on URL patterns, or on desktop / mobile; delay the bubble.
* **Your own buttons** — `[hupuna_chat_button]` shortcode, any link to `#hupuna-chat`, or the CSS class `hupuna-chat-open`.
* **Lightweight** — one small asynchronous script (about 14 KB gzipped) in a closed Shadow DOM, so it neither slows the page nor clashes with your theme. Cache plugins (WP Rocket, LiteSpeed Cache, Autoptimize, SiteGround Optimizer) are told not to delay or combine it.
* **Secure by design** — connect with a one-time code; the site secret is stored encrypted; nothing is sent until you connect.
* **Admin tools** — Site Health check, suggested privacy-policy text, WP-CLI commands, multisite-safe uninstall.

You need a Hupuna Care workspace. The bot, the replies and the conversations are managed there.

== External services ==

This plugin relies on **Hupuna Care**, a customer-care service (SaaS) operated by Hupuna. The chat window, the AI assistant and the conversations are provided by that service, so the plugin does nothing useful without it. **A Hupuna Care account (workspace) and a connect code are required.**

Server called: the Hupuna Care address entered on the settings page. It starts as `https://care.hpntech.net` (Hupuna's server); a company running its own Hupuna Care server can enter its own address. Nothing is sent before an administrator connects the plugin.

What is sent, and when:

* **When an administrator clicks "Connect"** (or runs `wp hupuna-chat connect`): the connect code, this website's address and name, and the WordPress, PHP and plugin versions, to `<Care address>/api/public/v1/web-chat/...`, so Hupuna Care can register the website.
* **After connecting with a code, twice a day**: this website's address and the WordPress, PHP and plugin versions (signed with the site secret), so Hupuna Care can show which websites are online. Disconnecting stops it. Sites connected by pasting a site key never send it.
* **When an administrator clicks "Check connection"**: the site key, to confirm it works from this website's address.
* **When an administrator saves the "Texts & AI" tab**: the texts and the AI-knowledge documents entered there (signed with the site secret).
* **On every front-end page where the chat is shown**: the visitor's browser loads the chat script `<Care address>/widget/hupuna-chat.js` and asks for the chat settings. When the visitor chats, the messages, the files they attach, the contact details they choose to give, the page they are on (and the WooCommerce product if enabled) are sent to Hupuna Care. The browser stores only a chat session token in localStorage.
* **AI replies**: Hupuna Care may send the conversation to the AI model provider it is configured with (for example DeepSeek, Google Gemini or OpenAI) to write the reply.

Hupuna Care: https://care.hpntech.net
Terms of Service: https://care.hpntech.net/dieu-khoan
Privacy Policy: https://care.hpntech.net/chinh-sach-bao-mat

== Installation ==

1. Install and activate the plugin (Plugins → Add New → search "Hupuna Live Chat", or upload the zip).
2. In Hupuna Care, create a connect code for websites.
3. In WordPress go to **Settings → Hupuna Live Chat**, paste the Hupuna Care address and the code, click **Connect**.
4. Open your website in a private window — the chat bubble appears in the corner.

Command line: `wp hupuna-chat connect HPC-XXXX-XXXX --api-base=https://care.example.com`

== Frequently Asked Questions ==

= The chat does not show up =

Check, in order: the site is connected (Settings → Hupuna Live Chat), "Show the chat bubble" is on, you are not logged in as an administrator (hidden for admins by default), and the page is not excluded by your display rules. Then clear your cache plugin's cache.

= "This website address is not in the allowed domains" =

Add the website's address (including www or not) to the site's allowed domains in Hupuna Care, then click "Check connection".

= My host blocks outgoing requests =

Use "Paste the site key instead" on the settings page. The chat works the same; only the twice-daily version report is off.

= Does it work with page caching? =

Yes. The page only contains a static script tag; everything personal is loaded by the visitor's browser from Hupuna Care.

= What happens when I delete the plugin? =

Its settings and keys are removed from this website (on every site of a multisite network). Conversations stay in Hupuna Care.

== Screenshots ==

1. The chat window on a website: AI assistant and staff replies.
2. Settings → Hupuna Live Chat: connect with a code.
3. Display rules.

== Changelog ==

= 1.2.0 =
* The chat now shows on every page right after connecting: page caches are cleared automatically after connecting, saving, disconnecting and updating the plugin (LiteSpeed, WP Rocket, W3 Total Cache, WP Super Cache, WP Fastest Cache, SiteGround, Autoptimize, Breeze, Cache Enabler, Hummingbird, Nginx Helper, Cloudflare plugin).
* "Check the home page" button: tells whether the chat shows on the home page, and if not, whether a page cache or a setting is the cause. "Clear page cache" button.
* "Chat on the website" card lists every display condition with its state.
* "Show on every page" button on the Display tab. The chat is no longer hidden from logged-in administrators by default.
* Full-width settings page with connection status and shortcuts in the header.

= 1.1.0 =
* New version number so the update is easy to recognise; same features as 1.0.0.

= 1.0.0 =
* Connect with a connect code or a pasted site key; "Change connection" switches code, key or Care address without disconnecting first. The Care address starts as https://care.hpntech.net.
* Display rules (devices, delay, page types, URLs), WooCommerce product context, shortcode and #hupuna-chat links, cache-plugin compatibility, Site Health, privacy text, WP-CLI, multisite uninstall.
* Visual editor: drag the button anywhere, drag its corner dot to resize it, resize and round the open chat window, quick sliders, "Real size" preview at 100 % for computers and phones.
* Chat button: chat icon or avatar / logo, size per device, glow and shake effects with fine-tuning, circle or rounded square, border width and colour.
* Colours for this website (main, button, glow, border) with suggested colours; empty = follow Hupuna Care.
* Open the chat by itself on computers, phones or both after N seconds, again on every page load (or after N hours once a visitor closed it); invitation bubble; hide the round button; layer order.
* "Texts & AI" tab: texts and AI knowledge per website synced to Hupuna Care, form before the chat, staff photo, test chat.
* Vietnamese translation included.
