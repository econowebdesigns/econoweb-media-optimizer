# Changelog

## 0.8.1 - development preview
- Clean all generated WebP generations and delivery settings on permanent Media Library deletion; preserve Trash and unrelated files.

## 0.8.0 - development preview
- Extend delivery to eligible images in complete front-end HTML documents, including custom theme attachment images and carousels.
- Skip partial, non-HTML, encoded and download responses; preserve original fallback and per-image opt-in.
- Protect quoted attributes, existing pictures and raw-text elements from rewriting.
- Isolated delivery regression tests passed; live theme validation pending.

## 0.7.0 — development preview
- Add classic thumbnail and core featured-image delivery hooks, including Query Loop.
- Match registered non-cropped proportional WordPress intermediate sizes; preserve original fallback markup.
- Skip alternate lazy-load attributes, existing picture elements and raw templates.
- Isolated delivery regression tests passed; browser/theme validation pending.

## 0.6.4 — development preview
- Verify actual POSIX mode after chmod and exclude incorrectly permissioned derivatives from delivery.
- Local syntax checks and GoDaddy live regeneration/public delivery pilot passed.
- Added open-source license, public installation and contributor documentation. Runtime code unchanged from the deployed 0.6.4 build.

## 0.6.3
- Apply 0644 permissions to staged and existing validated derivatives.

## 0.6.2 and earlier
- Non-destructive responsive WebP generation, media library controls, global pause, optional upload automation, storage reporting and administrator inspector.

