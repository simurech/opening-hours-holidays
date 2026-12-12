<p align="center">
  <img src=".wordpress-org/banner-1544x500.png" alt="LocalHours – Business Hours & Local SEO Schema" width="100%">
</p>

<h1 align="center">LocalHours – Business Hours & Local SEO Schema</h1>

<p align="center">
  <strong>Manage and display business hours and holiday exceptions – including schema.org data for local SEO.</strong>
</p>

<p align="center">
  <a href="https://github.com/simurech/localhours/releases"><img src="https://img.shields.io/github/v/release/simurech/localhours?label=stable" alt="Stable Release"></a>
  <a href="https://wordpress.org/"><img src="https://img.shields.io/badge/WordPress-6.6%2B-21759b.svg" alt="WordPress 6.6+"></a>
  <a href="https://php.net/"><img src="https://img.shields.io/badge/PHP-7.4%2B-8892be.svg" alt="PHP 7.4+"></a>
  <a href="https://www.gnu.org/licenses/gpl-2.0.html"><img src="https://img.shields.io/badge/License-GPL--2.0--or--later-green.svg" alt="License GPL-2.0-or-later"></a>
</p>

<p align="center">
  <a href="https://github.com/simurech/localhours/releases/latest">Download</a> ·
  <a href="#shortcodes">Shortcodes</a> ·
  <a href="#for-developers">For developers</a> ·
  <a href="https://pulacha-labs.ch/en/plugins/localhours/">Plugin page</a>
</p>

---

Maintain your business hours and holidays once in the admin and display them anywhere on your site with a block or shortcode. Time zones are handled correctly, full-page caching works, and if you like, the plugin outputs schema.org structured data for local search.

Plugin page with features, screenshots and FAQ: **[pulacha-labs.ch](https://pulacha-labs.ch/en/plugins/localhours/)** (also [in German](https://pulacha-labs.ch/plugins/localhours/)).

> [!NOTE]
> The WordPress.org submission is on its way. Until then, download the ZIP from [Releases](https://github.com/simurech/localhours/releases/latest).

> [!TIP]
> **Formerly "Opening Hours & Holidays"** (up to 2.1.1). Since 3.0.0 all shortcodes use the `localhours` prefix: replace `[opening_hours…]` with `[localhours…]`. The block and all settings are unchanged.

## Screenshots

<table>
  <tr>
    <td width="50%"><img src=".wordpress-org/screenshot-1.png" alt="Weekly table and upcoming holidays"></td>
    <td width="50%"><img src=".wordpress-org/screenshot-2.png" alt="Compact list with status badge"></td>
  </tr>
  <tr>
    <td><sub>Weekly table with today highlighted, an upcoming holiday and the list of exceptions</sub></td>
    <td><sub>Compact list for footers and sidebars with the live "Open now" badge and conditional content</sub></td>
  </tr>
  <tr>
    <td><img src=".wordpress-org/screenshot-3.png" alt="Business hours settings"></td>
    <td><img src=".wordpress-org/screenshot-4.png" alt="Holidays and CSV import"></td>
  </tr>
  <tr>
    <td><sub>Regular business hours with two time windows per day</sub></td>
    <td><sub>Holidays and exceptions with date ranges, yearly entries and the CSV import preview</sub></td>
  </tr>
</table>

## Features

**Business hours & exceptions**
- Regular hours per weekday, up to two time windows per day, also past midnight
- Holidays and exceptions as single days or **date ranges** (e.g. company holidays), optionally **repeating every year**
- **CSV import and export** for holidays, incl. a template and a preview before importing

**Display**
- **"Opening Hours" block** with live preview in the block editor, plus six shortcodes
- "Open now / Currently closed" badge with an **"Opens soon / Closes soon"** hint, updated live
- **Conditional content:** text or buttons only during or only outside business hours
- Time format (12/24 h) and first day of the week follow your WordPress settings
- Customizable design (colors, zebra stripes, badges)

**Local SEO & technical**
- Optional schema.org output (JSON-LD) with business type, address, phone and holiday hours
- Compatible with full-page caching (LiteSpeed, WP Rocket etc.)
- Correct time zone handling, also for international visitors
- Fully translatable, German translation included

## Shortcodes

| Shortcode | Purpose | Attributes |
|---|---|---|
| `[localhours]` | Weekly table, today highlighted | `title`, `title_tag` |
| `[localhours_today]` | Today's hours with optional status badge | – |
| `[localhours_holidays]` | Upcoming holidays and exceptions | `days` (30), `limit`, `title`, `title_tag` |
| `[localhours_compact]` | Compact list for footer/sidebar, identical days grouped | `status`, `title`, `title_tag` |
| `[localhours_if_open]…[/localhours_if_open]` | Content only during business hours | `inline` |
| `[localhours_if_closed]…[/localhours_if_closed]` | Content only outside business hours | `inline` |

All views are also available as the **"Opening Hours"** block.

## Requirements

| Component | Minimum | Tested up to |
|---|---|---|
| WordPress | 6.6 | 7.2 |
| PHP | 7.4 | 8.5 |

## Installation

1. Download the ZIP of the current [release](https://github.com/simurech/localhours/releases/latest).
2. In the WordPress admin, install and activate it under **Plugins → Add New → Upload Plugin**.
3. Configure your hours under the **Opening Hours** menu item.
4. Add the block or shortcodes to pages, posts or widgets.

## For developers

Business type, address and phone are maintained in the settings. For everything else there are filters:

| Filter | Purpose |
|---|---|
| `ohhol_schema_data` | Adjust the schema.org array, e.g. add geo coordinates or a logo |
| `ohhol_output_schema` | Return `false` to skip the JSON-LD on specific pages |
| `ohhol_schema_conflicts` | Adjust the detection of other plugins that output LocalBusiness data |
| `ohhol_time_format` | Change the PHP date format used to display times |

```php
add_filter('ohhol_schema_data', function ($schema) {
    $schema['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => 46.948, 'longitude' => 7.447];
    return $schema;
});
```

<details>
<summary><strong>Development & CI</strong></summary>

```bash
composer install     # PHPCS with WordPress and PHP 7.4 compatibility rules
vendor/bin/phpcs
```

On every push, CI runs PHP lint (7.4 – 8.5), PHPCS, Plugin Check and a version consistency check. A version bump on `main` automatically creates a GitHub release with the plugin ZIP. The WordPress.org graphics live in `.wordpress-org/`.

</details>

## License

GPL-2.0-or-later – see [gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html).

Developed by [Pulacha Labs](https://pulacha-labs.ch/en/) · [@simurech](https://github.com/simurech)
