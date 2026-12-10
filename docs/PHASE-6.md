# Phase 6 - Local pilot, 2026-12-08

Version 0.5.0 permits existing width-based srcsets only when every candidate matches registered uncropped WordPress image metadata and source aspect ratio. The original img and srcset remain untouched. The half-width profile uses explicit viewport breakpoints. No theme changes.

Seven image pilot: consulting (1884), custom development (1887), audits (1890), maintenance (1892), modernization (1882), seasonal hero (1910), seasonal care (1911). All seven loaded WebP in Edge, with PNG fallback. Seasonal images retained native srcset. Four newly enabled service images selected 768px derivatives at 511px rendered width and were rolled back; modernization returned to PNG. Pre-existing enabled IDs 1884, 1910 and 1911 retained.

Full-resolution WebP bytes: 876332 across seven files. 768px variants: 323244 bytes across seven files. Actual desktop candidate sizes: 1536px for consulting and both seasonal images, 768px for four other services. These are file sizes, not measured network transfer or page load timing.

Pending: actual legacy browser, mobile viewport, cold-cache timing, visual comparison, cropped and missing-file regression, cross-theme/hosting validation, automatic upload, cleanup, packaging. No live deployment.
