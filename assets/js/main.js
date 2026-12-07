/**
 * DHOLERA SMART CITY PLOTS - INTERACTIVE LOGIC & SEO SCRIPTS
 */

// ============================================================================
// SECURITY & ANTI-INSPECT PROTECTION
// Disables Right-Click Context Menu, Ctrl+U (View Source), F12 & DevTools Shortcuts
// ============================================================================
(function() {
  'use strict';

  // 1. Disable Right-Click Context Menu (Prevents 'View Page Source' & 'Inspect')
  document.addEventListener('contextmenu', function(e) {
    var targetTag = e.target && e.target.tagName ? e.target.tagName.toUpperCase() : '';
    // Allow right click only on text inputs / textareas so users can paste their inquiries
    if (targetTag === 'INPUT' || targetTag === 'TEXTAREA') {
      return true;
    }
    e.preventDefault();
    e.stopPropagation();
    return false;
  }, true);

  // 2. Disable Keyboard Shortcuts (Ctrl+U, F12, Ctrl+Shift+I/J/C, Ctrl+S)
  document.addEventListener('keydown', function(e) {
    // F12 (DevTools)
    if (e.key === 'F12' || e.keyCode === 123) {
      e.preventDefault();
      e.stopPropagation();
      return false;
    }

    var isCtrlOrCmd = e.ctrlKey || e.metaKey;

    // Ctrl+U / Cmd+Option+U (View Source)
    if (isCtrlOrCmd && (e.key === 'u' || e.key === 'U' || e.keyCode === 85)) {
      e.preventDefault();
      e.stopPropagation();
      return false;
    }

    // Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C (Inspect Element & Console)
    if (isCtrlOrCmd && e.shiftKey && (
      e.key === 'I' || e.key === 'i' || e.keyCode === 73 ||
      e.key === 'J' || e.key === 'j' || e.keyCode === 74 ||
      e.key === 'C' || e.key === 'c' || e.keyCode === 67
    )) {
      e.preventDefault();
      e.stopPropagation();
      return false;
    }

    // Ctrl+S / Cmd+S (Save Page)
    if (isCtrlOrCmd && (e.key === 's' || e.key === 'S' || e.keyCode === 83)) {
      e.preventDefault();
      e.stopPropagation();
      return false;
    }
  }, true);
})();

