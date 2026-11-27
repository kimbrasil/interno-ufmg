=== Interno UFMG - Rotas e Horários ===
Contributors: brunobicalho
Requires at least: 5.8
Tested up to: 7.1
Stable tag: 2.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress plugin for managing and displaying UFMG Pampulha Campus internal shuttle bus routes, stops, and timetables.

== Description ==

Interno UFMG is a WordPress plugin designed to publish, manage, and distribute operational information for the internal shuttle bus service of the Universidade Federal de Minas Gerais (UFMG) at the Pampulha Campus.

It centralizes bus lines, route variants, itineraries, georeferenced stops, route geometries, and departure timetables into a single data source, serving a public shortcode with an interactive Leaflet map, an installable offline-capable PWA, a public REST API, and an administrative panel with bulk JSON/CSV import and academic calendar management.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/interno-ufmg` directory, or install the plugin directly through the WordPress Plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Open the **Interno UFMG** menu in the WordPress admin to manage stops, lines, timetables, and the vacation/recess calendar, or import data from JSON/CSV files.
4. Add the `[interno_ufmg_rotas]` shortcode to any page or post, or access the PWA at `/interno/`.

== Changelog ==

= 2.1.0 =
* Initial release with interactive Leaflet map, PWA with offline support, REST API, admin CPTs, academic calendar, and JSON/CSV importer.
