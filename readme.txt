=== Gravity Forms Smart Fields ===
Contributors: custom-development
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later

Adds Smart Phone, Date of Birth, and pre-checked Smart Consent fields to Gravity Forms.

== Description ==

This is a separate Gravity Forms add-on and does not replace Gravity Forms.

Version 1.2.1 fixes DOB calendar navigation in normal embeds and popups and opens empty DOB calendars on the current date.

== Installation ==

1. Upload and activate the plugin.
2. Open a Gravity Form.
3. Add fields from the Smart Fields group.
4. Configure country and optional icon settings.

== Changelog ==

= 1.2.1 =
* Keep the DOB calendar open when using previous/next arrows.
* Keep the DOB calendar open while switching between day, month, and year views.
* Open an empty DOB calendar on the current date/month.
* Reset an empty calendar to the current date when reopened or after page reload.
* Apply the fix to standard shortcode embeds and dynamically inserted popup forms.

= 1.2.0 =
* Initialize fields inserted dynamically by Elementor and other popup builders.
* Prevent letters and manually typed special characters in Phone and DOB fields.
* Sanitize pasted values to digits only.
* Render the DOB calendar above popup containers without clipping.
* Make Smart Consent compatible with standard Gravity Forms consent CSS selectors.
* Reduce opinionated field styling so theme and Elementor CSS can control appearance.
* Include VOB-POPUP-CUSTOM-CSS.css for Gravity Form 11.

= 1.1.0 =
* Added custom DOB calendar day, month, and year views.
* Added international phone country options with US default.
* Added optional left icon settings.
