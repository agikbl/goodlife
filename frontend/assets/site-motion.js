(function () {
  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reducedMotion) {
    document.documentElement.classList.add('has-motion');
  }

  /* Lightweight image skeleton tracker (zero artificial delay) */
  function trackImageLoading(wrapper, img) {
    if (!wrapper || !img) return;
    wrapper.classList.add('gl-skel-media');
    if (img.complete && img.naturalWidth > 0) {
      wrapper.classList.remove('is-loading');
      return;
    }
    wrapper.classList.add('is-loading');
    var done = function () {
      wrapper.classList.remove('is-loading');
      img.removeEventListener('load', done);
      img.removeEventListener('error', done);
    };
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', done, { once: true });
  }
  window.glTrackImageLoading = trackImageLoading;

  document.addEventListener('DOMContentLoaded', function () {
    /* 0. Lightweight media skeletons (images & map iframe) */
    document.querySelectorAll('.menu-card__media, .store-gallery__item, .item-modal__media').forEach(function (wrap) {
      var img = wrap.querySelector('img');
      if (img) trackImageLoading(wrap, img);
    });
    document.querySelectorAll('.location-map').forEach(function (wrap) {
      var iframe = wrap.querySelector('iframe');
      if (!iframe) return;
      wrap.classList.add('gl-skel-media', 'is-loading');
      var finishFrame = function () { wrap.classList.remove('is-loading'); };
      iframe.addEventListener('load', finishFrame, { once: true });
      window.setTimeout(finishFrame, 2800);
    });

    /* 0b. Non-blocking top progress bar on internal navigation */
    var progressBar = document.createElement('div');
    progressBar.className = 'gl-nav-progress';
    progressBar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(progressBar);
    document.addEventListener('click', function (event) {
      var link = event.target.closest('a[href]');
      if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      if (link.target || link.hasAttribute('download')) return;
      var href = link.getAttribute('href') || '';
      if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;
      try {
        var dest = new URL(link.href, window.location.href);
        if (dest.origin === window.location.origin && (dest.pathname !== window.location.pathname || dest.search !== window.location.search)) {
          progressBar.classList.add('is-active');
        }
      } catch (e) {}
    });
    window.addEventListener('pageshow', function () {
      progressBar.classList.remove('is-active');
    });

    /* 1. Navbar elevation on scroll */
    var navbar = document.getElementById('glNavbar');
    if (navbar) {
      var updateNavbar = function () {
        navbar.classList.toggle('is-scrolled', window.scrollY > 16);
      };
      updateNavbar();
      window.addEventListener('scroll', updateNavbar, { passive: true });
    }

    /* 2. Sliding underline indicator on desktop navbar */
    var navLinks = document.getElementById('glNavLinks');
    if (navLinks) {
      var anchors = Array.prototype.slice.call(navLinks.querySelectorAll('a'));
      var activeAnchor = navLinks.querySelector('a.is-active') || anchors[0];
      var indicator = document.createElement('span');
      indicator.className = 'gl-navbar__indicator';
      indicator.setAttribute('aria-hidden', 'true');
      navLinks.appendChild(indicator);
      navLinks.classList.add('has-indicator');

      var moveIndicator = function (target) {
        if (!target || window.innerWidth <= 760) return;
        var parentRect = navLinks.getBoundingClientRect();
        var rect = target.getBoundingClientRect();
        indicator.style.width = rect.width + 'px';
        indicator.style.transform = 'translateX(' + (rect.left - parentRect.left) + 'px)';
        indicator.classList.add('is-ready');
      };

      if (activeAnchor) {
        window.requestAnimationFrame(function () { moveIndicator(activeAnchor); });
      }

      anchors.forEach(function (link) {
        link.addEventListener('mouseenter', function () { moveIndicator(link); });
        link.addEventListener('focus', function () { moveIndicator(link); });
      });
      navLinks.addEventListener('mouseleave', function () {
        if (activeAnchor) moveIndicator(activeAnchor);
      });
      navLinks.addEventListener('focusout', function (event) {
        if (!navLinks.contains(event.relatedTarget) && activeAnchor) {
          moveIndicator(activeAnchor);
        }
      });
      window.addEventListener('resize', function () {
        if (activeAnchor) moveIndicator(activeAnchor);
      });
    }

    if (reducedMotion) return;

    /* 3. Staggered Scroll Reveal */
    var revealSelectors = [
      '.hero__content',
      '.mini-hero__content',
      '.greet__inner',
      '.info-card',
      '.store-gallery__head',
      '.store-gallery__item',
      '.reviews__head',
      '.review-card',
      '.menu-section__title',
      '.menu-category__head',
      '.faq-item',
      '.faq-cta__box',
      '.contact-grid',
      '.location-section',
      '.support-form-section'
    ].join(',');

    var targets = Array.prototype.slice.call(document.querySelectorAll(revealSelectors));
    if (targets.length && 'IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function (entries, obs) {
        var visibleBatch = 0;
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var delay = Math.min(visibleBatch * 50, 200);
          entry.target.style.setProperty('--reveal-delay', delay + 'ms');
          entry.target.classList.add('is-visible');
          obs.unobserve(entry.target);
          visibleBatch++;
        });
      }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

      targets.forEach(function (el) {
        el.classList.add('motion-reveal');
        observer.observe(el);
      });
    } else {
      targets.forEach(function (el) {
        el.classList.add('is-visible');
      });
    }

    /* 4. Subtle Hero Parallax (desktop only) */
    var heroBg = document.getElementById('heroBg');
    if (heroBg && window.innerWidth >= 768) {
      var ticking = false;
      var onScrollParallax = function () {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(function () {
          var y = Math.min(window.scrollY, 700);
          heroBg.style.transform = 'scale(1.06) translate3d(0, ' + (y * 0.16).toFixed(1) + 'px, 0)';
          ticking = false;
        });
      };
      heroBg.style.transform = 'scale(1.06)';
      window.addEventListener('scroll', onScrollParallax, { passive: true });
    }

    /* 5. Cart Bar total bump (never overrides .cart-bar entrance animation) */
    var cartBar = document.getElementById('cartBar');
    var cartBarTotal = document.getElementById('cartBarTotal');
    if (cartBar && cartBarTotal && 'MutationObserver' in window) {
      var bumpTimer = null;
      var lastTotalText = cartBarTotal.textContent;
      new MutationObserver(function () {
        var nextText = cartBarTotal.textContent;
        if (nextText === lastTotalText) return;
        var hadValue = lastTotalText && lastTotalText !== 'Rp0';
        lastTotalText = nextText;
        if (!hadValue || !cartBar.classList.contains('is-visible')) return;
        cartBarTotal.classList.remove('is-bumping');
        void cartBarTotal.offsetWidth;
        cartBarTotal.classList.add('is-bumping');
        if (bumpTimer) window.clearTimeout(bumpTimer);
        bumpTimer = window.setTimeout(function () {
          cartBarTotal.classList.remove('is-bumping');
        }, 320);
      }).observe(cartBarTotal, { childList: true, characterData: true, subtree: true });
    }
  });
})();
