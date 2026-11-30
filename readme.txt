=== Sage Page Builder ===
Contributors: emilioaraujocosta
Tags: page builder, blocks, editor
Requires at least: 7.1.4
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 0.5.0.87
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A visual WordPress page builder with 37 Free widgets and responsive editing.

== Description ==
Sage Page Builder Free is a visual page builder for WordPress with 37 free widgets and responsive editing options. Create content and page layouts for business websites, portfolios, blogs, landing pages, and other WordPress projects.

= Widget examples (37 Free widgets in the full catalog) =
* Content: Heading, Text, Button, Blockquote.
* Media: Image, Gallery, Video, Audio.
* Layout: Columns, Grid, Divider, Spacer.
* Design: Icon Box, Icon List, Social Icons, Star Rating.
* Interactive: Sidebar Drawer, Image Comparison.
* Code: Custom HTML and Shortcode.
* Site elements: Simple Table, Breadcrumbs, Site Logo.

= Custom HTML =
Write HTML and CSS in dedicated code fields and preview the result in the editor. Build script-free interactive content with input, label, forms, details and summary, plus CSS selectors such as :checked and :has(). Rendering is isolated in a sandboxed iframe, so widget CSS does not affect the surrounding page.

Saving complete HTML and CSS requires the WordPress unfiltered_html capability. WordPress KSES filtering applies to other users. JavaScript is not executed. The iframe height is configurable; browser support determines the availability of modern CSS selectors. Form submissions require an appropriate action endpoint supplied by the site owner.

= Shortcode =
Insert a shortcode registered by an active plugin into a dedicated field. The published page uses the native WordPress do_shortcode() processor. An editor preview is available on request and requires permission to edit the page. Previews are isolated; shortcodes that need JavaScript, external styles or a complete page context should also be checked on the published page.

= Key Features =
* Visual editing for WordPress pages.
* 37 built-in widgets in the Free edition.
* Responsive editing options for different screen sizes.
* Layout tools for arranging content in columns and grids.
* Compatibility with previously saved layouts where supported.
* Optional integration with a separately distributed Sage Page Builder Pro add-on.

= Free and Pro =
The examples listed above are part of the 37-widget Free catalog. Additional Pro-only widgets require the separately distributed Sage Page Builder Pro add-on. The Free edition does not enable creation of Pro-only widgets.

Existing saved layouts are preserved where supported. Back up your website before upgrading, especially if your layouts include widgets from another edition.

== Installation ==
1. Back up your WordPress database and files.
2. In your WordPress dashboard, go to Plugins > Add New Plugin.
3. Search for Sage Page Builder, then install and activate the Free plugin.
4. Open Sage Page Builder to start editing your pages.
5. After an upgrade, verify that your existing layouts display correctly before making changes.

If you have the separately distributed Sage Page Builder Pro add-on, it may be activated alongside the Free edition. Do not activate a second competing Free edition at the same time.

== Frequently Asked Questions ==

= How many widgets are included in the Free edition? =
Sage Page Builder Free includes 37 widgets for content, media, layout, design and site elements.

= Do I need the Pro add-on to use the Free edition? =
No. The 37 Free widgets can be used without the Pro add-on. Pro-only widgets require the separate extension.

= Are Custom HTML and Shortcode included for free? =
Yes. Both are included in the 37-widget Free catalog and can be saved, edited and duplicated without the Pro add-on.

= Can I run JavaScript or PHP in Custom HTML? =
No. The widget is intended for HTML and CSS. The sandbox prevents JavaScript execution, and entered PHP is never evaluated. Complete HTML/CSS authoring requires the unfiltered_html capability, including any restrictions imposed by WordPress multisite.

= Can I create interactive exercises with HTML and CSS? =
Yes. Radio buttons, checkboxes, labels, details and summary can be combined with :checked and :has() for script-free interactions. Modern selector support depends on the visitor's browser.

= Will shortcodes from other plugins work? =
Shortcodes registered by active plugins are processed through WordPress. Their output and behavior remain the responsibility of those plugins. Editor previews may not reproduce scripts, external styles or all page-specific context.

= Are saved page layouts preserved when upgrading? =
Existing storage formats are retained and previously saved layouts are preserved where supported. Back up your site and verify your layouts after updating.

== Changelog ==

= 0.5.0.87 =
* Added Custom HTML and Shortcode to the Free catalog (37 widgets).
* Sandboxed HTML/CSS preview and rendering; capability-based HTML filtering.
* Native WordPress shortcode rendering and authorized editor preview.



= 0.5.0.79 =
* Align text domain and distribution folder with the existing WordPress.org plugin slug.
* Address Plugin Check findings for translation, form input handling and release metadata.
* Fix single-value layout metadata reads in WordPress.
* Preserve existing layout storage and Free/Pro compatibility hooks.
* Tested in an isolated local WordPress 7.1.4 clone with Free and Pro; broader compatibility requires validation.

