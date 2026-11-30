/* Sage Page Builder 1.7.20.2 — align first videos across sibling columns.
 * No changes to saved layout data, editor controls, or mobile stacked columns.
 */
(function () {
  'use strict';
  // Saved post HTML can predate this release: upgrade presentation only, never layout data.
  function prepareColumnBoxes(container) {
    if (container.classList.contains('sage-builder-grid')) return;
    var columns = Array.prototype.filter.call(container.children, function (el) {
      return el.classList && el.classList.contains('sage-builder-column');
    });
    if (!columns.length) return;
    var first = parseFloat(container.style.getPropertyValue('--sage-col-first-pct'));
    var weights = columns.map(function (col, i) {
      var grow = parseFloat(col.style.flexGrow);
      if (container.classList.contains('sage-custom-widths') && grow > 0) return grow;
      if (columns.length === 2 && first > 0 && first < 100) return i === 0 ? first : 100 - first;
      return 100 / columns.length;
    });
    var total = weights.reduce(function (a, b) { return a + b; }, 0);
    container.style.setProperty('--sage-container-columns', String(columns.length));
    container.style.setProperty('--sage-columns-gap', window.getComputedStyle(container).columnGap);
    columns.forEach(function (col, i) {
      col.style.setProperty('--sage-column-share', String(weights[i] / total));
    });
    container.classList.add('sage-column-box-layout');
  }
  // Keep the action baseline while preserving each card's padding and border.
  function alignColumnActions(container) {
    if (!container.classList.contains('sage-equal-buttons')) return;
    var footers = Array.prototype.map.call(container.children, function (col) {
      return col.querySelector(':scope > .sage-builder-column-footer');
    }).filter(Boolean);
    footers.forEach(function (footer) { footer.style.removeProperty('--sage-footer-compensation'); });
    if (footers.length < 2 || window.matchMedia('(max-width:767px)').matches) return;
    // Only align stretched cards. Different row positions/margins remain intentional.
    var buttons = footers.map(function (footer) { return footer.querySelector('.sage-builder-button'); });
    if (buttons.some(function (button) { return !button; })) return;
    var bottoms = buttons.map(function (button) { return button.getBoundingClientRect().bottom; });
    var target = Math.min.apply(null, bottoms);
    footers.forEach(function (footer, i) {
      var offset = bottoms[i] - target;
      if (offset > 0.5) footer.style.setProperty('--sage-footer-compensation', offset + 'px');
    });
  }
  function alignContainer(container) {
    var columns = Array.prototype.slice.call(container.children).filter(function (el) {
      return el.classList && el.classList.contains('sage-builder-column');
    });
    if (columns.length < 2) return;
    var videos = columns.map(function (col) {
      return col.querySelector('.sage-builder-video');
    });
    videos.forEach(function (el) {
      if (el) el.style.removeProperty('margin-top');
    });
    if (
      videos.some(function (el) {
        return !el;
      })
    )
      return;
    // Column stacking on mobile: do not create artificial gaps.
    var colRects = columns.map(function (col) {
      return col.getBoundingClientRect();
    });
    if (
      colRects.some(function (rect, i) {
        return i > 0 && Math.abs(rect.top - colRects[0].top) > 3;
      })
    )
      return;
    var tops = videos.map(function (el) {
      return el.getBoundingClientRect().top;
    });
    var target = Math.max.apply(null, tops);
    videos.forEach(function (el, i) {
      var delta = Math.max(0, Math.round(target - tops[i]));
      if (delta > 1) el.style.setProperty('margin-top', delta + 'px', 'important');
    });
  }
  function refresh() {
    document.querySelectorAll('.sage-builder-page .sage-builder-columns').forEach(function (container) {
      prepareColumnBoxes(container);
      alignContainer(container);
      alignColumnActions(container);
    });
  }
  var pending = false;
  function schedule() {
    if (pending) return;
    pending = true;
    window.requestAnimationFrame(function () {
      pending = false;
      refresh();
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', schedule);
  else schedule();
  window.addEventListener('load', schedule);
  window.addEventListener('resize', schedule);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(schedule);
})();
