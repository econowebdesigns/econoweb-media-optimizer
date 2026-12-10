# Phase 3 — local verification, 2026-12-08

Actual WordPress admin tests:
- ID 1884 consulting: 2248 KiB PNG; 320/480/768/1024/1280/1536px WebP variants: 12.90/23.08/45.88/64.71/88.10/131.50 KiB.
- ID 1806 FVB transparent logo: 70.52 KiB PNG; 320/480/768/840px variants: 5.30/8.93/17.10/17.21 KiB. Original and full-size derivative both had 8949 nonopaque sampled pixels (5px sampling).
- ID 1800 existing WebP: safely rejected without generation.
- All PHP files passed syntax validation; output MIME, dimensions, decode and savings validated during conversion. Original hash checked by engine before manifest persistence.
- No public image delivery hooks; 10 derivatives generated for two attachments only.
- Deferred: explicit encoder failure simulation, cropped subsize family generation, rotated EXIF normalization, legacy fallback variants, visual review, timed browser benchmark, AVIF, bulk/automatic processing. Phase 4 must not claim fallback for modern-only sources without compatible variants.
