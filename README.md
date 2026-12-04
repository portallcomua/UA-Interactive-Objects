# UA Interactive Objects

WordPress plugin for interactive real-estate projects: complex → building → section → floor → apartment. Draw polygon or freehand areas on JPG/PNG plans and link each area to a child object.

## Implemented
- Hierarchical public objects and separate pages.
- Project, building, section, floor, apartment/unit and custom object types.
- WordPress Media Library image upload.
- Polygon and freehand drawing editor with saved zones.
- Areas link to child objects.
- Responsive interactive frontend map with hover highlighting and status colors.
- Child cards with image, status, area, rooms and price.
- Available child-object count.
- Shortcodes: `[uaio_project id="123"]` and `[uaio_object id="123"]`.
- Free tier: up to 2 top-level projects.
- GitHub release updater.

## Requirements
WordPress 6.2+, PHP 7.4+.

## Install and create a project
1. Upload the ZIP from GitHub Releases in Plugins → Add New → Upload Plugin.
2. Activate and open UA Interactive Objects → Add object.
3. Create a Project / Complex and upload its site plan.
4. Create each building as a child (set Parent to the project).
5. Edit the project, draw zones and link each zone to its building.
6. Create floors as children of buildings, then apartments as children of floors.
7. Upload plans to floors and connect the apartment areas.
8. Publish the objects. Each has its own public page.
9. Copy the shortcode from the object editor into a page, post, shortcode block or Elementor shortcode widget.

## Notes
- Interactive plans currently use JPG/PNG. Convert PDF pages to an image before drawing.
- Child objects must exist and have the correct Parent before linking areas.
- Freemius SDK integration requires the product credentials being created by the product owner; it is not configured in this initial remote code pass.
- Release workflow packages the plugin ZIP and creates a GitHub Release. Automated screenshots still require a configured demo WordPress site.

GPL-2.0-or-later.
