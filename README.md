# Econoweb Media Optimizer

Free, open-source standalone WordPress plugin by Econoweb Designs.
Copyright 2026 Econoweb Designs. Licensed under GPL-2.0-or-later; see LICENSE.txt.

## Features

- Non-destructive WebP derivatives from eligible JPEG and PNG media.
- Responsive widths and browser-native picture fallback to original image markup.
- Per-image opt-in, bounded bulk generation, optional automatic generation for administrator uploads.
- Global pause, storage reporting and administrator-only delivery inspector.
- Local processing; no external optimization service, subscription or API key.

## Installation and use

Requires WordPress 6.5+, PHP 8.2+, GD WebP encoding and decoding, and writable local uploads.
Install the release ZIP using Plugins > Add Plugin > Upload Plugin, activate, and test on staging.
In Media > Library, optimize an image and check Use optimized image only after testing its public WebP URLs.
Media > Media Optimizer provides global pause and optional automatic generation (off by default).
Automatic generation does not enable delivery. Use Inspect images on the administrator toolbar to verify actual image selection.
Clear page/CDN caches after changing delivery settings. To restore originals, uncheck an image, globally pause, or deactivate the plugin.

## Current limitations

Development preview 0.8.1; prior 0.6.4 tested on one local WordPress environment and a GoDaddy live pilot.
Matching full attachments and registered non-cropped proportional sizes in complete front-end HTML documents, including custom templates, carousels, classic thumbnails and core blocks, are eligible; existing picture elements, unknown/cropped srcsets, unsupported formats and external URLs are skipped.
JPEG images with non-normal EXIF orientation, animated PNGs, sources over 16 MiB or 12 megapixels, and insufficient-memory jobs are skipped.
Default quality 82, maximum output width 1536, bulk jobs up to three images, delivery pilot cap 100 attachments.
Derivatives require verified 0644 modes on POSIX; Windows does not use that check. Public HTTP delivery must still be verified on the host.
Originals and derivatives are retained on deactivation. Permanent Media Library deletion removes generated WebP variants; Trash retains them. Purge page caches after deleting media. Files removed directly via FTP are not detected.
Legacy browser hardware, WooCommerce, unrelated themes, CDNs, multisite and broad performance benchmarks have not yet been validated. CSS backgrounds, partial/streamed responses, client-generated markup, cropped sizes and unknown lazy-loading markup are not covered.
Ensure your hosting configuration prohibits script execution in uploads; caches must bypass logged-in users and inspector requests.
Back up before production deployment.

## Development

Source is plain PHP, CSS and JavaScript; no build step or third-party bundled dependency. See CONTRIBUTING.md, SECURITY.md, CHANGELOG.md.

