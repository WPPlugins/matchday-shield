=== Matchday shield ===
Contributors: matchdayshield
Tags: laliga, football, blocked, spain, uptime
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Check whether the football blocks in Spain take your site offline.

== Description ==

During football matches, internet providers in Spain block addresses that many websites share. Sites that have nothing to do with football go offline too, and their owners often find out from their customers.

This plugin tells you whether your site is one of them. Press one button and see:

* whether your site is blocked right now, and by which internet providers in Spain
* how many hours it was blocked in Spain in the last 30 days
* which days it was blocked
* the next match that is likely to bring a block

The answer is on a page under Tools and in a box on your dashboard. You can switch the box off under Screen Options.

The plugin adds nothing to your public site and changes none of your settings. It is free and needs no account.

It speaks English, Spanish, Catalan, Basque, Galician, French, German, Italian and Portuguese.

= Our service =

Matchday shield is also a paid service that keeps websites online during these blocks. The plugin links to it, and works fully without it.

== External services ==

The check runs on our website, matchdayshield.com, because that is where the block data is.

* **When:** only when an administrator presses "Check this site" or "Check again". Never on its own.
* **What is sent:** your site's address, such as example.com, and your language. Like any web request, it comes from your server's IP address.
* **What we keep:** nothing about the check. To answer it, we ask Google's public DNS for your site's addresses.

The service is provided by Simple & Pretty: [terms](https://matchdayshield.com/terms), [privacy policy](https://matchdayshield.com/privacy).

== Installation ==

1. Install and activate the plugin.
2. Go to Tools, then Matchday shield.
3. Press "Check this site".

== Frequently Asked Questions ==

= Why would my site be blocked? =

Providers block an address when a site showing matches without permission uses it. Many websites can share one address, often because they use the same hosting provider or Cloudflare, so all of them go offline together.

= Does the plugin stop the blocks? =

No. It tells you whether they affect your site.

= How fresh is the answer? =

A check uses the latest block data. WordPress then keeps the answer for up to 6 hours, or 15 minutes if your site is blocked right now. Press "Check again" at any time.

= Can I check a site that isn't public yet? =

No. The check needs the address where other people open your site.

= Why does it say my site isn't blocked when visitors can't open it? =

The check only covers the football blocks in Spain. Ask your hosting provider about other problems.

== Screenshots ==

1. A site that was blocked in the last 30 days.
2. The box on the dashboard.

== Changelog ==

= 1.0.0 =
* First version.
