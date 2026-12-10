# Phase 7 - Development release

Version 0.6.0: global pause without changing attachment preferences; opt-in automatic generation for new administrator PNG/JPEG uploads. Delivery remains separately opt-in. Nonce and manage_options guard global settings. No originals or derivatives are deleted.

Local Edge test: global pause restored consulting PNG; resume restored WebP; three configured attachments preserved. Auto setting saved and restored to off. Upload hook unit harness covered off, non-admin, duplicate invocation, existing attachments and unsupported MIME. Real upload integration test still pending.

Pending production gates: actual upload test, mobile and legacy browsers, cold-cache timing, other themes/hosts, anonymous/cache isolation, derivative cleanup and storage management. Package is a development release for staging only; do not deploy live without approval.

## Phase 7 follow-up (v0.6.2)

- Verified local dashboard storage: initially 46 WebP files, 2,563,556 bytes, no obsolete files. Later observed four unreferenced variants under ID 1917 (173,570 bytes); no matching attachment/manifest in local database. Retained for safety; no originals or existing derivatives deleted.
- Added early DONOTCACHEPAGE on inspector query requests and private/no-store/no-referrer response headers. Anonymous invalid nonce request returned HTTP 200 with these headers and no inspector assets. Upstream cache behavior still requires host-level verification.
- Local homepage emitted two picture elements with original PNG fallback. Both original PNG and 320px WebP URLs returned HTTP 200 with correct content types. Original sizes 2,378,362 and 2,088,075 bytes; 320px variants 18,274 and 10,968 bytes. Sizes differ in resolution; not page-speed measurements. Actual legacy browser and controlled cold-cache page timing remain pending.
- CLI upload integration blocked by file readability limitations; browser file selection permission declined. Restored auto generation off; all three delivery preferences preserved. Real browser upload remains unverified.
- No live deployment. Other themes/hosts and mobile/legacy devices require separate staging validation.

## Phase 7 continued validation (v0.6.2)

- Owner confirmed automatic upload optimization works; recorded as user-verified rather than an automated integration pass.
- Edge responsive viewport tests: requested 390 and 320 CSS-pixel widths (actual inner widths 410 and 336); both seasonal homepage images loaded 480x320 WebP. At actual desktop inner width 1606, both selected 1536x1024 WebP. All four mobile image checks and both desktop checks reported complete with nonzero natural dimensions. Viewport reset; no settings changed.
- Desktop-selected 1536x1024 variants: 176,974 and 117,926 bytes versus original PNG sources 2,378,362 and 2,088,075 bytes. Combined 294,900 vs 4,466,437 bytes (93.4% smaller). All four requests HTTP 200. Single-request timings in this environment fluctuated from 3.21 to 4.45 seconds; no reliable page-speed claim. Browser performance API unavailable in current testing interface; cold-cache whole-page benchmark outstanding.
- PHP lint: all nine plugin files passed. Dashboard verified v0.6.2, three delivery settings, 50 WebP files.
- Actual obsolete browser/device and independent hosting/theme integration tests still require a suitable environment. No live changes.
