Sage Page Builder Free — editable source

source/editor.js and source/i18n.js are the human-readable sources and their contents are identical to assets/editor.js and assets/i18n.js, which WordPress loads at runtime. No bundling, compilation or minification is required. Other JavaScript files in assets/ are directly editable source code. PHP: sage-page-builder.php. CSS: assets/*.css. License: GPLv2 or later.

Maintenance:
1. Edit the directly readable source files.
2. Copy source/editor.js to assets/editor.js and source/i18n.js to assets/i18n.js after editing those reference copies. The copies must remain byte-identical.
3. Test the plugin in WordPress; no build command or package installation is required.

All distributed JavaScript was formatted in 0.4.30 using Prettier 3.6.2, solely as a development tool. Options: parser babel, printWidth 100, tabWidth 2, singleQuote true, quoteProps preserve, endOfLine lf. Acorn 8.15.0 confirmed identical syntax trees before and after formatting (ignoring source offsets and raw literal spelling). These tools are not runtime dependencies. To repeat optional formatting in a development environment with npm, run:
npx prettier@3.6.2 --write --parser babel --print-width 100 --tab-width 2 --single-quote --quote-props preserve --end-of-line lf "assets/*.js"
Then copy assets/editor.js and assets/i18n.js to the matching source/ reference files.
