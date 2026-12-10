# Phase 10 — security hardening release candidate
- Public media checks reject non-public attachment parents, passwords, invalid paths and integration vetoes.
- Canonical source and derivative path validation, bounded manifest and HTML/storage work.
- Persistent striped locks and deferred permanent-deletion cleanup.
- Invalid AJAX input rejected; inspector cache bypass requires authenticated authorized nonce.
- Existing functional tests: 20; added isolated security tests: 11.
- Release gate: WordPress Plugin Check/WPCS, authenticated role tests in real WordPress, live-site staging and private media lifecycle review.
- Warning: generated copies remain public after third-party ACL or parent visibility changes until explicitly removed. Do not distribute as security-validated until this limitation is reviewed. No automatic third-party ACL discovery.

## RC2 validation
Local WordPress 7.2: synthetic disposable PNG optimized, delivery enabled, parent changed to private, every generated variant removed, original preserved, delivery disabled, regeneration blocked. Test data removed afterwards. Anonymous/subscriber/contributor/author/editor capability rejection verified in real WordPress.
Plugin Check 2.2.0 initial full run: 18 errors, 25 warnings (including native filesystem primitives and metadata). After contextual output and input fixes, focused Security scan: 0 errors, 4 warnings (two deliberately fresh prepared existence checks, no caching).
Native local filesystem operations are intentional for atomic rename/flock and canonical path safety; non-local filesystem adapters are not supported. Full recheck and two-site regression remain release gates.

## Release validation
Final comprehensive scan: 14 native filesystem standards errors and five documented warnings. Both live pilot websites run RC2; dashboard and image delivery verified, zero failed image loads reported in inspected homepages. Stable package differs only by version metadata and documentation. Third-party ACL and caching limitations remain.
