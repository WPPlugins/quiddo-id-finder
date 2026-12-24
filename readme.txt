=== Quiddo ID Finder ===
Contributors: avijitdas
Tags: id, post id, page id, custom post type, admin, id column
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show the ID of any post, page, custom post type, media item, taxonomy term or user, with one-click copy.

== Description ==

**Quiddo ID Finder** is developed by Avijit Das and makes IDs easy to find. Instead of hovering over edit links or digging through the URL bar, you get the ID right where you work.

**Features**

* Sortable **ID column** in the list tables for posts, pages, media and every custom post type.
* ID column for **taxonomies** (categories, tags and custom taxonomies) and **users**.
* **Click-to-copy** ID badges.
* ID in the **Publish box** (Classic Editor) and the **document panel** (block editor).
* Optional ID in **row actions** under the title.
* **Admin bar** item on the front end showing the ID of the current post, page, term or author.
* Settings page to choose exactly which post types and taxonomies to include.
* Lightweight: no external requests, no tracking, no database tables.

IDs are only shown to logged-in users who can access the relevant admin screen. The front end admin bar item requires the `edit_posts` capability, which can be changed with the `avi_quiddo_capability` filter.

== Installation ==

1. Upload the `quiddo-id-finder` folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate **Quiddo ID Finder** through the Plugins screen.
3. Go to **Settings > Quiddo ID Finder** to choose where IDs are shown.

== Frequently Asked Questions ==

= Does it work with custom post types? =

Yes. Every post type that has an admin screen is listed on the settings page. Until you save the settings, all public post types are enabled.

= Can I sort by ID? =

Yes. Click the ID column heading in any list table.

= How do I copy an ID? =

Click the ID badge. It is copied to your clipboard.

= Who can see the IDs? =

Only logged-in users who can open the relevant admin screen. The front end admin bar item is limited to users with the `edit_posts` capability. Use the `avi_quiddo_capability` filter to change it.

= Does it store any data? =

Only a single option, `avi_quiddo_options`, which is removed when the plugin is deleted.

== Screenshots ==

1. ID column in the Posts list table.
2. Quiddo ID Finder settings page.
3. ID in the block editor document panel.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
