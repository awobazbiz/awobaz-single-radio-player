=== AWOBAZ Single Radio Player ===
Contributors: awobaz
Tags: radio, radio player, streaming, azuracast, icecast
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A clean, customizable single-station radio player for WordPress with Now Playing metadata and a polished responsive interface.

== Description ==

AWOBAZ Single Radio Player is built for websites that need one focused live radio player without a heavy station directory.

The plugin starts blank. It does not include a station name, stream URL, metadata endpoint, or sample broadcaster configuration. Add your own station details in the WordPress admin screen and place the shortcode wherever you want the player to appear.

Features include:

* Single-station live audio player
* Responsive desktop and mobile design
* Custom accent, background, surface, text, LIVE badge, and border colors
* Modern, Minimal, and Dark Glass design presets
* Rounded, square, or circular station artwork
* WordPress Media Library logo picker
* Live design preview in the admin screen
* Optional animated waveform
* Optional volume and share controls
* Optional sticky player mode
* Optional autoplay attempt
* Now Playing support for AzuraCast, Icecast, SHOUTcast, and generic JSON endpoints
* Secure server-side metadata requests using the WordPress HTTP API
* No remote JavaScript libraries or runtime code CDN dependencies

Use this shortcode:

`[awobaz_single_radio]`

== Installation ==

1. Upload the plugin ZIP from Plugins > Add New > Upload Plugin, or copy the plugin folder to `/wp-content/plugins/`.
2. Activate AWOBAZ Single Radio Player.
3. Open Radio Player in the WordPress admin menu.
4. Add your station name and stream URL.
5. Optionally add a logo, Now Playing API URL, station details, and custom colors.
6. Add `[awobaz_single_radio]` to a page, post, or shortcode-compatible area.

== Frequently Asked Questions ==

= Does the plugin include a radio stream? =

No. The plugin installs with blank station and stream settings. You must use a stream you are authorized to publish.

= Does autoplay always work? =

No. Modern browsers can block audible autoplay until a visitor interacts with the page. The plugin can attempt autoplay but cannot override browser policy.

= Which stream types work? =

Standard browser-supported audio streams such as MP3 and AAC work directly. HLS playback depends on native support in the visitor's browser/device.

= Does Now Playing require an API? =

Yes. Add the JSON metadata endpoint supplied by your streaming platform. The plugin includes parsers for common AzuraCast, Icecast, SHOUTcast, and generic JSON responses.

== Screenshots ==

1. Radio Player settings and live preview.
2. Custom player color controls and design presets.
3. Responsive front-end radio player.

== Changelog ==

= 1.0.0 =
* Initial public release.
* Clean single-station radio player with blank station and stream defaults.
* Responsive Modern, Minimal, and Dark Glass player designs.
* Custom accent, background, surface, text, LIVE badge, and border colors.
* WordPress Media Library logo picker and artwork shape controls.
* Live admin design preview.
* Optional waveform, volume, sharing, sticky mode, autoplay attempt, and LIVE badge.
* Now Playing metadata support for common JSON-based radio platforms.
* Optional AWOBAZ DTS Inc front-end credit, disabled by default and enabled only by the site administrator.
* No bundled station, stream, or metadata service.
* No runtime JavaScript CDN dependency.

== Upgrade Notice ==

= 1.0.0 =
Initial public release.

== External Services ==

The plugin does not contact an external service by default. If a site administrator enters a Now Playing metadata endpoint, the plugin makes server-side requests to that administrator-configured URL to retrieve current track information. The destination service, terms, and privacy policy depend on the endpoint selected by the site administrator.

The optional AWOBAZ DTS Inc credit links to awobazdts.com only when the site administrator explicitly enables that front-end credit.

== Credits ==

Developed and maintained by AWOBAZ DTS Inc.
