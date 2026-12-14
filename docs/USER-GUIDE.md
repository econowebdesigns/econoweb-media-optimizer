# Econoweb Media Optimizer user guide

For WordPress administrators using version 0.9.1 · [Plugin overview](../README.md)

Econoweb Media Optimizer creates smaller WebP copies of public JPEG and PNG images on your server. Your original files and Media Library URLs stay in place.

**Optimized** means copies are ready. **Use optimized image** lets the plugin offer those copies to visitors. **WebP active** confirms that your browser actually loaded one.

[Installation](#installation) · [First image](#try-one-image) · [Inspector](#check-what-visitors-see) · [Bulk and automatic processing](#process-more-images) · [Storage](#understand-storage-and-savings) · [Restore originals](#switch-back-to-originals) · [Troubleshooting](#troubleshooting)

## Installation

You need WordPress 6.5 or later, PHP 8.2 or later, writable local uploads and the GD image library with WebP encoding and decoding. Ask your host to confirm that uploads cannot execute scripts and that page caches bypass signed-in administrators and inspector requests.

1. Back up your files and database. Try the plugin on a staging copy first.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**. Select the plugin release ZIP, choose **Install Now**, then **Activate Plugin**.
3. Go to **Media → Media Optimizer**. Under **Server image editor support**, check the GD entry for WebP. If it is unavailable, ask your host to enable it before continuing.
4. Review **Media overview**. The registered image count includes images that may be ineligible. The configured delivery count shows how many attachments have delivery enabled.
5. Leave automatic optimization off while you test. Select **Open Media Library** to open list view.

Use public images only. If a membership or download plugin restricts access to an image, keep it out of this workflow. Generated files may be reachable at public URLs.

## Try one image

Start with a photo on a page you can easily revisit. Open the page in another tab so you can compare the result.

1. Go to **Media → Library** and switch to **List view**. Find the photo and its **Image optimization** column.
2. Leave **Quality** at **82%** and select **Optimize image**. Wait for **Optimized** and the file-size comparison.
3. On staging, choose **Layout** based on where the photo appears. Use **Full width** for a wide banner or **Half width** for a photo in a two-column section. This helps the browser choose a file size. It does not resize the page layout. The setting applies wherever that attachment is eligible.
4. Check **Use optimized image** and wait for the saved message. The checkbox saves immediately. If you change **Layout** while delivery is enabled, that change also saves automatically.
5. Clear any page and CDN caches. Follow the [inspector steps](#check-what-visitors-see) before enabling more images. Check that the WebP file loads for a signed-out visitor too.

If the photo looks soft, try **90%**. If the file is still large, try **70%**. Choose **Regenerate WebP**, review the delivery checkbox again and repeat the visual check. Look closely at text, fine edges and transparent areas.

## Check what visitors see

1. While signed in as an administrator, open the public-facing page containing your photo.
2. Select **Inspect images** in the WordPress toolbar. Scroll to the photo so any lazy-loaded image has time to load.
3. Read the label beside the image. Use **Show details** or **Hide details** to expand or collapse the list.
4. Check a wide desktop window and a narrow mobile view. Reload at each size and compare sharpness, cropping and alignment.
5. Select **Stop inspecting images** in the toolbar. Open the page in a private browser window to check the signed-out experience.

| Inspector label | What it means |
| --- | --- |
| WebP active | Your browser loaded a generated copy. Check its pixel dimensions and attachment ID. |
| Original fallback | The plugin offered an alternative and the browser selected the original. |
| Already modern | The image already uses WebP or AVIF outside the plugin’s generated copies. |
| Original / not served by optimizer | The browser loaded a regular image. Check the delivery checkbox, global pause and eligibility. |
| Waiting for image | Scroll into view and allow time for loading. |
| Image failed to load | Switch back to originals, clear caches and check the file URL. |

For a direct delivery check, open your browser’s developer tools, select **Network**, filter by **Img** and reload. Find the WebP request under `uploads/ewmo/`. Open its URL in a private window and confirm the image displays. If it returns an access error or a missing-file error, disable delivery for that attachment while you investigate.

## Process more images

### Bulk optimization

In **Media → Library**, use list view and select **up to three images**. Choose **Optimize selected images (WebP)** from **Bulk actions**, then **Apply**. Read the success count and any individual errors before starting the next group. Review each image and enable delivery individually. Version 0.9.1 allows up to 100 attachments configured for optimized delivery.

### Automatic optimization

Under **Media → Media Optimizer**, check **Automatically optimize new PNG/JPEG uploads by administrators** and choose **Save settings**. Eligible new administrator uploads use quality 82 and a maximum output width of 1,536 pixels. Existing media still needs manual or bulk processing. New copies still require delivery approval.

To stop generating copies on upload, clear the same checkbox and save. To stop serving existing copies, use the separate delivery controls below.

## Understand storage and savings

The Media Library compares the original with the largest generated WebP. For example, a 1 MB original and a 400 KB WebP represent about 60% less data for that file. A phone may select a smaller copy. The percentage does not predict total page speed or disk space saved.

**Media → Media Optimizer** shows the generated file count and total size. Several widths can exist for one photo. Originals remain on disk, so storage use can increase even when visitors download fewer bytes. **Scan limited** means the figures cover only part of the storage scan. **Cleanup candidates** can include older versions still used by cached pages. Avoid deleting files directly through FTP.

## Switch back to originals

| Goal | What to do |
| --- | --- |
| Restore one image | In the Media Library, clear **Use optimized image** and wait for confirmation. |
| Restore the whole site temporarily | In **Media → Media Optimizer**, select **Pause optimized delivery on the entire website** and **Save settings**. Individual choices and generated files remain. Clear the pause and save to resume. |
| Remove WebP copies for one image | Disable delivery first, clear caches, then choose **Remove generated copies** and confirm. The original stays in the library. |
| Stop using the plugin | Pause delivery, clear caches and verify the originals. In **Plugins → Installed Plugins**, deactivate Econoweb Media Optimizer. Deactivation retains generated files. If you want to remove copies, use the per-image controls before deactivation. |

After changing delivery or removing copies, purge page and CDN caches and reload the affected pages while signed out. **Permanently deleting a Media Library attachment also deletes the original.** Use **Remove generated copies** when you want to keep it.

## Troubleshooting

| Problem | What to check |
| --- | --- |
| I cannot see the controls | Sign in as an administrator who can edit the attachment. Use list view and check **Screen Options** for the **Image optimization** column. |
| The image is skipped | Use a public, locally stored JPEG or PNG. Animated PNGs, JPEGs needing EXIF rotation, images over 16 MiB or 12 megapixels and jobs exceeding available memory are skipped. Try a smaller, correctly oriented copy. |
| The checkbox is unavailable | Generate a valid WebP first. If generation fails, check GD WebP support, writable uploads and available server memory. |
| Delivery is enabled but the original appears | Check **Delivery status**, clear caches and inspect again. Existing picture elements, cropped sizes, external URLs, CSS backgrounds and images inserted by JavaScript may stay unchanged. |
| A request failed | Reload the library and verify the saved state before retrying. If cleanup is incomplete, wait for other media operations to finish. |
| A formerly public image is now private | Disable delivery, remove generated copies, purge cached copies and verify the old URLs while signed out. Changing visibility alone cannot remove every cached copy. |

If you need help, record the plugin, WordPress and PHP versions, the image format and dimensions, the exact message and the steps that produced it. Omit credentials, private media and personal data. Follow the [security reporting instructions](../SECURITY.md) for security concerns.
