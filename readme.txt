=== BHW Properties Grid ===
Contributors: birdhouse
Tags: custom post type, shortcode, ajax
Requires at least: 6.0
Tested up to: 6.4
Stable tag: 1.0.0
License: GPLv2 or later

Registers a Property CPT and provides a [properties_grid] shortcode that outputs tiles with an AJAX "Show More Properties" button.

== Usage ==
Add this shortcode to any page:
[properties_grid posts_per_view="6"]

== Notes ==
- The shortcode enqueues JS/CSS only when it is used.
- The AJAX request is protected with a nonce.
- units_and_buildings is pulled from ACF (if installed) or post meta as a fallback.
