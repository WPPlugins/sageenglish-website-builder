/* Sage Free drawer: readable source, no build step or third-party library. */
(function () {
  'use strict';
  function setup(root) {
    if (root.dataset.sageDrawerReady) return;
    const trigger = root.querySelector('.sage-drawer-trigger');
    const panel = root.querySelector('.sage-drawer-panel');
    const overlay = root.querySelector('.sage-drawer-overlay');
    const closeButton = root.querySelector('.sage-drawer-close');
    if (!trigger || !panel || !overlay || !closeButton) return;
    root.dataset.sageDrawerReady = '1';
    let previousFocus = null;
    function focusables() {
      return Array.from(
        panel.querySelectorAll(
          'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex="0"]',
        ),
      ).filter((el) => el.getClientRects().length);
    }
    function close() {
      if (!root.classList.contains('is-open')) return;
      root.classList.remove('is-open');
      overlay.hidden = true;
      panel.setAttribute('aria-hidden', 'true');
      panel.setAttribute('inert', '');
      trigger.setAttribute('aria-expanded', 'false');
      trigger.setAttribute('aria-label', trigger.dataset.labelOpen || 'Abrir menu');
      document.removeEventListener('keydown', keyHandler);
      document.removeEventListener('focusin', focusHandler);
      if (previousFocus && previousFocus.isConnected) previousFocus.focus();
    }
    function focusHandler(event) {
      if (!panel.contains(event.target)) (focusables()[0] || panel).focus();
    }
    function keyHandler(event) {
      if (event.key === 'Escape') {
        event.preventDefault();
        close();
        return;
      }
      if (event.key !== 'Tab') return;
      const nodes = focusables();
      if (!nodes.length) {
        event.preventDefault();
        panel.focus();
        return;
      }
      const first = nodes[0],
        last = nodes[nodes.length - 1];
      if (
        event.shiftKey &&
        (document.activeElement === first || document.activeElement === panel)
      ) {
        event.preventDefault();
        last.focus();
      } else if (
        !event.shiftKey &&
        (document.activeElement === last || !panel.contains(document.activeElement))
      ) {
        event.preventDefault();
        first.focus();
      }
    }
    trigger.addEventListener('click', function () {
      if (root.classList.contains('is-open')) {
        close();
        return;
      }
      document.querySelectorAll('.sage-drawer-widget.is-open').forEach((other) => {
        if (other !== root) other.querySelector('.sage-drawer-close')?.click();
      });
      previousFocus = trigger;
      root.classList.add('is-open');
      overlay.hidden = false;
      panel.removeAttribute('inert');
      panel.setAttribute('aria-hidden', 'false');
      trigger.setAttribute('aria-expanded', 'true');
      trigger.setAttribute('aria-label', trigger.dataset.labelClose || 'Fechar menu');
      document.addEventListener('keydown', keyHandler);
      document.addEventListener('focusin', focusHandler);
      (focusables()[0] || panel).focus();
    });
    overlay.addEventListener('click', close);
    closeButton.addEventListener('click', close);
    panel.querySelectorAll('a[href]').forEach((link) => link.addEventListener('click', close));
  }
  function boot(scope) {
    if (scope.matches && scope.matches('.sage-drawer-widget')) setup(scope);
    scope.querySelectorAll('.sage-drawer-widget').forEach(setup);
  }
  function start() {
    boot(document);
    // Also initialize menus inserted by a dynamic page/template preview.
    const observer = new MutationObserver((records) => {
      records.forEach((record) =>
        record.addedNodes.forEach((node) => {
          if (node.nodeType === 1) boot(node);
        }),
      );
    });
    if (document.body) observer.observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
