# Security

Do not include credentials, personal data, production paths, database exports or private logs in bug reports.
This software is provided as is; dedicated support and future updates are not promised.
The plugin processes local registered attachments only, uses capability and nonce protections, retains originals, and validates generated derivatives. These controls are not a guarantee of security.
Test in staging. Keep WordPress and PHP maintained, block executable uploads at the host level, and exclude admin/inspector requests from public caches.

## Public media restriction (0.9.0)

This plugin is intended only for public images. Generated WebP files are directly readable from the uploads directory, even before delivery is enabled. Do not use it for confidential or membership-restricted media. Private, draft, password-protected and non-public attachment parents are excluded; an integration can veto eligibility via ewmo_public_media_allowed. WordPress cannot reliably discover every third-party access control rule. If an image becomes restricted, remove all its generated copies and purge public caches/CDNs. WordPress parent status/password changes and attachment edits attempt origin cleanup; large batches and lock contention may defer cleanup to WP-Cron. Use Remove generated copies for third-party access changes and verify origin URLs no longer load. Disabling delivery alone does not remove files. Copies already cached or downloaded cannot be recalled. No guarantee of security or ongoing support is offered. Keep WordPress, PHP and GD patched.


## Coding-standard exceptions (0.9.1)

Native local file handles and flock preserve concurrency; atomic rename prevents partial publication. Exact-path unlink and empty-directory removal avoid redirected or recursive deletion. Verified POSIX permissions remain required. Two prepared uncached existence checks deliberately bypass stale post caches; DONOTCACHEPAGE preserves caching interoperability. Each exception is scoped to the relevant line and sniff. A clean Plugin Check result does not imply independent security certification.
