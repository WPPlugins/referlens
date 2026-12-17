=== Referlens – AI Referral & Crawler Analytics ===
Contributors: unservant
Tags: ai traffic, chatgpt, ai crawlers, analytics, gptbot
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See how many visitors ChatGPT, Perplexity, Claude, Gemini and Copilot send you, and which AI bots crawl your site. Cookie-free.

== Description ==

People now ask AI assistants instead of searching Google. **Is ChatGPT sending you visitors? Is Perplexity citing your pages? Which AI bots are reading your content?**

Google Analytics lumps all of this into "referral" or "direct". Referlens shows it in one clean dashboard inside WordPress.

= AI visitors =

Counts visitors who arrive from AI assistants, by assistant and by page:

* ChatGPT
* Perplexity
* Claude
* Gemini
* Microsoft Copilot
* DeepSeek
* Grok
* Meta AI
* Le Chat (Mistral)
* You.com

Works with page caching: a tiny script (under 1 KB) sends a request **only** when a visit came from an AI assistant. Normal visitors are never tracked.

= AI crawlers =

Detects 20+ AI bots, groups them by company and shows what each one is for (training, search index or a live answer to a user's question):

GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-User, Claude-SearchBot, PerplexityBot, Perplexity-User, Meta-ExternalAgent, Amazonbot, Applebot, Bytespider, CCBot, MistralAI-User, DuckAssistBot, cohere-ai and more.

= What you see =

* AI visitors per day, by assistant, with share of total
* The pages AI assistants send people to
* Which AI crawlers read your site, how often and when they were last seen
* The pages AI crawlers read most
* A summary widget on your WordPress dashboard

= Privacy first =

* No cookies
* No IP addresses
* No personal data
* No external services: everything stays in your WordPress database
* Data is stored as daily totals and kept for 90 days

== Installation ==

1. Install and activate the plugin.
2. Open **Referlens** in the admin menu.
3. That's it: tracking starts immediately. To test it, open `yoursite.com/?utm_source=chatgpt.com` in a new tab and refresh the dashboard.

== Frequently Asked Questions ==

= Does it slow my site down? =

No. Crawler detection is a simple user-agent check, and the visitor script does nothing for normal visitors. Data is stored as one row per page per day, so the table stays small.

= Why don't I see AI visitors in Google Analytics? =

Many AI assistants open links without a clear referrer, or analytics tools group them under "referral". This plugin recognises the AI assistants' own domains and `utm_source` tags (ChatGPT adds `utm_source=chatgpt.com` to many links).

= My site uses full-page caching. Does it still work? =

AI visitors: yes, they are counted by a small script that runs even on cached pages. AI crawlers: crawler requests served directly from a full-page cache (without loading WordPress) may not be counted.

= Is it GDPR friendly? =

It stores no cookies, no IP addresses and no personal data, only daily counts per page and per AI source.

= Can I add another AI assistant or bot? =

Yes, developers can use the `aitt_referral_sources` and `aitt_crawlers` filters.

== Screenshots ==

1. AI visitors per day, top AI source and AI crawler totals.
2. Visitors by AI assistant, and which AI crawlers read your site with their purpose.
3. The pages AI assistants send people to and the pages AI crawlers read most.

== Changelog ==

= 1.0.0 =
* First release.