document.addEventListener('DOMContentLoaded', () => {
  // Config reference
  const CONFIG = window.DHOLERA_CONFIG || {
    phone: '8950591781',
    phoneFormatted: '+91 8950591781',
    whatsapp: '918950591781',
    defaultMsg: 'Hi, I am interested in Dholera Smart City plots. Please share details.'
  };

  // 1. Mobile Menu Toggle & Backdrop Overlay
  const mobileToggle = document.getElementById('mobileToggle');
  const mobileDrawer = document.getElementById('mobileDrawer');
  let mobileOverlay = document.getElementById('mobileDrawerOverlay');

  // Create backdrop overlay if not present in the DOM
  if (!mobileOverlay && mobileDrawer) {
    mobileOverlay = document.createElement('div');
    mobileOverlay.id = 'mobileDrawerOverlay';
    mobileOverlay.className = 'mobile-drawer-overlay';
    document.body.appendChild(mobileOverlay);
  }

  const openMobileMenu = () => {
    if (!mobileDrawer) return;
    mobileDrawer.classList.add('open');
    if (mobileToggle) {
      mobileToggle.classList.add('active');
      mobileToggle.setAttribute('aria-expanded', 'true');
    }
    if (mobileOverlay) {
      mobileOverlay.classList.add('active');
    }
    document.body.classList.add('menu-open');
  };

  const closeMobileMenu = () => {
    if (!mobileDrawer) return;
    mobileDrawer.classList.remove('open');
    if (mobileToggle) {
      mobileToggle.classList.remove('active');
      mobileToggle.setAttribute('aria-expanded', 'false');
    }
    if (mobileOverlay) {
      mobileOverlay.classList.remove('active');
    }
    document.body.classList.remove('menu-open');
  };

  if (mobileToggle && mobileDrawer) {
    mobileToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      if (mobileDrawer.classList.contains('open')) {
        closeMobileMenu();
      } else {
        openMobileMenu();
      }
    });

    if (mobileOverlay) {
      mobileOverlay.addEventListener('click', closeMobileMenu);
    }

    const drawerCloseBtn = document.getElementById('mobileDrawerClose') || mobileDrawer.querySelector('.mobile-drawer-close');
    if (drawerCloseBtn) {
      drawerCloseBtn.addEventListener('click', closeMobileMenu);
    }

    // Close on link click
    mobileDrawer.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        closeMobileMenu();
      });
    });

    // Close on Escape key press
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && mobileDrawer.classList.contains('open')) {
        closeMobileMenu();
      }
    });
  }

  const getBaseUri = () => {
    if (CONFIG && CONFIG.baseUri) return CONFIG.baseUri;
    return window.location.pathname.indexOf('/smartcity') !== -1 ? '/smartcity/' : '/';
  };

  // 2. Clean URL Routing & Smooth Section Scrolling
  const scrollToSection = (sectionId, updateUrl = true, push = true) => {
    if (!sectionId) return;
    const target = document.getElementById(sectionId);
    if (target) {
      // Immediately pause video if navigating away from about section
      if (sectionId !== 'about') {
        const vPlayer = document.getElementById('aboutVideoPlayer');
        if (vPlayer && !vPlayer.paused) {
          vPlayer.pause();
        }
      }

      const headerOffset = 76;
      const elementPosition = target.getBoundingClientRect().top;
      const offsetPosition = elementPosition + window.pageYOffset - headerOffset;
      window.scrollTo({
        top: Math.max(0, offsetPosition),
        behavior: 'smooth'
      });

      if (updateUrl && window.history && window.history.pushState) {
        const baseUri = getBaseUri();
        const cleanUrl = (sectionId === 'home') ? baseUri : baseUri + sectionId;
        if (push) {
          window.history.pushState({ section: sectionId }, '', cleanUrl);
        } else {
          window.history.replaceState({ section: sectionId }, '', cleanUrl);
        }
      }
    }
  };

  // Intercept navigation clicks for Clean URLs (without hash)
  document.querySelectorAll('a[data-section], a[href^="#"], .nav-menu a, .mobile-nav-links a, .footer-links-list a').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
      let section = this.getAttribute('data-section');
      if (!section) {
        const href = this.getAttribute('href') || '';
        if (href.startsWith('#')) {
          section = href.substring(1);
        } else if (!href.includes('://') && !href.startsWith('tel:') && !href.startsWith('mailto:')) {
          section = href.replace(/^\/?(smartcity\/)?/i, '').replace(/\/$/, '');
        }
      }

      if (section && (section === 'home' || document.getElementById(section))) {
        e.preventDefault();
        scrollToSection(section, true, true);
        closeMobileMenu();
      }
    });
  });

  // Handle Browser Back / Forward Buttons
  window.addEventListener('popstate', (e) => {
    let sectionId = (e.state && e.state.section);
    if (!sectionId) {
      const path = window.location.pathname.replace(/^\/smartcity\/?/i, '').replace(/^\//, '').replace(/\/$/, '');
      sectionId = path || 'home';
    }
    scrollToSection(sectionId, false);
  });

  // Initial Route Auto-Scroll on Page Load (e.g. when opening /smartcity/about directly)
  let initialSection = (CONFIG && CONFIG.targetSection) || '';
  if (!initialSection && window.location.hash) {
    initialSection = window.location.hash.replace('#', '');
  }
  if (!initialSection) {
    const cleanPath = window.location.pathname.replace(/^\/smartcity\/?/i, '').replace(/^\//, '').replace(/\/$/, '');
    if (cleanPath && (cleanPath === 'home' || document.getElementById(cleanPath))) {
      initialSection = cleanPath;
    }
  }
  if (initialSection && initialSection !== 'home') {
    setTimeout(() => {
      scrollToSection(initialSection, false);
    }, 150);
  }

  // Active Navigation Highlight on Scroll (ScrollSpy with Clean URL update)
  const sections = document.querySelectorAll('section[id]');
  const navLinks = document.querySelectorAll('.nav-link');
  let scrollTimeout;

  const highlightNavOnScroll = () => {
    const scrollY = window.pageYOffset;
    sections.forEach(current => {
      const sectionHeight = current.offsetHeight;
      const sectionTop = current.offsetTop - 120;
      const sectionId = current.getAttribute('id');

      if (scrollY > sectionTop && scrollY <= sectionTop + sectionHeight) {
        navLinks.forEach(link => {
          link.classList.remove('active');
          const linkSec = link.getAttribute('data-section') || link.getAttribute('href')?.replace('#', '');
          if (linkSec === sectionId || (sectionId === 'home' && (linkSec === 'home' || linkSec === ''))) {
            link.classList.add('active');
          }
        });

        // Gently update address bar to clean URL as user scrolls
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(() => {
          const baseUri = getBaseUri();
          const cleanUrl = (sectionId === 'home') ? baseUri : baseUri + sectionId;
          if (window.history && window.history.replaceState && window.location.pathname !== cleanUrl && !window.location.pathname.endsWith('.php')) {
            window.history.replaceState({ section: sectionId }, '', cleanUrl);
          }
        }, 150);
      }
    });
  };

  window.addEventListener('scroll', highlightNavOnScroll, { passive: true });

  // 3. Interactive Plot Price & ROI Calculator (Luxury Redesign)
  const plotTypeSelect = document.getElementById('calcPlotType');
  const catCards = document.querySelectorAll('.calc-cat-card');
  const plotSizeRange = document.getElementById('calcPlotSize');
  const plotSizeDisplay = document.getElementById('calcSizeVal');
  const sqFtDisplay = document.getElementById('calcSqFtVal');
  const presetChips = document.querySelectorAll('.preset-chip');
  const breakdownRate = document.getElementById('calcBreakdownRate');
  const breakdownArea = document.getElementById('calcBreakdownArea');
  const breakdownToken = document.getElementById('calcBreakdownToken');
  const estPriceDisplay = document.getElementById('calcEstPrice');
  const projRoiDisplay = document.getElementById('calcProjRoi');
  const projRoiVal = document.getElementById('calcProjRoiVal');
  const calcWhatsAppBtn = document.getElementById('calcWhatsAppBtn');

  // Sync category cards click
  catCards.forEach(card => {
    card.addEventListener('click', () => {
      catCards.forEach(c => c.classList.remove('active'));
      card.classList.add('active');
      const selectedType = card.getAttribute('data-type');
      if (plotTypeSelect) {
        plotTypeSelect.value = selectedType;
      }
      onPlotTypeChange(selectedType);
    });
  });

  const onPlotTypeChange = (selectedType) => {
    if (!plotSizeRange) return;
    if (selectedType === 'residential') {
      plotSizeRange.min = '121';
      plotSizeRange.max = '724';
      plotSizeRange.step = '1';
      plotSizeRange.value = '124';
    } else if (selectedType === 'swastik') {
      plotSizeRange.min = '124';
      plotSizeRange.max = '404';
      plotSizeRange.step = '1';
      plotSizeRange.value = '124';
    } else if (selectedType === 'industrial') {
      plotSizeRange.min = '327';
      plotSizeRange.max = '5912';
      plotSizeRange.step = '25';
      plotSizeRange.value = '415';
    }
    calculateEstimate();
  };

  // Sync preset size chips click
  presetChips.forEach(chip => {
    chip.addEventListener('click', () => {
      presetChips.forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      const sizeVal = parseFloat(chip.getAttribute('data-size'));
      if (plotSizeRange && !isNaN(sizeVal)) {
        plotSizeRange.value = Math.round(sizeVal);
      }
      calculateEstimate();
    });
  });

  const calculateEstimate = () => {
    if (!plotSizeRange) return;

    // Get selected type (fallback to select if available)
    let type = 'residential';
    const activeCard = document.querySelector('.calc-cat-card.active');
    if (activeCard) {
      type = activeCard.getAttribute('data-type');
    } else if (plotTypeSelect) {
      type = plotTypeSelect.value;
    }

    const size = parseFloat(plotSizeRange.value) || 124;
    const sqFt = Math.round(size * 9); // 1 Sq Yard = 9 Sq Feet
    
    // Rates & Charges based on notebook specs
    let baseRate = 12450;
    let devRate = 1003; // 850 + 18% GST
    let docCharges = 15400; // Fixed
    
    if (type === 'industrial') {
      baseRate = 9750;
      devRate = 1003;
      docCharges = 15400;
    } else {
      // residential or swastik
      baseRate = 12450;
      devRate = 1003;
      docCharges = 15400;
    }

    const landTotal = Math.round(size * baseRate);
    const devTotal = Math.round(size * devRate);
    const estTotal = landTotal + devTotal + docCharges;
    const bookingToken = Math.round(landTotal * 0.1); // 10% token

    // Format currency in Indian Rupees style
    const formatINR = (val) => {
      return '₹ ' + Math.round(val).toLocaleString('en-IN');
    };

    // Update slider track fill gradient dynamically
    const min = parseFloat(plotSizeRange.min || '121');
    const max = parseFloat(plotSizeRange.max || '724');
    const percentage = Math.max(0, Math.min(100, ((size - min) / (max - min)) * 100));
    const accentColor = type === 'industrial' ? '#d97706' : '#2563eb';
    plotSizeRange.style.background = `linear-gradient(to right, ${accentColor} 0%, ${accentColor} ${percentage}%, #e2e8f0 ${percentage}%, #e2e8f0 100%)`;

    // Sync preset chip active state if matching
    presetChips.forEach(chip => {
      const chipSize = parseFloat(chip.getAttribute('data-size'));
      if (Math.round(chipSize) === Math.round(size)) {
        chip.classList.add('active');
      } else {
        chip.classList.remove('active');
      }
    });

    const isSamplePlot = Math.abs(size - 124) < 1;
    const displaySize = isSamplePlot ? '124.35 Sq. Yds' : `${size} Sq. Yds`;
    const displaySqFt = isSamplePlot ? '(1,119 Sq. Ft)' : `(${sqFt.toLocaleString('en-IN')} Sq. Ft)`;

    if (plotSizeDisplay) plotSizeDisplay.textContent = displaySize;
    if (sqFtDisplay) sqFtDisplay.textContent = displaySqFt;
    if (breakdownRate) breakdownRate.textContent = `${formatINR(baseRate)} / yd`;
    if (breakdownArea) breakdownArea.textContent = displaySize;
    if (breakdownToken) breakdownToken.textContent = formatINR(bookingToken);
    if (estPriceDisplay) estPriceDisplay.textContent = formatINR(estTotal);

    const breakdownDev = document.getElementById('calcBreakdownDev');
    if (breakdownDev) {
      breakdownDev.textContent = devRate > 0 ? `${formatINR(devRate)} / yd` : 'Included';
    }

    const roiBadge = document.getElementById('calcRoiBadge');
    const roiTimeline = document.getElementById('calcRoiTimeline');
    const chargesInfo = document.getElementById('calcChargesInfo');

    if (type === 'industrial') {
      // Industrial (Mayur Business Park in Haripura): 414.65 sq yd benchmark yields ₹ 36,638/mo & ₹ 1,354,997 total
      const isSampleInd = Math.abs(size - 414.65) < 5;
      const monthlyPayout = isSampleInd ? 36638 : Math.round((size / 414.65) * 36638);
      const totalPayout = isSampleInd ? 1354997 : (monthlyPayout * 36);

      if (roiBadge) {
        roiBadge.innerHTML = '<i class="fa-solid fa-shield-halved"></i> 3 Years Assured Return (1%)*';
      }
      if (roiTimeline) {
        roiTimeline.textContent = '1% TDS Payout Plan';
      }
      if (projRoiVal) {
        projRoiVal.textContent = `${formatINR(monthlyPayout)} / mo`;
      }
      if (projRoiDisplay) {
        projRoiDisplay.innerHTML = `<i class="fa-solid fa-circle-check"></i> For Example: Total Return: <strong>${formatINR(totalPayout)}</strong>`;
      }
      if (chargesInfo) chargesInfo.style.display = 'flex';
    } else {
      // Residential (Mayur Signature 2 in Rojka & Mayur Swastik II in Kamiyala): 124.35 sq yd benchmark yields ₹ 14,707/mo & ₹ 5,29,470 total
      const isSampleRes = Math.abs(size - 124.35) < 2;
      const monthlyPayout = isSampleRes ? 14707 : Math.round((size / 124.35) * 14707);
      const totalPayout = isSampleRes ? 529470 : (monthlyPayout * 36);

      if (roiBadge) {
        roiBadge.innerHTML = '<i class="fa-solid fa-shield-halved"></i> 3 Years Assured Return (1%)*';
      }
      if (roiTimeline) {
        roiTimeline.textContent = '1% TDS Payout Plan';
      }
      if (projRoiVal) {
        projRoiVal.textContent = `${formatINR(monthlyPayout)} / mo`;
      }
      if (projRoiDisplay) {
        projRoiDisplay.innerHTML = `<i class="fa-solid fa-circle-check"></i> For Example: Total Return: <strong>${formatINR(totalPayout)}</strong>`;
      }
      if (chargesInfo) chargesInfo.style.display = 'flex';
    }

    // Update WhatsApp link with pre-filled details
    if (calcWhatsAppBtn) {
      let customMsg = '';
      if (type === 'residential') {
        customMsg = `Hi, I checked Mayur Signature 2 (Residential Plots in Rojka, Dholera) for ${displaySize}. Total package estimate is ${formatINR(estTotal)} (Rate: ₹ 12,450/yd, Dev: ₹ 1,003/yd, Fixed Docs: ₹ 15,400) with 3 Years Assured Return (1%)* Plan. Please share layout plan & available plot numbers.`;
      } else if (type === 'industrial') {
        customMsg = `Hi, I checked Mayur Business Park (Industrial Plots in Haripura, Fedra-Dhandhuka Highway, Dholera) for ${displaySize}. Total package estimate is ${formatINR(estTotal)} (Rate: ₹ 9,750/yd, Dev: ₹ 1,003/yd, Fixed Docs: ₹ 15,400) with 3 Years Assured Return (1%)* Plan. Please share brochure, layout plan & available plot numbers.`;
      } else {
        customMsg = `Hi, I checked Mayur Swastik II (Residential Plots in Kamiyala, Dholera) for ${displaySize}. Total package estimate is ${formatINR(estTotal)} (Rate: ₹ 12,450/yd, Dev: ₹ 1,003/yd, Fixed Docs: ₹ 15,400) with 3 Years Assured Return (1%)* Plan. Please share brochure, layout plan & available plot numbers.`;
      }
      calcWhatsAppBtn.href = `https://wa.me/${CONFIG.whatsapp}?text=${encodeURIComponent(customMsg)}`;
    }
  };

  if (plotTypeSelect && plotSizeRange) {
    plotTypeSelect.addEventListener('change', () => {
      catCards.forEach(c => {
        if (c.getAttribute('data-type') === plotTypeSelect.value) {
          c.classList.add('active');
        } else {
          c.classList.remove('active');
        }
      });
      onPlotTypeChange(plotTypeSelect.value);
    });
    plotSizeRange.addEventListener('input', calculateEstimate);
    // Initial run
    calculateEstimate();
  }

  // 4. FAQ Accordion & Category Filter
  const faqFilterBtns = document.querySelectorAll('.faq-filter-btn');
  const faqItems = document.querySelectorAll('.faq-item');

  if (faqFilterBtns.length > 0) {
    faqFilterBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const filter = btn.getAttribute('data-filter');
        faqFilterBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        let firstItemFound = false;
        faqItems.forEach(item => {
          const itemCat = item.getAttribute('data-category');
          const isMatch = (filter === 'all' || itemCat === filter);

          if (isMatch) {
            item.style.display = '';
            const qBtn = item.querySelector('.faq-question');
            if (!firstItemFound) {
              item.classList.add('active');
              if (qBtn) qBtn.setAttribute('aria-expanded', 'true');
              firstItemFound = true;
            } else {
              item.classList.remove('active');
              if (qBtn) qBtn.setAttribute('aria-expanded', 'false');
            }
          } else {
            item.style.display = 'none';
            item.classList.remove('active');
            const qBtn = item.querySelector('.faq-question');
            if (qBtn) qBtn.setAttribute('aria-expanded', 'false');
          }
        });
      });
    });
  }

  faqItems.forEach(item => {
    const questionBtn = item.querySelector('.faq-question');
    if (questionBtn) {
      questionBtn.addEventListener('click', () => {
        const isActive = item.classList.contains('active');
        // Close other visible items
        faqItems.forEach(otherItem => {
          otherItem.classList.remove('active');
          const otherBtn = otherItem.querySelector('.faq-question');
          if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
        });
        // Toggle current item
        if (!isActive) {
          item.classList.add('active');
          questionBtn.setAttribute('aria-expanded', 'true');
        } else {
          item.classList.remove('active');
          questionBtn.setAttribute('aria-expanded', 'false');
        }
      });
    }
  });

  // 5. Header Box Shadow & Desktop Floating Actions on Scroll (Zero Overlap in Hero)
  const header = document.querySelector('.header');
  const desktopFloatingActions = document.querySelector('.desktop-floating-actions');
  const updateScrollElements = () => {
    const scrollY = window.scrollY || window.pageYOffset;
    if (header) {
      if (scrollY > 40) {
        header.style.boxShadow = '0 6px 20px rgba(0, 0, 0, 0.1)';
      } else {
        header.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.06)';
      }
    }
    if (desktopFloatingActions) {
      if (scrollY > 160) {
        desktopFloatingActions.classList.add('is-visible');
      } else {
        desktopFloatingActions.classList.remove('is-visible');
      }
    }
  };
  window.addEventListener('scroll', updateScrollElements, { passive: true });
  updateScrollElements();



  // 7. About Section Video Controller & Auto-Pause On Other Sections / Out of View
  const aboutVideo = document.getElementById('aboutVideoPlayer');
  const aboutSoundBtn = document.getElementById('aboutSoundToggleBtn');
  const aboutSectionEl = document.getElementById('about');

  if (aboutVideo) {
    function toggleAboutSound() {
      if (aboutVideo.muted || aboutVideo.volume === 0) {
        aboutVideo.muted = false;
        aboutVideo.volume = 1.0;
        if (aboutVideo.paused) {
          aboutVideo.play().catch(() => {});
        }
        if (aboutSoundBtn) {
          aboutSoundBtn.classList.add('is-unmuted');
          aboutSoundBtn.innerHTML = '<i class="fa-solid fa-volume-high"></i>';
        }
      } else {
        aboutVideo.muted = true;
        if (aboutSoundBtn) {
          aboutSoundBtn.classList.remove('is-unmuted');
          aboutSoundBtn.innerHTML = '<i class="fa-solid fa-volume-xmark"></i>';
        }
      }
    }

    if (aboutSoundBtn) {
      aboutSoundBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        toggleAboutSound();
      });
    }

    aboutVideo.addEventListener('click', () => {
      toggleAboutSound();
    });

    // Auto pause video when user moves away from About section (Scroll or Intersection)
    if ('IntersectionObserver' in window) {
      const videoTarget = aboutSectionEl || aboutVideo;
      const videoObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) {
            // User scrolled away to another section -> pause video automatically
            if (!aboutVideo.paused) {
              aboutVideo.pause();
            }
          } else {
            // User came back to About section -> resume video if needed
            if (aboutVideo.paused) {
              aboutVideo.play().catch(() => {});
            }
          }
        });
      }, {
        threshold: 0.15 // Triggers as soon as About section leaves viewport
      });

      videoObserver.observe(videoTarget);
    } else {
      // Fallback for older browsers using scroll event
      window.addEventListener('scroll', () => {
        if (!aboutSectionEl) return;
        const rect = aboutSectionEl.getBoundingClientRect();
        const inView = (rect.top < window.innerHeight && rect.bottom > 0);
        if (!inView && !aboutVideo.paused) {
          aboutVideo.pause();
        } else if (inView && aboutVideo.paused) {
          aboutVideo.play().catch(() => {});
        }
      }, { passive: true });
    }

    // Auto pause video when user switches browser tab
    document.addEventListener('visibilitychange', () => {
      if (document.hidden && !aboutVideo.paused) {
        aboutVideo.pause();
      }
    });
  }

  // 8. Comprehensive Indian Mobile Number Validator (Matching strict backend rules)
  function validateIndianMobileNumber(raw) {
    const rawTrimmed = (raw || '').trim();
    let digits = rawTrimmed.replace(/\D/g, '');
    if (digits.length === 12 && digits.startsWith('91') && /^91[6-9]\d{9}$/.test(digits)) {
      digits = digits.slice(2);
    } else if (digits.length === 11 && digits.startsWith('0') && /^0[6-9]\d{9}$/.test(digits)) {
      digits = digits.slice(1);
    }

    if (digits.length > 10) {
      return { valid: false, clean: digits.slice(0, 10), message: 'Exact 10 digits only allowed (remove extra digits)' };
    }

    const clean = digits;

    if (clean.length < 10) {
      return { valid: false, clean, message: `${10 - clean.length} more digit${10 - clean.length > 1 ? 's' : ''} required` };
    }
    if (!/^[6-9]/.test(clean)) {
      return { valid: false, clean, message: 'Must start with 6, 7, 8 or 9 (Indian Mobile)' };
    }
    // Reject numbers with fewer than 3 unique digits (e.g. 9999999991, 9111111111, 9000000000)
    if (new Set(clean.split('')).size < 3) {
      return { valid: false, clean, message: 'Please enter genuine mobile number (too few unique digits)' };
    }
    // Reject identical 10 digits (9999999999, 8888888888)
    if (/^(\d)\1{9}$/.test(clean)) {
      return { valid: false, clean, message: 'Please enter genuine mobile number (repeated digits)' };
    }
    // Reject 6 or more consecutive identical digits (9999991234, 9000000123)
    if (/(\d)\1{5,}/.test(clean)) {
      return { valid: false, clean, message: 'Please enter valid mobile number (unrealistic repetition)' };
    }
    // Reject repetitive 2-digit, 3-digit, or 5-digit patterns (9898989898, 9879879879, 9876598765)
    if (/^(\d{2})\1{4}$/.test(clean) || /^(\d{3})\1{2}\d$/.test(clean) || /^(\d{5})\1$/.test(clean)) {
      return { valid: false, clean, message: 'Please enter genuine mobile number (pattern detected)' };
    }
    // Reject 7 or more trailing zeros
    if (/^[6-9]0{7,}$/.test(clean)) {
      return { valid: false, clean, message: 'Please enter genuine mobile number' };
    }
    // Reject sequential runs of 7+ ascending or descending digits
    const ascSeq = '01234567890123456789';
    const descSeq = '98765432109876543210';
    for (let i = 0; i <= 3; i++) {
      const part = clean.slice(i, i + 7);
      if (ascSeq.includes(part) || descSeq.includes(part)) {
        return { valid: false, clean, message: 'Please enter genuine 10-digit mobile number (sequential digits)' };
      }
    }
    // Blacklisted dummy sequences
    const blacklisted = [
      '1234567890', '0123456789', '9876543210', '8765432109', '7654321098',
      '6789012345', '9123456789', '9898989898', '9797979797', '9090909090',
      '8989898989', '7878787878', '6767676767', '9999988888', '8888899999',
      '9876500000', '9876598765', '9988776655', '9012345678', '9999999999',
      '8888888888', '7777777777', '6666666666', '9111111111', '9222222222',
      '9333333333', '9444444444', '9555555555', '9666666666', '9777777777',
      '9888888888', '9000000000', '8000000000', '7000000000', '6000000000'
    ];
    if (blacklisted.includes(clean)) {
      return { valid: false, clean, message: 'Please enter genuine 10-digit mobile number' };
    }

    return { valid: true, clean, message: '✓ Sahi 10-digit Indian Mobile Verified' };
  }

  // Mirrikh Group Special Offer Modal / Popup (if present)
  const promoModal = document.getElementById('promoOfferModal');
  const promoCloseBtn = document.getElementById('promoModalCloseBtn');
  const promoSkipBtn = document.getElementById('promoModalSkipBtn');
  const promoOverlay = document.getElementById('promoModalOverlay');

  if (promoModal) {
    document.body.classList.add('promo-modal-open');
    const closePromo = () => {
      promoModal.classList.add('is-hidden');
      document.body.classList.remove('promo-modal-open');
      setTimeout(() => {
        promoModal.style.display = 'none';
      }, 250);
    };

    if (promoCloseBtn) promoCloseBtn.addEventListener('click', closePromo);
    if (promoSkipBtn) promoSkipBtn.addEventListener('click', closePromo);
    if (promoOverlay) promoOverlay.addEventListener('click', closePromo);

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !promoModal.classList.contains('is-hidden')) {
        closePromo();
      }
    });

    // Lead Inquiry Form Submission Handler
    window.handlePromoFormSubmit = function(e) {
      if (e) e.preventDefault();
      const nameInput = document.getElementById('promoName');
      const phoneInput = document.getElementById('promoPhone');
      const feedbackEl = document.getElementById('promoPhoneFeedback');
      const wrapEl = phoneInput ? phoneInput.closest('.promo-input-box') : null;
      const interestInput = document.querySelector('input[name="plot_interest"]:checked');

      const name = nameInput ? nameInput.value.trim() : '';
      const rawPhone = phoneInput ? phoneInput.value.trim() : '';
      const interest = interestInput ? interestInput.value : 'Mirrikh Industrial Plots @ ₹8,950/yd';

      if (!name) {
        alert('Please enter your full name.');
        if (nameInput) nameInput.focus();
        return false;
      }

      const check = validateIndianMobileNumber(rawPhone);
      if (!check.valid) {
        if (feedbackEl) {
          feedbackEl.className = 'phone-feedback error';
          feedbackEl.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> ' + check.message;
        }
        if (wrapEl) {
          wrapEl.classList.add('phone-invalid');
          wrapEl.classList.remove('phone-valid');
        }
        alert('Kripya apna sahi 10-digit mobile number dalein.\n' + check.message);
        if (phoneInput) phoneInput.focus();
        return false;
      }

      const phone = check.clean;

      // Success UI state
      const successBox = document.getElementById('promoFormSuccess');
      const submitBtn = document.getElementById('promoSubmitBtn');
      if (successBox) successBox.style.display = 'flex';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Connecting to WhatsApp...</span>';
      }

      const whatsappNum = (window.DHOLERA_CONFIG && window.DHOLERA_CONFIG.whatsapp) || '918950591781';
      const textMsg = `Hi, My name is ${name} (Mobile: ${phone}). I am interested in ${interest} with 1% Assured Return in Dholera SIR. Please share brochure, layout plan & site visit details.`;
      const waUrl = `https://api.whatsapp.com/send?phone=${whatsappNum}&text=${encodeURIComponent(textMsg)}`;

      // Save lead to backend CSV & notify via AJAX
      const formData = new FormData();
      formData.append('name', name);
      formData.append('phone', phone);
      formData.append('interest', interest);
      formData.append('source', 'Mirrikh Offer Popup');

      fetch('save-lead.php', {
        method: 'POST',
        body: formData
      })
      .then(r => r.json())
      .then(data => {
        if (!data.success) {
          alert(data.message || 'Please check your mobile number.');
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa-brands fa-whatsapp fa-lg"></i> <span>Get Offer &amp; Brochure on WhatsApp</span>';
          }
          if (successBox) successBox.style.display = 'none';
          return;
        }

        // 📥 Trigger Automatic Project PDF Brochure Download
        if (data.pdf_download_url) {
          const dl = document.createElement('a');
          dl.href = data.pdf_download_url;
          dl.setAttribute('download', data.pdf_name || 'Dholera_Project_Brochure.pdf');
          dl.style.display = 'none';
          document.body.appendChild(dl);
          dl.click();
          setTimeout(() => { if (dl.parentNode) dl.parentNode.removeChild(dl); }, 1500);
        }

        if (successBox) {
          successBox.innerHTML = `
            <div style="text-align:center; padding:12px 6px;">
              <i class="fa-solid fa-circle-check" style="font-size:2.2rem; color:#22c55e; margin-bottom:8px;"></i>
              <h4 style="color:#ffffff; font-size:1.15rem; font-weight:700; margin-bottom:4px;">Brochure Downloading!</h4>
              <p style="color:#cbd5e1; font-size:0.84rem; margin-bottom:10px;">${data.pdf_title || 'Official Project PDF'} is downloading automatically.</p>
              <a href="${data.pdf_download_url || 'download.php'}" download class="btn btn-sm btn-gold" style="font-weight:700; font-size:0.82rem; padding:6px 14px;"><i class="fa-solid fa-file-arrow-down"></i> Download Again</a>
            </div>
          `;
        }

        setTimeout(() => {
          window.location.href = waUrl;
          closePromo();
        }, 1200);
      })
      .catch(() => {
        setTimeout(() => {
          window.location.href = waUrl;
          closePromo();
        }, 1200);
      });

      return false;
    };
  }

  function setFieldUiState(feedbackId, wrapEl, type, message, extraValidClass, extraInvalidClass) {
    const fb = document.getElementById(feedbackId);
    if (fb) {
      if (!message) {
        fb.className = 'field-feedback';
        fb.innerHTML = '';
      } else {
        const icon = type === 'success'
          ? '<i class="fa-solid fa-circle-check"></i>'
          : (type === 'error'
            ? '<i class="fa-solid fa-circle-xmark"></i>'
            : '<i class="fa-solid fa-circle-info"></i>');
        fb.className = `field-feedback ${type}`;
        fb.innerHTML = `${icon} <span>${message}</span>`;
      }
    }
    if (wrapEl) {
      wrapEl.classList.remove('field-valid', 'field-invalid');
      if (extraValidClass) wrapEl.classList.remove(extraValidClass);
      if (extraInvalidClass) wrapEl.classList.remove(extraInvalidClass);
      if (type === 'success') {
        wrapEl.classList.add('field-valid');
        if (extraValidClass) wrapEl.classList.add(extraValidClass);
      } else if (type === 'error') {
        wrapEl.classList.add('field-invalid');
        if (extraInvalidClass) wrapEl.classList.add(extraInvalidClass);
      }
    }
  }

  function setFormBanner(bannerId, type, message) {
    const banner = document.getElementById(bannerId);
    if (!banner) return;
    if (!message) {
      banner.style.display = 'none';
      banner.className = 'form-inline-banner';
      banner.innerHTML = '';
      return;
    }
    const icon = type === 'success'
      ? '<i class="fa-solid fa-circle-check"></i>'
      : (type === 'error'
        ? '<i class="fa-solid fa-circle-exclamation"></i>'
        : '<i class="fa-solid fa-envelope-circle-check"></i>');
    banner.style.display = 'flex';
    banner.className = `form-inline-banner ${type}`;
    banner.innerHTML = `${icon} <span>${message}</span>`;
  }

  function validateLeadEmailAddress(raw) {
    const email = (raw || '').trim().toLowerCase();
    if (!email) {
      return { valid: false, email: '', message: 'Email address is required to receive your verification OTP.' };
    }
    if (email.length > 180 || !/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(email)) {
      return { valid: false, email, message: 'Please enter a valid email address (e.g. name@gmail.com).' };
    }
    return { valid: true, email, message: 'Valid email address' };
  }

  // Shared Email OTP state controller across Hero & Dedicated Contact forms
  const otpFormControllers = {};

  function setupOtpFormController(cfg) {
    const emailEl = document.getElementById(cfg.emailId);
    const emailWrap = emailEl ? emailEl.closest('.hlc-input-wrap, .contact-email-otp-wrap') : null;
    const sendBtn = document.getElementById(cfg.sendBtnId);
    const otpWrap = document.getElementById(cfg.otpWrapId);
    const otpEl = document.getElementById(cfg.otpId);
    const otpFieldWrap = otpEl ? otpEl.closest('.hlc-input-wrap') : otpEl;
    const otpFeedback = document.getElementById(cfg.otpFeedbackId);

    const state = {
      sentEmail: '',
      inFlightEmail: '',
      pendingPromise: null,
      timerId: null,
      cooldown: 0,
      setStatus(type, text) {
        if (!otpFeedback) return;
        if (!text) {
          otpFeedback.className = 'field-feedback';
          otpFeedback.innerHTML = '';
          return;
        }
        const icon = type === 'success'
          ? '<i class="fa-solid fa-circle-check"></i>'
          : (type === 'error'
            ? '<i class="fa-solid fa-circle-xmark"></i>'
            : '<i class="fa-solid fa-circle-info"></i>');
        otpFeedback.className = `field-feedback ${type}`;
        otpFeedback.innerHTML = `${icon} <span>${text}</span>`;
      },
      startCooldown(seconds) {
        if (state.timerId) clearInterval(state.timerId);
        state.cooldown = Math.max(1, parseInt(seconds, 10) || 30);
        const renderBtn = () => {
          if (!sendBtn) return;
          if (state.cooldown > 0) {
            sendBtn.disabled = true;
            sendBtn.textContent = `Resend (${state.cooldown}s)`;
          } else {
            sendBtn.disabled = false;
            sendBtn.textContent = state.sentEmail ? 'Resend OTP' : 'Send OTP';
          }
        };
        renderBtn();
        state.timerId = setInterval(() => {
          state.cooldown -= 1;
          renderBtn();
          if (state.cooldown <= 0) {
            clearInterval(state.timerId);
            state.timerId = null;
          }
        }, 1000);
      },
      sendOtp(autoTriggered) {
        const emailCheck = validateLeadEmailAddress(emailEl ? emailEl.value : '');
        if (!emailCheck.valid) {
          setFieldUiState(cfg.otpFeedbackId, emailWrap, 'error', emailCheck.message);
          if (emailEl && !autoTriggered) emailEl.focus();
          return Promise.resolve(false);
        }

        if (state.pendingPromise && state.inFlightEmail === emailCheck.email) {
          return state.pendingPromise;
        }

        if (state.sentEmail === emailCheck.email && state.cooldown > 0 && autoTriggered) {
          if (otpWrap) otpWrap.style.display = 'block';
          return Promise.resolve(true);
        }

        if (emailWrap) {
          emailWrap.classList.remove('field-invalid');
          emailWrap.classList.add('field-valid');
        }

        const nameEl = document.getElementById(cfg.nameId);
        const phoneEl = document.getElementById(cfg.phoneId);
        const rawPhoneVal = phoneEl ? phoneEl.value.trim() : '';
        const phoneCheck = rawPhoneVal ? validateIndianMobileNumber(rawPhoneVal) : { valid: false };

        if (sendBtn) {
          sendBtn.disabled = true;
          sendBtn.textContent = 'Sending...';
        }
        state.setStatus('hint', `Sending 6-digit verification OTP to ${emailCheck.email}...`);
        if (otpFeedback) {
          otpFeedback.className = 'field-feedback hint';
          otpFeedback.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> <span>Sending 6-digit OTP to ${emailCheck.email}...</span>`;
        }

        const fd = new FormData();
        fd.append('email', emailCheck.email);
        fd.append('name', nameEl ? nameEl.value.trim() : '');
        if (phoneCheck.valid) {
          fd.append('phone', phoneCheck.clean);
        }

        state.inFlightEmail = emailCheck.email;
        state.pendingPromise = fetch('send-otp.php', {
          method: 'POST',
          body: fd,
          credentials: 'same-origin'
        })
        .then(r => r.json())
        .then(data => {
          state.pendingPromise = null;
          state.inFlightEmail = '';
          if (data.success) {
            state.sentEmail = emailCheck.email;
            if (otpWrap) otpWrap.style.display = 'block';
            if (otpEl) {
              otpEl.value = '';
              setTimeout(() => otpEl.focus(), 60);
            }
            if (otpFieldWrap) otpFieldWrap.classList.remove('field-invalid', 'field-valid');
            state.setStatus('success', data.message || `OTP sent to ${emailCheck.email}. Check Inbox/Spam.`);
            setFormBanner(cfg.bannerId, 'info', `Verification OTP sent to ${emailCheck.email}. Enter the 6-digit code to submit.`);
            state.startCooldown(data.retry_after || 30);
            return true;
          }

          state.setStatus('error', data.message || 'Unable to send OTP. Please try again.');
          setFormBanner(cfg.bannerId, 'error', data.message || 'Unable to send OTP. Please check your email.');
          if (data.retry_after) {
            state.sentEmail = emailCheck.email;
            if (otpWrap) otpWrap.style.display = 'block';
            state.startCooldown(data.retry_after);
          } else if (sendBtn) {
            sendBtn.disabled = false;
            sendBtn.textContent = state.sentEmail ? 'Resend OTP' : 'Send OTP';
          }
          return false;
        })
        .catch(() => {
          state.pendingPromise = null;
          state.inFlightEmail = '';
          const msg = 'Network error while sending OTP. Please check your connection and try again.';
          state.setStatus('error', msg);
          setFormBanner(cfg.bannerId, 'error', msg);
          if (sendBtn) {
            sendBtn.disabled = false;
            sendBtn.textContent = state.sentEmail ? 'Resend OTP' : 'Send OTP';
          }
          return false;
        });

        return state.pendingPromise;
      }
    };

    if (sendBtn) {
      sendBtn.addEventListener('click', () => {
        state.sendOtp(false);
      });
    }

    if (emailEl) {
      emailEl.addEventListener('input', () => {
        const current = emailEl.value.trim().toLowerCase();
        if (state.sentEmail && current !== state.sentEmail) {
          state.sentEmail = '';
          if (otpEl) otpEl.value = '';
          if (otpFieldWrap) otpFieldWrap.classList.remove('field-valid', 'field-invalid');
          if (sendBtn && !state.timerId) sendBtn.textContent = 'Send OTP';
          state.setStatus('hint', 'Email updated — click "Send OTP" or step out to receive a new OTP.');
        } else if (!current && emailWrap) {
          emailWrap.classList.remove('field-valid', 'field-invalid');
          state.setStatus('', '');
        }
      });

      // Automatically send OTP as soon as user finishes entering a valid email
      emailEl.addEventListener('blur', () => {
        const check = validateLeadEmailAddress(emailEl.value);
        if (check.valid) {
          if (state.sentEmail !== check.email && !state.pendingPromise) {
            state.sendOtp(true);
          }
        } else if (emailEl.value.trim() !== '') {
          setFieldUiState(cfg.otpFeedbackId, emailWrap, 'error', check.message);
        }
      });
    }

    if (otpEl) {
      otpEl.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 6);
        setFormBanner(cfg.bannerId, '', '');
        if (this.value.length === 6) {
          setFieldUiState(cfg.otpFeedbackId, otpFieldWrap, 'success', '6-digit OTP entered — click submit to verify & proceed.');
        } else {
          if (otpFieldWrap) otpFieldWrap.classList.remove('field-valid', 'field-invalid');
        }
      });
    }

    otpFormControllers[cfg.key] = state;
  }

  setupOtpFormController({
    key: 'hero',
    nameId: 'heroName',
    phoneId: 'heroPhone',
    emailId: 'heroEmail',
    sendBtnId: 'heroSendOtpBtn',
    otpWrapId: 'heroOtpWrap',
    otpId: 'heroOtp',
    otpFeedbackId: 'heroOtpFeedback',
    bannerId: 'heroFormBanner'
  });

  setupOtpFormController({
    key: 'contact',
    nameId: 'dName',
    phoneId: 'dPhone',
    emailId: 'dEmail',
    sendBtnId: 'dSendOtpBtn',
    otpWrapId: 'dOtpWrap',
    otpId: 'dOtp',
    otpFeedbackId: 'dOtpFeedback',
    bannerId: 'dFormBanner'
  });

  // Inline live clearing for Name, Budget, and Source inputs (both forms)
  [
    { id: 'heroName', feedbackId: 'heroNameFeedback', wrapSelector: '.hlc-input-wrap', msg: 'Please enter your full name.' },
    { id: 'dName', feedbackId: 'dNameFeedback', wrapSelector: null, msg: 'Please enter your full name.' }
  ].forEach(item => {
    const el = document.getElementById(item.id);
    if (!el) return;
    const wrap = item.wrapSelector ? el.closest(item.wrapSelector) : el;
    el.addEventListener('input', () => {
      if (el.value.trim().length >= 2) {
        setFieldUiState(item.feedbackId, wrap, 'success', '');
      } else {
        setFieldUiState(item.feedbackId, wrap, '', '');
      }
    });
  });

  [
    { id: 'heroBudget', feedbackId: 'heroBudgetFeedback' },
    { id: 'heroSource', feedbackId: 'heroSourceFeedback' }
  ].forEach(item => {
    const el = document.getElementById(item.id);
    if (!el) return;
    const wrap = el.closest('.hlc-input-wrap');
    el.addEventListener('change', () => {
      if (el.value) {
        setFieldUiState(item.feedbackId, wrap, 'success', '');
      }
    });
  });

  // 8b. Hero Lead Capture Form Submission Handler (100% Inline Professional Validation + OTP Gate)
  window.handleHeroFormSubmit = function(e) {
    if (e) e.preventDefault();
    const nameInput = document.getElementById('heroName');
    const nameWrap = nameInput ? nameInput.closest('.hlc-input-wrap') : null;
    const phoneInput = document.getElementById('heroPhone');
    const phoneWrap = phoneInput ? phoneInput.closest('.hlc-input-wrap, .phone-input-wrap') : null;
    const emailInput = document.getElementById('heroEmail');
    const emailWrap = emailInput ? emailInput.closest('.hlc-input-wrap') : null;
    const otpInput = document.getElementById('heroOtp');
    const otpWrapBox = otpInput ? otpInput.closest('.hlc-input-wrap') : null;
    const otpCtrl = otpFormControllers.hero;
    const interestInput = document.getElementById('heroInterest');
    const budgetInput = document.getElementById('heroBudget');
    const budgetWrap = budgetInput ? budgetInput.closest('.hlc-input-wrap') : null;
    const sourceInput = document.getElementById('heroSource');
    const sourceWrap = sourceInput ? sourceInput.closest('.hlc-input-wrap') : null;

    setFormBanner('heroFormBanner', '', '');

    const name = nameInput ? nameInput.value.trim() : '';
    const rawPhone = phoneInput ? phoneInput.value.trim() : '';
    const rawEmail = emailInput ? emailInput.value.trim() : '';
    const otp = otpInput ? otpInput.value.replace(/\D/g, '').trim() : '';
    const interest = interestInput ? interestInput.value : 'Residential Plots (Starting @ ₹12,450/yd)';
    const budget = budgetInput ? budgetInput.value : '';
    const enquirySource = sourceInput ? sourceInput.value : '';

    let firstInvalidEl = null;

    if (!name || name.length < 2) {
      setFieldUiState('heroNameFeedback', nameWrap, 'error', 'Please enter your full name.');
      if (!firstInvalidEl && nameInput) firstInvalidEl = nameInput;
    } else {
      setFieldUiState('heroNameFeedback', nameWrap, 'success', '');
    }

    const phoneCheck = validateIndianMobileNumber(rawPhone);
    if (!phoneCheck.valid) {
      setFieldUiState('heroPhoneFeedback', phoneWrap, 'error', phoneCheck.message, 'phone-valid', 'phone-invalid');
      if (!firstInvalidEl && phoneInput) firstInvalidEl = phoneInput;
    } else {
      setFieldUiState('heroPhoneFeedback', phoneWrap, 'success', phoneCheck.message, 'phone-valid', 'phone-invalid');
    }

    const emailCheck = validateLeadEmailAddress(rawEmail);
    if (!emailCheck.valid) {
      setFieldUiState('heroOtpFeedback', emailWrap, 'error', emailCheck.message);
      if (!firstInvalidEl && emailInput) firstInvalidEl = emailInput;
    }

    if (!budget) {
      setFieldUiState('heroBudgetFeedback', budgetWrap, 'error', 'Please select your investment budget.');
      if (!firstInvalidEl && budgetInput) firstInvalidEl = budgetInput;
    } else {
      setFieldUiState('heroBudgetFeedback', budgetWrap, 'success', '');
    }

    if (!enquirySource) {
      setFieldUiState('heroSourceFeedback', sourceWrap, 'error', 'Please select your enquiry source.');
      if (!firstInvalidEl && sourceInput) firstInvalidEl = sourceInput;
    } else {
      setFieldUiState('heroSourceFeedback', sourceWrap, 'success', '');
    }

    if (firstInvalidEl) {
      setFormBanner('heroFormBanner', 'error', 'Please complete the highlighted required details above.');
      firstInvalidEl.focus();
      return false;
    }

    const phone = phoneCheck.clean;
    const email = emailCheck.email;

    // Require Email OTP before submitting form
    if (!otpCtrl || otpCtrl.sentEmail !== email) {
      if (otpCtrl) {
        otpCtrl.sendOtp(true);
      }
      return false;
    }

    if (!/^\d{6}$/.test(otp)) {
      const otpMsg = 'Please enter the 6-digit verification OTP sent to ' + email + '.';
      setFieldUiState('heroOtpFeedback', otpWrapBox, 'error', otpMsg);
      setFormBanner('heroFormBanner', 'error', otpMsg);
      if (otpInput) otpInput.focus();
      return false;
    }

    // Success / Loading UI state
    const successBox = document.getElementById('heroFormSuccess');
    const submitBtn = document.getElementById('heroSubmitBtn');
    const defaultBtnHtml = '<span>Get Latest Price &amp; Project Details</span> <i class="fa-solid fa-arrow-right ms-2"></i>';
    if (successBox) successBox.style.display = 'none';
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Verifying OTP &amp; Submitting...</span>';
    }

    const whatsappNum = (window.DHOLERA_CONFIG && window.DHOLERA_CONFIG.whatsapp) || '918950591781';
    let textMsg = `Hi, My name is ${name} (Mobile: ${phone}, Email: ${email}). I am interested in ${interest} in Dholera SIR.`;
    if (budget) {
      textMsg += ` My investment budget is ${budget}.`;
    }
    textMsg += ` Please share latest price sheet, project brochure & site visit details.`;
    const waUrl = `https://api.whatsapp.com/send?phone=${whatsappNum}&text=${encodeURIComponent(textMsg)}`;

    // Save lead to backend & trigger brochure PDF download
    const formData = new FormData();
    formData.append('name', name);
    formData.append('phone', phone);
    formData.append('email', email);
    formData.append('otp', otp);
    formData.append('interest', interest);
    formData.append('budget', budget);
    formData.append('enquiry_source', enquirySource);
    formData.append('source', 'Hero Banner Lead Form');

    fetch('save-lead.php', {
      method: 'POST',
      body: formData,
      credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
      if (!data.success) {
        if (data.field === 'otp') {
          setFieldUiState('heroOtpFeedback', otpWrapBox, 'error', data.message);
          if (otpInput) otpInput.focus();
        } else if (data.field === 'phone') {
          setFieldUiState('heroPhoneFeedback', phoneWrap, 'error', data.message, 'phone-valid', 'phone-invalid');
          if (phoneInput) phoneInput.focus();
        } else if (data.field === 'email') {
          setFieldUiState('heroOtpFeedback', emailWrap, 'error', data.message);
          if (emailInput) emailInput.focus();
        } else if (data.field === 'name') {
          setFieldUiState('heroNameFeedback', nameWrap, 'error', data.message);
          if (nameInput) nameInput.focus();
        }
        setFormBanner('heroFormBanner', 'error', data.message || 'Please check your details and OTP.');
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = defaultBtnHtml;
        }
        if (successBox) successBox.style.display = 'none';
        return;
      }

      setFormBanner('heroFormBanner', '', '');

      // 📥 Trigger Automatic Project PDF Brochure Download
      if (data.pdf_download_url) {
        const dl = document.createElement('a');
        dl.href = data.pdf_download_url;
        dl.setAttribute('download', data.pdf_name || 'Dholera_Project_Brochure.pdf');
        dl.style.display = 'none';
        document.body.appendChild(dl);
        dl.click();
        setTimeout(() => { if (dl.parentNode) dl.parentNode.removeChild(dl); }, 1500);
      }

      if (successBox) {
        successBox.style.display = 'block';
        successBox.innerHTML = `
          <div style="text-align:center; padding:12px 6px;">
            <i class="fa-solid fa-circle-check" style="font-size:2rem; color:#22c55e; margin-bottom:8px;"></i>
            <h4 style="color:#0f172a; font-size:1.1rem; font-weight:700; margin-bottom:4px;">OTP Verified &amp; Brochure Downloading!</h4>
            <p style="color:#475569; font-size:0.82rem; margin-bottom:8px;">${data.pdf_title || 'Official Project PDF'} is downloading automatically.</p>
            <a href="${data.pdf_download_url || 'download.php'}" download class="btn btn-sm btn-gold" style="font-weight:700; font-size:0.8rem; padding:6px 14px;"><i class="fa-solid fa-file-arrow-down"></i> Download Again</a>
          </div>
        `;
      }

      setTimeout(() => {
        window.location.href = waUrl;
      }, 1200);
    })
    .catch(() => {
      setFormBanner('heroFormBanner', 'error', 'Network error while verifying OTP. Please check your connection and try again.');
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = defaultBtnHtml;
      }
      if (successBox) successBox.style.display = 'none';
    });

    return false;
  };

  // 9. Dedicated Contact Section Form Handler with Strict Phone + Email OTP Inline Validation
  window.handleDedicatedContactSubmit = function(e) {
    if (e) e.preventDefault();
    const nameInput = document.getElementById('dName');
    const phoneInput = document.getElementById('dPhone');
    const phoneWrap = phoneInput ? phoneInput.closest('.phone-input-wrap') : null;
    const emailInput = document.getElementById('dEmail');
    const emailWrap = emailInput ? emailInput.closest('.contact-email-otp-wrap') : null;
    const otpInput = document.getElementById('dOtp');
    const otpCtrl = otpFormControllers.contact;
    const interestInput = document.getElementById('dInterest');
    const messageInput = document.getElementById('dMessage');

    setFormBanner('dFormBanner', '', '');

    const name = nameInput ? nameInput.value.trim() : '';
    const rawPhone = phoneInput ? phoneInput.value.trim() : '';
    const rawEmail = emailInput ? emailInput.value.trim() : '';
    const otp = otpInput ? otpInput.value.replace(/\D/g, '').trim() : '';
    const interest = interestInput ? interestInput.value : 'Residential Plots (Mayur Signature 2 @ Rojka)';
    const message = messageInput ? messageInput.value.trim() : '';

    let firstInvalidEl = null;

    if (!name || name.length < 2) {
      setFieldUiState('dNameFeedback', nameInput, 'error', 'Please enter your full name.');
      if (!firstInvalidEl && nameInput) firstInvalidEl = nameInput;
    } else {
      setFieldUiState('dNameFeedback', nameInput, 'success', '');
    }

    const phoneCheck = validateIndianMobileNumber(rawPhone);
    if (!phoneCheck.valid) {
      setFieldUiState('dPhoneFeedback', phoneWrap, 'error', phoneCheck.message, 'phone-valid', 'phone-invalid');
      if (!firstInvalidEl && phoneInput) firstInvalidEl = phoneInput;
    } else {
      setFieldUiState('dPhoneFeedback', phoneWrap, 'success', phoneCheck.message, 'phone-valid', 'phone-invalid');
    }

    const emailCheck = validateLeadEmailAddress(rawEmail);
    if (!emailCheck.valid) {
      setFieldUiState('dOtpFeedback', emailWrap, 'error', emailCheck.message);
      if (!firstInvalidEl && emailInput) firstInvalidEl = emailInput;
    }

    if (firstInvalidEl) {
      setFormBanner('dFormBanner', 'error', 'Please complete the highlighted required details above.');
      firstInvalidEl.focus();
      return false;
    }

    const phone = phoneCheck.clean;
    const email = emailCheck.email;

    if (!otpCtrl || otpCtrl.sentEmail !== email) {
      if (otpCtrl) {
        otpCtrl.sendOtp(true);
      }
      return false;
    }

    if (!/^\d{6}$/.test(otp)) {
      const otpMsg = 'Please enter the 6-digit verification OTP sent to ' + email + '.';
      setFieldUiState('dOtpFeedback', otpInput, 'error', otpMsg);
      setFormBanner('dFormBanner', 'error', otpMsg);
      if (otpInput) otpInput.focus();
      return false;
    }

    const successBox = document.getElementById('dFormSuccess');
    const submitBtn = document.getElementById('dSubmitBtn');
    const defaultBtnHtml = '<i class="fa-brands fa-whatsapp fa-lg"></i> <span>Send Inquiry &amp; Receive Details on WhatsApp</span>';
    if (successBox) successBox.style.display = 'none';
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Verifying OTP &amp; Submitting...</span>';
    }

    const whatsappNum = (window.DHOLERA_CONFIG && window.DHOLERA_CONFIG.whatsapp) || '918950591781';
    let textMsg = `Hi, My name is ${name} (Mobile: ${phone}, Email: ${email}). I am contacting regarding ${interest} in Dholera SIR.`;
    if (message) {
      textMsg += ` Requirement: ${message}`;
    }
    const waUrl = `https://api.whatsapp.com/send?phone=${whatsappNum}&text=${encodeURIComponent(textMsg)}`;

    const formData = new FormData();
    formData.append('name', name);
    formData.append('phone', phone);
    formData.append('email', email);
    formData.append('otp', otp);
    formData.append('interest', interest);
    formData.append('message', message);
    formData.append('source', 'Dedicated Contact Us Section Form');

    fetch('save-lead.php', {
      method: 'POST',
      body: formData,
      credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
      if (!data.success) {
        if (data.field === 'otp') {
          setFieldUiState('dOtpFeedback', otpInput, 'error', data.message);
          if (otpInput) otpInput.focus();
        } else if (data.field === 'phone') {
          setFieldUiState('dPhoneFeedback', phoneWrap, 'error', data.message, 'phone-valid', 'phone-invalid');
          if (phoneInput) phoneInput.focus();
        } else if (data.field === 'email') {
          setFieldUiState('dOtpFeedback', emailWrap, 'error', data.message);
          if (emailInput) emailInput.focus();
        } else if (data.field === 'name') {
          setFieldUiState('dNameFeedback', nameInput, 'error', data.message);
          if (nameInput) nameInput.focus();
        }
        setFormBanner('dFormBanner', 'error', data.message || 'Please check your details and OTP.');
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = defaultBtnHtml;
        }
        if (successBox) successBox.style.display = 'none';
        return;
      }

      setFormBanner('dFormBanner', '', '');

      // 📥 Trigger Automatic Project PDF Brochure Download
      if (data.pdf_download_url) {
        const dl = document.createElement('a');
        dl.href = data.pdf_download_url;
        dl.setAttribute('download', data.pdf_name || 'Dholera_Project_Brochure.pdf');
        dl.style.display = 'none';
        document.body.appendChild(dl);
        dl.click();
        setTimeout(() => { if (dl.parentNode) dl.parentNode.removeChild(dl); }, 1500);
      }

      if (successBox) {
        successBox.style.display = 'flex';
        successBox.innerHTML = `
          <div style="text-align:center; padding:16px 10px; width:100%;">
            <i class="fa-solid fa-circle-check" style="font-size:2.4rem; color:#22c55e; margin-bottom:10px;"></i>
            <h4 style="color:#ffffff; font-size:1.25rem; font-weight:700; margin-bottom:6px;">OTP Verified! Brochure Downloading...</h4>
            <p style="color:#cbd5e1; font-size:0.9rem; margin-bottom:14px;">Your official PDF <strong>${data.pdf_title || 'Project Brochure'}</strong> has been triggered automatically.</p>
            <div style="display:flex; flex-wrap:wrap; gap:10px; justify-content:center;">
              <a href="${data.pdf_download_url || 'download.php'}" download class="btn btn-sm btn-gold" style="padding:8px 16px; border-radius:6px; font-weight:700;"><i class="fa-solid fa-file-arrow-down"></i> Download PDF Again</a>
              <a href="${waUrl}" target="_blank" class="btn btn-sm btn-whatsapp" style="padding:8px 16px; border-radius:6px; font-weight:700;"><i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp</a>
            </div>
          </div>
        `;
      }

      setTimeout(() => {
        window.location.href = waUrl;
      }, 1400);
    })
    .catch(() => {
      setFormBanner('dFormBanner', 'error', 'Network error while verifying OTP. Please check your connection and try again.');
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = defaultBtnHtml;
      }
      if (successBox) successBox.style.display = 'none';
    });

    return false;
  };

  // Real-time Phone Inputs Sanitizer & Live Validation UI (Strict Indian 10-digits starting 6-9)
  [
    { inputId: 'heroPhone', feedbackId: 'heroPhoneFeedback' },
    { inputId: 'dPhone', feedbackId: 'dPhoneFeedback' }
  ].forEach(pair => {
    const el = document.getElementById(pair.inputId);
    const fb = document.getElementById(pair.feedbackId);
    const wrap = el ? el.closest('.phone-input-wrap, .hlc-input-wrap') : null;

    if (el) {
      el.addEventListener('keydown', function(ev) {
        if (ev.ctrlKey || ev.metaKey || ev.altKey) return;
        const allowedKeys = ['Backspace', 'Delete', 'Tab', 'ArrowLeft', 'ArrowRight', 'Home', 'End', 'Enter'];
        if (allowedKeys.includes(ev.key)) return;
        if (!/^\d$/.test(ev.key)) {
          ev.preventDefault();
          return;
        }
        const selectionLen = Math.abs((this.selectionEnd || 0) - (this.selectionStart || 0));
        const currentDigits = this.value.replace(/\D/g, '');
        if (currentDigits.length >= 10 && selectionLen === 0) {
          ev.preventDefault();
        }
      });

      el.addEventListener('input', function() {
        // Strip non-digits
        let val = this.value.replace(/\D/g, '');

        // Only auto-strip country code 91/0 when pasting an exact 11-12 digit Indian format
        if (val.length === 12 && /^91[6-9]\d{9}$/.test(val)) {
          val = val.slice(2);
        } else if (val.length === 11 && /^0[6-9]\d{9}$/.test(val)) {
          val = val.slice(1);
        }

        // Real-time block non-6-9 first digit
        if (val.length > 0 && !/^[6-9]/.test(val)) {
          this.value = '';
          setFieldUiState(pair.feedbackId, wrap, 'error', 'Indian mobile number must start with 6, 7, 8 or 9.', 'phone-valid', 'phone-invalid');
          return;
        }

        // Strict 10-digit cap
        val = val.slice(0, 10);
        this.value = val;

        const check = validateIndianMobileNumber(val);
        if (val.length === 0) {
          setFieldUiState(pair.feedbackId, wrap, '', '', 'phone-valid', 'phone-invalid');
        } else if (check.valid) {
          setFieldUiState(pair.feedbackId, wrap, 'success', 'Verified 10-digit mobile number', 'phone-valid', 'phone-invalid');
        } else if (val.length === 10) {
          setFieldUiState(pair.feedbackId, wrap, 'error', check.message, 'phone-valid', 'phone-invalid');
        } else {
          setFieldUiState(pair.feedbackId, wrap, 'hint', check.message, 'phone-valid', 'phone-invalid');
        }
      });
    }
  });

  // 10. Hero Banner Price Counters (Animates ONLY the price digits 0 -> target)
  const priceCounters = document.querySelectorAll('.price-counter-num[data-price-target]');
  if (priceCounters.length > 0) {
    const animatePriceEl = (el) => {
      const target = parseInt(el.getAttribute('data-price-target'), 10);
      if (!target || target <= 0 || el.dataset.counted === '1') return;
      el.dataset.counted = '1';

      const duration = 2800;
      const startTime = performance.now();
      const step = (now) => {
        const progress = Math.min(1, (now - startTime) / duration);
        const eased = 1 - Math.pow(1 - progress, 2.2);
        const current = Math.round(target * eased);
        el.textContent = current.toLocaleString('en-IN');
        if (progress < 1) {
          requestAnimationFrame(step);
        } else {
          el.textContent = target.toLocaleString('en-IN');
        }
      };
      el.textContent = '0';
      requestAnimationFrame(step);
    };

    priceCounters.forEach(animatePriceEl);
  }

  // 11. Hero Carousel Smooth Auto-Rotation & Touch Swipe
  const heroCarouselEl = document.getElementById('heroCarousel');
  if (heroCarouselEl && typeof bootstrap !== 'undefined' && bootstrap.Carousel) {
    const heroCarousel = bootstrap.Carousel.getOrCreateInstance(heroCarouselEl, {
      interval: 5500,
      ride: 'carousel',
      pause: 'hover',
      wrap: true,
      touch: true
    });
    heroCarousel.cycle();
  }
});
