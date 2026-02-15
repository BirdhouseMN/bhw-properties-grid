=== BHW Properties Grid ===
Contributors: birdhouse
Tags: custom post type, shortcode, ajax
Requires at least: 6.0
Tested up to: 6.4
Stable tag: 1.1.0
License: GPLv2 or later

Registers a Property CPT, Property Groups taxonomy, and shortcodes for single-property and grouped/all-property grids.

== Usage ==
All properties (legacy-compatible grid):
[properties_grid posts_per_view="8" posts_per_view_mobile="3" mobile_breakpoint="768"]

All properties (new shortcode):
[properties posts_per_view="8" posts_per_view_mobile="3" mobile_breakpoint="768" orderby="alpha"]

Group-filtered properties:
[properties group="group-slug" posts_per_view="8" posts_per_view_mobile="3" mobile_breakpoint="768" orderby="manual"]

Single property tile:
[property id="123"]

== Notes ==
- The shortcode enqueues JS/CSS only when it is used.
- The AJAX request is protected with a nonce.
- units_and_buildings is pulled from ACF (if installed) or post meta as a fallback.
- Properties can use a per-property tile label override via Property Tile Labels; when set, it replaces the group-level tile label on that tile.
- Override labels support an optional numeric Sort Priority term meta (lower numbers first).
- In smart sorting (`orderby="auto"` or `orderby="manual"`), items are sorted by: override label priority bucket, then manual property order, then title A-Z.
- Smart sorting label buckets are: labeled with explicit priority first, labeled with no priority next, unlabeled (group label fallback) last.
- `orderby="alpha"` forces pure title A-Z sorting.
- `orderby="manual"` is optional and behaves the same as the default auto-priority mode.
- `posts_per_view_mobile` optionally overrides the visible/load count on mobile.
- `mobile_breakpoint` controls the mobile cutoff in pixels (default `768`).
