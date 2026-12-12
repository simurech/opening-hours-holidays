=== LocalHours – Business Hours & Local SEO Schema ===
Contributors: simon61
Tags: opening hours, business hours, local seo, schema, holidays
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage regular opening hours and holiday exceptions, display them via shortcodes and add schema.org structured data for local SEO.

== Description ==

Copying opening hours into your theme's footer, then updating them by hand every holiday season, gets tedious fast. LocalHours lets you manage your business hours in one place and display them anywhere on your site — with correct time zone handling, cache compatibility, and optional schema.org structured data for local search visibility.

**Features**

* Regular opening hours per weekday, with up to two time windows per day (e.g. morning and afternoon) — also past midnight
* Holiday exceptions: closed days or modified hours for single dates or **date ranges** (e.g. company holidays), optionally **repeating every year**
* **CSV import & export** for holidays — import a list of public holidays from a spreadsheet in seconds (template included)
* **"Opening Hours" block** for the block editor with live preview, plus six shortcodes
* "Open now / Currently closed" badge with **"Opens soon / Closes soon"** hint, updated live without reloading
* **Conditional content**: show text or buttons only while you are open or closed
* Compatible with full-page caching (LiteSpeed Cache, WP Rocket and others) — the current day, badge and holiday filtering are applied in the browser
* Correct time zone handling: the status always reflects your business's local time, even for international visitors
* Times follow your site's time format (12/24 hours) and first day of the week
* Optional schema.org structured data (JSON-LD) for local SEO: business type, address, telephone, regular and holiday hours
* Customizable colors (badges, zebra stripes, text) — font and primary colors are inherited from your theme
* No external requests, no tracking, no upsell

**Shortcodes**

* `[localhours]` — weekly table, today highlighted. Attributes: `title`, `title_tag`
* `[localhours_today]` — today's hours with optional status badge
* `[localhours_holidays]` — upcoming holidays/exceptions. Attributes: `days` (default 30), `limit`, `title`, `title_tag`
* `[localhours_compact]` — compact list, consecutive days with identical hours are grouped. Attributes: `status`, `title`, `title_tag`
* `[localhours_if_open]…[/localhours_if_open]` and `[localhours_if_closed]…[/localhours_if_closed]` — content shown only while open or closed. Attribute: `inline`

All views are also available as the **Opening Hours** block.

**Developers**

* `localhours_schema_data` — filter the schema.org array, e.g. to add geo coordinates or a logo
* `localhours_output_schema` — return false to skip the JSON-LD block on specific pages
* `localhours_schema_conflicts` — adjust the detection of other plugins that output LocalBusiness data
* `localhours_time_format` — change the PHP date format used to display times

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install it via the Plugins screen.
2. Activate the plugin.
3. Configure your hours under the **Opening Hours** menu item.
4. Add the shortcodes to your pages, posts or widgets.

== Frequently Asked Questions ==

= Does the plugin work with caching plugins? =

Yes. The parts that depend on the current date and time (today's row, the "Open now" badge, holiday filtering) are rendered in the visitor's browser using your site's time zone, so cached pages always show correct information.

= Which time zone is used? =

The time zone configured in Settings → General. Visitors from other time zones see the status of *your* business's local time.

= How do I mark a public holiday? =

Add an entry under "Holidays & exceptions" with the date, choose "Closed" or "Modified hours", and optionally add a note such as "Public holiday".

= Does the plugin add structured data? =

Optionally, yes. Enable "Schema.org structured data" in the settings and the plugin outputs a LocalBusiness JSON-LD block with your regular hours and upcoming exceptions.

= How do I import public holidays? =

Under "Opening Hours", download the CSV template, fill in column A (date, e.g. 25.12.2026 or 2026-12-25) and column B (title), then upload it. You'll see a preview before anything is saved. The export contains all fields (ranges, modified hours, "every year") and can be imported again.

= Can I show a "Call us now" button only during opening hours? =

Yes: `[localhours_if_open]Call us now: …[/localhours_if_open]`. The content is shown or hidden in the browser, so it also works with page caching.

= Another SEO plugin already outputs LocalBusiness data. What should I do? =

The settings page shows a hint when Yoast Local SEO or Rank Math Local SEO is active. Enable structured data in only one plugin to avoid duplicate data.

= Can I manage opening hours for more than one location? =

Not currently. The plugin manages a single set of opening hours and holidays per site.

= Is there a Pro version with more features? =

No, this plugin is free and self-contained. There are no paid upgrades or premium add-ons.

== Screenshots ==

1. Weekly table with today highlighted, an upcoming holiday shown inline and the list of upcoming holidays incl. a date range
2. Compact list for footers and sidebars with the live "Open now" badge and conditional content
3. Settings: regular opening hours with two time windows per day
4. Holidays & exceptions with date ranges and yearly entries, plus the CSV import preview
5. The "Opening Hours" block with live preview and settings in the block editor

== Changelog ==

= 1.0.0 =
* Initial release.
