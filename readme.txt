=== Kheroa Core ===
Contributors: artprojectgroup
Tags: blocks, contact form, tabs, icons, wpml
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Content blocks, contact form and design tools that stay with the site when the theme changes.

== Description ==

Kheroa Core keeps in a plugin what should not depend on the theme. It is also the base of the Kheroa Bridge converters, which move sites from a page builder to blocks.

= Features =

* 22 content blocks: tabs, flip box, countdown, counter, progress bar, before and after, image hotspots, modal, chart, star rating, text path, shape divider, share buttons, table of contents, scroll progress, views counter, news ticker, Lottie animation, account form, widget area, breadcrumbs and icon.
* Each block loads its styles and scripts only on the pages that use it.
* Icons as inline SVG, with Font Awesome Free included and no icon fonts.
* "Tooltip" text format, and a "Carousel" style for the Gallery block, with optional arrows that also work in groups, post lists and product lists.
* Form block with one block per field, delivery by email, spam protection and optional Turnstile.
* Language links for WPML.
* Site identity settings and design abilities for AI agents.
* Converted sites keep the icons, colours, fonts, post types and page CSS of their old builder without the builder or the converter.
* Conversion engine and screen shared by the Kheroa Bridge converters, loaded only while one is active.

== Changelog ==

= 0.1.0 =
* First release: form, WPML language links, identity and design abilities.
* 22 content blocks, the Tooltip format and the Carousel style, until now part of Kheroa Bridge for Avada.
* Design of converted sites (icons, colours, fonts, post types and page CSS) kept without the converter.
* Conversion engine for the Kheroa Bridge converters.
* Global Styles imported or changed from WP-CLI now apply to the site.
* Icons keep their size next to long texts.
* Optional arrows in the carousels of galleries, groups, posts and products.
* Screen to convert from the dashboard for the Kheroa Bridge converters.
* With several converters active, WP-CLI names the fonts after the right builder.
* Warning when a Google font is not fully downloaded; the next import completes it.

== Credits ==

Icons: Font Awesome Free 5.15.3 and 6 by Fonticons, Inc., CC BY 4.0 (https://fontawesome.com/license/free).
Lottie player: lottie-web 5.10.0 by Airbnb, MIT License (https://github.com/airbnb/lottie-web).
