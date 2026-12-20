=== A Tao Deep ===
Contributors: gidibao
Tags: privacy, gdpr, external requests, fonts, embeds
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A quiet watch over the doors your site opens to the outside, in plain words, with a hint on how to close each one.

== Description ==

*Fishes should not be taken from the deep.* (Tao Te Ching, 36)

Every page of a website can open doors to other houses: letters from a font service, a video from YouTube, an avatar from Gravatar, a call to a server far away. Each door lets a little of your visitors out: their IP address, the page they are reading, sometimes much more.

A Tao Deep shows you these doors, calmly, one by one. Not a risk score, not a wall of tables: for each door, two lines in plain words. **What goes out**, and **how to close it**.

It is the third seed of the A Tao family, after A Tao Echo (the echo) and A Tao Breath (the breath). This one is the deep.

= In the page =

Under **Tools › Open doors**, press **Look now**. A Tao Deep looks at your home page, your latest post and, if you like, one more page of your choice, as a visitor who is not logged in sees them. It reads them from inside your site (as Site Health does), so nothing leaves the garden while it looks.

It finds what the visitor's browser would fetch from elsewhere:

* fonts, styles and scripts from other servers, including the fonts hidden inside your own stylesheets
* images, embedded pages, audio and video
* early handshakes (preconnect, dns-prefetch) and preloads
* well-known services named inside the scripts of the page, such as analytics

= Behind the scenes =

A Tao Deep also keeps a quiet watch over the addresses your site calls on its own, without any visitor: updates, spam checks, licences, services. For each one you see who knocks (WordPress itself, or which plugin or theme), how many times, and when it last happened.

= Plain words for many houses =

A Tao Deep knows the most common doors by name: Google Fonts, Adobe Fonts, Font Awesome, the WordPress emoji, Gravatar, Jetpack, YouTube, Vimeo, Spotify, SoundCloud, X, Instagram, Google Maps, Facebook, Google Analytics, Cloudflare, public file services such as jsDelivr and cdnjs, captchas, payment services, Akismet, WordPress.org, GitHub. For every other house it still gives plain words, chosen by the kind of door.

= Today's depth =

A small box on the Dashboard with the line of the day from the Tao Te Ching, in the ink of the day (the same colours as Today's echo and Today's breath), and a quiet count of the doors. You can hide it from Screen Options.

= What it never does =

* It blocks nothing and changes nothing on your site: it only looks and tells.
* It sends nothing anywhere: no tracking, no external requests, no account.
* It keeps only the names of the houses (host names), never full addresses and never what passes through the doors.
* Everything it keeps is removed when you delete the plugin.

Less code. More meaning.

== Installation ==

1. Install A Tao Deep from Plugins › Add New, or upload the `a-tao-deep` folder to `/wp-content/plugins/`.
2. Activate it.
3. Go to Tools › Open doors and press **Look now**.

The watch behind the scenes begins by itself from the moment you activate the plugin.

== Frequently Asked Questions ==

= Does A Tao Deep make my site GDPR compliant? =

No plugin can do that by itself, and A Tao Deep does not try. It helps you see what your site shares, so you can decide with a clear mind, write an honest privacy policy, and close the doors you don't need.

= Does it block anything? =

No. It only looks and tells. To load embeds only after a click, a plugin such as Embed Privacy does it gently; to ask your visitors for consent, use a consent manager.

= Why does it say "I couldn't look"? =

To look at your pages, your site must be able to reach itself (a loopback request). Some hosts or security settings don't allow it. Tools › Site Health will tell you more.

= What does it see, and what can it miss? =

It reads the HTML of the pages and your own stylesheets, as they leave the server. Doors opened later by scripts while the page runs, or only after a visitor accepts cookies, may not appear. Behind the scenes, it sees the calls made through the HTTP API of WordPress, which is the way almost all plugins and themes are expected to use; a few may call out in other ways.

= Who can see the page? =

Only administrators (users who can manage options).

= Can I add my own known doors? =

Yes, with the `a_tao_deep_known_doors` filter. Each door is an array with `match` (host names), `name`, `what` and `close`.

= How do I hide Today's depth? =

Open Screen Options at the top of the Dashboard and untick "Today's depth".

== External services ==

A Tao Deep does not connect to any external service, and it sends no data to me or to anyone else.

* **Look now** requests the pages and stylesheets of your own site from your own server (a loopback request, as Site Health does). It never requests an address on another site, and it follows a redirect only if it stays on your site. The request identifies itself only as "A Tao Deep" and its version.
* **Behind the scenes** only listens to the requests your site already makes through the WordPress HTTP API and keeps their host names. It makes no requests of its own.
* The list of well-known host names inside the plugin (Google Fonts, YouTube, jsDelivr…) is only used to recognise a door and describe it in plain words. Nothing is ever loaded from them.

== Screenshots ==

1. Tools › Open doors: a simple line at the top, then the first door found in your pages.
2. The doors in the page, each with what goes out and how to close it.
3. Behind the scenes: the addresses your site calls on its own, and who knocks.
4. Today's depth on the Dashboard, in the ink of the day.
5. The three sisters together on the Dashboard: Today's echo, Today's breath and Today's depth.

== Changelog ==

= 1.0.0 =
* First seed: the doors in the page and behind the scenes, in plain words, with Today's depth on the Dashboard.

== Upgrade Notice ==

= 1.0.0 =
The first seed of A Tao Deep.

== Credits ==

I conceived and directed A Tao Deep. The words and the code were created with Claude, and the watercolour ensō of the icon and of Today's depth, with the koi resting in the deep, with ChatGPT. Every idea grew from my own vision, and the last word was always mine.

The lines of the Tao Te Ching are from the translation by James Legge (1891), in the public domain.

The font Cormorant Garamond (Italic) by Christian Thalmann is bundled under the SIL Open Font License 1.1 (see `assets/fonts/OFL.txt`).
