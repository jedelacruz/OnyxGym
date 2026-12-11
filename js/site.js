(function () {
  "use strict";

  document.documentElement.classList.add("js-reveal");

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function elementMostlyVisible(el) {
    var r = el.getBoundingClientRect();
    var vh = window.innerHeight || document.documentElement.clientHeight;
    var margin = Math.max(48, vh * 0.06);
    return r.bottom > margin && r.top < vh - margin;
  }

  var storageKey = "onyx-theme";
 


  if (reduceMotion) {
    document.querySelectorAll("video").forEach(function (v) {
      v.removeAttribute("autoplay");
      try {
        v.pause();
      } catch (e) {}
    });
  }

  var trail = document.querySelector(".cursor-trail");
  var dot = document.querySelector(".cursor-dot");
  if (
    !document.body.classList.contains("page-auth") &&
    trail &&
    dot &&
    window.matchMedia("(pointer: fine)").matches &&
    window.matchMedia("(min-width: 768px)").matches
  ) {
    document.body.classList.add("custom-cursor");
    var mx = 0;
    var my = 0;
    var hover = false;
    var trailScale = 1;
    var trailOpacity = 1;

    function onMove(e) {
      mx = e.clientX;
      my = e.clientY;
      dot.style.left = mx - 2 + "px";
      dot.style.top = my - 2 + "px";
      trail.style.transform =
        "translate3d(" + (mx - 12) + "px, " + (my - 12) + "px, 0) scale(" + trailScale + ")";
      trail.style.opacity = String(trailOpacity);
    }

    function onOver(e) {
      var el = e.target;
      hover = !!(el.closest && el.closest("button, a, .interactive"));
      trailScale = hover ? 2 : 1;
      trailOpacity = hover ? 0.3 : 1;
    }

    window.addEventListener("mousemove", onMove);
    window.addEventListener("mouseover", onOver);
  }

  var bar = document.querySelector(".scroll-progress");
  if (bar) {
    function updateScroll() {
      var el = document.documentElement;
      var sh = el.scrollHeight - el.clientHeight;
      var p = sh > 0 ? el.scrollTop / sh : 0;
      bar.style.transform = "scaleX(" + Math.max(0, Math.min(1, p)) + ")";
    }
    window.addEventListener("scroll", updateScroll, { passive: true });
    updateScroll();
  }

  var menuBtn = document.querySelector("[data-open-menu]");
  var menuClose = document.querySelector("[data-close-menu]");
  var mobileMenu = document.getElementById("mobile-menu");
  function closeMenu() {
    if (mobileMenu) {
      mobileMenu.classList.remove("is-open");
      mobileMenu.setAttribute("aria-hidden", "true");
      document.body.style.overflow = "";
    }
  }
  if (menuBtn && mobileMenu) {
    menuBtn.addEventListener("click", function () {
      mobileMenu.classList.add("is-open");
      mobileMenu.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";
    });
  }
  if (menuClose) {
    menuClose.addEventListener("click", closeMenu);
  }
  if (mobileMenu) {
    mobileMenu.querySelectorAll("a").forEach(function (a) {
      a.addEventListener("click", closeMenu);
    });
  }



  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener("click", function (e) {
      var href = a.getAttribute("href");
      var target = href ? document.querySelector(href) : null;
      if (target) {
        e.preventDefault();
        var nav = document.querySelector(".nav");
        var offset = nav ? nav.offsetHeight + 12 : 0;
        var top = target.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo({ top: top, behavior: "smooth" });
      }
      closeMenu();
    });
  });

  var revealSelector =
    ".hero-content, .shop-banner, .lab-grid, .tiers-head, .tiers-grid, .contact-cta-card, .page-intro, .compare-scroll, .faq-wrap, .facility-card, .contact-grid, .shop-toolbar, .page-hero-center, .page-hero-intro, .banner-strip .content-narrow, .policy-block";
  var revealTargets = document.querySelectorAll(revealSelector);
  var firstMainSection = document.querySelector("main > section:first-of-type");
  if (revealTargets.length) {
    if (reduceMotion) {
      revealTargets.forEach(function (el) {
        el.classList.add("is-visible");
      });
    } else {
      var revealObserver = new IntersectionObserver(
        function (entries, obs) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add("is-visible");
              obs.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.01, rootMargin: "0px 0px 10% 0px" }
      );
      // Safety net: anything already on screen (or scrolled past) is shown even if the observer is late
      var revealVisibleNow = function () {
        revealTargets.forEach(function (el) {
          if (!el.classList.contains("is-visible") && el.getBoundingClientRect().top < window.innerHeight * 1.05) {
            el.classList.add("is-visible");
          }
        });
      };
      window.addEventListener("scroll", revealVisibleNow, { passive: true });
      window.addEventListener("load", function () { setTimeout(revealVisibleNow, 400); });
      revealTargets.forEach(function (el) {
        if (el.classList.contains("shop-card")) {
          return;
        }
        if (firstMainSection && firstMainSection.contains(el)) {
          return;
        }
        el.classList.add("reveal-on-scroll");
        if (elementMostlyVisible(el)) {
          el.classList.add("is-visible");
        } else {
          revealObserver.observe(el);
        }
      });
    }
  }
})();