= 0.5.0.78 (development build) =
* Mission 08: source-aligned PT-BR/EN catalogs, native WordPress translation integration and scoped editor localization.
* Preserves 35 Free + 85 Pro widget identities and saved formats.
* Development notes are not part of this public-release candidate.


= 0.5.0.73 (development build) =
* Enforce source-page password and visibility rules across layout render paths.
* Preserve the WordPress password form for legacy Sage pages.
* Catalog and saved data formats unchanged: 35 Free + 85 Pro widgets.
* Earlier changelog entries below describe their historical versions.


= 0.4.51 =
* Adjust the SQL query-filter compatibility check for the two identified Gutenberg callbacks and the identified WordPress.com Atomic diagnostic comment callback.
* Keep unknown query filters blocked and preserve the existing layout revision, transaction, backup and verification checks.
* Local save/readback of one Text widget passed; behavior on WordPress.com hosting remains to be validated.

= 0.4.50 =
* Integrated 21 Free widgets with the separate Pro add-on in isolated local testing.
* Added read-only inspection of mixed Free/Pro layout JSON; importing and restoring mixed layouts remain blocked in the editor.
* The initial 0.4.50 package was validated in a local upgrade test; server-specific save compatibility is addressed in 0.4.51.


= 0.4.30 =
* Expand every distributed JavaScript file for source readability. Parser comparison confirms that formatting preserves the JavaScript syntax tree.
* Keep editor and translation reference sources identical to their runtime assets.
* Document the source workflow and Free/Pro compatibility boundary for review.

= 0.4.29 =
* Fix import and restore failures caused by a missing validation method.
* Allow verified Free edits around unchanged legacy Pro widgets without enabling Pro widget creation.
* Prevent deletion or duplication of containers holding protected legacy Pro widgets.
* Reject malformed scalar fields, invalid stored layouts, and non-list JSON roots before saving.
* Preserve existing JavaScript, CSS, storage keys, widget renderers and Pro integration hooks.

= 0.4.27 =
* Improve readability and layout of the editor JavaScript without changing its parsed program structure.
* Keep the distributed editor script and editable source copy identical.


= 0.4.26 =
* Remove author-site URLs from newly created example buttons and templates, avoiding promotional links in default content.
* Existing saved links and layouts remain unchanged. No change to Pro compatibility hooks.

= 0.4.25 =
* Preserve JSON backslashes and quotes when taking snapshots of legacy layouts using WordPress post metadata.
* No changes to layout editor, widget rendering, or import/restore controls.

= 0.4.24 =
* Remove inline JavaScript onclick handler from history restoration confirmation.
* Use an enqueued JavaScript event listener for the same confirmation behavior.
* Preserve the 14 Free widgets and legacy data safeguards.


= 0.4.20 =
* Consolidate and correct source-code documentation for WordPress.org review.
* Explain the boundary between Free renderers and legacy compatibility data.
* No runtime code modifications.


= 0.4.17 =
* Document locations of the editable JavaScript, CSS and PHP source files.
* Include source discovery copies of the editor and translation scripts.
* No runtime behavior changes; still requires manual compliance review.


= 0.4.16 =
* Update release documentation and test notes; no runtime feature changes.
* Document that the Free 0.4.15 package passed Plugin Check (PCP) on the local test site, and saved page layouts were observed intact after update.

= 0.4.15 =
* Restrict Free editor content controls to the authorized Free widget list.
* Retain compatibility safeguards for older saved layouts.


= 0.4.14 =
* Correct release documentation and test-environment description.
* Clarify that Plugin Check passing does not guarantee WordPress.org approval.
* No changes to page rendering, widgets, or saved layout data.

= 0.4.13 =
* Remove unused Pro playlist editor dependencies.
* Correct social icon presentation.

= 0.4.12 =
* Improve video and audio identification in editor preview.


= 0.4.11 =
* Clarify Free widget labels in the editor and diagnostics without altering legacy saved layout data.
* Correct installation guidance for the separate Pro add-on.
* Earlier test packages required PHP 8.4. Version 0.4.28 declares PHP 8.2 minimum after source compatibility review; runtime testing on PHP 8.2 is still pending.


= 0.2.5 =
* Standardize the author display name as sageenglish.
* Technical review in progress. Not yet cleared for WordPress.org resubmission.


= 0.2.2 =
* First public-release candidate with 14 Free widgets, responsive editing, import/export, and layout history.
* Free widget creation and saving are restricted to the 14 included widget types.
* Previously saved advanced-widget layouts may display in read-only compatibility mode; this does not enable creating or editing those widgets.

== Source code ==
PHP sources: sage-page-builder.php. JavaScript sources: assets/*.js; editable reference copies: source/editor.js and source/i18n.js. CSS sources: assets/*.css. No compilation or bundling step is required. See source/README.txt for source maintenance details.

== Upgrade Notice ==

= 0.5.0.87 =
Adds Custom HTML and Shortcode to the 37-widget Free catalog. Existing layout storage and Pro integration hooks are retained. Back up your site and verify existing layouts after updating.
