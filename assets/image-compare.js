/* Accessible image comparison: keyboard/range control and pointer dragging. */
(function () {
  'use strict';

  function initialize(root) {
    if (root.dataset.sageCompareReady === '1') return;
    const slider = root.querySelector('.sage-compare-slider');
    const scene = root.querySelector('.sage-image-compare-scene');
    if (!slider || !scene) return;
    root.dataset.sageCompareReady = '1';

    function update() {
      const value = Number(slider.value);
      const position = Number.isFinite(value) ? Math.max(0, Math.min(100, value)) : 50;
      root.style.setProperty('--sage-compare-pos', position + '%');
      slider.setAttribute('aria-valuetext', position + '%');
    }
    function setFromPointer(event) {
      const bounds = scene.getBoundingClientRect();
      const vertical = root.dataset.orientation === 'vertical';
      const length = vertical ? bounds.height : bounds.width;
      if (!length) return;
      const delta = vertical ? event.clientY - bounds.top : event.clientX - bounds.left;
      slider.value = String(Math.round(Math.max(0, Math.min(100, delta / length * 100))));
      update();
    }

    slider.addEventListener('input', update);
    slider.addEventListener('change', update);
    // Double-click or double-tap on the comparison to return to the 50/50 position.
    scene.addEventListener('dblclick', function (event) {
      if (event.target === slider) return;
      slider.value = '50';
      update();
      slider.dispatchEvent(new Event('change', { bubbles: true }));
    });
    scene.addEventListener('pointerdown', function (event) {
      if (event.button !== 0 && event.pointerType === 'mouse') return;
      scene.setPointerCapture(event.pointerId);
      setFromPointer(event);
    });
    scene.addEventListener('pointermove', function (event) {
      if (scene.hasPointerCapture(event.pointerId)) setFromPointer(event);
    });
    update();
  }

  function start() {
    document.querySelectorAll('[data-sage-compare="1"]').forEach(initialize);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
