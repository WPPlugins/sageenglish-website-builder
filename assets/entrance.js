/* Sage Page Builder 1.7.85 — entrance animation without fragile CSS class transitions. */
(function () {
  'use strict';
  var selector =
    '.sage-builder-page .sage-builder-column.sage-entrance-fade, .sage-builder-page .sage-builder-column.sage-entrance-slide, .sage-builder-page .sage-builder-column.sage-entrance-slide-down, .sage-builder-page .sage-builder-column.sage-entrance-slide-left, .sage-builder-page .sage-builder-column.sage-entrance-slide-right, .sage-builder-page .sage-builder-column.sage-entrance-rotate, .sage-builder-page .sage-builder-column.sage-entrance-flip, .sage-builder-page .sage-builder-column.sage-entrance-bounce, .sage-builder-page .sage-builder-column.sage-entrance-pulse, .sage-builder-page .sage-builder-column.sage-entrance-shake, .sage-builder-page .sage-builder-column.sage-entrance-swing, .sage-builder-page .sage-builder-column.sage-entrance-wobble, .sage-builder-page .sage-builder-column.sage-entrance-tada, .sage-builder-page .sage-builder-column.sage-entrance-jello, .sage-builder-page .sage-builder-column.sage-entrance-rubber-band, .sage-builder-page .sage-builder-column.sage-entrance-heartbeat, .sage-builder-page .sage-builder-column.sage-entrance-flash, .sage-builder-page .sage-builder-column.sage-entrance-zoom';
  function init() {
    var nodes = Array.prototype.slice.call(document.querySelectorAll(selector));
    if (!nodes.length) return;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) return;
    function reveal(el) {
      var repeat = el.getAttribute('data-sage-entrance-repeat') === '1';
      if (!repeat && el.dataset.sageEntrancePlayed === '1') return;
      if (repeat && el.dataset.sageEntranceRunning === '1') return;
      el.dataset.sageEntranceRunning = '1';
      el.dataset.sageEntrancePlayed = '1';
      var duration = Number(el.getAttribute('data-sage-entrance-duration'));
      duration =
        Number.isFinite(duration) && duration >= 200
          ? Math.max(200, Math.min(2500, duration))
          : 780;
      var delay = Number(el.getAttribute('data-sage-entrance-delay'));
      delay = Number.isFinite(delay) ? Math.max(0, Math.min(2000, delay)) : 0;
      var effect = 'fade';
      [
        'flash',
        'rubber-band',
        'jello',
        'tada',
        'wobble',
        'swing',
        'shake',
        'pulse',
        'bounce',
        'flip',
        'rotate',
        'slide-left',
        'slide-right',
        'slide-down',
        'slide',
        'zoom',
      ].some(function (name) {
        if (el.classList.contains('sage-entrance-' + name)) {
          effect = name;
          return true;
        }
        return false;
      });
      var from = { opacity: 0 };
      if (effect === 'slide') from.transform = 'translateY(32px)';
      if (effect === 'slide-down') from.transform = 'translateY(-32px)';
      if (effect === 'slide-left') from.transform = 'translateX(32px)';
      if (effect === 'slide-right') from.transform = 'translateX(-32px)';
      if (effect === 'heartbeat') from.transform = 'scale(.92)';
      if (effect === 'rubber-band') from.transform = 'scale3d(.85,1.12,1)';
      if (effect === 'jello') from.transform = 'skewX(-9deg) skewY(-4deg)';
      if (effect === 'tada') from.transform = 'scale(.94) rotate(-3deg)';
      if (effect === 'wobble') from.transform = 'translateX(-18px) rotate(-5deg)';
      if (effect === 'swing') from.transform = 'rotate(13deg)';
      if (effect === 'pulse') from.transform = 'scale(.94)';
      if (effect === 'bounce') from.transform = 'translateY(44px) scale(.90)';
      if (effect === 'flip') from.transform = 'perspective(1000px) rotateY(-70deg)';
      if (effect === 'rotate') from.transform = 'rotate(-8deg) scale(.96)';
      if (effect === 'zoom') from.transform = 'scale(.94)';
      var to = { opacity: 1 };
      if (effect !== 'fade') to.transform = 'none';
      if (typeof el.animate === 'function') {
        try {
          var frames =
            effect === 'flash'
              ? [
                  { opacity: 0, offset: 0 },
                  { opacity: 1, offset: 0.2 },
                  { opacity: 0.16, offset: 0.38 },
                  { opacity: 1, offset: 0.58 },
                  { opacity: 0.35, offset: 0.76 },
                  { opacity: 1, offset: 1 },
                ]
              : effect === 'bounce'
                ? [
                    { opacity: 0, transform: 'translateY(44px) scale(.90)', offset: 0 },
                    { opacity: 1, transform: 'translateY(-13px) scale(1.035)', offset: 0.57 },
                    { opacity: 1, transform: 'translateY(6px) scale(.988)', offset: 0.78 },
                    { opacity: 1, transform: 'translateY(0) scale(1)', offset: 1 },
                  ]
                : effect === 'pulse'
                  ? [
                      { opacity: 0, transform: 'scale(.94)', offset: 0 },
                      { opacity: 1, transform: 'scale(1.055)', offset: 0.62 },
                      { opacity: 1, transform: 'scale(1)', offset: 1 },
                    ]
                  : effect === 'swing'
                    ? [
                        {
                          opacity: 0,
                          transform: 'rotate(13deg)',
                          transformOrigin: 'top center',
                          offset: 0,
                        },
                        {
                          opacity: 1,
                          transform: 'rotate(-8deg)',
                          transformOrigin: 'top center',
                          offset: 0.33,
                        },
                        {
                          opacity: 1,
                          transform: 'rotate(5deg)',
                          transformOrigin: 'top center',
                          offset: 0.6,
                        },
                        {
                          opacity: 1,
                          transform: 'rotate(-2deg)',
                          transformOrigin: 'top center',
                          offset: 0.82,
                        },
                        {
                          opacity: 1,
                          transform: 'rotate(0deg)',
                          transformOrigin: 'top center',
                          offset: 1,
                        },
                      ]
                    : effect === 'rubber-band'
                      ? [
                          { opacity: 0, transform: 'scale3d(.85,1.12,1)', offset: 0 },
                          { opacity: 1, transform: 'scale3d(1.20,.78,1)', offset: 0.3 },
                          { opacity: 1, transform: 'scale3d(.90,1.10,1)', offset: 0.5 },
                          { opacity: 1, transform: 'scale3d(1.05,.96,1)', offset: 0.72 },
                          { opacity: 1, transform: 'scale3d(1,1,1)', offset: 1 },
                        ]
                      : effect === 'jello'
                        ? [
                            {
                              opacity: 0,
                              transform: 'scale(.93) skewX(-9deg) skewY(-4deg)',
                              offset: 0,
                            },
                            {
                              opacity: 1,
                              transform: 'scale(1.025) skewX(7deg) skewY(3deg)',
                              offset: 0.3,
                            },
                            { opacity: 1, transform: 'skewX(-4deg) skewY(-2deg)', offset: 0.53 },
                            { opacity: 1, transform: 'skewX(2deg) skewY(1deg)', offset: 0.75 },
                            { opacity: 1, transform: 'none', offset: 1 },
                          ]
                        : effect === 'tada'
                          ? [
                              { opacity: 0, transform: 'scale(.94) rotate(-3deg)', offset: 0 },
                              { opacity: 1, transform: 'scale(1.08) rotate(3deg)', offset: 0.36 },
                              { opacity: 1, transform: 'scale(1.03) rotate(-3deg)', offset: 0.6 },
                              { opacity: 1, transform: 'scale(1.06) rotate(2deg)', offset: 0.8 },
                              { opacity: 1, transform: 'scale(1) rotate(0deg)', offset: 1 },
                            ]
                          : effect === 'wobble'
                            ? [
                                {
                                  opacity: 0,
                                  transform: 'translateX(-18px) rotate(-5deg)',
                                  offset: 0,
                                },
                                {
                                  opacity: 1,
                                  transform: 'translateX(13px) rotate(3deg)',
                                  offset: 0.35,
                                },
                                {
                                  opacity: 1,
                                  transform: 'translateX(-8px) rotate(-2deg)',
                                  offset: 0.62,
                                },
                                {
                                  opacity: 1,
                                  transform: 'translateX(4px) rotate(1deg)',
                                  offset: 0.82,
                                },
                                { opacity: 1, transform: 'translateX(0) rotate(0)', offset: 1 },
                              ]
                            : effect === 'shake'
                              ? [
                                  { opacity: 0, transform: 'translateX(0)', offset: 0 },
                                  { opacity: 1, transform: 'translateX(-9px)', offset: 0.22 },
                                  { opacity: 1, transform: 'translateX(9px)', offset: 0.43 },
                                  { opacity: 1, transform: 'translateX(-5px)', offset: 0.63 },
                                  { opacity: 1, transform: 'translateX(4px)', offset: 0.8 },
                                  { opacity: 1, transform: 'translateX(0)', offset: 1 },
                                ]
                              : [from, to];
          var animation = el.animate(frames, {
            duration: duration,
            delay: delay,
            easing: effect === 'bounce' ? 'ease-out' : 'cubic-bezier(.22,1,.36,1)',
            iterations: 1,
          });
          animation.addEventListener(
            'finish',
            function () {
              el.dataset.sageEntranceRunning = '0';
            },
            { once: true },
          );
          animation.addEventListener(
            'cancel',
            function () {
              el.dataset.sageEntranceRunning = '0';
            },
            { once: true },
          );
          return;
        } catch (e) {
          /* fallback below */
        }
      }
      // Older browsers: use a transition after the initial style is painted.
      el.style.opacity = '0';
      if (effect === 'slide') el.style.transform = 'translateY(32px)';
      if (effect === 'slide-down') el.style.transform = 'translateY(-32px)';
      if (effect === 'slide-left') el.style.transform = 'translateX(32px)';
      if (effect === 'slide-right') el.style.transform = 'translateX(-32px)';
      if (effect === 'heartbeat') el.style.transform = 'scale(.92)';
      if (effect === 'rubber-band') el.style.transform = 'scale3d(.85,1.12,1)';
      if (effect === 'jello') el.style.transform = 'skewX(-9deg) skewY(-4deg)';
      if (effect === 'tada') el.style.transform = 'scale(.94) rotate(-3deg)';
      if (effect === 'wobble') el.style.transform = 'translateX(-18px) rotate(-5deg)';
      if (effect === 'swing') {
        el.style.transform = 'rotate(13deg)';
        el.style.transformOrigin = 'top center';
      }
      if (effect === 'pulse') el.style.transform = 'scale(.94)';
      if (effect === 'bounce') el.style.transform = 'translateY(44px) scale(.90)';
      if (effect === 'flip') el.style.transform = 'perspective(1000px) rotateY(-70deg)';
      if (effect === 'rotate') el.style.transform = 'rotate(-8deg) scale(.96)';
      if (effect === 'zoom') el.style.transform = 'scale(.94)';
      void el.offsetHeight;
      requestAnimationFrame(function () {
        window.setTimeout(function () {
          if (effect === 'flash') {
            el.style.animation = 'sage-flash-in ' + duration + 'ms ease-out both';
          } else if (effect === 'heartbeat') {
            el.style.animation = 'sage-heartbeat-in ' + duration + 'ms ease-out both';
          } else if (effect === 'rubber-band') {
            el.style.animation = 'sage-rubber-band-in ' + duration + 'ms ease-out both';
          } else if (effect === 'jello') {
            el.style.animation = 'sage-jello-in ' + duration + 'ms ease-out both';
          } else if (effect === 'tada') {
            el.style.animation = 'sage-tada-in ' + duration + 'ms ease-out both';
          } else if (effect === 'wobble') {
            el.style.animation = 'sage-wobble-in ' + duration + 'ms ease-out both';
          } else if (effect === 'swing') {
            el.style.animation = 'sage-swing-in ' + duration + 'ms ease-out both';
          } else if (effect === 'shake') {
            el.style.animation = 'sage-shake-in ' + duration + 'ms ease-out both';
          } else if (effect === 'pulse') {
            el.style.animation = 'sage-pulse-in ' + duration + 'ms ease-out both';
          } else if (effect === 'bounce') {
            el.style.animation = 'sage-bounce-in ' + duration + 'ms ease-out both';
          } else {
            el.style.transition =
              'opacity ' + duration + 'ms ease, transform ' + duration + 'ms ease';
          }
          el.style.opacity = '1';
          el.style.transform = 'none';
          window.setTimeout(function () {
            el.style.removeProperty('opacity');
            el.style.removeProperty('transform');
            el.style.removeProperty('transition');
            el.style.removeProperty('animation');
            el.style.removeProperty('transform-origin');
            el.dataset.sageEntranceRunning = '0';
          }, duration + 60);
        }, delay);
      });
    }
    if (!('IntersectionObserver' in window)) {
      nodes.forEach(reveal);
      return;
    }
    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          var repeat = entry.target.getAttribute('data-sage-entrance-repeat') === '1';
          if (entry.isIntersecting) {
            if (!repeat) observer.unobserve(entry.target);
            if (!repeat || entry.target.dataset.sageEntranceArmed !== '0') reveal(entry.target);
            if (repeat) entry.target.dataset.sageEntranceArmed = '0';
          } else if (repeat) {
            entry.target.dataset.sageEntranceArmed = '1';
          }
        });
      },
      { threshold: 0.05, rootMargin: '0px 0px -10px 0px' },
    );
    nodes.forEach(function (el) {
      observer.observe(el);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
