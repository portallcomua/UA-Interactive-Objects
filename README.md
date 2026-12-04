# UA Interactive Objects

WordPress plugin for interactive real-estate projects: complex → building → section → floor → apartment. Draw polygon or freehand areas on JPG/PNG plans and link each area to a child object.

## Implemented
- Hierarchical public objects and separate pages.
- Project, building, section, floor, apartment/unit and custom object types.
- WordPress Media Library image and PDF attachment.
- Polygon and freehand drawing editor with saved zones.
- Areas link to child objects.
- Responsive interactive frontend maps, status colors and hover/focus tooltips.
- Child cards with image, status, area, rooms and price.
- Recursive available-apartment counts.
- Shortcodes: `[uaio_project id="123"]` and `[uaio_object id="123"]`.
- Free tier: maximum 2 top-level projects; enforcement occurs before publishing.
- PRO: unlimited projects, with payment and entitlement handled by UA Project Manager / UA Pay Box.
- GitHub release updater using static metadata and a permanent latest-release package URL.
- Ukrainian and English interface strings.

## Requirements
WordPress 6.2+, PHP 7.4+. UA Project Manager with UA Pay Box is required for PRO checkout and license verification. The Free edition works without it.

## Install and create a project
1. Upload the plugin ZIP from GitHub Releases in Plugins → Add New → Upload Plugin.
2. Activate and open UA Interactive Objects → Add object.
3. Create a Project / Complex and upload its site plan.
4. Create each building as a child (set Parent to the project).
5. Edit the project, draw zones and link each zone to its building.
6. Create floors as children of buildings, then apartments as children of floors.
7. Upload plans to floors and connect apartment areas.
8. Publish the objects. Each has its own public page.
9. Copy the shortcode from the object editor into a page, post, shortcode block or Elementor shortcode widget.

## PRO / Freemius setup
The plugin registers the service slug `ua-interactive-objects` in the central UA Pay Box. Configure Freemius Product ID, Plan ID, Product Secret Key and checkout details in UA Project Manager → UA Pay Box → Services. Freemius webhooks and license records remain centralized in UA Pay Box; this plugin does not bundle the Freemius SDK or store secret keys.

## Security and compatibility
- Public shortcodes do not expose draft, private or pending objects to visitors without the corresponding WordPress read permission.
- Saved image, PDF and hotspot data is validated and bounded before it is stored.

## Notes
- Interactive plans use JPG/PNG. PDF files can be attached for visitors to open; export a PDF page to an image when you need interactive zones on it.
- Child objects must exist and have the correct Parent before linking areas.
- Screenshots in the repository are illustrative previews; final directory screenshots should be captured from a running demo site.

GPL-2.0-or-later.
