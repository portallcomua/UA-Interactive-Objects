=== UA Interactive Objects ===
Contributors: portallcomua
Tags: interactive image, floor plan, real estate, hotspots, property map
Requires at least: 6.2
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create interactive real-estate projects with linked buildings, floors and apartments.

== Description ==

UA Interactive Objects turns JPG/PNG plans into responsive interactive maps. Create a hierarchy of projects, buildings, sections, floors and apartments. Draw polygon or freehand areas and link each area to a child object with its own page, image, description, price, area and availability.

Features:
* Hierarchical objects and automatically generated public pages.
* Polygon and freehand area editor.
* Responsive interactive plans with hover highlighting.
* Available, reserved and sold statuses.
* Child object cards and availability counts.
* Shortcodes: [uaio_project id="123"] and [uaio_object id="123"].
* Free edition supports up to 2 top-level projects.
* PRO is provided through UA Project Manager / UA Pay Box with Freemius Checkout and unlimited projects.

== Installation ==

1. Upload the plugin ZIP through Plugins → Add New → Upload Plugin.
2. Activate UA Interactive Objects.
3. Open UA Interactive Objects → Add object.

== First project ==

1. Create a Project / Complex object and upload its site plan.
2. Create buildings and set their Parent to the project.
3. Edit the project, draw areas and link each area to a building.
4. Repeat for floors and apartments.
5. Publish the objects and insert the generated shortcode into a page.

== Screenshots ==

1. Interactive residential complex map preview.
2. Interactive floor plan with apartment statuses.

== Frequently Asked Questions ==

= Which image formats are supported? =
JPG and PNG images are used as interactive maps. PDF files can be attached for visitors to open; export a PDF page to JPG or PNG when you need to draw interactive areas on it.

= How do I display a project? =
Use [uaio_project id="123"] in a page, post, shortcode block or supported page-builder widget.

= How many projects can I create? =
The Free edition supports up to 2 top-level projects. PRO access and Freemius checkout are managed centrally by UA Project Manager / UA Pay Box. Configure the product service with slug ua-interactive-objects in UA Pay Box.

== Changelog ==

= 1.2.1 =
* Prevented public shortcode access to unpublished objects without WordPress read permission.
* Hardened validation of image, PDF and interactive hotspot data.
* Improved editor recovery when changing plans or cancelling freehand drawing.
* Integrated PRO status and Freemius checkout with central UA Pay Box.
* Removed Freemius SDK and Composer dependency.
* Added two-project Free enforcement before publishing.
* Added frontend hotspot tooltips and complete Ukrainian UI translations.

= 1.1.0 =
* Added hierarchical project and object management.
* Added polygon and freehand interactive map editor.
* Added responsive frontend maps and object cards.
* Added shortcode rendering and GitHub release updater.
* Added Free tier project limit.
