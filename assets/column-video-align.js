/* Sage Page Builder 1.7.20.2 — align first videos across sibling columns.
 * No changes to saved layout data, editor controls, or mobile stacked columns.
 */
(function () {
  'use strict';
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
    document.querySelectorAll('.sage-builder-page .sage-builder-columns').forEach(alignContainer);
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
