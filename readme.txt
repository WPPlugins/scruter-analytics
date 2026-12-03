=== Scruter Analytics ===
Contributors: scruter
Tags: analytics, statistics, privacy, cookieless, gdpr
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Audience measurement without cookies by Scruter Analytics, a European web analytics service. One site code, nothing to code.

== Description ==

Scruter Analytics measures the visits of your site without cookies and without personal data: pages viewed, sources and campaigns, countries and devices, goals and revenue, in a simple dashboard, with no consent banner to show for it. This plugin installs it on WordPress:

* adds the Scruter Analytics script to every public page of the site (not the admin, the feeds or the embeds);
* « Connect to Scruter »: one click opens your Scruter account, you choose the site and come back with its code filled in (or paste the code yourself, Settings › Scruter Analytics);
* does not count the visits of logged-in users with the roles you choose (administrators by default);
* the script options that make sense on WordPress: pages not measured, measured domains (a staging copy then sends nothing), « Do Not Track »;
* WooCommerce: the revenue of each order, sent once from its « order received » page, with no order number and no customer data;
* keeps the script from being delayed, combined or rewritten by caching and optimisation plugins (WP Rocket, LiteSpeed Cache, Autoptimize, SiteGround Speed Optimizer, Perfmatters, FlyingPress, Cloudflare Rocket Loader).

The dashboard, goals, funnels, reports, outbound link and file download tracking are set in the Scruter console, not in WordPress.

You need a Scruter account and a site: [scruter.net](https://scruter.net/en).

= With Scruter CMP and the WP Consent API =

Scruter Analytics sets no cookie and stores nothing in the visitors' browsers, so there is no consent to wait for. With the Scruter CMP plugin, nothing to set: the banner never blocks Scruter Analytics, and the CMP does not load the script a second time when this plugin already adds it. The plugin declares itself to the [WP Consent API](https://wordpress.org/plugins/wp-consent-api/), so the API's Site Health check does not list it among the plugins that do not follow it.

== External services ==

This plugin connects your site to Scruter Analytics, a web analytics service operated by Scruter (a European company, servers in the European Union). It is the plugin's purpose: without a Scruter site, the plugin prints nothing.

**1. The Scruter Analytics script, on the public pages of your site.** Once a site code is set and the script is switched on, every public page of the site includes `https://cdn.scruter.net/s.js` (not the WordPress admin, the feeds or the embeds, and not for logged-in users of the roles you exclude). The visitor's browser loads it from the Scruter CDN and sends each page view to `https://cdn.scruter.net/e`: the address of the page, the referrer, the screen width and the browser language, and, on WooCommerce « order received » pages when that option is on, the order total and its currency. Clicks on outbound links and file downloads, and the time spent and scroll depth of each page, are sent too. When advanced analysis is switched on for the site in the Scruter console, the script also loads `https://cdn.scruter.net/x.js`, which sends aggregated measures of the page to `https://cdn.scruter.net/x` (clicks and scrolling on page elements, form steps, loading times and script errors), never what visitors type nor the text of what they click. The usual HTTP request carries the visitor's IP address and user agent: Scruter uses them to answer, to tell visitors apart for the current day through a hash with a salt deleted after two days, and to find the country and city; they are not stored. No cookie is set, nothing is stored in the browser (except the opt-out flag of a visitor who chooses not to be measured).

**2. The Scruter console, when an administrator clicks « Connect to Scruter ».** The browser of the administrator goes to `https://app.scruter.net/integrations/connect` with the address of this settings page and a random, single-use value; after signing in and choosing the site, the console sends the browser back with the site's public code. Nothing about your WordPress installation, its users or its content is sent, and nothing happens unless the administrator clicks the button.

The plugin itself makes no request from your server.

Service provided by Scruter: [terms of use](https://scruter.net/en/legal/terms), [privacy policy](https://scruter.net/en/legal/privacy), [data processing agreement](https://scruter.net/en/legal/dpa).

== Installation ==

1. Install and activate the plugin.
2. Go to Settings › Scruter Analytics and click « Connect to Scruter »: sign in to your Scruter account (or create one), choose the site and confirm. You come back with the site code filled in. The domain of your WordPress admin must be the domain of the Scruter site, one of its subdomains or one of its allowed domains; you can also paste the code yourself (for example `ATMONA01`, shown in the Scruter console, Site settings › Script).
3. Remove the Scruter script from your theme or from another plugin if you added it by hand before: visits would be counted twice.
4. Open your site in a private window: your visit shows in the Scruter console within seconds.

== Frequently Asked Questions ==

= Where do I find my site code? =

« Connect to Scruter » fills it in. Otherwise: in the Scruter console, open your site, then Site settings › Script. It looks like `ATMONA01`. You can paste the whole script tag, the plugin extracts the code.

= « Connect to Scruter » says that no site matches. =

The console only sends the code back to a domain of the site: its domain, its subdomains, or a domain added to its other allowed domains (Scruter console › Site settings › General). Add the domain of your WordPress admin there, or paste the code by hand.

= Do I need a consent banner for Scruter Analytics? =

Scruter Analytics sets no cookie, stores nothing in the browser and keeps no personal data: there is no consent banner to show for it. Your site may need a banner for other services; Scruter Analytics does not wait for it.

= My own visits are counted. =

Logged-in users with the roles checked in Settings › Scruter Analytics are not counted (administrators by default). When you browse logged out, open `https://your-site/#scruter-ignore` once in that browser: Scruter stops counting it.

= A caching or optimisation plugin delays the script. =

The script carries the attributes those plugins recognise, and the plugin adds it to the exclusion lists of WP Rocket, LiteSpeed Cache, Autoptimize, SiteGround Speed Optimizer, Perfmatters and FlyingPress. If yours still delays it (« Delay JavaScript execution »), exclude `cdn.scruter.net` from that option and clear its cache: a delayed script only counts the visitors who interact with the page.

= How is WooCommerce revenue measured? =

When the option is on, the « order received » page of each order sends one event (`Purchase` by default) with the order total and its currency. The order is marked as sent: reloading the page sends nothing more. Orders awaiting payment, failed or cancelled are not sent. Send amounts in the currency of the Scruter site, then create a goal on the event in the Scruter console.

= Which filters can I use? =

`scruter_analytics_should_print` (bool) to keep the script off some requests, and `scruter_analytics_script_attributes` (array) to add attributes to the tag, such as `data-include`. A Content Security Policy plugin adds its nonce through WordPress's own `wp_script_attributes` filter.

== Screenshots ==

1. Settings › Scruter Analytics: « Connect to Scruter », or the site code typed by hand, and the measurement options.
2. Back in WordPress: connected, Scruter Analytics measures the site.
3. In the Scruter console, choose the site this WordPress belongs to.
4. The console names the destination before sending the public site code back.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
