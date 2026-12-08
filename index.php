<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/gallery_helper.php';
require_once __DIR__ . '/includes/banner_helper.php';
$HERO_BANNER = getHeroBannerConfig();

// Clean URL Route Handler (e.g. /smartcity/about, /smartcity/plots, /smartcity/why-invest)
$routeParam = trim($_GET['route'] ?? '', '/');
if (empty($routeParam)) {
  $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
  $uriPath = preg_replace('#^/smartcity/?#i', '', $uriPath);
  $routeParam = trim($uriPath, '/');
}

$ROUTED_SECTIONS = [
  'about' => [
    'section' => 'about',
    'title' => 'About Dholera SIR | Dholera Greenfield Smart City Master Plan & Development',
    'desc' => 'Discover Dholera Special Investment Region (SIR) - India’s 1st platinum-rated greenfield smart city spanning 920 sq. km. Explore Halcrow master planning, activation zones TP1 & TP2, and clear-title plots.',
    'keywords' => 'About Dholera SIR, Dholera Smart City master plan, Dholera SIR development, Dholera activation zone TP1 TP2, Halcrow Dholera master plan'
  ],
  'plots' => [
    'section' => 'plots',
    'title' => 'Dholera Smart City Plots for Sale | Residential & Industrial Land in SIR',
    'desc' => 'Explore verified residential and industrial plots in Dholera SIR. Clear title, NA approval, and ready for immediate sale deed registry with zero brokerage.',
    'keywords' => 'Dholera Smart City plots, Dholera plots for sale, Dholera land for sale, Dholera residential plots, Dholera industrial plots'
  ],
  'residential-plots' => [
    'section' => 'plots',
    'title' => 'Dholera Residential Plots for Sale | Gated Townships in TP1 & TP2 Zones',
    'desc' => 'Buy title-clear residential plots in Dholera SIR. Sizes from 150 to 1,000+ sq. yards in premium gated townships with complete underground utilities.',
    'keywords' => 'Dholera residential plots, residential plots in Dholera SIR, buy villa plots Dholera, TP1 residential plots, TP2 residential plots'
  ],
  'swastik' => [
    'section' => 'plots',
    'title' => 'Mayur Swastik II Residential Plots | Kamiyala Road, Dholera SIR',
    'desc' => 'Explore Mayur Swastik II residential plots on Kamiyala Road, Dholera. 433 NA approved gated township plots (124 to 404 sq. yds) with 3-year assured returns.',
    'keywords' => 'Mayur Swastik II, Mayur Swastik 2 Dholera, Kamiyala residential plots Dholera, Dholera residential plots'
  ],
  'industrial-plots' => [
    'section' => 'plots',
    'title' => 'Dholera Industrial Land & Plots | Near Tata Semiconductor Fab Ecosystem',
    'desc' => 'Invest in industrial land in Dholera SIR. Heavy power grid, DFC railway connectivity, and heavy logistics access near Tata Electronics Semiconductor Fab.',
    'keywords' => 'Dholera industrial plots, industrial land Dholera SIR, Tata semiconductor fab plots, warehousing land Dholera'
  ],
  'why-invest' => [
    'section' => 'why-invest',
    'title' => 'Why Invest in Dholera SIR? | High-ROI Property & Land Investment Corridor',
    'desc' => 'Discover why institutional funds and smart investors are acquiring Dholera SIR plots. 25-35% YoY capital appreciation, Tata Mega Fab anchor, and triple government backing.',
    'keywords' => 'Why invest in Dholera, Dholera property investment, Dholera land investment ROI, Dholera SIR investment benefits'
  ],
  'infrastructure' => [
    'section' => 'infrastructure',
    'title' => 'Dholera SIR Infrastructure Updates | Airport, Expressway, Metro & ABCD Building',
    'desc' => 'Latest progress on Dholera International Airport (2026), Ahmedabad 6-Lane Expressway (2025), High-Speed Metro Rail, and ABCD Command & Control Center.',
    'keywords' => 'Dholera infrastructure, Dholera international airport progress, Ahmedabad Dholera expressway opening date, Dholera metro rail'
  ],
  'pricing' => [
    'section' => 'pricing',
    'title' => 'Dholera Plots Price & ROI Estimator | Current Rates per Sq. Yard & Land Valuation',
    'desc' => 'Calculate your estimated plot cost and projected 3-5 year ROI in Dholera SIR. Transparent verified plot pricing and capital appreciation projections with zero brokerage.',
    'keywords' => 'Dholera plots price, Dholera land rate per sq yard, Dholera plot price calculator, Dholera property cost'
  ],
  'gallery' => [
    'section' => 'gallery',
    'title' => 'Dholera Smart City Ground Gallery | Actual On-Site Photos & Roads',
    'desc' => 'View verified on-ground photos of Dholera SIR development: ABCD Building, underground utility canals, multi-lane roads, and live plots.',
    'keywords' => 'Dholera photos, Dholera site photos, Dholera ground progress images, ABCD building Dholera'
  ],
  'faqs' => [
    'section' => 'faqs',
    'title' => 'Dholera Smart City Plots FAQs | Prices, Registry, NA Approvals & Site Visit Answers',
    'desc' => 'Frequently asked questions about buying Dholera Smart City plots, NA approvals, title verification, registry process, and free guided site visits.',
    'keywords' => 'Dholera plots FAQ, is Dholera safe to invest, Dholera NA clear title, how to visit Dholera SIR'
  ],
  'contact' => [
    'section' => 'contact',
    'title' => 'Contact Dholera SIR Investment Desk | Free Guided Site Visit & Brochure',
    'desc' => 'Connect directly with our senior Dholera SIR land advisory desk. Call +91 ' . $PHONE_RAW . ' or WhatsApp for instant brochures, price sheets, and free guided tours.',
    'keywords' => 'Contact Dholera advisory, Dholera site visit booking, Dholera property dealer phone number'
  ],
];

$CURRENT_ROUTE = $routeParam;
$ACTIVE_SECTION = $ROUTED_SECTIONS[$routeParam]['section'] ?? '';

if (!empty($routeParam) && isset($ROUTED_SECTIONS[$routeParam])) {
  $PAGE_TITLE = $ROUTED_SECTIONS[$routeParam]['title'];
  $PAGE_DESC = $ROUTED_SECTIONS[$routeParam]['desc'];
  $PAGE_KEYWORDS = $ROUTED_SECTIONS[$routeParam]['keywords'] . ', ' . $SITE_NAME;
  $PAGE_CANONICAL = rtrim($CANONICAL_URL, '/') . '/' . $routeParam;
} else {
  $PAGE_TITLE = "Dholera Smart City Plots | Buy Land & Plots for Sale in Dholera SIR | Latest Price";
  $PAGE_DESC = "Looking to buy land in Dholera? Explore verified Dholera Smart City plots for sale. Prime Dholera residential plots (@₹12,450/yd) & industrial plots (@₹8,950/yd) in Dholera SIR. 100% NA registry, high-ROI Dholera property investment & transparent plots price. Call/WhatsApp: " . $PHONE_DISPLAY . ".";
  $PAGE_KEYWORDS = "Dholera Smart City plots, Dholera residential plots, Dholera industrial plots, Plots for sale in Dholera, Dholera SIR plots, Dholera property investment, Buy land in Dholera, Dholera plots price, Dholera land investment, Dholera property for sale, Dholera SIR smart city, buy plot in Dholera, Dholera land rate per sq yard, Dholera real estate Gujarat";
  $PAGE_CANONICAL = $CANONICAL_URL;
}
ob_start();
?>
<!-- Structured Data / Schema.org (JSON-LD) for High Ranking & Rich Snippets -->
<script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [{
        "@type": "WebSite",
        "@id": "<?php echo $CANONICAL_URL; ?>#website",
        "url": "<?php echo $CANONICAL_URL; ?>",
        "name": "Dholera Smart City Plots - Buy Land & Property in Dholera SIR",
        "description": "Verified residential & industrial plots for sale in Dholera SIR Gujarat with transparent pricing and 100% NA title registry.",
        "potentialAction": {
          "@type": "SearchAction",
          "target": "<?php echo $CANONICAL_URL; ?>?s={search_term_string}",
          "query-input": "required name=search_term_string"
        }
      },
      {
        "@type": "RealEstateAgent",
        "@id": "<?php echo $CANONICAL_URL; ?>#organization",
        "name": "Dholera Smart City Plots Advisory",
        "url": "<?php echo $CANONICAL_URL; ?>",
        "logo": "<?php echo $CANONICAL_URL; ?>assets/images/dholera-logo.jpg",
        "image": "<?php echo $CANONICAL_URL; ?>assets/images/banner.webp",
        "description": "Leading real estate advisory specializing in Dholera Smart City plots, Dholera residential plots, Dholera industrial plots, plots for sale in Dholera, and high-ROI Dholera property investment in Dholera SIR, Gujarat.",
        "telephone": "<?php echo $PHONE_RAW; ?>",
        "priceRange": "₹₹",
        "areaServed": {
          "@type": "AdministrativeArea",
          "name": "Dholera Special Investment Region (SIR), Gujarat, India"
        },
        "knowsAbout": [
          "Dholera Smart City plots",
          "Dholera residential plots",
          "Dholera industrial plots",
          "Plots for sale in Dholera",
          "Dholera SIR plots",
          "Dholera property investment",
          "Buy land in Dholera",
          "Dholera plots price",
          "Dholera land investment",
          "Dholera property for sale",
          "Plots near Dholera Airport",
          "Dholera Expressway plots",
          "Mayur Swastik II",
          "Mayur Signature 2",
          "Mayur Business Park"
        ],
        "hasOfferCatalog": {
          "@type": "OfferCatalog",
          "name": "Dholera Land & Plot Opportunities",
          "itemListElement": [{
              "@type": "Offer",
              "itemOffered": {
                "@type": "Service",
                "name": "Dholera Residential Plots for Sale",
                "description": "Verified clear-title residential plots in Dholera SIR TP1 and TP2 gated communities starting @ ₹12,450/yd."
              }
            },
            {
              "@type": "Offer",
              "itemOffered": {
                "@type": "Service",
                "name": "Dholera Industrial Plots & Land Investment",
                "description": "Heavy infrastructure industrial plots near Tata Semiconductor Fab in Dholera SIR starting @ ₹8,950/yd."
              }
            }
          ]
        },
        "address": {
          "@type": "PostalAddress",
          "streetAddress": "TP-1 & TP-2 Activation Area, Dholera SIR",
          "addressLocality": "Dholera",
          "addressRegion": "Gujarat",
          "postalCode": "382455",
          "addressCountry": "IN"
        },
        "geo": {
          "@type": "GeoCoordinates",
          "latitude": "22.2475",
          "longitude": "72.1932"
        },
        "openingHoursSpecification": {
          "@type": "OpeningHoursSpecification",
          "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"],
          "opens": "08:00",
          "closes": "21:00"
        }
      },
      {
        "@type": "ItemList",
        "name": "Featured Dholera SIR Land & Plotted Projects for Sale",
        "description": "Government approved NA clear-title residential and industrial plotted communities in Dholera SIR.",
        "numberOfItems": 3,
        "itemListElement": [{
            "@type": "ListItem",
            "position": 1,
            "name": "Mayur Signature 2 Residential Plots, Rojka",
            "url": "<?php echo $CANONICAL_URL; ?>residential-plots",
            "image": "<?php echo $CANONICAL_URL; ?>assets/images/dholera-residential.jpg"
          },
          {
            "@type": "ListItem",
            "position": 2,
            "name": "Mayur Swastik II Residential Plots, Kamiyala",
            "url": "<?php echo $CANONICAL_URL; ?>swastik",
            "image": "<?php echo $CANONICAL_URL; ?>assets/images/dholera-hero-fresh.jpg"
          },
          {
            "@type": "ListItem",
            "position": 3,
            "name": "Mayur Business Park Industrial Land",
            "url": "<?php echo $CANONICAL_URL; ?>industrial-plots",
            "image": "<?php echo $CANONICAL_URL; ?>assets/images/dholera-industrial.jpg"
          }
        ]
      },
      {
        "@type": "FAQPage",
        "mainEntity": [{
            "@type": "Question",
            "name": "What is the current Dholera plots price for residential and industrial land?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "Residential plot prices in Dholera Smart City benchmark at ₹12,450 per sq. yard with clear title legal registry. Industrial plots in Dholera SIR start from ₹8,950 to ₹9,750 per sq. yard depending on location, TP scheme, and proximity to the 6-lane expressway."
            }
          },
          {
            "@type": "Question",
            "name": "Why is Dholera property investment and Dholera land investment considered high ROI?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "Dholera property investment delivers 25-35% annual capital appreciation driven by India's first semiconductor fab by Tata Electronics (₹91,000 Cr+), the upcoming Dholera International Airport, Ahmedabad 6-Lane Expressway, and Western Dedicated Freight Corridor."
            }
          },
          {
            "@type": "Question",
            "name": "How can an investor buy land in Dholera SIR with clear title registry?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "To buy land in Dholera, investors select their preferred residential or industrial plot in approved town planning schemes (TP1 or TP2). All featured plots have pre-sanctioned NA (Non-Agricultural) clearance, verified revenue records (7/12 & Property Card), and immediate sub-registrar sale deed registration."
            }
          },
          {
            "@type": "Question",
            "name": "Where can I find verified Dholera residential plots and industrial plots for sale in Dholera?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "Prime Dholera residential plots are available at Mayur Signature 2 (Rojka, 638 plots) and Mayur Swastik II (Kamiyala Road, 433 plots). High-growth Dholera industrial plots are available at Mayur Business Park (Haripura Highway, 227 plots)."
            }
          },
          {
            "@type": "Question",
            "name": "What Dholera property for sale options and plot sizes are available in TP1 & TP2?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "Available Dholera property for sale options include residential villa plots from 121 to 724 sq. yards in gated townships, and heavy industrial manufacturing plots from 327 to 5,912 sq. yards with direct highway access."
            }
          },
          {
            "@type": "Question",
            "name": "How can I arrange a free guided site visit to inspect Dholera SIR plots?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "You can schedule a free guided site visit directly by calling +91 <?php echo $PHONE_RAW; ?> or sending a WhatsApp message to +91 <?php echo $PHONE_RAW; ?>. Tours depart daily from Ahmedabad."
            }
          }
        ]
      }
    ]
  }
