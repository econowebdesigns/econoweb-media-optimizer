=== Econoweb Media Optimizer ===
Tags: images, webp, performance, responsive images
Requires at least: 6.5
Requires PHP: 8.2
Stable tag: 0.8.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Generate responsive WebP images locally while preserving original JPEG and PNG files.

== Description ==
Standalone development preview. No external optimizer or API key required. Image delivery is opt-in, with native picture fallback and an administrator-only inspector. See README.md for limitations.

== Installation ==
1. Upload the ZIP using Plugins > Add Plugin > Upload Plugin.
2. Activate and test in staging.
3. Open Media > Library, optimize a supported image, verify public derivative URLs and enable optimized delivery.

== Changelog ==
= 0.8.1 =
Remove generated variants and delivery settings on permanent attachment deletion.
= 0.8.0 =
Extend eligible responsive WebP delivery to custom theme templates and carousels in complete front-end HTML documents.

= 0.7.0 =
Support eligible featured images, Query Loop thumbnails and proportional WordPress-generated sources; preserve original markup and skip unknown lazy-loading markup.

= 0.6.4 =
Verify POSIX permissions on generated derivatives and exclude invalid permission modes from delivery.

