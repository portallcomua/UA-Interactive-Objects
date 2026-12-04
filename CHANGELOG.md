# Changelog

## 1.2.1
- Prevented public shortcode access to unpublished objects without WordPress read permission.
- Hardened validation and size limits for saved image, PDF and hotspot data.
- Improved plan replacement and pointer-cancel behavior in the drawing editor.

## 1.2.0 — Integration and quality pass
- Replaced the incorrect standalone Freemius SDK/Composer approach with the existing UA Project Manager / UA Pay Box integration.
- Automatically registers the `ua-interactive-objects` license service.
- Checks PRO entitlements against the central Pay Box license records and opens the configured Freemius Checkout.
- Displays configured Freemius pricing in plugin settings.
- Enforces the Free limit of two top-level projects before a new project is published.
- Added frontend hotspot tooltips, locale loading and missing Ukrainian translations.
- Added rewrite-rule flush on activation/deactivation.
- Removed the Freemius Composer dependency.
- Expanded CI to lint PHP, validate JavaScript and compile translations.

## 1.1.0 — Initial functional build
- Added hierarchical objects, polygon/freehand maps, PDF attachments, shortcodes, object cards and GitHub update metadata.
- Added product landing page, logo artwork and illustrative preview images.

## Remaining release QA
- Confirm CI passes on the final commit and produce the installable release ZIP.
- Run one end-to-end WordPress scenario with UA Project Manager active: create a complex, building, floor and apartment; confirm checkout and PRO status; confirm the Free cap.
- Capture real WordPress admin/frontend screenshots from a demo installation.