</script>
<?php
$EXTRA_HEAD = ob_get_clean();
$PAGE_DESCRIPTION = $PAGE_DESC;
$ACTIVE_NAV = $ACTIVE_SECTION ?: 'home';

require_once __DIR__ . '/includes/header.php';
?>

<main>
  <!-- ======================================================================
         3. HERO BANNER WITH RIGHT-SIDE LEAD CAPTURE FORM
         ====================================================================== -->
  <section class="hero-banner-section" id="home">
    <h1 class="visually-hidden">Dholera Smart City Plots - Buy Residential &amp; Industrial Plots for Sale in Dholera SIR | High-ROI Dholera Land &amp; Property Investment</h1>

    <div class="hero-banner-wrapper">
      <div class="hero-banner-media-stage">
        <!-- Dynamic Admin-Managed Hero Banner (Auto-detects Uploaded Dimensions & Aspect Ratio) -->
      <picture>
        <source media="(max-width: 768px)" srcset="<?php echo htmlspecialchars($HERO_BANNER['mobile_url']); ?>" type="<?php echo htmlspecialchars($HERO_BANNER['mobile_mime']); ?>">
        <source srcset="<?php echo htmlspecialchars($HERO_BANNER['desktop_url']); ?>" type="<?php echo htmlspecialchars($HERO_BANNER['desktop_mime']); ?>">
        <img src="<?php echo htmlspecialchars($HERO_BANNER['desktop_url']); ?>"
          alt="<?php echo htmlspecialchars($HERO_BANNER['alt']); ?>"
          class="hero-banner-main-img"
          loading="eager"
          fetchpriority="high"
          decoding="sync"
          width="<?php echo (int)$HERO_BANNER['width']; ?>"
          height="<?php echo (int)$HERO_BANNER['height']; ?>"
          style="aspect-ratio: <?php echo htmlspecialchars($HERO_BANNER['aspect_ratio']); ?>;">
      </picture>

        <?php if (false && !empty($HERO_BANNER['show_text_overlay'])): ?>
        <!-- Dynamic HTML Hero Text + Price Cards + CTA Pills Overlay (for custom uploaded banners) -->
        <div class="hero-banner-left-scrim"></div>
        <div class="hero-banner-text-overlay">
          <div class="hb-headline">
            <span class="hb-headline-white"><?php echo htmlspecialchars($HERO_BANNER['title_line1']); ?></span>
            <span class="hb-headline-gold"><?php echo htmlspecialchars($HERO_BANNER['title_line2']); ?></span>
          </div>
          <p class="hb-subtext"><?php echo htmlspecialchars($HERO_BANNER['subtitle']); ?></p>

          <?php
          $resPriceDigits = (int)preg_replace('/\D/', '', (string)($HERO_BANNER['res_price'] ?? '12450'));
          $indPriceDigits = (int)preg_replace('/\D/', '', (string)($HERO_BANNER['ind_price'] ?? '8950'));
          ?>
          <div class="hb-price-cards-grid">
            <div class="hb-price-card">
              <div class="hb-pc-head">
                <span class="hb-pc-icon"><i class="fa-solid fa-house-chimney"></i></span>
                <span class="hb-pc-title">Residential Plots</span>
              </div>
              <div class="hb-pc-label">Starting from</div>
              <div class="hb-pc-price">₹<span class="price-counter-num" data-price-target="<?php echo $resPriceDigits > 0 ? $resPriceDigits : 12450; ?>"><?php echo number_format($resPriceDigits > 0 ? $resPriceDigits : 12450); ?></span></div>
              <div class="hb-pc-unit">Per Sq. Yard</div>
            </div>

            <div class="hb-price-card">
              <div class="hb-pc-head">
                <span class="hb-pc-icon"><i class="fa-solid fa-industry"></i></span>
                <span class="hb-pc-title">Industrial Plots</span>
              </div>
              <div class="hb-pc-label">Starting from</div>
              <div class="hb-pc-price">₹<span class="price-counter-num" data-price-target="<?php echo $indPriceDigits > 0 ? $indPriceDigits : 8950; ?>"><?php echo number_format($indPriceDigits > 0 ? $indPriceDigits : 8950); ?></span></div>
              <div class="hb-pc-unit">Per Sq. Yard</div>
            </div>
          </div>

          <?php if (!empty($HERO_BANNER['show_cta'])): ?>
            <div class="hero-banner-cta-bar hb-cta-inline">
              <a href="#pricing" class="hb-cta-btn hb-cta-orange" onclick="var el=document.getElementById('heroName');if(el){setTimeout(function(){el.focus();},250);}return true;">
                <i class="fa-regular fa-file-lines"></i>
                <span>Get Latest Price</span>
                <i class="fa-solid fa-arrow-right hb-cta-arrow"></i>
              </a>
              <a href="#contact" class="hb-cta-btn hb-cta-navy">
                <i class="fa-solid fa-location-dot"></i>
                <span>Book a Site Visit</span>
                <i class="fa-solid fa-arrow-right hb-cta-arrow"></i>
              </a>
            </div>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <?php if (empty($HERO_BANNER['is_custom'])): ?>
          <?php
          $resPriceDigits = (int)preg_replace('/\D/', '', (string)($HERO_BANNER['res_price'] ?? '12450'));
          $indPriceDigits = (int)preg_replace('/\D/', '', (string)($HERO_BANNER['ind_price'] ?? '8950'));
          ?>
          <!-- Animated Price Counters directly over the price numbers on default banner3.webp -->
          <div class="hb-baked-price-counter hb-baked-res" aria-label="Residential Plots Starting from ₹12,450 Per Sq. Yard">
            <span>₹<span class="price-counter-num" data-price-target="<?php echo $resPriceDigits > 0 ? $resPriceDigits : 12450; ?>"><?php echo number_format($resPriceDigits > 0 ? $resPriceDigits : 12450); ?></span></span>
          </div>
          <div class="hb-baked-price-counter hb-baked-ind" aria-label="Industrial Plots Starting from ₹8,950 Per Sq. Yard">
            <span>₹<span class="price-counter-num" data-price-target="<?php echo $indPriceDigits > 0 ? $indPriceDigits : 8950; ?>"><?php echo number_format($indPriceDigits > 0 ? $indPriceDigits : 8950); ?></span></span>
          </div>
        <?php endif; ?>
        <?php if (!empty($HERO_BANNER['show_cta'])): ?>
          <!-- Interactive CTA Pill Buttons Under Residential & Industrial Cards (Default banner3.webp) -->
          <div class="hero-banner-cta-bar">
            <a href="#pricing" class="hb-cta-btn hb-cta-orange" onclick="var el=document.getElementById('heroName');if(el){setTimeout(function(){el.focus();},250);}return true;">
              <i class="fa-regular fa-file-lines"></i>
              <span>Get Latest Price</span>
              <i class="fa-solid fa-arrow-right hb-cta-arrow"></i>
            </a>
            <a href="#contact" class="hb-cta-btn hb-cta-navy">
              <i class="fa-solid fa-location-dot"></i>
              <span>Book a Site Visit</span>
              <i class="fa-solid fa-arrow-right hb-cta-arrow"></i>
            </a>
          </div>
        <?php endif; ?>
      <?php endif; ?>
      </div>

      <!-- Right-Side Form Overlay (Strictly Pinned to the Far Right) -->
      <div class="hero-banner-form-overlay">
        <div class="hero-lead-card shadow-lg">
          <!-- Header -->
          <div class="hlc-header">
            <div class="hlc-header-icon">
              <i class="fa-solid fa-file-invoice text-gold"></i>
            </div>
            <h2 class="hlc-header-title">Get Project Details &amp; Latest Price</h2>
          </div>

          <!-- Form Body -->
          <div class="hlc-body">
            <form id="heroLeadForm" action="javascript:void(0);" data-minecrm-server="1" onsubmit="return handleHeroFormSubmit(event);" novalidate>
              <!-- 1. Customer Name -->
              <div class="hlc-input-wrap mb-1">
                <span class="hlc-input-icon"><i class="fa-regular fa-user"></i></span>
                <input type="text" id="heroName" name="name" class="form-control hlc-input" placeholder="Your Name *" required autocomplete="name">
              </div>
              <div id="heroNameFeedback" class="field-feedback"></div>

              <!-- 2. Mobile Number (+91) -->
              <div class="hlc-input-wrap phone-input-wrap mb-1">
                <span class="hlc-input-icon"><i class="fa-solid fa-phone"></i></span>
                <span class="hlc-phone-prefix"><span class="flag-icon">🇮🇳</span> +91</span>
                <input type="tel" id="heroPhone" name="phone" class="form-control hlc-input hlc-phone-input" placeholder="10-Digit Mobile Number *" maxlength="10" inputmode="numeric" required autocomplete="tel">
              </div>
              <div id="heroPhoneFeedback" class="field-feedback"></div>

              <!-- 3. Compulsory Email Address + Send OTP -->
              <div class="hlc-input-wrap hlc-email-otp-wrap mb-1">
                <span class="hlc-input-icon"><i class="fa-regular fa-envelope"></i></span>
                <input type="email" id="heroEmail" name="email" class="form-control hlc-input" placeholder="Email Address (OTP Required) *" required autocomplete="email">
                <button type="button" id="heroSendOtpBtn" class="hlc-otp-btn">Send OTP</button>
              </div>
              <div id="heroOtpWrap" style="display:none;">
                <div class="hlc-input-wrap hlc-otp-input-wrap mb-1">
                  <span class="hlc-input-icon"><i class="fa-solid fa-shield-halved"></i></span>
                  <input type="text" id="heroOtp" name="otp" class="form-control hlc-input hlc-otp-input" placeholder="Enter 6-digit Email OTP *" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code">
                </div>
              </div>
              <div id="heroOtpFeedback" class="field-feedback"></div>

              <!-- 4. Interested In (Two Project Categories: Residential @ ₹12,450 / Industrial @ ₹8,950) -->
              <div class="hlc-input-wrap mb-3">
                <span class="hlc-input-icon"><i class="fa-solid fa-city"></i></span>
                <select id="heroInterest" name="interest" class="form-select hlc-select" required>
                  <option value="Residential Plots (Starting @ ₹12,450/yd)" selected>Residential Plots (Starting @ ₹12,450/yd)</option>
                  <option value="Industrial Plots (Starting @ ₹8,950/yd)">Industrial Plots (Starting @ ₹8,950/yd)</option>
                  <option value="Residential &amp; Industrial Plots (Both)">Residential &amp; Industrial Plots (Both)</option>
                </select>
              </div>

              <!-- 4. Investment Budget -->
              <div class="hlc-input-wrap mb-1">
                <span class="hlc-input-icon"><i class="fa-solid fa-indian-rupee-sign"></i></span>
                <select id="heroBudget" name="budget" class="form-select hlc-select" required>
                  <option value="" disabled selected>Investment Budget *</option>
                  <option value="₹ 15 Lakh - ₹ 25 Lakh">₹ 15 Lakh - ₹ 25 Lakh</option>
                  <option value="₹ 25 Lakh - ₹ 50 Lakh">₹ 25 Lakh - ₹ 50 Lakh</option>
                  <option value="₹ 50 Lakh - ₹ 1 Crore">₹ 50 Lakh - ₹ 1 Crore</option>
                  <option value="₹ 1 Crore+">₹ 1 Crore+</option>
                </select>
              </div>
              <div id="heroBudgetFeedback" class="field-feedback"></div>

              <!-- 5. Source of Enquiry -->
              <div class="hlc-input-wrap mb-1">
                <span class="hlc-input-icon"><i class="fa-solid fa-bullhorn"></i></span>
                <select id="heroSource" name="enquiry_source" class="form-select hlc-select" required>
                  <option value="" disabled selected>Source of Enquiry (Google, Facebook, Instagram, etc.) *</option>
                  <option value="Instagram Ad">Instagram Ad</option>
                  <option value="Facebook Ad">Facebook Ad</option>
                  <option value="Google Search / Ad">Google Search / Ad</option>
                  <option value="YouTube / Social Media">YouTube / Social Media</option>
                  <option value="Friend / Referral">Friend / Referral</option>
                  <option value="Direct / Other">Direct / Other</option>
                </select>
              </div>
              <div id="heroSourceFeedback" class="field-feedback"></div>

              <div id="heroFormBanner" class="form-inline-banner" style="display:none;"></div>

              <!-- Primary CTA Button (Golden Pill) -->
              <button type="submit" id="heroSubmitBtn" class="btn btn-hero-submit w-100">
                <span>Get Latest Price &amp; Project Details</span>
                <i class="fa-solid fa-arrow-right ms-2"></i>
              </button>

              <!-- Success Message Container -->
              <div id="heroFormSuccess" class="hero-form-success" style="display:none;"></div>
            </form>

            <!-- Email OTP Privacy Assurance Note -->
            <div class="hlc-otp-privacy-note">
              <i class="fa-solid fa-lock"></i>
              <span>Your details are safe with us. We will verify your email with a one-time code (OTP) and contact you shortly.</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         3B. VALUE ASSURANCE STRIP & WHY INVEST IN DHOLERA SMART CITY
         ====================================================================== -->
  <?php
  $heroAssuranceItems = [
    ['icon' => 'fa-solid fa-arrow-trend-up', 'accent' => 'accent-orange', 'line1' => 'High Growth', 'line2' => 'Investment Destination'],
    ['icon' => 'fa-solid fa-road', 'accent' => 'accent-navy', 'line1' => 'World-Class', 'line2' => 'Infrastructure'],
    ['icon' => 'fa-solid fa-city', 'accent' => 'accent-navy', 'line1' => 'Residential &', 'line2' => 'Industrial Zones'],
    ['icon' => 'fa-solid fa-landmark', 'accent' => 'accent-navy', 'line1' => 'Government', 'line2' => 'Backed Project'],
    ['icon' => 'fa-solid fa-handshake', 'accent' => 'accent-navy', 'line1' => 'Site Visit', 'line2' => 'Assistance'],
    ['icon' => 'fa-solid fa-shield-halved', 'accent' => 'accent-navy', 'line1' => 'Transparent', 'line2' => '& Secure Buying'],
  ];

  $whyInvestItems = [
    ['icon' => 'fa-solid fa-microchip', 'tone' => 'tone-orange', 'title' => 'Tata Semiconductor Plant', 'sub' => '(Nearby)'],
    ['icon' => 'fa-solid fa-plane-up', 'tone' => 'tone-amber', 'title' => 'International Airport', 'sub' => '(Planned)'],
    ['icon' => 'fa-solid fa-road', 'tone' => 'tone-gold', 'title' => 'Ahmedabad–Dholera Expressway', 'sub' => ''],
    ['icon' => 'fa-solid fa-train-subway', 'tone' => 'tone-orange', 'title' => 'Dholera Metro Connectivity', 'sub' => '(Planned)'],
    ['icon' => 'fa-solid fa-building', 'tone' => 'tone-amber', 'title' => 'Smart & Sustainable Infrastructure', 'sub' => ''],
    ['icon' => 'fa-solid fa-leaf', 'tone' => 'tone-green', 'title' => 'High Appreciation & Long-Term Growth', 'sub' => ''],
  ];
  ?>
  <section class="dholera-value-section">
    <div class="container">
      <!-- Top 6-Column Value Pill Strip -->
      <div class="dv-assurance-strip">
        <?php foreach ($heroAssuranceItems as $item): ?>
          <div class="dv-assurance-item">
            <span class="dv-assurance-icon <?php echo $item['accent']; ?>">
              <i class="<?php echo $item['icon']; ?>"></i>
            </span>
            <div class="dv-assurance-text">
              <strong><?php echo htmlspecialchars($item['line1']); ?></strong>
              <span><?php echo htmlspecialchars($item['line2']); ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Section Heading with Side Accent Lines -->
      <div class="dv-heading-wrap">
        <span class="dv-heading-line dv-line-left"></span>
        <h2 class="dv-heading-title">Why Invest in Dholera Smart City?</h2>
        <span class="dv-heading-line dv-line-right"></span>
      </div>

      <!-- Bottom 6 Circular Feature Pillars -->
      <div class="dv-why-grid">
        <?php foreach ($whyInvestItems as $pillar): ?>
          <div class="dv-why-item">
            <div class="dv-why-circle <?php echo $pillar['tone']; ?>">
              <i class="<?php echo $pillar['icon']; ?>"></i>
            </div>
            <div class="dv-why-label">
              <strong><?php echo htmlspecialchars($pillar['title']); ?></strong>
              <?php if ($pillar['sub'] !== ''): ?>
                <span class="dv-why-sub"><?php echo htmlspecialchars($pillar['sub']); ?></span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         4. QUICK CATEGORY BOXES (RESIDENTIAL & INDUSTRIAL)
         ====================================================================== -->
  <section class="quick-cards-section">
    <div class="container">
      <div class="quick-cards-grid">
        <!-- Mayur Signature 2 Residential Card -->
        <a href="#residential-plots" class="quick-card">
          <div class="qc-left">
            <div class="qc-icon-box">
              <i class="fa-solid fa-house-chimney"></i>
            </div>
            <div>
              <h3 class="qc-title"><?php echo htmlspecialchars($PROJECT_NAME); ?> <span class="qc-badge">Residential</span></h3>
              <p class="qc-subtitle">Residential Plots &bull; Rojka (638 NA Approved)</p>
            </div>
          </div>
          <div class="qc-action-arrow">
            <i class="fa-solid fa-arrow-right"></i>
          </div>
        </a>

        <!-- Mayur Swastik II Residential Card -->
        <a href="#residential-swastik" class="quick-card">
          <div class="qc-left">
            <div class="qc-icon-box">
              <i class="fa-solid fa-tree-city"></i>
            </div>
            <div>
              <h3 class="qc-title"><?php echo htmlspecialchars($RES2_PROJECT_NAME); ?> <span class="qc-badge">Residential</span></h3>
              <p class="qc-subtitle">Residential Plots &bull; Kamiyala Road (433 NA Approved)</p>
            </div>
          </div>
          <div class="qc-action-arrow">
            <i class="fa-solid fa-arrow-right"></i>
          </div>
        </a>

        <!-- Mayur Business Park Industrial Card -->
        <a href="#industrial-plots" class="quick-card industrial">
          <div class="qc-left">
            <div class="qc-icon-box">
              <i class="fa-solid fa-industry"></i>
            </div>
            <div>
              <h3 class="qc-title"><?php echo htmlspecialchars($IND_PROJECT_NAME); ?> <span class="qc-badge">Industrial</span></h3>
              <p class="qc-subtitle">Industrial Plots &bull; Haripura Highway (227 NA Approved)</p>
            </div>
          </div>
          <div class="qc-action-arrow">
            <i class="fa-solid fa-arrow-right"></i>
          </div>
        </a>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         5. KEY HIGHLIGHTS STRIP
         ====================================================================== -->
  <section class="highlights-strip">
    <div class="container">
      <div class="highlights-row">
        <?php foreach ($whyInvestItems as $hlItem): ?>
          <div class="highlight-box">
            <div class="hl-icon <?php echo $hlItem['tone']; ?>"><i class="<?php echo $hlItem['icon']; ?>"></i></div>
            <div>
              <div class="hl-text-title"><?php echo htmlspecialchars($hlItem['title']); ?></div>
              <?php if ($hlItem['sub'] !== ''): ?>
                <div class="hl-text-sub"><?php echo htmlspecialchars($hlItem['sub']); ?></div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         6. ABOUT DHOLERA SIR SECTION
         ====================================================================== -->
  <section class="section-padding about-section" id="about">
    <div class="container">
      <!-- 1. Top Balanced Two-Column Section (Equal Heights, No Left Gap) -->
      <div class="about-grid">
        <!-- Left Column: Video Box & Key Stats -->
        <div class="about-left-col">
          <div class="about-img-box about-video-box">
            <video id="aboutVideoPlayer" class="about-video" autoplay muted loop playsinline preload="auto" poster="assets/images/dholera-hero.jpg?v=3.1">
              <source src="assets/images/video.mp4" type="video/mp4">
            </video>

            <!-- Sound toggle button for About video -->
            <button type="button" class="about-sound-toggle-btn" id="aboutSoundToggleBtn" aria-label="Toggle Video Sound" title="Toggle Sound">
              <i class="fa-solid fa-volume-xmark"></i>
            </button>

            <div class="about-img-badge">
              <div class="aib-title">India's First Greenfield Smart City</div>
              <div class="aib-desc">Total Area: 920 Sq. Km | Platinum Rated by IGBC</div>
            </div>
          </div>

          <!-- Quick Stat Cards -->
          <div class="about-stats-grid">
            <div class="about-stat-card">
              <div class="asc-num">920 <small style="font-size:0.95rem; font-weight:700;">Sq. Km</small></div>
              <div class="asc-label">Planned Smart City Area</div>
            </div>
            <div class="about-stat-card">
              <div class="asc-num">~100 <small style="font-size:0.95rem; font-weight:700;">Km</small></div>
              <div class="asc-label">SW of Ahmedabad (Expressway)</div>
            </div>
            <div class="about-stat-card">
              <div class="asc-num">₹ 91,000 <small style="font-size:0.95rem; font-weight:700;">Cr+</small></div>
              <div class="asc-label">Tata Semiconductor Fab</div>
            </div>
            <div class="about-stat-card">
              <div class="asc-num">100%</div>
              <div class="asc-label">Underground Smart Utilities</div>
            </div>
          </div>
        </div>

        <!-- Right Column: Content Box & Mission -->
        <div class="about-content-box">
          <span class="section-tag"><i class="fa-solid fa-handshake"></i> About Dholera SIR</span>
          <h2 class="section-title">Your Trusted Partner for Dholera Smart City Property Investment</h2>

          <p class="about-text">
            At <strong>Dholera Smart City Plots</strong>, we help property buyers and investors explore residential and industrial land opportunities in Dholera Special Investment Region (SIR), Gujarat. Our goal is to make your property search simpler by providing project information, plot details, location insights and assistance throughout the buying journey.
          </p>
          <p class="about-text">
            <strong>Dholera SIR</strong> is a planned greenfield smart city being developed under the Delhi–Mumbai Industrial Corridor (DMIC). With its long-term industrial vision, planned infrastructure and emerging business ecosystem, Dholera is attracting attention from individuals and businesses exploring real estate opportunities in Gujarat.
          </p>

          <!-- Our Mission Card -->
          <div class="about-mission-card">
            <div class="amc-icon"><i class="fa-solid fa-bullseye"></i></div>
            <div class="amc-content">
              <h3 class="amc-title">Our Mission</h3>
              <p class="amc-text">
                Our mission is to connect buyers with suitable property opportunities through transparent communication, reliable project information and customer-focused guidance. From understanding plot locations to arranging site visits and explaining the purchase process, we aim to help you make informed property decisions.
              </p>
            </div>
          </div>

          <!-- Top CTA Buttons -->
          <div class="about-cta-row">
            <a href="<?php echo $PHONE_TEL; ?>" class="btn btn-call">
              <i class="fa-solid fa-phone"></i> Call for Site Visit
            </a>
            <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp">
              <i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp / Arrange Visit
            </a>
          </div>
        </div>
      </div>

      <!-- 2. Why Choose Us? Full-Width Feature Cards Grid (Zero Left Gap!) -->
      <div class="about-why-choose-wrap">
        <div class="section-header text-center" style="margin-bottom: 30px;">
          <span class="section-tag"><i class="fa-solid fa-circle-check"></i> Transparent &amp; Verified Guidance</span>
          <h3 class="section-title" style="font-size: 1.9rem; margin-bottom: 8px;">Why Choose Us?</h3>
          <p class="section-desc" style="max-width: 680px; margin: 0 auto;">
            We simplify your Dholera land investment journey with end-to-end transparency, verified records, and dedicated ground support.
          </p>
        </div>

        <div class="about-choose-grid">
          <div class="choose-card">
            <div class="choose-icon-box"><i class="fa-solid fa-house-chimney"></i></div>
            <h4 class="choose-title">Residential &amp; Industrial Plots</h4>
            <p class="choose-desc">Explore land options suited to different requirements and budgets.</p>
          </div>

          <div class="choose-card">
            <div class="choose-icon-box"><i class="fa-solid fa-circle-info"></i></div>
            <h4 class="choose-title">Project Information</h4>
            <p class="choose-desc">Understand plot sizes, locations, pricing and available development details.</p>
          </div>

          <div class="choose-card">
            <div class="choose-icon-box"><i class="fa-solid fa-file-contract"></i></div>
            <h4 class="choose-title">Documentation Guidance</h4>
            <p class="choose-desc">Get assistance understanding land records, title documents, applicable approvals and registration requirements.</p>
          </div>

          <div class="choose-card">
            <div class="choose-icon-box"><i class="fa-solid fa-car-side"></i></div>
            <h4 class="choose-title">Site Visit Assistance</h4>
            <p class="choose-desc">Visit selected locations and evaluate the property's surroundings and actual development status.</p>
          </div>

          <div class="choose-card">
            <div class="choose-icon-box"><i class="fa-solid fa-headset"></i></div>
            <h4 class="choose-title">Customer-Focused Support</h4>
            <p class="choose-desc">Receive personalised assistance while comparing properties and understanding the buying process.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         7. OUR PLOT OPTIONS (RESIDENTIAL & INDUSTRIAL PLOTS)
         ====================================================================== -->
  <section class="section-padding plots-section" id="plots">
    <div class="container">
      <div class="section-header">
        <span class="section-tag"><i class="fa-solid fa-layer-group"></i> Verified Land Opportunities</span>
        <h2 class="section-title">Plots for Sale in Dholera: Residential &amp; Industrial Land in Dholera SIR</h2>
        <p class="section-desc">
          Looking to <strong>buy land in Dholera</strong>? Explore verified <strong>Dholera Smart City plots</strong>, prime gated <strong>Dholera residential plots</strong>, and high-growth <strong>Dholera industrial plots</strong> for sale with 100% legal NA approvals, transparent <strong>Dholera plots price</strong>, and immediate sub-registrar registry for safe <strong>Dholera property investment</strong>.
        </p>
      </div>

      <div class="ref-plots-grid">
        <!-- Residential Plot Card: Mayur Signature 2 Spotlight -->
        <article class="ref-plot-card is-featured-card" id="residential-plots">
          <div class="ref-plot-img-box">
            <img src="assets/images/dholera-residential.jpg" alt="Mayur Signature 2 Residential Plots in Rojka Dholera Smart City" class="ref-plot-img" loading="lazy">
            <span class="ref-floating-flag"><i class="fa-solid fa-house-chimney"></i> Residential Project</span>
            <span class="ref-floating-status"><span class="status-live-dot"></span> Booking Open</span>
          </div>

          <div class="ref-plot-content">
            <span class="ref-project-pill"><i class="fa-solid fa-star"></i> Featured Residential Project</span>
            <h3 class="ref-plot-title"><?php echo htmlspecialchars($PROJECT_NAME); ?></h3>
            <div class="ref-project-loc">
              <i class="fa-solid fa-location-dot"></i>
              <span><?php echo htmlspecialchars($PROJECT_LOCATION); ?> &bull; Gated Residential Zone</span>
            </div>

            <ul class="ref-plot-checklist">
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Project Type: <strong>Residential Plots (Gated Community)</strong></span>
              </li>
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Total Inventory: <strong><?php echo htmlspecialchars($PROJECT_TOTAL_PLOTS); ?></strong> (<strong><?php echo htmlspecialchars($PROJECT_SIZES); ?></strong>)</span>
              </li>
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Dev. Charges: <strong><?php echo htmlspecialchars($PROJECT_DEV_CHARGES); ?></strong></span>
              </li>
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Registry: <strong>Male <?php echo htmlspecialchars($PROJECT_REGISTRY_MALE); ?> | Female <?php echo htmlspecialchars($PROJECT_REGISTRY_FEMALE); ?></strong> &bull; Docs: <strong><?php echo htmlspecialchars($PROJECT_DOC_CHARGES); ?></strong></span>
              </li>
            </ul>

            <!-- Card Bottom Group (Aligned to Card Bottom) -->
            <div class="ref-plot-bottom">
              <!-- 3 Years Assured Return Box -->
              <div class="ref-assured-compact">
                <div class="assured-compact-row">
                  <span class="assured-tag"><i class="fa-solid fa-shield-halved"></i> 3 Years Assured Return (1%)*:</span>
                  <strong class="assured-payout">₹ 14,707 / month</strong>
                </div>
                <div class="assured-compact-sub">
                  For Example: Total Return: <strong>₹ 5,29,470</strong> (3-Year Plan, 1% TDS) (on 124.35 Sq. Yds plot)
                </div>
              </div>

              <div class="ref-plot-price-strip">
                <span class="ref-price-val">Plot Rate: <strong><?php echo htmlspecialchars($PROJECT_BASE_RATE_TXT); ?>*</strong></span>
                <span class="ref-size-tag">121 - 724 Sq. Yds</span>
              </div>

              <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="ref-btn-gold">
                <span>Inquire for <?php echo htmlspecialchars($PROJECT_NAME); ?></span>
                <i class="fa-solid fa-arrow-right"></i>
              </a>
              <a href="download.php?project=mayur-signature-2" class="ref-btn-pdf" download title="Download Mayur Signature 2 Brochure PDF">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Download Brochure (PDF)</span>
              </a>
            </div>
          </div>
        </article>

        <!-- Residential Plot Card 2: Mayur Swastik II Spotlight -->
        <article class="ref-plot-card is-featured-card" id="residential-swastik">
          <div class="ref-plot-img-box">
            <img src="assets/images/dholera-hero-fresh.jpg" alt="Mayur Swastik II Residential Plots in Kamiyala Dholera Smart City" class="ref-plot-img" loading="lazy">
            <span class="ref-floating-flag"><i class="fa-solid fa-house-chimney"></i> Residential Project</span>
            <span class="ref-floating-status"><span class="status-live-dot"></span> Booking Open</span>
          </div>

          <div class="ref-plot-content">
            <span class="ref-project-pill"><i class="fa-solid fa-star"></i> Featured Residential Project</span>
            <h3 class="ref-plot-title"><?php echo htmlspecialchars($RES2_PROJECT_NAME); ?></h3>
            <div class="ref-project-loc">
              <i class="fa-solid fa-location-dot"></i>
              <span><?php echo htmlspecialchars($RES2_PROJECT_LOCATION); ?></span>
            </div>

            <ul class="ref-plot-checklist">
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Project Type: <strong>Residential Plots (Gated Community)</strong></span>
              </li>
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Total Inventory: <strong><?php echo htmlspecialchars($RES2_PROJECT_TOTAL); ?></strong> (<strong><?php echo htmlspecialchars($RES2_PROJECT_SIZES); ?></strong>)</span>
              </li>
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Dev. Charges: <strong><?php echo htmlspecialchars($RES2_PROJECT_DEV_CHARGES); ?></strong></span>
              </li>
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Registry: <strong>Male <?php echo htmlspecialchars($RES2_PROJECT_REGISTRY_MALE); ?> | Female <?php echo htmlspecialchars($RES2_PROJECT_REGISTRY_FEMALE); ?></strong> &bull; Docs: <strong><?php echo htmlspecialchars($RES2_PROJECT_DOC_CHARGES); ?></strong></span>
              </li>
            </ul>

            <!-- Card Bottom Group (Aligned to Card Bottom) -->
            <div class="ref-plot-bottom">
              <!-- 3 Years Assured Return Box -->
              <div class="ref-assured-compact">
                <div class="assured-compact-row">
                  <span class="assured-tag"><i class="fa-solid fa-shield-halved"></i> 3 Years Assured Return (1%)*:</span>
                  <strong class="assured-payout"><?php echo htmlspecialchars($RES2_PROJECT_ASSURED_MONTHLY); ?></strong>
                </div>
                <div class="assured-compact-sub">
                  For Example: Total Return: <strong><?php echo htmlspecialchars($RES2_PROJECT_ASSURED_TOTAL); ?></strong> (on <?php echo htmlspecialchars($RES2_PROJECT_SAMPLE_SIZE); ?> plot)
                </div>
              </div>

              <div class="ref-plot-price-strip">
                <span class="ref-price-val">Plot Rate: <strong><?php echo htmlspecialchars($RES2_PROJECT_BASE_RATE_TXT); ?>*</strong></span>
                <span class="ref-size-tag">124 - 404 Sq. Yds</span>
              </div>

              <?php
              $WHATSAPP_SWASTIK = "https://wa.me/" . $WHATSAPP_NUMBER . "?text=" . urlencode("Hi, I am interested in Mayur Swastik II (Residential Plots in Kamiyala, Dholera). Please share brochure, layout plan, and latest price details.");
              ?>
              <a href="<?php echo $WHATSAPP_SWASTIK; ?>" target="_blank" rel="noopener noreferrer" class="ref-btn-gold">
                <span>Inquire for <?php echo htmlspecialchars($RES2_PROJECT_NAME); ?></span>
                <i class="fa-solid fa-arrow-right"></i>
              </a>
              <a href="download.php?project=mayur-swastik-2" class="ref-btn-pdf" download title="Download Mayur Swastik II Brochure PDF">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Download Brochure (PDF)</span>
              </a>
            </div>
          </div>
        </article>

        <!-- Industrial Plot Card: Mayur Business Park Spotlight -->
        <article class="ref-plot-card is-featured-card" id="industrial-plots">
          <div class="ref-plot-img-box">
            <img src="assets/images/dholera-industrial.jpg" alt="Mayur Business Park Industrial Open Plots on Fedra-Dhandhuka Highway Dholera" class="ref-plot-img" loading="lazy">
            <span class="ref-floating-flag"><i class="fa-solid fa-industry"></i> Industrial Featured</span>
            <span class="ref-floating-status"><span class="status-live-dot"></span> Booking Open</span>
          </div>

          <div class="ref-plot-content">
            <span class="ref-project-pill pill-industrial"><i class="fa-solid fa-star"></i> Featured Industrial Project</span>
            <h3 class="ref-plot-title"><?php echo htmlspecialchars($IND_PROJECT_NAME); ?></h3>
            <div class="ref-project-loc">
              <i class="fa-solid fa-location-dot"></i>
              <span>Haripura, Fedra-Dhandhuka State Highway, Dholera Smart City</span>
            </div>

            <ul class="ref-plot-checklist">
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Project Type: <strong><?php echo htmlspecialchars($IND_PROJECT_TYPE); ?></strong></span>
              </li>
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Total Inventory: <strong><?php echo htmlspecialchars($IND_PROJECT_TOTAL); ?></strong> (<strong><?php echo htmlspecialchars($IND_PROJECT_SIZES); ?></strong>)</span>
              </li>
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Dev. Charges: <strong>₹ 1,003 / sq. yd (850 + 18% GST)</strong></span>
              </li>
              <li>
                <span class="ref-dot-check"><i class="fa-solid fa-circle-check"></i></span>
                <span>Registry: <strong>Male 5.9% | Female 4.9% &bull; Docs: ₹ 15,400 (Fixed)</strong></span>
              </li>
            </ul>

            <!-- Card Bottom Group (Aligned to Card Bottom) -->
            <div class="ref-plot-bottom">
              <!-- 3 Years Assured Return Box for Mayur Business Park -->
              <div class="ref-assured-compact">
                <div class="assured-compact-row">
                  <span class="assured-tag"><i class="fa-solid fa-shield-halved"></i> 3 Years Assured Return (1%)*:</span>
                  <strong class="assured-payout"><?php echo htmlspecialchars($IND_PROJECT_ASSURED_MONTHLY); ?></strong>
                </div>
                <div class="assured-compact-sub">
                  For Example: Total Return: <strong><?php echo htmlspecialchars($IND_PROJECT_ASSURED_TOTAL); ?></strong> (on <?php echo htmlspecialchars($IND_PROJECT_SAMPLE_SIZE); ?> plot)
                </div>
              </div>

              <div class="ref-plot-price-strip">
                <span class="ref-price-val">Plot Rate: <strong><?php echo htmlspecialchars($IND_PROJECT_RATE_TXT); ?>*</strong></span>
                <span class="ref-size-tag">327 - 5,912 Sq. Yds</span>
              </div>

              <?php
              $WHATSAPP_MAYUR_BP = "https://wa.me/" . $WHATSAPP_NUMBER . "?text=" . urlencode("Hi, I am interested in Mayur Business Park (Industrial Plots in Haripura, Dholera). Please share brochure, layout plan, and latest price details.");
              ?>
              <a href="<?php echo $WHATSAPP_MAYUR_BP; ?>" target="_blank" rel="noopener noreferrer" class="ref-btn-gold">
                <span>Inquire for <?php echo htmlspecialchars($IND_PROJECT_NAME); ?></span>
                <i class="fa-solid fa-arrow-right"></i>
              </a>
              <a href="download.php?project=mayur-business-park" class="ref-btn-pdf" download title="Download Mayur Business Park Brochure PDF">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Download Brochure (PDF)</span>
              </a>
            </div>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         8. WHY INVEST IN DHOLERA SMART CITY?
         ====================================================================== -->
  <section class="section-padding why-invest-section" id="why-invest">
    <div class="container">
      <div class="section-header text-center">
        <span class="section-tag"><i class="fa-solid fa-gem"></i> Dholera Property Investment</span>
        <h2 class="section-title">Why Dholera Land Investment & Property Offers High ROI</h2>
        <p class="section-desc">
          India's most lucrative property corridor backed by the Central &amp; Gujarat Governments. Discover why smart investors looking to <strong>buy land in Dholera</strong> choose <strong>Dholera SIR plots</strong> for guaranteed 25-35% annual capital appreciation.
        </p>
      </div>

      <!-- 4 Top Impact Metric Stat Cards -->
      <div class="why-stats-bar">
        <div class="why-stat-box">
          <span class="stat-number">920 <small>Sq. Km</small></span>
          <span class="stat-label">Planned Smart City Area</span>
          <span class="stat-sublabel">2x Mumbai &bull; Larger than Singapore</span>
        </div>
        <div class="why-stat-box highlight-gold">
          <span class="stat-number">₹91,000 <small>Cr+</small></span>
          <span class="stat-label">Tata Semiconductor Mega Fab</span>
          <span class="stat-sublabel">India’s 1st Chip Ecosystem &bull; 800K Jobs</span>
        </div>
        <div class="why-stat-box highlight-green">
          <span class="stat-number">25 - 35%</span>
          <span class="stat-label">Historical YoY Land ROI</span>
          <span class="stat-sublabel">Consistent High Capital Growth</span>
        </div>
        <div class="why-stat-box">
          <span class="stat-number">45 <small>Mins</small></span>
          <span class="stat-label">Ahmedabad 6-Lane Expressway</span>
          <span class="stat-sublabel">Signal-Free High-Speed Transit (2025)</span>
        </div>
      </div>

      <!-- 6 Core Investment Driver Cards -->
      <div class="why-grid">
        <!-- Card 1 -->
        <div class="why-card">
          <div class="why-card-header">
            <div class="why-icon-box icon-red">
              <i class="fa-solid fa-map-location-dot"></i>
            </div>
            <span class="why-stat-pill pill-red">Global Blueprint</span>
          </div>
          <h3 class="why-title">World-Class Greenfield Master Plan</h3>
          <p class="why-desc">
            Master-planned by British engineering giant <strong>Halcrow &amp; Cisco</strong>, Dholera is India's 1st platinum-rated industrial smart city spanning <strong>920 sq. km</strong> with visionary urban zoning.
          </p>
          <ul class="why-points-list">
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Strict Town Planning (TP1 &amp; TP2):</strong> Residential sectors are cleanly segregated from heavy industrial zones.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Zero Urban Congestion:</strong> Wide 55m and 70m internal arterial expressways with dedicated green buffers.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Complete Self-Sustaining City:</strong> Integrated shopping high-streets, sports zones, healthcare and education hubs.</span>
            </li>
          </ul>
          <div class="why-card-footer">
            <i class="fa-solid fa-shield-halved"></i>
            <span>6x Size of Shanghai Pudong &bull; 100% Future-Proof City</span>
          </div>
        </div>

        <!-- Card 2 -->
        <div class="why-card">
          <div class="why-card-header">
            <div class="why-icon-box icon-gold">
              <i class="fa-solid fa-microchip"></i>
            </div>
            <span class="why-stat-pill pill-gold">High Rental Yield</span>
          </div>
          <h3 class="why-title">Semiconductor &amp; High-Tech Hub</h3>
          <p class="why-desc">
            Anchored by <strong>Tata Electronics &amp; Taiwan's PSMC</strong> mega semiconductor fab plant with ₹91,000 Cr+ investment, establishing Dholera as the Silicon Valley of Gujarat.
          </p>
          <ul class="why-points-list">
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>800,000+ Direct &amp; Indirect Jobs:</strong> Massive influx of high-income engineers, executives, and skilled technicians.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Tier-1 Ancillary Ecosystem:</strong> Global supply chain vendors, clean-room manufacturers, and MSME clusters.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Massive Housing Demand:</strong> High-yield rental opportunities for residential villas, serviced apartments, and retail centers.</span>
            </li>
          </ul>
          <div class="why-card-footer">
            <i class="fa-solid fa-bolt"></i>
            <span>India’s 1st Semiconductor Fab Ecosystem &bull; High Liquidity</span>
          </div>
        </div>

        <!-- Card 3 -->
        <div class="why-card">
          <div class="why-card-header">
            <div class="why-icon-box icon-blue">
              <i class="fa-solid fa-landmark-dome"></i>
            </div>
            <span class="why-stat-pill pill-blue">100% Legal Title</span>
          </div>
          <h3 class="why-title">Triple Government-Backed Security</h3>
          <p class="why-desc">
            Jointly developed by the <strong>Central Government of India (NICDC)</strong> and <strong>Gujarat State Government (GIDB)</strong> under the Delhi-Mumbai Industrial Corridor (DMIC).
          </p>
          <ul class="why-points-list">
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>100% Pre-Sanctioned NA Clearance:</strong> Official Non-Agricultural conversion verified and cleared.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Immediate Sub-Registrar Sale Deed:</strong> Direct registry in buyer's name with zero third-party or middleman risk.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Clear 7/12 &amp; Property Card Mutation:</strong> Freehold title ownership with complete verified 30-year chain documents.</span>
            </li>
          </ul>
          <div class="why-card-footer">
            <i class="fa-solid fa-certificate"></i>
            <span>100% Title Clear &bull; Freehold Ownership &bull; Zero Litigation</span>
          </div>
        </div>

        <!-- Card 4 -->
        <div class="why-card">
          <div class="why-card-header">
            <div class="why-icon-box icon-purple">
              <i class="fa-solid fa-plane-departure"></i>
            </div>
            <span class="why-stat-pill pill-purple">Quad Multi-Modal</span>
          </div>
          <h3 class="why-title">Quad Multi-Modal Super Transit</h3>
          <p class="why-desc">
            Strategically linked through four world-class transport corridors, ensuring effortless passenger travel and fast international export-import logistics.
          </p>
          <ul class="why-points-list">
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Dholera International Airport:</strong> Dedicated passenger &amp; 4,014m cargo runway (operational by 2026).</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Ahmedabad 6-Lane Expressway:</strong> Direct 45-minute signal-free highway connecting Dholera to Ahmedabad.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Metro Rail &amp; DFC Freight Link:</strong> Rapid mass transit metro and direct freight corridor from Dadri to JNPT Mumbai.</span>
            </li>
          </ul>
          <div class="why-card-footer">
            <i class="fa-solid fa-road"></i>
            <span>Fastest Multimodal Transport Gateway in Western India</span>
          </div>
        </div>

        <!-- Card 5 -->
        <div class="why-card">
          <div class="why-card-header">
            <div class="why-icon-box icon-green">
              <i class="fa-solid fa-arrow-trend-up"></i>
            </div>
            <span class="why-stat-pill pill-green">High Appreciation</span>
          </div>
          <h3 class="why-title">Early-Entry Capital Multiplier</h3>
          <p class="why-desc">
            While saturated metro cities require multi-crore investments with stagnant 4-6% returns, Dholera land offers high-growth ground-floor entry with clear-title legal registry and explosive upside.
          </p>
          <ul class="why-points-list">
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Low Ticket Size:</strong> High-net-worth quality assets accessible to smart retail and NRI investors.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Proven 25% to 35% Annual Growth:</strong> Uninterrupted capital appreciation as infrastructure reaches physical milestones.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>3x to 5x Expected Appreciation:</strong> Maximum wealth inflection occurring between groundbreaking and airport opening.</span>
            </li>
          </ul>
          <div class="why-card-footer">
            <i class="fa-solid fa-arrow-trend-up"></i>
            <span>High ROI Multiplier &bull; Outperforms Equity &amp; Gold</span>
          </div>
        </div>

        <!-- Card 6 -->
        <div class="why-card">
          <div class="why-card-header">
            <div class="why-icon-box icon-teal">
              <i class="fa-solid fa-network-wired"></i>
            </div>
            <span class="why-stat-pill pill-teal">Platinum Certified</span>
          </div>
          <h3 class="why-title">Underground Sensorized Utilities</h3>
          <p class="why-desc">
            India's 1st <strong>IGBC Platinum-Certified</strong> Greenfield Smart City. Built with complete subterranean multi-utility ducts so roads will never be dug up for maintenance.
          </p>
          <ul class="why-points-list">
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Pre-Laid Subsurface Ducts:</strong> Power, high-speed fiber, potable drinking water, and recycled utility lines.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>Automated Vacuum Waste Collection:</strong> Sealed underground suction chutes with 0% open waste.</span>
            </li>
            <li>
              <i class="fa-solid fa-circle-check"></i>
              <span><strong>ABCD Command &amp; Control Center:</strong> City-wide 24/7 digital SCADA IoT monitoring for traffic, safety &amp; water.</span>
            </li>
          </ul>
          <div class="why-card-footer">
            <i class="fa-solid fa-city"></i>
            <span>Zero Waterlogging &bull; 100% Green Renewable Energy</span>
          </div>
        </div>
      </div>

      <!-- Bottom Early-Mover Callout Banner -->
      <div class="why-cta-banner">
        <div class="why-cta-left">
          <span class="why-cta-badge"><i class="fa-solid fa-fire"></i> High-Growth Wealth Window</span>
          <h3 class="why-cta-title">Why Buying Plots in Dholera SIR Today Yields Maximum Wealth</h3>
          <p class="why-cta-desc">
            Look at Gurgaon in 2002 or Navi Mumbai before the airport—early investors generated 400% to 800% wealth creation. Dholera SIR is at that exact golden inflection stage right now. Lock in NA clear-title plots before expressway and airport inauguration price surges.
          </p>
        </div>
        <div class="why-cta-right">
          <div class="why-cta-btns">
            <a href="<?php echo $PHONE_TEL; ?>" class="btn btn-call pulse-animation">
              <i class="fa-solid fa-phone-volume"></i> <span>Direct Call: <?php echo htmlspecialchars($PHONE_DISPLAY); ?></span>
            </a>
            <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp whatsapp-pulse">
              <i class="fa-brands fa-whatsapp"></i> <span>Request SIR Price Sheet</span>
            </a>
          </div>
          <div class="why-cta-guarantee">
            <i class="fa-solid fa-shield-halved"></i> <span>100% Free Advisory &bull; Guided Site Visits Arranged Daily from Ahmedabad</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         9. KEY INFRASTRUCTURE AROUND DHOLERA
         ====================================================================== -->
  <section class="section-padding infra-section" id="infrastructure">
    <div class="container">
      <div class="section-header">
        <span class="section-tag" style="background: rgba(245, 158, 11, 0.2); color: var(--accent-gold);">World-Class Infrastructure</span>
        <h2 class="section-title">Key Infrastructure Around Dholera SIR</h2>
        <p class="section-desc">
          Transforming connectivity and logistics for investors, manufacturers, and homeowners.
        </p>
      </div>

      <div class="infra-grid">
        <!-- Airport -->
        <div class="infra-card infra-featured-card">
          <div class="infra-card-media">
            <img src="assets/images/dholera-airport.jpg" alt="Dholera Greenfield International Airport Development" loading="lazy">
            <span class="infra-badge-floating"><i class="fa-solid fa-plane"></i> Aviation Hub</span>
          </div>
          <div class="infra-card-content">
            <h3 class="infra-title"><a href="dholera-international-airport" style="color:inherit; text-decoration:none;">Dholera International Airport</a></h3>
            <span class="infra-status"><i class="fa-solid fa-bolt"></i> Under Development / Fast Track</span>
            <p class="infra-desc">
              4,000-meter runways capable of handling wide-body passenger aircraft &amp; heavy air cargo. Located just 15 km from the city.
            </p>
            <a href="dholera-international-airport" class="infra-btn-link">
              <span>View Full Airport Master Plan</span>
              <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>
        </div>

        <!-- Expressway -->
        <div class="infra-card">
          <div class="infra-card-media">
            <a href="dholera-expressway">
              <img src="assets/images/dholera-expressway.jpg" alt="Ahmedabad Dholera 6-lane Access-Controlled Expressway" loading="lazy">
            </a>
            <span class="infra-badge-floating"><i class="fa-solid fa-road"></i> 6-Lane Corridor</span>
          </div>
          <div class="infra-card-content">
            <h3 class="infra-title"><a href="dholera-expressway" style="color:inherit; text-decoration:none;">Expressway Connectivity</a></h3>
            <span class="infra-status"><i class="fa-solid fa-bolt"></i> 109 Km Access-Controlled NH 751</span>
            <p class="infra-desc">
              High-speed 6-lane greenfield expressway reducing commute time between Ahmedabad &amp; Dholera SIR to just 45 minutes, with integrated RRTS metro median.
            </p>
            <a href="dholera-expressway" class="infra-btn-link">
              <span>View Expressway Specifications</span>
              <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>
        </div>

        <!-- DFC -->
        <div class="infra-card">
          <div class="infra-card-media">
            <a href="dholera-freight-corridor">
              <img src="assets/images/dholera-freight.jpg" alt="Dedicated Freight Corridor Western Rail Line for Dholera" loading="lazy">
            </a>
            <span class="infra-badge-floating"><i class="fa-solid fa-train"></i> Western DFC</span>
          </div>
          <div class="infra-card-content">
            <h3 class="infra-title"><a href="dholera-freight-corridor" style="color:inherit; text-decoration:none;">Dedicated Freight Corridor</a></h3>
            <span class="infra-status"><i class="fa-solid fa-bolt"></i> Heavy Logistics &amp; Rail Cargo</span>
            <p class="infra-desc">
              Seamless electrified double-stack rail connectivity linking Delhi-Mumbai economic corridor directly through Dholera SIR heavy logistics &amp; cargo terminals.
            </p>
            <a href="dholera-freight-corridor" class="infra-btn-link">
              <span>View Freight Corridor Route</span>
              <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>
        </div>

        <!-- Sea Port -->
        <div class="infra-card">
          <div class="infra-card-media">
            <a href="dholera-seaport">
              <img src="assets/images/dholera-seaport.jpg" alt="Proposed Deep-Water Sea Port for Dholera Smart City" loading="lazy">
            </a>
            <span class="infra-badge-floating"><i class="fa-solid fa-ship"></i> Maritime Gateway</span>
          </div>
          <div class="infra-card-content">
            <h3 class="infra-title"><a href="dholera-seaport" style="color:inherit; text-decoration:none;">Proposed Sea Port</a></h3>
            <span class="infra-status"><i class="fa-solid fa-anchor"></i> Gulf of Khambhat Terminal</span>
            <p class="infra-desc">
              Deep-water multipurpose ocean cargo port opening international shipping lines for Dholera semiconductor, defense, chemical, and automotive exports.
            </p>
            <a href="dholera-seaport" class="infra-btn-link">
              <span>View Sea Port Master Plan</span>
              <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         10. INTERACTIVE PLOT PRICE & INVESTMENT CALCULATOR (LUXURY FINTECH DESIGN)
         ====================================================================== -->
  <section class="section-padding calculator-section" id="pricing">
    <div class="container">
      <div class="section-header">
        <span class="section-tag"><i class="fa-solid fa-calculator"></i> Transparent Land Pricing</span>
        <h2 class="section-title">Dholera Plots Price & Land Investment ROI Estimator</h2>
        <p class="section-desc">
          Check current <strong>Dholera plots price</strong> per sq. yard, calculate your booking token, and project your capital appreciation for <strong>Dholera property for sale</strong>.
        </p>
      </div>

      <div class="calc-box-luxury">
        <div class="calc-grid-luxury">
          <!-- Left: Interactive Controls -->
          <div class="calc-controls-col">
            <!-- Category Tabs -->
            <div class="calc-group">
              <div class="calc-group-header">
                <span class="calc-label"><i class="fa-solid fa-shapes"></i> 1. Select Plot Category</span>
                <span class="calc-hint">Indicative 2026 Base Rates</span>
              </div>

              <!-- Hidden select for form compatibility -->
              <select id="calcPlotType" class="calc-select-hidden">
                <option value="residential" selected><?php echo htmlspecialchars($PROJECT_NAME); ?> (Residential)</option>
                <option value="swastik"><?php echo htmlspecialchars($RES2_PROJECT_NAME); ?> (Residential)</option>
                <option value="industrial"><?php echo htmlspecialchars($IND_PROJECT_NAME); ?> (Industrial)</option>
              </select>

              <!-- Visual Category Cards / Tabs -->
              <div class="calc-category-tabs" role="tablist">
                <button type="button" class="calc-cat-card active" data-type="residential">
                  <div class="cat-icon-badge residential"><i class="fa-solid fa-house-chimney"></i></div>
                  <div class="cat-info">
                    <span class="cat-name"><?php echo htmlspecialchars($PROJECT_NAME); ?></span>
                    <span class="cat-rate">₹12,450 <small>/ sq.yd</small></span>
                  </div>
                  <div class="cat-active-check"><i class="fa-solid fa-circle-check"></i></div>
                </button>

                <button type="button" class="calc-cat-card" data-type="swastik">
                  <div class="cat-icon-badge residential"><i class="fa-solid fa-tree-city"></i></div>
                  <div class="cat-info">
                    <span class="cat-name"><?php echo htmlspecialchars($RES2_PROJECT_NAME); ?></span>
                    <span class="cat-rate">₹12,450 <small>/ sq.yd</small></span>
                  </div>
                  <div class="cat-active-check"><i class="fa-solid fa-circle-check"></i></div>
                </button>

                <button type="button" class="calc-cat-card" data-type="industrial">
                  <div class="cat-icon-badge industrial"><i class="fa-solid fa-industry"></i></div>
                  <div class="cat-info">
                    <span class="cat-name"><?php echo htmlspecialchars($IND_PROJECT_NAME); ?></span>
                    <span class="cat-rate">₹9,750 <small>/ sq.yd</small></span>
                  </div>
                  <div class="cat-active-check"><i class="fa-solid fa-circle-check"></i></div>
                </button>
              </div>
            </div>

            <!-- Plot Size Slider & Preset Chips -->
            <div class="calc-group">
              <div class="calc-group-header">
                <span class="calc-label"><i class="fa-solid fa-ruler-combined"></i> 2. Choose Plot Size</span>
                <div class="calc-size-live-badge">
                  <strong id="calcSizeVal">124.35 Sq. Yds</strong>
                  <span id="calcSqFtVal">(1,119 Sq. Ft)</span>
                </div>
              </div>

              <!-- Custom Slider -->
              <div class="luxury-slider-wrap">
                <input type="range" id="calcPlotSize" class="luxury-range" min="121" max="724" step="1" value="124" aria-label="Select plot size in square yards">
              </div>

              <!-- Quick Preset Chips -->
              <div class="size-preset-chips">
                <span class="preset-label">Available Sizes:</span>
                <button type="button" class="preset-chip" data-size="121">121 Yd (Min)</button>
                <button type="button" class="preset-chip active" data-size="124">124 Yd (Sample)</button>
                <button type="button" class="preset-chip" data-size="200">200 Yd</button>
                <button type="button" class="preset-chip" data-size="350">350 Yd</button>
                <button type="button" class="preset-chip" data-size="500">500 Yd</button>
                <button type="button" class="preset-chip" data-size="724">724 Yd (Max)</button>
              </div>
            </div>

            <!-- Live Cost Breakdown Cards -->
            <div class="calc-breakdown-row">
              <div class="breakdown-item">
                <span class="bd-label">Base Land Rate</span>
                <strong class="bd-val" id="calcBreakdownRate">₹ 12,450 / yd</strong>
              </div>
              <div class="breakdown-item">
                <span class="bd-label">Dev. Charges (with GST)</span>
                <strong class="bd-val" id="calcBreakdownDev">₹ 1,003 / yd</strong>
              </div>
              <div class="breakdown-item highlight">
                <span class="bd-label">Est. Booking Token (10%)</span>
                <strong class="bd-val" id="calcBreakdownToken">₹ 1,54,800</strong>
              </div>
            </div>

            <div class="calc-charges-info" id="calcChargesInfo">
              <div><i class="fa-solid fa-stamp" style="color:var(--accent-gold);"></i> Registry: <strong>Male 5.9% | Female 4.9%</strong></div>
              <div><i class="fa-solid fa-file-invoice" style="color:var(--accent-red);"></i> Fixed Docs: <strong>₹ 15,400</strong></div>
              <div><i class="fa-solid fa-layer-group" style="color:var(--primary);"></i> Units: <strong>638 Plots (Rojka)</strong></div>
            </div>

            <div class="calc-disclaimer">
              <i class="fa-solid fa-circle-info"></i>
              <span>All rates &amp; specifications directly benchmarked to <?php echo htmlspecialchars($PROJECT_NAME); ?> (Rojka). Corner plots and premium location charges may apply.</span>
            </div>
          </div>

          <!-- Right: Luxury Obsidian Output Card -->
          <div class="calc-result-col">
            <div class="luxury-result-card">
              <!-- Card Header Tag -->
              <div class="res-card-top-tag">
                <span class="pulse-dot"></span>
                <span>LIVE INVESTMENT SUMMARY</span>
              </div>

              <!-- Total Amount -->
              <div class="res-price-section">
                <div class="res-price-label">Estimated Total Package (Land + Dev + Docs)</div>
                <div class="res-price-value" id="calcEstPrice">₹ 16,88,280</div>
                <div class="res-price-subtext">100% Legal Registry Ready Value in Rojka</div>
              </div>

              <!-- ROI Projection / Assured Return Box -->
              <div class="res-roi-card" id="calcRoiBox">
                <div class="roi-card-header">
                  <span class="roi-badge" id="calcRoiBadge"><i class="fa-solid fa-shield-halved"></i> 3 Years Assured Return (1%)*</span>
                  <span class="roi-timeline" id="calcRoiTimeline">1% TDS Payout Plan</span>
                </div>
                <div class="roi-future-val" id="calcProjRoiVal">₹ 14,707 / mo</div>
                <div class="roi-growth-note" id="calcProjRoi">
                  <i class="fa-solid fa-circle-check"></i> For Example: Total Return: <strong>₹ 5,29,470</strong> (on 124.35 Yd plot)
                </div>
              </div>

              <!-- Feature Trust Badges -->
              <div class="res-trust-list">
                <div class="trust-point"><i class="fa-solid fa-circle-check"></i> 100% NA / Title Clear Plots in Rojka &bull; Haripura</div>
                <div class="trust-point"><i class="fa-solid fa-circle-check"></i> Immediate Registry &amp; Revenue Mutation</div>
                <div class="trust-point"><i class="fa-solid fa-circle-check"></i> 3 Years Assured Return (1%)* Guarantee Scheme</div>
              </div>

              <!-- Direct Action CTAs -->
              <div class="res-cta-group">
                <a href="<?php echo $WHATSAPP_LINK; ?>" id="calcWhatsAppBtn" target="_blank" rel="noopener noreferrer" class="btn btn-luxury-whatsapp whatsapp-pulse">
                  <i class="fa-brands fa-whatsapp fa-lg"></i>
                  <span>Lock Estimate on WhatsApp</span>
                </a>
                <a href="<?php echo $PHONE_TEL; ?>" class="btn btn-luxury-call">
                  <i class="fa-solid fa-phone"></i>
                  <span>Instant Call: <?php echo htmlspecialchars($PHONE_DISPLAY); ?></span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         11. PROJECT GALLERY
         ====================================================================== -->
  <section class="section-padding gallery-section" id="gallery">
    <div class="container">
      <div class="section-header">
        <span class="section-tag">Project Gallery</span>
        <h2 class="section-title">A Glimpse of Dholera’s Ground Development</h2>
        <p class="section-desc">
          Take a look at real infrastructure progress, completed activation buildings, and modern township avenues.
        </p>
      </div>

      <?php $galleryPosts = getGalleryPosts(); ?>
      <div class="gallery-cards-grid">
        <?php foreach ($galleryPosts as $gPost):
          $gUrl      = getGalleryPostUrl($gPost, $BASE_URI);
          $gTitle    = (string)($gPost['title'] ?? 'Dholera Update');
          $gImg      = (string)($gPost['image'] ?? 'assets/images/dholera-hero.jpg');
          $gFallback = (string)($gPost['fallback_image'] ?? '');
          $isExtUrl  = preg_match('#^https?://#i', $gUrl) && strpos($gUrl, $LIVE_DOMAIN) === false;
        ?>
          <article class="gallery-update-card">
            <a href="<?php echo htmlspecialchars($gUrl); ?>" <?php echo $isExtUrl ? ' target="_blank" rel="noopener noreferrer"' : ''; ?> class="guc-img-link" aria-label="<?php echo htmlspecialchars($gTitle); ?>">
              <?php if ($gFallback !== '' && str_ends_with(strtolower(explode('?', $gImg)[0]), '.webp')): ?>
                <picture class="guc-picture">
                  <source srcset="<?php echo htmlspecialchars($gImg); ?>" type="image/webp">
                  <img src="<?php echo htmlspecialchars($gFallback); ?>" alt="<?php echo htmlspecialchars($gTitle); ?>" loading="lazy" class="guc-img">
                </picture>
              <?php else: ?>
                <img src="<?php echo htmlspecialchars($gImg); ?>" alt="<?php echo htmlspecialchars($gTitle); ?>" loading="lazy" class="guc-img">
              <?php endif; ?>
            </a>

            <div class="guc-body">
              <h3 class="guc-title">
                <a href="<?php echo htmlspecialchars($gUrl); ?>" <?php echo $isExtUrl ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo htmlspecialchars($gTitle); ?></a>
              </h3>
              <div class="guc-footer">
                <a href="<?php echo htmlspecialchars($gUrl); ?>" <?php echo $isExtUrl ? ' target="_blank" rel="noopener noreferrer"' : ''; ?> class="btn-read-more">
                  Read More
                </a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         12. WHAT INVESTORS SAY (TESTIMONIALS)
         ====================================================================== -->
  <section class="section-padding testimonials-section">
    <div class="container">
      <div class="section-header">
        <span class="section-tag">Investor Trust</span>
        <h2 class="section-title">Trusted by Real Estate Investors & Businesses</h2>
        <p class="section-desc">
          See why experienced property investors from across India and NRIs choose Dholera.
        </p>
      </div>

      <div class="test-grid">
        <div class="test-card">
          <div class="test-stars">★★★★★</div>
          <p class="test-quote">
            "Dholera SIR is a true game-changer for real estate investment. The transparency in title clearance and clear NA status gave me 100% confidence to book 2 residential plots in TP-2."
          </p>
          <div class="test-author-box">
            <div class="test-avatar">RM</div>
            <div>
              <div class="test-name">Rakesh Mehta</div>
              <div class="test-role">Investor, Mumbai</div>
            </div>
          </div>
        </div>

        <div class="test-card">
          <div class="test-stars">★★★★★</div>
          <p class="test-quote">
            "We were looking for industrial land for our precision auto component manufacturing. With Tata semiconductor fab coming up, Dholera industrial plots are the best decision we made."
          </p>
          <div class="test-author-box">
            <div class="test-avatar">NS</div>
            <div>
              <div class="test-name">Neha Shah</div>
              <div class="test-role">Business Owner, Ahmedabad</div>
            </div>
          </div>
        </div>

        <div class="test-card">
          <div class="test-stars">★★★★★</div>
          <p class="test-quote">
            "Being an NRI, verified paperwork and site visit assistance were my top concerns. The team answered all queries over WhatsApp and arranged a virtual walkthrough. Highly recommended!"
          </p>
          <div class="test-author-box">
            <div class="test-avatar">AP</div>
            <div>
              <div class="test-name">Amit Patel</div>
              <div class="test-role">NRI Investor, Dubai</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         13. FREQUENTLY ASKED QUESTIONS (FAQ ACCORDION WITH SCHEMA MARKUP)
         ====================================================================== -->
  <section class="section-padding faq-section" id="faqs">
    <div class="container">
      <div class="section-header">
        <span class="section-tag">Questions Answered</span>
        <h2 class="section-title">Frequently Asked Questions</h2>
        <p class="section-desc">
          Everything you need to know about buying <strong>Dholera Smart City plots</strong>, prices, and registry.
        </p>
      </div>

      <div class="faq-layout-grid">
        <!-- Left Column: Sticky Investor Helpdesk Card -->
        <div class="faq-sidebar">
          <div class="faq-support-card">
            <div class="faq-desk-top">
              <span class="faq-desk-pill"><i class="fa-solid fa-headset"></i> Investor Helpdesk</span>
              <div class="faq-desk-status">
                <span class="status-pulse-dot"></span>
                <span>Online Now</span>
              </div>
            </div>

            <h3 class="faq-desk-title">Have Questions Not Answered Here?</h3>
            <p class="faq-desk-desc">
              Speak directly with our senior Dholera SIR plot specialist. Get instant zone maps, NA title documentation, and latest price sheets without any obligation.
            </p>

            <div class="faq-desk-highlights">
              <div class="desk-hl-item">
                <i class="fa-solid fa-circle-check"></i>
                <span>100% Free Consultation &amp; Zero Brokerage</span>
              </div>
              <div class="desk-hl-item">
                <i class="fa-solid fa-circle-check"></i>
                <span>Direct Sub-Registrar Legal Guidance</span>
              </div>
              <div class="desk-hl-item">
                <i class="fa-solid fa-circle-check"></i>
                <span>Free Guided Site Visit from Ahmedabad</span>
              </div>
            </div>

            <div class="faq-desk-ctas">
              <a href="<?php echo $PHONE_TEL; ?>" class="btn btn-call btn-block pulse-animation">
                <i class="fa-solid fa-phone-volume"></i> <span>Direct Call: <?php echo htmlspecialchars($PHONE_DISPLAY); ?></span>
              </a>
              <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp btn-block whatsapp-pulse">
                <i class="fa-brands fa-whatsapp"></i> <span>Instant WhatsApp Chat</span>
              </a>
            </div>

            <div class="faq-desk-footer">
              <i class="fa-solid fa-shield-halved"></i> <span>Govt. Backed DMIC Greenfield Smart City</span>
            </div>
          </div>
        </div>

        <!-- Right Column: Interactive Filter Tabs + Luxury Accordion List -->
        <div class="faq-main-content">
          <!-- Filter Pills -->
          <div class="faq-filter-bar">
            <button class="faq-filter-btn active" data-filter="all" type="button">
              <i class="fa-solid fa-layer-group"></i> All Questions (7)
            </button>
            <button class="faq-filter-btn" data-filter="overview" type="button">
              <i class="fa-solid fa-city"></i> Smart City Overview
            </button>
            <button class="faq-filter-btn" data-filter="pricing" type="button">
              <i class="fa-solid fa-coins"></i> Prices &amp; Sizes
            </button>
            <button class="faq-filter-btn" data-filter="legal" type="button">
              <i class="fa-solid fa-certificate"></i> Legal &amp; Title
            </button>
            <button class="faq-filter-btn" data-filter="visit" type="button">
              <i class="fa-solid fa-car-side"></i> Guided Site Visit
            </button>
          </div>

          <!-- Accordion List -->
          <div class="faq-container">
            <!-- Item 1 -->
            <div class="faq-item active" data-category="overview">
              <button class="faq-question" type="button" aria-expanded="true">
                <div class="faq-q-left">
                  <span class="faq-q-num">01</span>
                  <div class="faq-q-text-wrap">
                    <span class="faq-q-badge"><i class="fa-solid fa-city"></i> Greenfield Infrastructure</span>
                    <span class="faq-q-title">What is Dholera SIR and why is it special?</span>
                  </div>
                </div>
                <div class="faq-icon"><i class="fa-solid fa-chevron-down"></i></div>
              </button>
              <div class="faq-answer">
                <div class="faq-answer-inner">
                  <p>
                    Dholera Special Investment Region (SIR) is India’s first platinum-rated greenfield smart city spanning <strong>920 sq. km</strong> (larger than Singapore). Developed with world-class planning by <strong>Halcrow, Cisco, and AECOM</strong>, it features complete underground sensorized utilities, dedicated industrial zones, and multi-modal transport including an international airport.
                  </p>
                  <div class="faq-highlight-chips">
                    <span class="faq-chip"><i class="fa-solid fa-check"></i> 920 Sq. Km Total Area</span>
                    <span class="faq-chip"><i class="fa-solid fa-check"></i> Underground Sensorized Utilities</span>
                    <span class="faq-chip"><i class="fa-solid fa-check"></i> Halcrow &amp; AECOM Master Plan</span>
                    <span class="faq-chip"><i class="fa-solid fa-check"></i> IGBC Platinum Smart City</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Item 2: Mayur Signature 2 Spotlight -->
            <div class="faq-item" data-category="pricing">
              <button class="faq-question" type="button" aria-expanded="false">
                <div class="faq-q-left">
                  <span class="faq-q-num">02</span>
                  <div class="faq-q-text-wrap">
                    <span class="faq-q-badge"><i class="fa-solid fa-gem"></i> Project Spotlight</span>
                    <span class="faq-q-title">What are the complete details, sizes &amp; prices of Mayur Signature 2 in Rojka, Dholera?</span>
                  </div>
                </div>
                <div class="faq-icon"><i class="fa-solid fa-chevron-down"></i></div>
              </button>
              <div class="faq-answer">
                <div class="faq-answer-inner">
                  <p>
                    <strong>Mayur Signature 2</strong> is a premier 638-unit residential plotted community located in <strong>Rojka, Dholera Smart City</strong>. Complete transparent specifications include:
                  </p>
                  <div class="faq-price-mini-grid" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));">
                    <div class="faq-price-box">
                      <span class="p-type">Base Land Rate</span>
                      <span class="p-val">₹ 12,450 / sq. yd</span>
                    </div>
                    <div class="faq-price-box">
                      <span class="p-type">Development Charges</span>
                      <span class="p-val">₹ 1,003 / yd (850+18% GST)</span>
                    </div>
                    <div class="faq-price-box">
                      <span class="p-type">Registry Stamp Duty</span>
                      <span class="p-val">Male 5.9% | Female 4.9%</span>
                    </div>
                    <div class="faq-price-box">
                      <span class="p-type">Fixed Documentation</span>
                      <span class="p-val">₹ 15,400 (Fixed)</span>
                    </div>
                  </div>
                  <p style="margin-top: 14px;">
                    🌟 <strong>100% Clear Title &amp; High Growth:</strong> Features complete Non-Agricultural (NA) government clearance, immediate registered sale deed with individual sub-plot demarcation, ready for construction or high-growth investment. Plot sizes range from <strong>121.20 sq. yds to 724.21 sq. yds</strong>.
                  </p>
                  <div class="faq-highlight-chips" style="margin-top: 10px;">
                    <span class="faq-chip"><i class="fa-solid fa-check"></i> 638 Approved Residential Plots</span>
                    <span class="faq-chip"><i class="fa-solid fa-check"></i> Rojka Prime Location</span>
                    <span class="faq-chip"><i class="fa-solid fa-check"></i> Clear Title &amp; Immediate Registry</span>
                    <span class="faq-chip"><i class="fa-solid fa-check"></i> 100% Gated Township</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Item 3 -->
            <div class="faq-item" data-category="pricing">
              <button class="faq-question" type="button" aria-expanded="false">
                <div class="faq-q-left">
                  <span class="faq-q-num">03</span>
                  <div class="faq-q-text-wrap">
                    <span class="faq-q-badge"><i class="fa-solid fa-indian-rupee-sign"></i> Plot Rates &amp; Pricing</span>
                    <span class="faq-q-title">What is the current Dholera plots price per sq. yard?</span>
                  </div>
                </div>
                <div class="faq-icon"><i class="fa-solid fa-chevron-down"></i></div>
              </button>
              <div class="faq-answer">
                <div class="faq-answer-inner">
                  <p>
                    Dholera residential plots are available at <strong>₹12,450 per sq. yard</strong> with clear NA titles, immediate registry, and complete gated township amenities. Rates vary depending on the Town Planning scheme (TP-1, TP-2), proximity to the 6-lane Expressway, and internal road width.
                  </p>
                  <div class="faq-price-mini-grid">
                    <div class="faq-price-box">
                      <span class="p-type">Residential Plots</span>
                      <span class="p-val">₹12,450 / sq. yd</span>
                    </div>
                    <div class="faq-price-box">
                      <span class="p-type">Mayur Swastik II</span>
                      <span class="p-val">₹12,450 / sq. yd</span>
                    </div>
                    <div class="faq-price-box">
                      <span class="p-type">Industrial Land</span>
                      <span class="p-val">₹ 9,750 / sq. yd</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Item 4 -->
            <div class="faq-item" data-category="pricing">
              <button class="faq-question" type="button" aria-expanded="false">
                <div class="faq-q-left">
                  <span class="faq-q-num">04</span>
                  <div class="faq-q-text-wrap">
                    <span class="faq-q-badge"><i class="fa-solid fa-ruler-combined"></i> Plot Configurations</span>
                    <span class="faq-q-title">What plot sizes are available for sale in Dholera?</span>
                  </div>
                </div>
                <div class="faq-icon"><i class="fa-solid fa-chevron-down"></i></div>
              </button>
              <div class="faq-answer">
                <div class="faq-answer-inner">
                  <p>
                    Plot sizes cater to all investor requirements, from individual home builders to global industrial conglomerates:
                  </p>
                  <div class="faq-sizes-grid">
                    <div class="faq-size-card">
                      <div class="sc-icon"><i class="fa-solid fa-house"></i></div>
                      <div>
                        <strong>Mayur Signature 2 (Residential):</strong>
                        <span>638 Plots (121.20 to 724.21 sq. yards) in Rojka, Dholera SIR.</span>
                      </div>
                    </div>
                    <div class="faq-size-card">
                      <div class="sc-icon"><i class="fa-solid fa-tree-city"></i></div>
                      <div>
                        <strong>Mayur Swastik II (Residential):</strong>
                        <span>433 Plots (123.78 to 403.76 sq. yards) on Anandpur-Kamiyala Road.</span>
                      </div>
                    </div>
                    <div class="faq-size-card">
                      <div class="sc-icon"><i class="fa-solid fa-industry"></i></div>
                      <div>
                        <strong>Mayur Business Park (Industrial):</strong>
                        <span>227 Plots (327.49 to 5,912.09 sq. yards) on Fedra-Dhandhuka State Highway.</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Item 5 -->
            <div class="faq-item" data-category="legal">
              <button class="faq-question" type="button" aria-expanded="false">
                <div class="faq-q-left">
                  <span class="faq-q-num">05</span>
                  <div class="faq-q-text-wrap">
                    <span class="faq-q-badge"><i class="fa-solid fa-certificate"></i> Legal &amp; Clear Title</span>
                    <span class="faq-q-title">Are plots for sale in Dholera legal, NA-approved &amp; title clear?</span>
                  </div>
                </div>
                <div class="faq-icon"><i class="fa-solid fa-chevron-down"></i></div>
              </button>
              <div class="faq-answer">
                <div class="faq-answer-inner">
                  <p>
                    Yes, <strong>100% of the plots offered are NA (Non-Agricultural)</strong>, NOC cleared, and legally sound with complete chain documents, ready for immediate sale deed registry and legal mutation.
                  </p>
                  <div class="faq-highlight-chips">
                    <span class="faq-chip legal"><i class="fa-solid fa-shield-check"></i> 100% Title Clear</span>
                    <span class="faq-chip legal"><i class="fa-solid fa-shield-check"></i> NA Permission Approved</span>
                    <span class="faq-chip legal"><i class="fa-solid fa-shield-check"></i> Immediate Registered Sale Deed</span>
                    <span class="faq-chip legal"><i class="fa-solid fa-shield-check"></i> Revenue 7/12 &amp; Property Card Mutation</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Item 6 -->
            <div class="faq-item" data-category="legal">
              <button class="faq-question" type="button" aria-expanded="false">
                <div class="faq-q-left">
                  <span class="faq-q-num">06</span>
                  <div class="faq-q-text-wrap">
                    <span class="faq-q-badge"><i class="fa-solid fa-chart-line"></i> Safety &amp; Appreciation</span>
                    <span class="faq-q-title">Is Dholera property investment and land investment safe for high ROI?</span>
                  </div>
                </div>
                <div class="faq-icon"><i class="fa-solid fa-chevron-down"></i></div>
              </button>
              <div class="faq-answer">
                <div class="faq-answer-inner">
                  <p>
                    Absolutely. Dholera SIR is strongly backed by the <strong>Central Government of India under DMIC</strong> and the Gujarat State Government. With major anchor projects like the <strong>Tata Semiconductor Fab (₹91,000 Cr+)</strong> and the <strong>Dholera International Airport</strong>, the region has guaranteed economic momentum.
                  </p>
                  <div class="faq-highlight-chips">
                    <span class="faq-chip gold"><i class="fa-solid fa-bolt"></i> Tata Semiconductor Fab Anchor</span>
                    <span class="faq-chip gold"><i class="fa-solid fa-plane-departure"></i> International Airport (2026)</span>
                    <span class="faq-chip gold"><i class="fa-solid fa-road"></i> 6-Lane Expressway (2025)</span>
                    <span class="faq-chip gold"><i class="fa-solid fa-arrow-trend-up"></i> 25-35% YoY Appreciation Trend</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Item 7 -->
            <div class="faq-item" data-category="visit">
              <button class="faq-question" type="button" aria-expanded="false">
                <div class="faq-q-left">
                  <span class="faq-q-num">07</span>
                  <div class="faq-q-text-wrap">
                    <span class="faq-q-badge"><i class="fa-solid fa-car-side"></i> Guided Site Visit</span>
                    <span class="faq-q-title">Can I visit the site before booking a plot in Dholera?</span>
                  </div>
                </div>
                <div class="faq-icon"><i class="fa-solid fa-chevron-down"></i></div>
              </button>
              <div class="faq-answer">
                <div class="faq-answer-inner">
                  <p>
                    Yes, we arrange free guided site visits directly from Ahmedabad. You can inspect the ground progress, roads, ABCD building, and your chosen plot location in person. Just call or message us on WhatsApp to schedule your visit!
                  </p>
                  <div class="faq-visit-action">
                    <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp btn-sm whatsapp-pulse">
                      <i class="fa-brands fa-whatsapp"></i> <span>Book Free Site Visit on WhatsApp</span>
                    </a>
                    <a href="<?php echo $PHONE_TEL; ?>" class="btn btn-call btn-sm pulse-animation">
                      <i class="fa-solid fa-phone"></i> <span>Call: <?php echo htmlspecialchars($PHONE_DISPLAY); ?></span>
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         14. IN-DEPTH ONPAGE SEO CONTENT (OPTIMIZED FOR GOOGLE RANKING)
         ====================================================================== -->
  <section class="seo-content-section" id="seo-details">
    <div class="container">
      <!-- Top Guide Featured Banner -->
      <div class="seo-guide-hero">
        <div>
          <span class="section-tag" style="background: rgba(245, 158, 11, 0.2); color: var(--accent-gold); margin-bottom: 8px;">
            <i class="fa-solid fa-book-open"></i> Investor Knowledge Hub
          </span>
          <h2 class="seo-guide-title">Complete Guide to Dholera Property Investment & Plots for Sale</h2>
          <p class="seo-guide-desc">
            Looking to <strong>buy land in Dholera</strong>? <strong>Dholera Smart City plots</strong> represent one of the most lucrative real estate investment opportunities in modern India. Located in the Ahmedabad district of Gujarat, the <strong>Dholera SIR plots</strong> region is envisioned as a global manufacturing and smart industrial hub larger than Singapore.
          </p>
        </div>

        <div class="seo-metrics-box">
          <div class="seo-metric-row">
            <i class="fa-solid fa-chart-line"></i>
            <span><strong>25-35% YoY</strong> Capital Growth in Active Town Planning Zones</span>
          </div>
          <div class="seo-metric-row">
            <i class="fa-solid fa-microchip"></i>
            <span><strong>₹ 91,000 Cr+</strong> Tata Electronics Semiconductor Mega Fab</span>
          </div>
          <div class="seo-metric-row">
            <i class="fa-solid fa-road"></i>
            <span><strong>45 Mins</strong> Commute to Ahmedabad via 6-Lane Expressway</span>
          </div>
        </div>
      </div>

      <!-- 3-Column Topic Cards Grid -->
      <div class="seo-cards-grid">
        <!-- Card 1 -->
        <article class="seo-article-card">
          <span class="article-category-badge"><i class="fa-solid fa-house-chimney"></i> Residential Living</span>
          <h3 class="article-title">Why Invest in Dholera Residential Plots?</h3>
          <p class="article-text">
            The demand for <strong>Dholera residential plots</strong> is surging rapidly as infrastructure development reaches milestone stages. With self-sustaining amenities like continuous potable tap water, automated underground garbage chutes, 100% covered stormwater canals, and smart streetlighting, residential townships inside TP1 and TP2 are tailored for future-proof luxury living.
          </p>
          <div class="article-highlight-pill">
            <i class="fa-solid fa-circle-check"></i>
            <span>100% NA, Title Clear & Registry Ready</span>
          </div>
        </article>

        <!-- Card 2 -->
        <article class="seo-article-card">
          <span class="article-category-badge"><i class="fa-solid fa-industry"></i> Industrial Boom</span>
          <h3 class="article-title">Industrial Boom: Mayur Business Park &amp; Semiconductor Corridor</h3>
          <p class="article-text">
            With the establishment of India's first semiconductor fab by Tata Electronics (₹91,000 Cr+) and thoughtfully planned industrial projects like <strong>Mayur Business Park</strong> on the Fedra-Dhandhuka 4-Lane State Highway (227 NA unit-plan-passed plots from 327 to 5,912 sq. yds), <strong>Dholera industrial plots</strong> offer unparalleled connectivity, power, and logistics infrastructure.
          </p>
          <div class="article-highlight-pill">
            <i class="fa-solid fa-circle-check"></i>
            <span>0 KM 4-Lane State Highway &bull; 20 KM to Airport</span>
          </div>
        </article>

        <!-- Card 3 -->
        <article class="seo-article-card">
          <span class="article-category-badge"><i class="fa-solid fa-coins"></i> Valuation & Pricing</span>
          <h3 class="article-title">Understanding Dholera Plots Price & Value Drivers</h3>
          <p class="article-text">
            The current <strong>Dholera plots price</strong> provides an unmatched entry point for early-stage investors before the opening of the <strong>Dholera Greenfield International Airport</strong> and the Ahmedabad-Dholera Expressway. Compared to saturated metros, land in Dholera offers exponential appreciation potential over the next 3 to 7 years.
          </p>
          <div class="article-highlight-pill">
            <i class="fa-solid fa-circle-check"></i>
            <span>High ROI Corridor Backed by Govt.</span>
          </div>
        </article>
      </div>

      <!-- Property Comparison & Buying Guide Box (Targeted for Google Ranking) -->
      <div class="seo-buying-guide-box">
        <div class="row align-items-center g-4">
          <div class="col-lg-8">
            <h3 style="font-size: 1.35rem; font-weight: 800; color: #0f172a; margin-bottom: 10px;">
              <i class="fa-solid fa-map-location-dot text-gold"></i> Dholera Property for Sale: How to Buy Land in Dholera SIR
            </h3>
            <p style="font-size: 0.9rem; color: #475569; line-height: 1.6; margin-bottom: 12px;">
              Whether you are planning long-term <strong>Dholera land investment</strong> or searching for immediate-registry <strong>plots for sale in Dholera</strong>, our verified inventory covers prime sectors across <strong>TP1 &amp; TP2 Activation Zones</strong>. All properties come with pre-sanctioned Non-Agricultural (NA) zoning, clear title search reports, and complete mutation records. Compare transparent <strong>Dholera plots price</strong> options for residential villa plots and heavy manufacturing industrial plots with zero brokerage.
            </p>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
              <span class="badge bg-light text-dark border p-2" style="font-size:0.78rem; font-weight:600;"><i class="fa-solid fa-circle-check text-success"></i> 100% Pre-Sanctioned NA Clear Titles</span>
              <span class="badge bg-light text-dark border p-2" style="font-size:0.78rem; font-weight:600;"><i class="fa-solid fa-circle-check text-success"></i> Immediate Sub-Registrar Sale Deed</span>
              <span class="badge bg-light text-dark border p-2" style="font-size:0.78rem; font-weight:600;"><i class="fa-solid fa-circle-check text-success"></i> Transparent Dholera Plots Price</span>
              <span class="badge bg-light text-dark border p-2" style="font-size:0.78rem; font-weight:600;"><i class="fa-solid fa-circle-check text-success"></i> Free Guided Site Visit from Ahmedabad</span>
            </div>
          </div>
          <div class="col-lg-4 text-lg-end text-center">
            <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-gold btn-lg w-100" style="font-weight: 800; border-radius: 50px; padding: 12px 20px; font-size: 0.95rem;">
              <i class="fa-brands fa-whatsapp fa-lg"></i> Get Price List &amp; Map
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ======================================================================
         15. DEDICATED CONTACT US & INVESTOR DESK SECTION
         ====================================================================== -->
  <section class="dedicated-contact-section" id="contact">
    <div class="container">
      <div class="section-header text-center">
        <span class="contact-fresh-tag"><i class="fa-solid fa-headset"></i> DIRECT INVESTOR ADVISORY DESK</span>
        <h2 class="section-title">Connect with Our <span class="text-gold-gradient">Dholera SIR Experts</span></h2>
        <p class="section-subtitle">
          Get <strong>100% verified plot availability</strong>, latest <strong>2026 government NA rate sheets</strong>, and complete legal title deeds — or <strong>book your free guided on-ground site visit</strong> directly with our senior property advisors.
        </p>
        <div class="contact-header-pills">
          <span class="ch-pill"><i class="fa-solid fa-bolt text-gold"></i> 15-Min Instant Callback</span>
          <span class="ch-pill"><i class="fa-solid fa-file-circle-check text-emerald"></i> Official 2026 NA Rates</span>
          <span class="ch-pill"><i class="fa-solid fa-car-side text-blue"></i> Free Guided Site Visit</span>
          <span class="ch-pill"><i class="fa-solid fa-shield-halved text-purple"></i> 100% Clear Legal Titles</span>
        </div>
      </div>

      <div class="contact-section-grid">
        <!-- Left Column: Direct Contact Info & Office Desk -->
        <div class="contact-info-column">
          <div class="contact-info-header">
            <h3>Direct Contact Channels</h3>
            <p>Zero brokerage advisory for residential &amp; industrial plots across TP-1 &amp; TP-2 activation areas.</p>
          </div>

          <div class="contact-cards-list">
            <!-- Card 1: Phone -->
            <a href="<?php echo $PHONE_TEL; ?>" class="contact-card-item">
              <div class="contact-card-icon c-icon-phone"><i class="fa-solid fa-phone-volume"></i></div>
              <div class="contact-card-text">
                <span class="c-label">Direct Investor Hotline:</span>
                <strong class="c-val"><?php echo htmlspecialchars($PHONE_DISPLAY); ?></strong>
                <span class="c-sub">Mon - Sun: 8:00 AM to 9:00 PM (Instant Response)</span>
              </div>
              <div class="contact-card-arrow"><i class="fa-solid fa-chevron-right"></i></div>
            </a>

            <!-- Card 2: WhatsApp -->
            <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="contact-card-item">
              <div class="contact-card-icon c-icon-wa"><i class="fa-brands fa-whatsapp"></i></div>
              <div class="contact-card-text">
                <span class="c-label">Official WhatsApp Desk:</span>
                <strong class="c-val">Chat on WhatsApp (+91 <?php echo htmlspecialchars($PHONE_RAW); ?>)</strong>
                <span class="c-sub">Instant brochures, payment plans &amp; layout maps</span>
              </div>
              <div class="contact-card-arrow"><i class="fa-solid fa-chevron-right"></i></div>
            </a>

            <!-- Card 3: Site Office -->
            <div class="contact-card-item no-click">
              <div class="contact-card-icon c-icon-loc"><i class="fa-solid fa-location-dot"></i></div>
              <div class="contact-card-text">
                <span class="c-label">Site Office Location:</span>
                <strong class="c-val">TP-1 &amp; TP-2 Activation Zone, Dholera SIR</strong>
                <span class="c-sub">Near ABCD Building, Dholera, Gujarat 382455</span>
              </div>
            </div>

            <!-- Card 4: Site Tour -->
            <div class="contact-card-item no-click">
              <div class="contact-card-icon c-icon-tour"><i class="fa-solid fa-car-side"></i></div>
              <div class="contact-card-text">
                <span class="c-label">Free Guided Site Visits:</span>
                <strong class="c-val">Daily Tours from Ahmedabad &amp; Gandhinagar</strong>
                <span class="c-sub">Complimentary pick-up, physical plot inspection &amp; boundary check</span>
              </div>
            </div>
          </div>

          <!-- Trust Badges Strip -->
          <div class="contact-trust-strip">
            <div><i class="fa-solid fa-shield-halved"></i> 100% Legal Clear Titles</div>
            <div><i class="fa-solid fa-file-signature"></i> Instant Registry</div>
            <div><i class="fa-solid fa-handshake-simple"></i> Zero Brokerage</div>
          </div>
        </div>

        <!-- Right Column: Dedicated Contact Us Form -->
        <div class="contact-form-column">
          <div class="contact-form-container">
            <div class="contact-form-header">
              <span class="form-tag"><i class="fa-solid fa-envelope-open-text"></i> QUICK INQUIRY &amp; CALLBACK</span>
              <h3>Send Inquiry or Book Site Visit</h3>
              <p>Leave your verified contact details and our senior Dholera consultant will connect within 15 minutes.</p>
            </div>

            <form id="dedicatedContactForm" action="javascript:void(0);" class="dedicated-contact-form" data-minecrm-server="1" onsubmit="return handleDedicatedContactSubmit(event);" novalidate>
              <!-- Name & Mobile Row -->
              <div class="form-row-2">
                <div class="form-group">
                  <label for="dName"><i class="fa-solid fa-user"></i> Full Name <span class="req">*</span></label>
                  <input type="text" id="dName" name="name" class="form-ctrl" placeholder="e.g. Ramesh Patel" required autocomplete="name">
                  <div class="field-feedback" id="dNameFeedback"></div>
                </div>
                <div class="form-group">
                  <label for="dPhone"><i class="fa-solid fa-phone"></i> WhatsApp Mobile (+91) <span class="req">*</span></label>
                  <div class="phone-input-wrap">
                    <span class="country-prefix">+91</span>
                    <input type="tel" id="dPhone" name="phone" class="form-ctrl phone-ctrl" placeholder="10-digit Number (Starts 6-9)" pattern="[6-9][0-9]{9}" maxlength="10" required autocomplete="tel" title="Please enter a valid 10-digit Indian mobile number starting with 6, 7, 8 or 9">
                  </div>
                  <div class="field-feedback" id="dPhoneFeedback"></div>
                </div>
              </div>

              <!-- Email & Interest Row -->
              <div class="form-row-2">
                <div class="form-group">
                  <label for="dEmail"><i class="fa-solid fa-envelope"></i> Email Address (OTP Required) <span class="req">*</span></label>
                  <div class="contact-email-otp-wrap">
                    <input type="email" id="dEmail" name="email" class="form-ctrl contact-email-ctrl" placeholder="name@example.com" required autocomplete="email">
                    <button type="button" id="dSendOtpBtn" class="contact-otp-btn">Send OTP</button>
                  </div>
                  <div class="field-feedback" id="dOtpFeedback"></div>
                </div>
                <div class="form-group">
                  <label for="dInterest"><i class="fa-solid fa-city"></i> Plot Category <span class="req">*</span></label>
                  <select id="dInterest" name="interest" class="form-ctrl">
                    <option value="Residential Plots (Mayur Signature 2 @ Rojka)">Residential Plots (Mayur Signature 2 @ Rojka)</option>
                    <option value="Residential Plots (Mayur Swastik II @ Kamiyala)">Residential Plots (Mayur Swastik II @ Kamiyala)</option>
                    <option value="Industrial Manufacturing Plots">Industrial Manufacturing Plots</option>
                    <option value="Schedule Free Guided Site Visit from Ahmedabad">Schedule Free Guided Site Visit from Ahmedabad</option>
                    <option value="Request 2026 Price Sheet &amp; Layout Plan">Request 2026 Price Sheet &amp; Layout Plan</option>
                  </select>
                </div>
              </div>

              <!-- Email OTP Verification Row (Revealed after Send OTP) -->
              <div class="form-group" id="dOtpWrap" style="display: none;">
                <label for="dOtp"><i class="fa-solid fa-shield-halved"></i> Enter 6-Digit Email OTP <span class="req">*</span></label>
                <input type="text" id="dOtp" name="otp" class="form-ctrl contact-otp-input" placeholder="6-digit OTP sent to your email" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code">
              </div>

              <!-- Message / Requirement -->
              <div class="form-group">
                <label for="dMessage"><i class="fa-solid fa-comment-dots"></i> Specific Requirement / Questions <span class="opt">(Optional)</span></label>
                <textarea id="dMessage" name="message" class="form-ctrl textarea-ctrl" rows="3" placeholder="Tell us your preferred plot size (e.g. 150 sq.yd), budget, or when you wish to visit Dholera..."></textarea>
              </div>

              <div class="form-inline-banner" id="dFormBanner" style="display: none;"></div>

              <!-- Submit Button -->
              <button type="submit" class="btn btn-gold btn-lg w-100 btn-submit-contact" id="dSubmitBtn">
                <i class="fa-brands fa-whatsapp fa-lg"></i>
                <span>Send Inquiry &amp; Receive Details on WhatsApp</span>
              </button>

              <!-- Success Alert -->
              <div class="contact-success-alert" id="dFormSuccess" style="display: none;">
                <i class="fa-solid fa-circle-check fa-lg"></i>
                <div>
                  <strong>Inquiry Successfully Received &amp; Saved!</strong>
                  <span>Connecting to our senior Dholera advisory desk on WhatsApp...</span>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>