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


  document.querySelectorAll("[data-demo-form]").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
    });
  });

  var shopRoot = document.querySelector("[data-shop-page]");
  if (shopRoot && shopRoot.hasAttribute("data-shop-api")) {
    // Product grid, modal, and filters are driven by shop.js + API
  } else if (shopRoot) {
    var cards = shopRoot.querySelectorAll(".shop-card");
    var catButtons = shopRoot.querySelectorAll("[data-shop-cat]");
    var searchInput = shopRoot.querySelector("[data-shop-search]");
    var emptyState = shopRoot.querySelector("[data-shop-empty]");
    var activeCat = "All";
    var currentPreviewId = null;
    var modalRoot = shopRoot.querySelector("[data-shop-modal]");
    var modalBackdrop = shopRoot.querySelector("[data-shop-modal-backdrop]");
    var modalClose = shopRoot.querySelector("[data-shop-modal-close]");
    var modalMain = shopRoot.querySelector("[data-shop-modal-main]");
    var modalTitle = shopRoot.querySelector("[data-shop-modal-title]");
    var modalCategory = shopRoot.querySelector("[data-shop-modal-category]");
    var modalPrice = shopRoot.querySelector("[data-shop-modal-price]");
    var modalText = shopRoot.querySelector("[data-shop-modal-text]");
    var modalSpecs = shopRoot.querySelector("[data-shop-modal-specs]");
    var modalThumbs = shopRoot.querySelector("[data-shop-modal-thumbs]");
    var productData = {
      adjustable_dumbell: {
        id: "adjustable_dumbell",
        title: "Adjustable Dumbbell",
        category: "Strength",
        price: "₱9,800",
        description: "Now you can get a complete home workout that’s smoother than ever thanks to our Adjustable Dumbbell. A simple handle twist sets a weight right for your goals, while smart engineering keeps every rep perfectly balanced.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>10 weight levels from 2–20 kg with instant-twist selection.</li><li>Secure lock stack prevents dropping during workouts.</li><li>Space-saving nesting design replaces 10 traditional dumbbell pairs.</li></ul>",
        images: [
          "assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_hero_1_500x.png",
          "assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_detailface-on_500x.png",
          "assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_detailadj_500x.png",
          "assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELLw-casing_detailtop-down_500x.png"
        ]
      },
      ascent_trainer: {
        id: "ascent_trainer",
        title: "Ascent Trainer",
        category: "Cardio",
        price: "₱158,000",
        description: "The Ascent Trainer brings studio-grade cardio to your home with a high-capacity console, precise resistance control and a premium dual-action frame designed for endurance training.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>16\" HD capacitive touchscreen with WiFi and Bluetooth connectivity.</li><li>30 electronically adjustable resistance levels.</li><li>Multi-position handlebars and built-in accessory tray.</li></ul>",
        images: [
          "assets/images/shop/equipments/ascent_trainer/MXR24_A50-04-XIR-02_ascent_hero_500x.jpg",
          "assets/images/shop/equipments/ascent_trainer/MXR24_A50-04-XIR-02_ascent_hero_lores_500x.jpg"
        ]
      },
      foldable_bench: {
        id: "foldable_bench",
        title: "Foldable Bench",
        category: "Strength",
        price: "₱12,800",
        description: "The Foldable Bench delivers stable strength support with 8 adjustable positions, easy storage and built-in transport wheels. It’s designed for efficient home gym setup and fast workout transitions.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>8 adjustment angles from decline to upright.</li><li>100 x 50 mm matte black oval tubing frame.</li><li>Built-in transport wheels for simple repositioning.</li></ul>",
        images: [
          "assets/images/shop/equipments/foldable_bench/HZ24_HBN30_foldable_bench_detail_3Q_500x.png",
          "assets/images/shop/equipments/foldable_bench/HZ24_HBN30_foldable_bench_detail_profile_500x.png",
          "assets/images/shop/equipments/foldable_bench/HZ24_HBN30_foldable_bench_detail_seat-adj_500x.png",
          "assets/images/shop/equipments/foldable_bench/HZ24_HBN30_foldable_bench_detail_profile_folded_500x.png"
        ]
      },
      half_rack: {
        id: "half_rack",
        title: "Half Rack",
        category: "Strength",
        price: "₱68,000",
        description: "The Half Rack makes heavy lifting safer and more accessible in smaller spaces, with adjustable safety arms, storage options and a rugged construction built for serious training.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>Strong 60 x 2.0T square tube frame.</li><li>Safety spotter arms and J-hook support included.</li><li>Compact footprint with integrated bar and plate storage.</li></ul>",
        images: [
          "assets/images/shop/equipments/half_rack/HZ24_HHR50_half_rack_detail_3Q_500x.jpg",
          "assets/images/shop/equipments/half_rack/HZ24_HHR50_half_rack_detail_face-on_500x.jpg",
          "assets/images/shop/equipments/half_rack/HZ24_HHR50_half_rack_w-weights_detail_3Q_500x.jpg",
          "assets/images/shop/equipments/half_rack/HZ24_HHR50_half_rack_j-hooks_detail_beauty_500x.jpg"
        ]
      },
      indoor_cycle: {
        id: "indoor_cycle",
        title: "Indoor Cycle",
        category: "Cardio",
        price: "₱74,000",
        description: "The Indoor Cycle combines smooth magnetic resistance, Bluetooth tracking and performance-ready ergonomics for an immersive ride at home.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>Magnetic resistance with 11 levels.</li><li>Adjustable vertical and horizontal seat positions.</li><li>Optional LCD console with ride metrics and Bluetooth.</li></ul>",
        images: [
          "assets/images/shop/equipments/indoor_cycle/GR7_3_a2d59c3a-746e-45e6-9237-f40f6802ce2d_500x.jpg",
          "assets/images/shop/equipments/indoor_cycle/GR7_7_3b23861e-fde8-4efa-af69-9fd619b38783_500x.jpg",
          "assets/images/shop/equipments/indoor_cycle/GR7_8_ec0ea4e4-77a4-456a-9449-92a4c9780ee5_500x.jpg",
          "assets/images/shop/equipments/indoor_cycle/GR7withconsole_3b0a140a-f1e0-4fed-9d57-cc94e43b1c27_500x.jpg"
        ]
      },
      rowers: {
        id: "rowers",
        title: "Rowers",
        category: "Cardio",
        price: "₱48,000",
        description: "The Rower brings whisper-quiet resistance, premium rail construction and precise workout feedback for long, smooth sessions at home.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>20 electronic resistance levels with ECB system.</li><li>Comfort seat and quick-adjust foot straps.</li><li>Backlit console with workout metrics and Bluetooth support.</li></ul>",
        images: [
          "assets/images/shop/equipments/rowers/Oxford6_10_500x.jpg",
          "assets/images/shop/equipments/rowers/Oxford6_2_500x.jpg",
          "assets/images/shop/equipments/rowers/Oxford6_4_500x.jpg",
          "assets/images/shop/equipments/rowers/Oxford6_8_500x.jpg"
        ]
      },
      treadmill: {
        id: "treadmill",
        title: "Treadmill",
        category: "Cardio",
        price: "₱85,000",
        description: "The Treadmill brings stable, high-speed training and quick-dial controls to your home with a powerful motor, advanced cushioning and Bluetooth-enabled entertainment.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>3.0 HP motor with 0.8–20 km/h speed range.</li><li>Variable Response Cushioning and quick incline controls.</li><li>Bluetooth speakers and console connectivity.</li></ul>",
        images: [
          "assets/images/shop/equipments/treadmill/HZ21_7.0AT_studio_hero1_500x.jpg",
          "assets/images/shop/equipments/treadmill/HZ21_7.0AT_studio_hero_500x.jpg",
          "assets/images/shop/equipments/treadmill/HZ21_7.0AT_studio_fold_500x.jpg",
          "assets/images/shop/equipments/treadmill/HZ21_7.0AT-24_console_500x.jpg"
        ]
      },
      creatine: {
        id: "creatine",
        title: "Creatine Monohydrate",
        category: "Supplements",
        price: "₱2,300",
        description: "Pure creatine monohydrate built for fast recovery and stronger lifts. Ideal for power training and maximized muscle energy.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>Micronized for fast mixing.</li><li>Unflavored for easy blending.</li><li>Supports explosive strength and recovery.</li></ul>",
        images: [
          "assets/images/shop/supplements/shop_creatine.png"
        ]
      },
      mass_gainer: {
        id: "mass_gainer",
        title: "Hyper Mass",
        category: "Supplements",
        price: "₱4,500",
        description: "A high-calorie mass gainer that pairs carbohydrates and protein for muscle-building recovery and clean weight gain.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>Carb and creatine blend for sustained energy.</li><li>Gluten free and low sugar.</li><li>Designed for muscle growth and recovery phases.</li></ul>",
        images: [
          "assets/images/shop/supplements/shop_massgainer.png"
        ]
      },
      whey_protein: {
        id: "whey_protein",
        title: "Hydro Whey Zero",
        category: "Supplements",
        price: "₱3,450",
        description: "Hydrolyzed whey protein with rapid absorption, formulated for lean recovery and a clean nutrition boost post-workout.",
        specsHtml: "<p><strong>Key features</strong></p><ul><li>Fast-digesting hydro whey isolate.</li><li>Zero added sugar.</li><li>Supports fast muscle replenishment.</li></ul>",
        images: [
          "assets/images/shop/supplements/shop_wheyprotein.png"
        ]
      }
    };
    var staggerObserver = null;

    function toggleModal(open) {
      if (!modalRoot) {
        return;
      }
      modalRoot.classList.toggle("is-open", open);
      modalRoot.setAttribute("aria-hidden", String(!open));
      document.body.style.overflow = open ? "hidden" : "";
      if (!open) {
        currentPreviewId = null;
        resetImageTransform();
      }
      if (open) {
        resetImageTransform();
      }
    }

    function setModal(productId) {
      var product = productData[productId];
      if (!product || !modalMain) {
        return;
      }
      currentPreviewId = productId;
      modalMain.src = product.images[0] || "";
      modalMain.alt = product.title;
      modalTitle.textContent = product.title;
      modalCategory.textContent = product.category;
      modalPrice.textContent = product.price;
      modalText.textContent = product.description;
      modalSpecs.innerHTML = product.specsHtml;
      if (modalThumbs) {
        modalThumbs.innerHTML = product.images
          .map(function (src, idx) {
            return (
              '<button type="button" class="shop-thumb' +
              (idx === 0 ? " is-active" : "") +
              '" data-thumb-index="' +
              idx +
              '">' +
              '<img src="' +
              src +
              '" alt="' +
              product.title +
              ' view ' +
              (idx + 1) +
              '" />' +
              "</button>"
            );
          })
          .join("");
      }
      toggleModal(true);
    }

    function activateModalThumb(index) {
      if (!modalThumbs) {
        return;
      }
      modalThumbs.querySelectorAll(".shop-thumb").forEach(function (thumb) {
        thumb.classList.toggle("is-active", Number(thumb.dataset.thumbIndex) === index);
      });
    }

    if (modalThumbs) {
      modalThumbs.addEventListener("click", function (event) {
        var thumb = event.target.closest("[data-thumb-index]");
        if (!thumb || !currentPreviewId) {
          return;
        }
        var index = Number(thumb.dataset.thumbIndex);
        var product = productData[currentPreviewId];
        if (product && product.images[index]) {
          modalMain.src = product.images[index];
          activateModalThumb(index);
        }
      });
    }

    if (modalBackdrop) {
      modalBackdrop.addEventListener("click", function () {
        toggleModal(false);
      });
    }
    if (modalClose) {
      modalClose.addEventListener("click", function (event) {
        event.stopPropagation();
        toggleModal(false);
      });
      modalClose.addEventListener("pointerdown", function (event) {
        event.stopPropagation();
      });
    }

    var modalImage = shopRoot.querySelector("[data-shop-modal-image]");
    var isImageDragging = false;
    var imageDragStart = { x: 0, y: 0 };
    var imageTranslate = { x: 0, y: 0 };
    var imageZoom = 1;

    function resetImageTransform() {
      if (!modalImage) return;
      imageTranslate = { x: 0, y: 0 };
      imageZoom = 1;
      modalImage.style.transform = "translate(0px, 0px) scale(1)";
    }

    function updateImageTransform() {
      if (!modalImage) return;
      var scaleValue = Math.max(1, imageZoom);
      modalImage.style.transform = "translate(" + imageTranslate.x + "px, " + imageTranslate.y + "px) scale(" + scaleValue + ")";
    }

    function startImageDrag(event) {
      if (!modalImage || event.target.closest("button, a, .shop-modal-thumbs")) {
        return;
      }
      isImageDragging = true;
      imageDragStart.x = event.clientX;
      imageDragStart.y = event.clientY;
      modalImage.classList.add("is-dragging");
      document.addEventListener("pointermove", moveImageDrag);
      document.addEventListener("pointerup", endImageDrag);
      event.preventDefault();
    }

    function moveImageDrag(event) {
      if (!isImageDragging || !modalImage) return;
      var dx = event.clientX - imageDragStart.x;
      var dy = event.clientY - imageDragStart.y;
      imageTranslate.x += dx;
      imageTranslate.y += dy;
      imageDragStart.x = event.clientX;
      imageDragStart.y = event.clientY;
      updateImageTransform();
    }

    function endImageDrag(event) {
      if (!modalImage) return;
      if (!isImageDragging) return;
      isImageDragging = false;
      modalImage.classList.remove("is-dragging");
      updateImageTransform();
      document.removeEventListener("pointermove", moveImageDrag);
      document.removeEventListener("pointerup", endImageDrag);
    }

    function handleImageZoom(event) {
      if (!modalImage) return;
      event.preventDefault();
      var delta = event.deltaY > 0 ? -0.1 : 0.1;
      imageZoom = Math.max(1, Math.min(3, imageZoom + delta));
      updateImageTransform();
    }

    var touchStartDistance = 0;

    function getTouchDistance(touch1, touch2) {
      var dx = touch1.clientX - touch2.clientX;
      var dy = touch1.clientY - touch2.clientY;
      return Math.sqrt(dx * dx + dy * dy);
    }

    function handleTouchStart(event) {
      if (!modalImage) return;
      if (event.touches.length === 2) {
        touchStartDistance = getTouchDistance(event.touches[0], event.touches[1]);
        event.preventDefault();
      } else if (event.touches.length === 1) {
        startImageDrag(event.touches[0]);
      }
    }

    function handleTouchMove(event) {
      if (!modalImage) return;
      if (event.touches.length === 2) {
        event.preventDefault();
        var currentDistance = getTouchDistance(event.touches[0], event.touches[1]);
        var distanceDelta = currentDistance - touchStartDistance;
        if (Math.abs(distanceDelta) > 5) {
          var zoomDelta = distanceDelta > 0 ? 0.1 : -0.1;
          imageZoom = Math.max(1, Math.min(3, imageZoom + zoomDelta));
          touchStartDistance = currentDistance;
          updateImageTransform();
        }
      } else if (event.touches.length === 1 && isImageDragging) {
        moveImageDrag(event.touches[0]);
      }
    }

    function handleTouchEnd(event) {
      if (!modalImage) return;
      if (isImageDragging) {
        endImageDrag(event);
      }
      touchStartDistance = 0;
    }

    function initModal() {
      cards.forEach(function (card) {
        card.addEventListener("click", function () {
          var id = card.getAttribute("data-product-id");
          if (id) {
            setModal(id);
          }
        });
      });
      if (modalImage) {
        modalImage.addEventListener("pointerdown", startImageDrag);
        modalImage.addEventListener("wheel", handleImageZoom, { passive: false });
        modalImage.addEventListener("touchstart", handleTouchStart, { passive: false });
        modalImage.addEventListener("touchmove", handleTouchMove, { passive: false });
        modalImage.addEventListener("touchend", handleTouchEnd, { passive: false });
      }
      document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
          toggleModal(false);
        }
      });
    }

    initModal();

    if (!reduceMotion) {
      staggerObserver = new IntersectionObserver(
        function (entries, obs) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting && !entry.target.classList.contains("is-hidden")) {
              entry.target.classList.add("is-visible");
              obs.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.12, rootMargin: "0px 0px -6% 0px" }
      );
      cards.forEach(function (card, idx) {
        card.classList.add("stagger-item");
        card.style.setProperty("--stagger-delay", idx * 70 + "ms");
      });
    }

    function applyFilter() {
      var q = (searchInput && searchInput.value.toLowerCase().trim()) || "";
      var n = 0;
      cards.forEach(function (card) {
        var title = (card.getAttribute("data-title") || "").toLowerCase();
        var cat = card.getAttribute("data-category") || "";
        var matchCat = activeCat === "All" || cat === activeCat;
        var matchQ =
          !q ||
          title.indexOf(q) !== -1 ||
          cat.toLowerCase().indexOf(q) !== -1;
        var show = matchCat && matchQ;
        card.classList.toggle("is-hidden", !show);
        if (staggerObserver) {
          staggerObserver.unobserve(card);
        }
        if (show) {
          if (!reduceMotion && staggerObserver) {
            card.classList.remove("is-visible");
            if (elementMostlyVisible(card)) {
              card.classList.add("is-visible");
            } else {
              staggerObserver.observe(card);
            }
          }
          n++;
        }
      });
      if (emptyState) {
        emptyState.classList.toggle("is-visible", n === 0);
      }
      var grid = shopRoot.querySelector(".shop-grid");
      if (grid) {
        grid.classList.toggle("is-collapsed", n === 0);
      }
    }

    catButtons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        activeCat = btn.getAttribute("data-shop-cat") || "All";
        catButtons.forEach(function (b) {
          b.classList.toggle("is-active", b === btn);
        });
        applyFilter();
      });
    });

    if (searchInput) {
      searchInput.addEventListener("input", applyFilter);
    }
    applyFilter();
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
