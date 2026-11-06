Sage Page Builder Free — editable source

source/editor.js and source/i18n.js are the human-readable sources and their contents are identical to assets/editor.js and assets/i18n.js, which WordPress loads at runtime. No bundling, compilation or minification is required. Other JavaScript files in assets/ are directly editable source code. PHP: sage-page-builder.php and includes/sidebar-drawer.php and includes/drawer-cards.php. CSS: assets/*.css. License: GPLv2 or later.

Maintenance:
1. Edit the directly readable source files.
2. Copy source/editor.js to assets/editor.js and source/i18n.js to assets/i18n.js after editing those reference copies. The copies must remain byte-identical.
3. Test the plugin in WordPress; no build command or package installation is required.

All distributed JavaScript was formatted in 0.4.30 using Prettier 3.6.2, solely as a development tool. Options: parser babel, printWidth 100, tabWidth 2, singleQuote true, quoteProps preserve, endOfLine lf. Acorn 8.15.0 confirmed identical syntax trees before and after formatting (ignoring source offsets and raw literal spelling). These tools are not runtime dependencies. To repeat optional formatting in a development environment with npm, run:
npx prettier@3.6.2 --write --parser babel --print-width 100 --tab-width 2 --single-quote --quote-props preserve --end-of-line lf "assets/*.js"
Then copy assets/editor.js and assets/i18n.js to the matching source/ reference files.

0.4.36: assets/sidebar-drawer.js and assets/sidebar-drawer.css are readable, directly maintained sources. Drawer field compatibility was recovered from the project legacy packages; keyboard/focus handling was revised. No third-party runtime library or new build step.

0.4.38: the optional cards design is implemented in includes/drawer-cards.php and readable editor code. Original icon paths are allowlisted in PHP and the editor; no external font/library. The scoped card styles are maintained in both assets/editor.css and assets/sidebar-drawer.css for editor/public previews. There is no runtime build step.
