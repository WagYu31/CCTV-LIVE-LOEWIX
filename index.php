<?php
if (isset($_SERVER['HTTP_HOST']) && preg_match('/^face\.loewix\.com(?::\d+)?$/i', $_SERVER['HTTP_HOST'])) {
    header('Location: /facedetection/', true, 302);
    exit;
}
?><!DOCTYPE html>
<html lang="id" itemscope itemtype="https://schema.org/WebPage">

<head>
  <!-- Critical Resource Hints -->
  <link rel="dns-prefetch" href="//stream.denava.id">
  <link rel="dns-prefetch" href="//stream2.denava.id">
  <link rel="dns-prefetch" href="//stream.loewix.com">
  <!-- DNS prefetch akan di-update sesuai STREAM_BASE -->
  <link rel="dns-prefetch" href="//unpkg.com">
  <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
  <link rel="dns-prefetch" href="//www.googletagmanager.com">
  <link rel="dns-prefetch" href="//www.google-analytics.com">
  <link rel="dns-prefetch" href="//connect.facebook.net">
  <link rel="preconnect" href="//stream.denava.id" crossorigin>
  <link rel="preconnect" href="//stream2.denava.id" crossorigin>
  <link rel="preconnect" href="//stream.loewix.com" crossorigin>
  <!-- Preconnect akan di-update sesuai STREAM_BASE -->
  <link rel="preconnect" href="//api.open-meteo.com" crossorigin>
  <link rel="preconnect" href="//www.googletagmanager.com" crossorigin>
  <link rel="preconnect" href="//www.google-analytics.com" crossorigin>

  <!-- Prefetch untuk section yang sering dikunjungi -->
  <link rel="prefetch" href="#cctv" as="document">
  <link rel="prefetch" href="#peta" as="document">

  <!-- Essential Meta Tags -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <meta name="format-detection" content="telephone=no">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

  <!-- Midtrans Snap Payment Gateway SDK (Sandbox) -->
  <script type="text/javascript" src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="Mid-client-mGA7v04cXrux3KNF"></script>

  <!-- SEO Meta Tags -->
  <title>LOEWIX CCTV - Official Live Video Surveillance & Intelligent Monitoring Platform</title>
  <meta name="description" content="🔴 LIVE SURVEILLANCE: Official Loewix Security Systems live video monitoring grid. High-fidelity analytics, 4K Ultra HD streams, AI motion detection, and zero latency global endpoints.">
  <meta name="keywords" content="Loewix CCTV, Loewix Security Systems, Live Surveillance, Traffic Monitoring, AI Motion Detection, 4K Security Camera, Loewix Indonesia, Smart Surveillance, H.265 Streaming">
  <meta name="author" content="PT. LOEWIX INDONESIA">
  <meta name="publisher" content="LOEWIX Security Systems International">
  <meta name="robots" content="index, follow, max-snippet:150, max-image-preview:large, max-video-preview:30">
  <meta name="language" content="Indonesian, English">

  <!-- Open Graph Meta Tags -->
  <meta property="og:type" content="website">
  <meta property="og:title" content="LOEWIX CCTV - Official Live Video Surveillance Platform">
  <meta property="og:description" content="🔴 LIVE SURVEILLANCE: Official Loewix Security Systems live video monitoring grid. High-fidelity analytics, 4K Ultra HD streams, AI motion detection, and zero latency.">
  <meta property="og:url" content="https://www.loewixcctv.com/">
  <meta property="og:site_name" content="LOEWIX CCTV Security Systems">
  <meta property="og:image" content="https://www.loewixcctv.com/assets/image/logo-loewix.png">
  <meta property="og:image:secure_url" content="https://www.loewixcctv.com/assets/image/logo-loewix.png">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:alt" content="LOEWIX CCTV Security Systems - Intelligent Live Video Monitoring Platform">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:locale" content="id_ID">
  <meta property="og:locale:alternate" content="en_US">
  <meta property="article:author" content="PT. LOEWIX INDONESIA">
  <meta property="article:publisher" content="https://www.loewixcctv.com">

  <!-- Twitter Card Meta Tags -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="LOEWIX CCTV - Official Live Video Surveillance Platform">
  <meta name="twitter:description" content="🔴 LIVE SURVEILLANCE: Official Loewix Security Systems live video monitoring grid. High-fidelity analytics, 4K Ultra HD streams, AI motion detection, and zero latency.">
  <meta name="twitter:image" content="https://www.loewixcctv.com/assets/image/logo-loewix.png">
  <meta name="twitter:site" content="@LoewixCCTV">
  <meta name="twitter:creator" content="@LoewixSecurity">
  <meta name="twitter:domain" content="loewixcctv.com">

  <!-- LinkedIn Meta Tags -->
  <meta name="linkedin:owner" content="Dinas Komunikasi dan Informatika Kota Pematangsiantar">

  <!-- Additional Meta Tags for Better Social Media Sharing -->
  <meta name="application-name" content="PELINTAS CCTV">
  <meta name="apple-mobile-web-app-title" content="PELINTAS CCTV">
  <meta name="msapplication-TileImage" content="https://cctv.pematangsiantar.go.id/assets/image/logo-loewix.png">
  <meta name="msapplication-TileColor" content="#091650">

  <!-- Canonical URL -->
  <link rel="canonical" href="https://cctv.pematangsiantar.go.id/">

  <!-- Alternative Languages -->
  <link rel="alternate" href="https://cctv.pematangsiantar.go.id/" hreflang="id">
  <link rel="alternate" href="https://cctv.pematangsiantar.go.id/en/" hreflang="en">
  <link rel="alternate" href="https://cctv.pematangsiantar.go.id/" hreflang="x-default">

  <!-- Security & CSRF -->
  <meta name="csrf-token" content="aba4ad010a6d790eb62dd7fbf70a28b349c4a679476d0fb254c93e6e6c92124b">
  <meta name="security-nonce" content="yoE9kVwZ3muQRX/H9UUiLA==">

  <!-- Favicons & App Icons (Loewix Official) -->
  <link rel="icon" type="image/png" sizes="192x192" href="apple-touch-icon.png?v=3">
  <link rel="icon" type="image/png" sizes="32x32" href="assets/image/favicon-32x32.png?v=3">
  <link rel="icon" type="image/png" sizes="16x16" href="assets/image/favicon-16x16.png?v=3">
  <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=3">
  <link rel="shortcut icon" type="image/x-icon" href="favicon.ico?v=3">
  <link rel="manifest" href="assets/manifest.json">
  <meta name="theme-color" content="#091650">
  <meta name="msapplication-TileColor" content="#091650">
  <meta name="msapplication-config" content="/assets/browserconfig.xml">

  <!-- Google Tag Manager -->
  <script nonce="yoE9kVwZ3muQRX/H9UUiLA==">
    (function(w, d, s, l, i) {
      w[l] = w[l] || [];
      w[l].push({
        'gtm.start': new Date().getTime(),
        event: 'gtm.js'
      });
      var f = d.getElementsByTagName(s)[0],
        j = d.createElement(s),
        dl = l != 'dataLayer' ? '&l=' + l : '';
      j.async = true;
      j.src =
        'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
      f.parentNode.insertBefore(j, f);
    })(window, document, 'script', 'dataLayer', 'GTM-CCTV2025');
  </script>

  <!-- Google Analytics 4 (GA4) -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-CCTV2025PS" nonce="yoE9kVwZ3muQRX/H9UUiLA=="></script>
  <script nonce="yoE9kVwZ3muQRX/H9UUiLA==">
    window.dataLayer = window.dataLayer || [];

    function gtag() {
      dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'G-CCTV2025PS', {
      page_title: 'PELINTAS - CCTV Online Kota Pematangsiantar | Monitoring Lalu Lintas Real-time',
      page_location: 'https://cctv.pematangsiantar.go.id/',
      content_group1: 'Government Website',
      content_group2: 'CCTV Streaming',
      content_group3: 'Smart City',
      custom_map: {
        'dimension1': 'government_website',
        'dimension2': 'cctv_streaming',
        'dimension3': 'smart_city',
        'dimension4': 'pematangsiantar'
      },
      enhanced_ecommerce: true,
      send_page_view: true,
      anonymize_ip: true,
      site_speed_sample_rate: 100,
      allow_google_signals: true,
      allow_ad_personalization_signals: false
    });

    // Enhanced eCommerce tracking for government services
    gtag('event', 'page_view', {
      page_title: 'PELINTAS - CCTV Online Kota Pematangsiantar | Monitoring Lalu Lintas Real-time',
      page_location: 'https://cctv.pematangsiantar.go.id/',
      content_group1: 'Government Services',
      content_group2: 'Traffic Monitoring',
      content_group3: 'Smart City Initiative'
    });
  </script>

  <!-- Universal Analytics (Legacy Support) -->
  <script nonce="yoE9kVwZ3muQRX/H9UUiLA==">
    (function(i, s, o, g, r, a, m) {
      i['GoogleAnalyticsObject'] = r;
      i[r] = i[r] || function() {
        (i[r].q = i[r].q || []).push(arguments)
      }, i[r].l = 1 * new Date();
      a = s.createElement(o),
        m = s.getElementsByTagName(o)[0];
      a.async = 1;
      a.src = g;
      m.parentNode.insertBefore(a, m)
    })(window, document, 'script', 'https://www.google-analytics.com/analytics.js', 'ga');

    ga('create', 'UA-CCTV-2025', 'auto');
    ga('send', 'pageview');
    ga('set', 'dimension1', 'Government Website');
    ga('set', 'dimension2', 'CCTV Streaming');
    ga('set', 'dimension3', 'Smart City Initiative');
    ga('set', 'dimension4', 'Pematangsiantar');
  </script>

  <!-- Facebook Pixel -->
  <script nonce="yoE9kVwZ3muQRX/H9UUiLA==">
    ! function(f, b, e, v, n, t, s) {
      if (f.fbq) return;
      n = f.fbq = function() {
        n.callMethod ?
          n.callMethod.apply(n, arguments) : n.queue.push(arguments)
      };
      if (!f._fbq) f._fbq = n;
      n.push = n;
      n.loaded = !0;
      n.version = '2.0';
      n.queue = [];
      t = b.createElement(e);
      t.async = !0;
      t.src = v;
      s = b.getElementsByTagName(e)[0];
      s.parentNode.insertBefore(t, s)
    }(window, document, 'script',
      'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '1234567890123456');
    fbq('track', 'PageView');
    fbq('track', 'ViewContent', {
      content_type: 'government_service',
      content_ids: ['cctv_streaming'],
      content_name: 'CCTV Online Pematangsiantar'
    });
  </script>

  <!-- Microsoft Clarity -->
  <script type="text/javascript" nonce="yoE9kVwZ3muQRX/H9UUiLA==">
    (function(c, l, a, r, i, t, y) {
      c[a] = c[a] || function() {
        (c[a].q = c[a].q || []).push(arguments)
      };
      t = l.createElement(r);
      t.async = 1;
      t.src = "https://www.clarity.ms/tag/" + i;
      y = l.getElementsByTagName(r)[0];
      y.parentNode.insertBefore(t, y);
    })(window, document, "clarity", "script", "abcdef123456");
  </script>

  <!-- Hotjar Tracking Code -->
  <script nonce="yoE9kVwZ3muQRX/H9UUiLA==">
    (function(h, o, t, j, a, r) {
      h.hj = h.hj || function() {
        (h.hj.q = h.hj.q || []).push(arguments)
      };
      h._hjSettings = {
        hjid: 1234567,
        hjsv: 6
      };
      a = o.getElementsByTagName('head')[0];
      r = o.createElement('script');
      r.async = 1;
      r.src = t + h._hjSettings.hjid + j + h._hjSettings.hjsv;
      a.appendChild(r);
    })(window, document, 'https://static.hotjar.com/c/hotjar-', '.js?sv=');
  </script>

  <!-- JSON-LD Structured Data - Ultimate SEO -->
  <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": ["WebSite", "GovernmentService", "WebPage"],
      "name": "PELINTAS - CCTV Online Kota Pematangsiantar | Monitoring Lalu Lintas Real-time",
      "description": "🔴 LIVE: Pantau kondisi lalu lintas Kota Pematangsiantar secara real-time melalui 35+ CCTV online. Akses mudah, aman, dan terpercaya dari DISKOMINFO dengan teknologi streaming canggih. Monitoring 24/7 untuk keamanan dan kenyamanan warga.",
      "url": "https://cctv.pematangsiantar.go.id/",
      "potentialAction": {
        "@type": "SearchAction",
        "target": "https://cctv.pematangsiantar.go.id/search?q={search_term_string}",
        "query-input": "required name=search_term_string"
      },
      "provider": {
        "@type": "GovernmentOrganization",
        "name": "Dinas Komunikasi dan Informatika Kota Pematangsiantar",
        "alternateName": "DISKOMINFO Pematangsiantar",
        "url": "https://cctv.pematangsiantar.go.id/",
        "logo": {
          "@type": "ImageObject",
          "url": "https://cctv.pematangsiantar.go.id/assets/image/logo-loewix.png",
          "width": 300,
          "height": 100
        },
        "address": {
          "@type": "PostalAddress",
          "streetAddress": "Jl. W. R. Supratman No.4",
          "addressLocality": "Proklamasi",
          "addressRegion": "Sumatera Utara",
          "postalCode": "21145",
          "addressCountry": "ID"
        },
        "contactPoint": {
          "@type": "ContactPoint",
          "telephone": "+62-622-123456",
          "contactType": "customer service",
          "email": "diskominfo@pematangsiantar.go.id",
          "availableLanguage": ["id", "en"]
        }
      },
      "geo": {
        "@type": "GeoCoordinates",
        "latitude": 2.9586,
        "longitude": 99.0574      },
      "areaServed": {
        "@type": "City",
        "name": "Pematangsiantar",
        "containedInPlace": {
          "@type": "State",
          "name": "Sumatera Utara",
          "containedInPlace": {
            "@type": "Country",
            "name": "Indonesia"
          }
        }
      },
      "serviceType": "Traffic Monitoring",
      "serviceAudience": {
        "@type": "Audience",
        "audienceType": "Public",
        "geographicArea": {
          "@type": "City",
          "name": "Pematangsiantar"
        }
      },
      "availableChannel": {
        "@type": "ServiceChannel",
        "serviceUrl": "https://cctv.pematangsiantar.go.id/",
        "serviceType": "Online CCTV Monitoring",
        "availableLanguage": ["id", "en"]
      },
      "mainEntity": {
        "@type": "VideoObject",
        "name": "Live CCTV Stream Pematangsiantar Ultimate",
        "description": "Real-time traffic monitoring di Kota Pematangsiantar dengan teknologi streaming terdepan",
        "thumbnailUrl": "https://cctv.pematangsiantar.go.id/assets/image/logo-loewix.png",
        "uploadDate": "2026-07-29T21:06:49+08:00",
        "duration": "PT24H",
        "contentUrl": "https://cctv.pematangsiantar.go.id/#cctv",
        "embedUrl": "https://cctv.pematangsiantar.go.id/#cctv",
        "isLiveBroadcast": true,
        "publisher": {
          "@type": "GovernmentOrganization",
          "name": "Dinas Komunikasi dan Informatika Kota Pematangsiantar",
          "logo": {
            "@type": "ImageObject",
            "url": "https://cctv.pematangsiantar.go.id/assets/image/logo-loewix.png"
          }
        }
      },
      "audience": {
        "@type": "Audience",
        "audienceType": "Citizens and Visitors"
      },
      "isAccessibleForFree": true,
      "inLanguage": ["id", "en"]
    }
  </script>

  <!-- Organization Schema -->
  <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "GovernmentOrganization",
      "name": "Dinas Komunikasi dan Informatika Kota Pematangsiantar",
      "alternateName": "DISKOMINFO Pematangsiantar",
      "url": "https://cctv.pematangsiantar.go.id/",
      "logo": {
        "@type": "ImageObject",
        "url": "https://cctv.pematangsiantar.go.id/assets/image/logo-loewix.png",
        "width": 300,
        "height": 100
      },
      "contactPoint": {
        "@type": "ContactPoint",
        "telephone": "+62-622-123456",
        "contactType": "public services",
        "email": "diskominfo@pematangsiantar.go.id",
        "areaServed": "Pematangsiantar",
        "availableLanguage": ["id", "en"]
      },
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "Jl. W. R. Supratman No.4",
        "addressLocality": "Proklamasi",
        "addressRegion": "Sumatera Utara",
        "postalCode": "21145",
        "addressCountry": "ID"
      },
      "areaServed": {
        "@type": "City",
        "name": "Pematangsiantar"
      },
      "department": {
        "@type": "GovernmentOrganization",
        "name": "Dinas Komunikasi dan Informatika",
        "alternateName": "DISKOMINFO"
      },
      "foundingDate": "2001",
      "knowsAbout": [
        "Smart City Technology",
        "Traffic Monitoring Systems",
        "CCTV Surveillance",
        "Information Technology",
        "Digital Government Services"
      ],
      "memberOf": {
        "@type": "GovernmentOrganization",
        "name": "Pemerintah Kota Pematangsiantar"
      }
    }
  </script>

  <!-- BreadcrumbList Schema -->
  <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [{
          "@type": "ListItem",
          "position": 1,
          "name": "Beranda",
          "item": "https://cctv.pematangsiantar.go.id/"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "CCTV Online",
          "item": "https://cctv.pematangsiantar.go.id/#cctv"
        },
        {
          "@type": "ListItem",
          "position": 3,
          "name": "Peta Lokasi",
          "item": "https://cctv.pematangsiantar.go.id/#peta"
        },
        {
          "@type": "ListItem",
          "position": 4,
          "name": "WiFi Publik",
          "item": "https://cctv.pematangsiantar.go.id/#wifi"
        }
      ]
    }
  </script>

  <!-- Additional Meta for Enhanced Indexing -->
  <meta name="subject" content="CCTV Traffic Monitoring System">
  <meta name="rating" content="General">
  <meta name="distribution" content="Global">
  <meta name="coverage" content="Worldwide">
  <meta name="target" content="all">
  <meta name="HandheldFriendly" content="True">
  <meta name="MobileOptimized" content="320">
  <meta name="apple-mobile-web-app-title" content="CCTV Siantar">
  <meta name="application-name" content="CCTV Pematangsiantar">
  <meta name="msapplication-tooltip" content="CCTV Online Pematangsiantar">
  <meta name="msapplication-starturl" content="/">
  <meta name="msapplication-task" content="name=CCTV Online;action-uri=/;icon-uri=/assets/image/favicon-32x32.png">
  <meta name="msapplication-task" content="name=Peta CCTV;action-uri=/#peta;icon-uri=/assets/image/favicon-32x32.png">
  <meta name="msapplication-task" content="name=WiFi Publik;action-uri=/#wifi;icon-uri=/assets/image/favicon-32x32.png">

  <!-- Performance Monitoring -->
  <script nonce="yoE9kVwZ3muQRX/H9UUiLA==">
    window.PERFORMANCE_START = performance.now();
    window.NONCE = 'yoE9kVwZ3muQRX/H9UUiLA==';
    window.CSRF_TOKEN = 'aba4ad010a6d790eb62dd7fbf70a28b349c4a679476d0fb254c93e6e6c92124b';
    window.ASSET_BASE = "/assets";
    window.GSC_INTEGRATION = true;
    window.ANALYTICS_ACTIVE = true;
  </script>

  <!-- Web Vitals Tracking -->
  <script nonce="yoE9kVwZ3muQRX/H9UUiLA==">
    // Web Vitals tracking for GSC
    function sendToGoogleAnalytics({
      name,
      delta,
      value,
      id
    }) {
      gtag('event', name, {
        event_category: 'Web Vitals',
        event_label: id,
        value: Math.round(name === 'CLS' ? delta * 1000 : delta),
        non_interaction: true,
        custom_parameter: 'ultimate_gsc_version'
      });
    }

    // Load Web Vitals library
    (function() {
      const script = document.createElement('script');
      script.src = 'https://unpkg.com/web-vitals@3/dist/web-vitals.iife.js';
      script.onload = function() {
        webVitals.getCLS(sendToGoogleAnalytics);
        webVitals.getFID(sendToGoogleAnalytics);
        webVitals.getFCP(sendToGoogleAnalytics);
        webVitals.getLCP(sendToGoogleAnalytics);
        webVitals.getTTFB(sendToGoogleAnalytics);
      };
      document.head.appendChild(script);
    })();
  </script>

  <!-- Instant Auth State Detector (Zero FOUC & Immediate View State) -->
  <script>
    (function() {
      try {
        var user = localStorage.getItem('loewix_user');
        if (user) {
          var parsed = JSON.parse(user);
          if (parsed && parsed.id) {
            document.documentElement.classList.add('user-logged-in');
          } else {
            document.documentElement.classList.add('user-logged-out');
          }
        } else {
          document.documentElement.classList.add('user-logged-out');
        }
      } catch(e) {
        document.documentElement.classList.add('user-logged-out');
      }
    })();
  </script>

  <!-- Premium Enterprise Fonts (Plus Jakarta Sans, Outfit, Space Grotesk) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  
  <!-- Modular Loewix VMS Core Stylesheet -->
  <link rel="stylesheet" href="assets/css/vms_core.css?v=4.0.3">

  <!-- Tactical Industrial / Brutalist Telemetry Form Styling -->
  <style>
    .reg-pricing-section {
      background: rgba(8, 16, 36, 0.9) !important;
      border: 1px solid rgba(56, 189, 248, 0.35) !important;
      border-radius: 12px !important;
      padding: 14px !important;
      margin-bottom: 18px !important;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45), inset 0 0 12px rgba(56, 189, 248, 0.05) !important;
      backdrop-filter: blur(10px) !important;
    }

    .reg-cycle-toggle-wrapper {
      display: flex !important;
      background: rgba(3, 7, 18, 0.9) !important;
      border: 1px solid rgba(255, 255, 255, 0.12) !important;
      border-radius: 8px !important;
      padding: 3px !important;
      margin-bottom: 12px !important;
      gap: 4px !important;
    }

    .reg-cycle-btn {
      flex: 1 !important;
      border: 1px solid transparent !important;
      background: transparent !important;
      color: #94a3b8 !important;
      font-size: 11px !important;
      font-weight: 700 !important;
      font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif !important;
      padding: 8px 6px !important;
      border-radius: 6px !important;
      cursor: pointer !important;
      transition: all 0.2s ease !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      gap: 6px !important;
      text-transform: uppercase !important;
      letter-spacing: 0.4px !important;
    }

    .reg-cycle-btn:hover {
      color: #ffffff !important;
      background: rgba(255, 255, 255, 0.05) !important;
    }

    .reg-cycle-btn.active {
      background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%) !important;
      border-color: #38bdf8 !important;
      color: #ffffff !important;
      box-shadow: 0 2px 10px rgba(2, 132, 199, 0.5) !important;
    }

    .reg-cycle-badge {
      font-size: 9px !important;
      background: #10b981 !important;
      color: #ffffff !important;
      padding: 2px 6px !important;
      border-radius: 4px !important;
      font-weight: 800 !important;
      letter-spacing: 0.3px !important;
      text-transform: uppercase !important;
    }

    .reg-plan-cards-grid {
      display: grid !important;
      grid-template-columns: repeat(3, 1fr) !important;
      gap: 8px !important;
      margin-bottom: 12px !important;
    }

    .reg-plan-card {
      background: rgba(15, 23, 42, 0.8) !important;
      border: 1.5px solid rgba(255, 255, 255, 0.12) !important;
      border-radius: 8px !important;
      padding: 12px 6px 10px 6px !important;
      text-align: center !important;
      cursor: pointer !important;
      transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
      position: relative !important;
      display: flex !important;
      flex-direction: column !important;
      justify-content: center !important;
      align-items: center !important;
    }

    .reg-plan-card:hover {
      border-color: rgba(56, 189, 248, 0.6) !important;
      background: rgba(15, 23, 42, 1) !important;
      transform: translateY(-2px) !important;
    }

    .reg-plan-card.active {
      border-color: #38bdf8 !important;
      background: rgba(2, 132, 199, 0.18) !important;
      box-shadow: 0 0 14px rgba(56, 189, 248, 0.35), inset 0 0 8px rgba(56, 189, 248, 0.1) !important;
    }

    .reg-plan-tag {
      position: absolute !important;
      top: -8px !important;
      left: 50% !important;
      transform: translateX(-50%) !important;
      background: linear-gradient(135deg, #f59e0b, #d97706) !important;
      color: #ffffff !important;
      font-size: 8px !important;
      font-weight: 800 !important;
      padding: 2px 6px !important;
      border-radius: 4px !important;
      white-space: nowrap !important;
      text-transform: uppercase !important;
      letter-spacing: 0.5px !important;
      box-shadow: 0 2px 6px rgba(245, 158, 11, 0.5) !important;
    }

    .reg-plan-title {
      font-size: 11px !important;
      font-weight: 800 !important;
      color: #ffffff !important;
      text-transform: uppercase !important;
      letter-spacing: 0.4px !important;
      margin-bottom: 2px !important;
      line-height: 1.2 !important;
    }

    .reg-plan-cctv {
      font-size: 10px !important;
      color: #38bdf8 !important;
      font-weight: 700 !important;
      font-family: 'Space Grotesk', monospace !important;
      margin-bottom: 4px !important;
    }

    .reg-plan-price {
      font-size: 10px !important;
      font-weight: 800 !important;
      font-family: 'Space Grotesk', monospace !important;
      color: #34d399 !important;
      line-height: 1.2 !important;
    }

    .reg-order-summary {
      background: rgba(3, 7, 18, 0.85) !important;
      border: 1px dashed rgba(56, 189, 248, 0.35) !important;
      border-radius: 6px !important;
      padding: 8px 12px !important;
      display: flex !important;
      align-items: center !important;
      justify-content: space-between !important;
      font-size: 11px !important;
    }

    .reg-summary-desc {
      color: #cbd5e1 !important;
      font-size: 11px !important;
    }

    .reg-summary-total {
      font-size: 14px !important;
      font-weight: 800 !important;
      font-family: 'Space Grotesk', monospace !important;
      color: #34d399 !important;
    }
  </style>

<!-- Critical CSS: blocking links (preload+onload tidak menerapkan style tanpa JS; subfolder butuh path yang benar) -->
  <link rel="stylesheet" href="assets/bootstarp/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/super-classes.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/animate.css">
  <link rel="stylesheet" href="assets/css/mobile.css">
  <link rel="preload" href="assets/js/jquery-3.6.0.min.js" as="script">
  <link rel="preload" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" as="style" crossorigin>
  <link rel="preload" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js" as="script" crossorigin>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin>

  <!-- Three.js for 3D Cyber Particle Mesh -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css"
    integrity="sha512-xodZBNTC5n17Xt2atTPuE1HxjVMSvLVW9ocqUKLsCC5CXdbqCmblAshOMAS6/keqq/sMZMZ19scR4PsZChSR7A=="
    crossorigin="">

  <!-- ===== OPTIMIZED HLS.js CDN LOADING - INSTANT PLAYBACK ===== -->
  <!-- Preconnect to CDN for faster connection -->
  <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
  <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">

  <!-- Preload HLS.js with highest priority for instant availability -->
  <link rel="modulepreload" href="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js" crossorigin>

  <!-- Load HLS.js with specific version for stability and performance -->
  <script
    src="https://cdn.jsdelivr.net/npm/hls.js@1.5.20/dist/hls.min.js"
    crossorigin="anonymous">
  </script>

  <!-- Fallback to older version if latest fails -->
  <script>
    window.Hls || document.write('<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"><\/script>');
  </script>
  <!-- ===== END OPTIMIZED HLS.js LOADING ===== -->
</head>

<body>
  <!-- Google Tag Manager (noscript) -->
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-CCTV2025"
      height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>

  <!-- Facebook Pixel (noscript) -->
  <noscript><img height="1" width="1" style="display:none"
      src="https://www.facebook.com/tr?id=1234567890123456&ev=PageView&noscript=1" /></noscript>

  <!-- ===== CINEMATIC 3D ENTERPRISE SPLIT-STAGE PORTAL ===== -->
  <div id="loewix-login-gate" style="display: none;">
    
    <!-- Close / Back to CCTV Button -->
    <button type="button" class="gate-close-btn" onclick="showDashboardView()" title="Kembali ke Live CCTV">
      <i class="fas fa-times"></i>
    </button>
    
    <!-- 3D Three.js Interactive Particle Canvas -->
    <canvas id="gate-3d-canvas"></canvas>

    <!-- LEFT: 56% Cinematic Surveillance Intelligence Showcase -->
    <div class="gate-stage-left">
      <div class="gate-stage-grid"></div>

      <!-- Top Row -->
      <div class="stage-brand-header">
        <img src="assets/image/logo-loewix-white.png" alt="Loewix CCTV" class="stage-brand-logo">
        <div class="stage-live-badge">
          <span class="stage-live-dot"></span> LIVE NETWORK • 128 NODES
        </div>
      </div>

      <!-- Center Hero Statement -->
      <div class="stage-hero-center">
        <div class="stage-tag-badge">
          <i class="fas fa-shield-alt"></i> Enterprise Surveillance Suite
        </div>
        <h1 class="stage-hero-title">
          Pusat Kendali Pengawasan CCTV &amp; AI Telemetri Cerdas.
        </h1>
        <p class="stage-hero-desc">
          Akses jaringan live streaming CCTV multi-saluran dengan enkripsi 256-bit tingkat enterprise, transmisi ultra low-latency H.265/WebRTC, dan manajemen hak akses terpusat.
        </p>

        <!-- 3D Cinematic Hardware Showcase -->
        <div class="stage-hardware-hero" id="stage3dHeroBox">
          <div class="hardware-stage-visual">
            <div class="hardware-pedestal-platform"></div>
            <img src="assets/image/loewix_hero_cctv_camera.png" alt="Loewix Enterprise CCTV Hardware Fleet" class="hardware-camera-img" id="cctv3dModelImg">
          </div>
          <div class="hardware-stage-content">
            <div class="hardware-badge-row">
              <span class="hardware-badge-main"><i class="fas fa-shield-alt mr-1"></i> HARDWARE FLEET</span>
              <span class="hardware-badge-ai"><span class="pulse-dot"></span> SMART AI 4K</span>
            </div>
            <div class="hardware-title">Ekosistem Pengawasan Presisi Loewix</div>
            <p class="hardware-desc">
              Sensor optik Sony STARVIS™ Ultra HD, Starlight Color Night Vision, dan housing aluminium IP67 anti-cuaca.
            </p>
            <div class="hardware-specs-pills">
              <span class="spec-pill"><i class="fas fa-bolt text-warning"></i> 4K UHD</span>
              <span class="spec-pill"><i class="fas fa-shield-alt text-info"></i> IP67 Weatherproof</span>
              <span class="spec-pill"><i class="fas fa-eye text-success"></i> Night Vision</span>
            </div>
          </div>
        </div>

        <!-- 4 Enterprise Capabilities Bento Grid with 3D Tilt -->
        <div class="stage-features-grid">
          <!-- Card 1: Low Latency -->
          <div class="stage-feature-card" data-tilt>
            <div class="feature-card-top">
              <div class="feature-icon-pill feature-icon-cyan">
                <i class="fas fa-bolt"></i>
              </div>
              <span class="feature-micro-badge">&lt; 120ms WebRTC</span>
            </div>
            <div class="feature-card-title">Streaming Ultra Cepat</div>
            <p class="feature-card-desc">Transmisi live video instan tanpa jeda dengan protokol WebRTC &amp; HLS teroptimasi.</p>
          </div>

          <!-- Card 2: Military Grade Security -->
          <div class="stage-feature-card" data-tilt>
            <div class="feature-card-top">
              <div class="feature-icon-pill feature-icon-green">
                <i class="fas fa-shield-halved"></i>
              </div>
              <span class="feature-micro-badge">TLS 1.3 256-Bit</span>
            </div>
            <div class="feature-card-title">Enkripsi End-to-End</div>
            <p class="feature-card-desc">Keamanan data setara standar perbankan dengan sertifikasi ISO 27001.</p>
          </div>

          <!-- Card 3: AI Vision -->
          <div class="stage-feature-card" data-tilt>
            <div class="feature-card-top">
              <div class="feature-icon-pill feature-icon-purple">
                <i class="fas fa-brain"></i>
              </div>
              <span class="feature-micro-badge">AI Vision Engine</span>
            </div>
            <div class="feature-card-title">Deteksi Cerdas &amp; AI</div>
            <p class="feature-card-desc">Pengenalan gerak manusia, pelat nomor kendaraan, dan notifikasi anomali.</p>
          </div>

          <!-- Card 4: Multi-Branch Fleet -->
          <div class="stage-feature-card" data-tilt>
            <div class="feature-card-top">
              <div class="feature-icon-pill feature-icon-amber">
                <i class="fas fa-network-wired"></i>
              </div>
              <span class="feature-micro-badge">128+ Channels</span>
            </div>
            <div class="feature-card-title">Pusat Kendali Terpadu</div>
            <p class="feature-card-desc">Manajemen ratusan titik lokasi kamera dalam satu portal terpusat.</p>
          </div>
        </div>
      </div>

      <!-- Footer Bar -->
      <div class="stage-footer-bar">
        <span><i class="far fa-copyright mr-1"></i> Copyright © Gravitti Technology 2026. All Rights Reserved.</span>
        <span><i class="fas fa-shield-alt text-info mr-1"></i> ISO 27001 Certified System</span>
      </div>
    </div>

    <!-- RIGHT: 44% Luxury Authentication Dock -->
    <div class="gate-stage-right">
      <div class="gate-auth-box">
        
        <!-- Mobile Logo (shown only on small screens) -->
        <div class="gate-mobile-logo">
          <img src="assets/image/logo-loewix-white.png" alt="Loewix CCTV" style="height: 38px;">
        </div>

        <div class="gate-auth-header-block">
          <div class="gate-auth-tag" id="gate-auth-tag-text">
            SELAMAT DATANG
          </div>
          <h2 class="gate-auth-heading" id="gate-auth-title-text">
            Masuk ke Akun Anda
          </h2>
          <p class="gate-auth-subtext" id="gate-auth-sub-text">
            Masukkan email dan kata sandi akun Anda untuk membuka portal sistem pemantauan.
          </p>
        </div>

        <!-- 1. LOGIN FORM -->
        <form id="formGateLogin" onsubmit="submitGateLogin(event)">
          <div class="auth-field-group">
            <div class="auth-field-label">
              <span><i class="fas fa-envelope text-info mr-1"></i> Email Bisnis / Akun</span>
              <span style="font-size: 10.5px; color: #64748b;">Enterprise ID</span>
            </div>
            <div class="auth-input-wrapper">
              <input type="email" id="gate-login-email" class="auth-input-control" placeholder="nama@perusahaan.com" required autocomplete="email" autofocus>
              <i class="fas fa-at auth-input-icon"></i>
            </div>
          </div>

          <div class="auth-field-group">
            <div class="auth-field-label">
              <span><i class="fas fa-lock text-info mr-1"></i> Kata Sandi</span>
              <span style="font-size: 11px; color: #38bdf8; cursor: pointer; text-decoration: underline;" onclick="switchGateAuthMode('forgot')">Lupa sandi?</span>
            </div>
            <div class="auth-input-wrapper">
              <input type="password" id="gate-login-password" class="auth-input-control" placeholder="Masukkan kata sandi" required autocomplete="current-password">
              <i class="fas fa-key auth-input-icon"></i>
              <button type="button" class="auth-pwd-toggle" onclick="toggleGatePasswordVisibility('gate-login-password', 'gate-toggle-pwd')" title="Lihat / Sembunyikan Password">
                <i class="fas fa-eye" id="gate-toggle-pwd"></i>
              </button>
            </div>
          </div>

          <div class="auth-remember-row">
            <label class="auth-custom-check">
              <input type="checkbox" id="remember-session" checked>
              <span>Ingat sesi di perangkat ini</span>
            </label>
          </div>

          <button type="submit" id="btn-gate-submit" class="auth-submit-btn">
            <span>MASUK KE SISTEM MONITORING</span>
            <i class="fas fa-arrow-right"></i>
          </button>

          <div class="text-center mt-3 mb-2" style="font-size: 11.5px; color: #94a3b8;">
            Belum memiliki akun? <a href="javascript:void(0)" class="auth-toggle-link" onclick="switchGateAuthMode('register')">Daftar Akun Baru Sekarang</a>
          </div>

          <div class="auth-card-footer">
            <span><i class="fas fa-lock text-success mr-1"></i> 256-Bit SSL/TLS Encrypted</span>
            <span><i class="fas fa-server text-info mr-1"></i> Node: ID-JKT-01</span>
          </div>
        </form>

        <!-- 2. FORGOT PASSWORD FORM -->
        <form id="formGateForgot" onsubmit="submitGateForgot(event)" style="display: none;">
          <div class="auth-field-group">
            <div class="auth-field-label">
              <span><i class="fas fa-envelope text-warning mr-1"></i> Email Terdaftar</span>
            </div>
            <div class="auth-input-wrapper">
              <input type="email" id="gate-forgot-email" class="auth-input-control" placeholder="admin@perusahaan.com" required autocomplete="email">
              <i class="fas fa-at auth-input-icon"></i>
            </div>
          </div>

          <button type="submit" id="btn-gate-forgot-submit" class="auth-submit-btn" style="background: linear-gradient(135deg, #f59e0b, #d97706); box-shadow: 0 4px 14px rgba(245, 158, 11, 0.4);">
            <span>KIRIM KODE OTP RESET</span>
            <i class="fas fa-paper-plane"></i>
          </button>

          <div class="text-center mt-3" style="font-size: 11.5px; color: #94a3b8;">
            Ingat kata sandi? <a href="javascript:void(0)" class="auth-toggle-link" onclick="switchGateAuthMode('login')">Kembali ke Login</a>
          </div>
        </form>

        <!-- 3. RESET PASSWORD FORM (OTP VERIFICATION) -->
        <form id="formGateReset" onsubmit="submitGateReset(event)" style="display: none;">
          <input type="hidden" id="gate-reset-email">
          
          <div class="auth-field-group">
            <div class="auth-field-label">
              <span><i class="fas fa-shield-alt text-warning mr-1"></i> Kode OTP Verifikasi (6 Digit)</span>
            </div>
            <div class="auth-input-wrapper">
              <input type="text" id="gate-reset-otp" class="auth-input-control" placeholder="123456" maxlength="6" required style="letter-spacing: 4px; font-family: monospace; font-size: 16px;">
              <i class="fas fa-key auth-input-icon"></i>
            </div>
          </div>

          <div class="auth-field-group">
            <div class="auth-field-label">
              <span><i class="fas fa-lock text-info mr-1"></i> Kata Sandi Baru</span>
            </div>
            <div class="auth-input-wrapper">
              <input type="password" id="gate-reset-password" class="auth-input-control" placeholder="Min. 6 Karakter" required autocomplete="new-password">
              <i class="fas fa-lock auth-input-icon"></i>
            </div>
          </div>

          <div class="auth-field-group">
            <div class="auth-field-label">
              <span><i class="fas fa-check-circle text-info mr-1"></i> Konfirmasi Kata Sandi Baru</span>
            </div>
            <div class="auth-input-wrapper">
              <input type="password" id="gate-reset-confirm-password" class="auth-input-control" placeholder="Ulangi kata sandi baru" required autocomplete="new-password">
              <i class="fas fa-check auth-input-icon"></i>
            </div>
          </div>

          <button type="submit" id="btn-gate-reset-submit" class="auth-submit-btn" style="background: linear-gradient(135deg, #10b981, #059669); box-shadow: 0 4px 14px rgba(16, 185, 129, 0.4);">
            <span>SIMPAN KATA SANDI BARU</span>
            <i class="fas fa-save"></i>
          </button>

          <div class="text-center mt-3" style="font-size: 11.5px; color: #94a3b8;">
            Batal? <a href="javascript:void(0)" class="auth-toggle-link" onclick="switchGateAuthMode('login')">Kembali ke Login</a>
          </div>
        </form>

        <!-- 4. REGISTRATION FORM -->
        <form id="formGateRegister" onsubmit="submitGateRegister(event)" style="display: none;">
          
          <!-- Tactical Telemetry Package Selector -->
          <div class="reg-pricing-section">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span style="font-size: 10.5px; font-weight: 800; color: #38bdf8; font-family: 'Space Grotesk', monospace; text-transform: uppercase; letter-spacing: 0.8px;">
                <i class="fas fa-microchip text-info mr-1"></i> [ CCTV_STREAM_TIER // SELECT ]
              </span>
              <span style="font-size: 9.5px; color: #64748b; font-family: monospace;">INSTANT PROVISIONING</span>
            </div>

            <!-- Billing Cycle Switcher (Bulanan vs Tahunan) -->
            <div class="reg-cycle-toggle-wrapper">
              <button type="button" class="reg-cycle-btn" id="reg-cycle-monthly" onclick="selectRegistrationCycle('monthly')">
                <i class="fas fa-calendar-alt"></i> BULANAN
              </button>
              <button type="button" class="reg-cycle-btn active" id="reg-cycle-annual" onclick="selectRegistrationCycle('annual')">
                <i class="fas fa-bolt"></i> TAHUNAN <span class="reg-cycle-badge">HEMAT 2 BLN</span>
              </button>
            </div>

            <!-- 3 Plan Cards -->
            <div class="reg-plan-cards-grid">
              <!-- Starter 4 CCTV -->
              <div class="reg-plan-card" data-plan="starter_4" onclick="selectRegistrationPlan('starter_4')">
                <div class="reg-plan-title">Starter</div>
                <div class="reg-plan-cctv">4 CCTV</div>
                <div class="reg-plan-price" id="price-tag-starter">Rp 1.490.000/thn</div>
              </div>

              <!-- Business Pro 10 CCTV (Default) -->
              <div class="reg-plan-card active" data-plan="business_10" onclick="selectRegistrationPlan('business_10')">
                <div class="reg-plan-tag">POPULER</div>
                <div class="reg-plan-title">Business Pro</div>
                <div class="reg-plan-cctv">10 CCTV</div>
                <div class="reg-plan-price" id="price-tag-business">Rp 2.990.000/thn</div>
              </div>

              <!-- Enterprise 20 CCTV -->
              <div class="reg-plan-card" data-plan="enterprise_20" onclick="selectRegistrationPlan('enterprise_20')">
                <div class="reg-plan-title">Enterprise</div>
                <div class="reg-plan-cctv">20 CCTV</div>
                <div class="reg-plan-price" id="price-tag-enterprise">Rp 5.490.000/thn</div>
              </div>
            </div>

            <!-- Order Summary -->
            <div class="reg-order-summary">
              <div class="reg-summary-desc" id="reg-summary-text">
                <strong style="color: #ffffff;">Business Pro</strong> (10 CCTV) &bull; Periode 1 Tahun
              </div>
              <div class="text-right">
                <div style="font-size: 8.5px; color: #94a3b8; font-family: monospace; text-transform: uppercase;">TOTAL (INC. PPN 11%)</div>
                <div class="reg-summary-total" id="reg-summary-total">Rp 3.318.900</div>
              </div>
            </div>
          </div>

          <div class="auth-field-group">
            <div class="auth-field-label">
              <span><i class="fas fa-building text-info mr-1"></i> Nama Lengkap / Perusahaan</span>
            </div>
            <div class="auth-input-wrapper">
              <input type="text" id="gate-reg-name" class="auth-input-control" placeholder="Contoh: PT. Loewix Solusi" required autocomplete="name">
              <i class="fas fa-user auth-input-icon"></i>
            </div>
          </div>

          <div class="auth-field-group">
            <div class="auth-field-label">
              <span><i class="fas fa-envelope text-info mr-1"></i> Email Bisnis / Akun</span>
            </div>
            <div class="auth-input-wrapper">
              <input type="email" id="gate-reg-email" class="auth-input-control" placeholder="admin@perusahaan.com" required autocomplete="email">
              <i class="fas fa-at auth-input-icon"></i>
            </div>
          </div>

          <div class="row" style="margin-left: -5px; margin-right: -5px;">
            <div class="col-6" style="padding-left: 5px; padding-right: 5px;">
              <div class="auth-field-group">
                <div class="auth-field-label">
                  <span><i class="fas fa-phone text-info mr-1"></i> No. WhatsApp</span>
                </div>
                <div class="auth-input-wrapper">
                  <input type="tel" id="gate-reg-phone" class="auth-input-control" placeholder="08123456789" required autocomplete="tel">
                  <i class="fas fa-phone-alt auth-input-icon"></i>
                </div>
              </div>
            </div>
            <div class="col-6" style="padding-left: 5px; padding-right: 5px;">
              <div class="auth-field-group">
                <div class="auth-field-label">
                  <span><i class="fas fa-map-marker-alt text-info mr-1"></i> Wilayah / Kota</span>
                </div>
                <div class="auth-input-wrapper">
                  <select id="gate-reg-city" class="auth-input-control" style="cursor: pointer;">
                    <option value="siantar" selected>Pematangsiantar</option>
                    <option value="jakarta">Jakarta</option>
                    <option value="medan">Medan</option>
                    <option value="surabaya">Surabaya</option>
                    <option value="bali">Bali</option>
                    <option value="bandung">Bandung</option>
                  </select>
                  <i class="fas fa-globe auth-input-icon"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="row" style="margin-left: -5px; margin-right: -5px;">
            <div class="col-6" style="padding-left: 5px; padding-right: 5px;">
              <div class="auth-field-group">
                <div class="auth-field-label">
                  <span><i class="fas fa-lock text-info mr-1"></i> Kata Sandi</span>
                </div>
                <div class="auth-input-wrapper">
                  <input type="password" id="gate-reg-password" class="auth-input-control" placeholder="Min. 6 Karakter" required autocomplete="new-password">
                  <i class="fas fa-key auth-input-icon"></i>
                  <button type="button" class="auth-pwd-toggle" onclick="toggleGatePasswordVisibility('gate-reg-password', 'gate-toggle-reg-pwd')" title="Lihat / Sembunyikan Password">
                    <i class="fas fa-eye" id="gate-toggle-reg-pwd"></i>
                  </button>
                </div>
              </div>
            </div>
            <div class="col-6" style="padding-left: 5px; padding-right: 5px;">
              <div class="auth-field-group">
                <div class="auth-field-label">
                  <span><i class="fas fa-check-double text-info mr-1"></i> Ulangi Sandi</span>
                </div>
                <div class="auth-input-wrapper">
                  <input type="password" id="gate-reg-confirm-password" class="auth-input-control" placeholder="Konfirmasi sandi" required autocomplete="new-password">
                  <i class="fas fa-shield-alt auth-input-icon"></i>
                  <button type="button" class="auth-pwd-toggle" onclick="toggleGatePasswordVisibility('gate-reg-confirm-password', 'gate-toggle-reg-confirm-pwd')" title="Lihat / Sembunyikan Password">
                    <i class="fas fa-eye" id="gate-toggle-reg-confirm-pwd"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <button type="submit" id="btn-gate-reg-submit" class="auth-submit-btn" style="background: linear-gradient(135deg, #0284c7, #0369a1); box-shadow: 0 4px 16px rgba(2, 132, 199, 0.45);">
            <span>DAFTAR & BAYAR SEKARANG</span>
            <i class="fas fa-arrow-right"></i>
          </button>

          <div class="text-center mt-3 mb-2" style="font-size: 11.5px; color: #94a3b8;">
            Sudah memiliki akun? <a href="javascript:void(0)" class="auth-toggle-link" onclick="switchGateAuthMode('login')">Masuk ke Akun Anda</a>
          </div>

          <div class="auth-card-footer">
            <span><i class="fas fa-lock text-success mr-1"></i> Midtrans Secure 256-bit</span>
            <span><i class="fas fa-bolt text-info mr-1"></i> Instant Active</span>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ===== MAIN DASHBOARD APPLICATION WRAPPER ===== -->
  <div id="main-app-content" style="display: block;">

  <!-- Banner Section [HIDDEN] -->
  <div class="header-and-banner-con w-100" style="display: none !important;">
    <div class="header-and-banner-inner-con overlay-content">
      <section class="banner-main-con">
        <div class="container">
          <div class="banner-con">
            <div class="row align-items-center">
              <div
                class="col-lg-6 col-12 d-flex justify-content-center flex-column banner-main-left-con">
                <div class="banner-left-con wow slideInLeft">
                  <!-- Live Status Pill -->
                  <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(56, 189, 248, 0.12); border: 1px solid rgba(56, 189, 248, 0.35); padding: 6px 16px; border-radius: 30px; margin-bottom: 20px; font-size: 13px; font-weight: 600; color: #38bdf8; backdrop-filter: blur(8px);">
                    <span style="width: 8px; height: 8px; background: #00ff66; border-radius: 50%; display: inline-block; box-shadow: 0 0 10px #00ff66;"></span>
                    LOEWIX ENTERPRISE SURVEILLANCE PLATFORM
                  </div>
                  <div class="banner-heading">
                    <h1 style="font-size: 3.4rem; line-height: 1.12; font-weight: 800; margin-bottom: 18px; letter-spacing: -0.5px; color: #ffffff;">World Wide CCTV Monitoring</h1>
                  </div>
                  <div class="banner-content">
                    <p class="col-lg-11 pl-0 pr-0" style="font-size: 1.15rem; line-height: 1.6; color: rgba(255, 255, 255, 0.85); font-weight: 400; margin-bottom: 28px;">
                      Advanced surveillance systems for a safer world. High-fidelity analytics, global scale, zero latency.
                    </p>
                  </div>
                  <div class="banner-btn" style="display: flex; gap: 14px; flex-wrap: wrap; align-items: center;">
                    <a href="#cctv" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: #000; font-weight: 800; padding: 14px 34px; border-radius: 30px; font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px; border: none; box-shadow: 0 10px 25px rgba(245, 158, 11, 0.4); transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                      <i class="fas fa-play" style="font-size: 12px;"></i> Watch Live Stream
                    </a>
                    <a href="#peta" style="background: rgba(255,255,255,0.1); color: #ffffff; font-weight: 600; padding: 13px 26px; border-radius: 30px; font-size: 0.95rem; border: 1px solid rgba(255,255,255,0.25); backdrop-filter: blur(8px); transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                      <i class="fas fa-map-marked-alt" style="font-size: 14px; color: #38bdf8;"></i> Explore Network Map
                    </a>
                  </div>
                </div>
              </div>
              <div class="col-lg-6 col-12 text-center">
                <div class="banner-right-con wow slideInRight" style="position: relative; display: flex; justify-content: center; align-items: center;">
                  <figure class="mb-0" style="position: relative; display: inline-block; max-width: 100%;">
                    <img
                      src="assets/image/loewix_hero_cctv_camera.png?v=9"
                      alt="Loewix Official Security Cameras"
                      class="img-fluid"
                      style="max-width: 95%; max-height: 420px; width: auto; height: auto; filter: drop-shadow(0 20px 40px rgba(0, 102, 255, 0.25)); transition: all 0.5s ease;"
                      loading="eager" />
                  </figure>
                </div>
              </div>
            </div>

            <!-- Loewix 3 Feature Cards Grid (Stitch Style) [HIDDEN] -->
            <div class="row mt-5 pt-3" style="display: none !important;">
              <div class="col-lg-4 col-md-4 col-12 mb-3">
                <div style="background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 16px; padding: 22px 20px; backdrop-filter: blur(12px); transition: transform 0.3s ease, border-color 0.3s ease; height: 100%;" onmouseover="this.style.transform='translateY(-5px)'; this.style.borderColor='rgba(56, 189, 248, 0.5)';" onmouseout="this.style.transform='none'; this.style.borderColor='rgba(255, 255, 255, 0.15)';">
                  <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 10px;">
                    <div style="width: 44px; height: 44px; background: rgba(245, 158, 11, 0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #f59e0b; font-size: 20px;">
                      <i class="fas fa-globe"></i>
                    </div>
                    <h4 style="color: #ffffff; font-weight: 700; font-size: 1.1rem; margin: 0;">Global Coverage</h4>
                  </div>
                  <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; line-height: 1.5; margin: 0;">Real-time video access across multi-region enterprise surveillance endpoints.</p>
                </div>
              </div>

              <div class="col-lg-4 col-md-4 col-12 mb-3">
                <div style="background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 16px; padding: 22px 20px; backdrop-filter: blur(12px); transition: transform 0.3s ease, border-color 0.3s ease; height: 100%;" onmouseover="this.style.transform='translateY(-5px)'; this.style.borderColor='rgba(56, 189, 248, 0.5)';" onmouseout="this.style.transform='none'; this.style.borderColor='rgba(255, 255, 255, 0.15)';">
                  <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 10px;">
                    <div style="width: 44px; height: 44px; background: rgba(56, 189, 248, 0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #38bdf8; font-size: 20px;">
                      <i class="fas fa-robot"></i>
                    </div>
                    <h4 style="color: #ffffff; font-weight: 700; font-size: 1.1rem; margin: 0;">AI Analytics</h4>
                  </div>
                  <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; line-height: 1.5; margin: 0;">Advanced threat detection, vehicle counting, and predictive insights.</p>
                </div>
              </div>

              <div class="col-lg-4 col-md-4 col-12 mb-3">
                <div style="background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 16px; padding: 22px 20px; backdrop-filter: blur(12px); transition: transform 0.3s ease, border-color 0.3s ease; height: 100%;" onmouseover="this.style.transform='translateY(-5px)'; this.style.borderColor='rgba(56, 189, 248, 0.5)';" onmouseout="this.style.transform='none'; this.style.borderColor='rgba(255, 255, 255, 0.15)';">
                  <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 10px;">
                    <div style="width: 44px; height: 44px; background: rgba(16, 185, 129, 0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #10b981; font-size: 20px;">
                      <i class="fas fa-eye"></i>
                    </div>
                    <h4 style="color: #ffffff; font-weight: 700; font-size: 1.1rem; margin: 0;">Ultra HD Clarity</h4>
                  </div>
                  <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; line-height: 1.5; margin: 0;">Crystal-clear 4K streams with H.265 compression in any lighting condition.</p>
                </div>
              </div>
            </div>
            <!-- End Loewix Feature Cards Grid -->
          </div>
        </div>
      </section>
    </div>
  </div>

  <!--lokasi_map-section [HIDDEN]-->
  <section id="peta" style="display: none !important;">
    <div class="form-main-con dots-left-img">
      <div class="container overlay-content">
        <div class="form-title-con text-center wow slideInLeft">
          <h5 style="color: #38bdf8; letter-spacing: 2px; text-transform: uppercase; font-weight: 700;">LOEWIX GLOBAL NETWORK MAP</h5>
          <h2 style="font-size: 2.2rem; font-weight: 800; color: #ffffff; margin-top: 8px;">
            <img
              src="assets/image/icon-cctv.png"
              alt="Loewix CCTV Icon"
              class="icon"
              height="50"
              width="50" style="margin-right: 10px;" />
            Interactive Endpoint Map
          </h2>
          <!-- Map Lokasi CCTV -->
          <div class="Pricing-box-con">
            <div
              style="
                  overflow: hidden;
                  border-radius: 16px;
                  box-shadow: 0 15px 30px rgba(0, 0, 0, 0.25);
                  border: 1px solid rgba(255,255,255,0.1);
                ">
              <div
                id="map"
                class="Pricing-box-img text-center"
                style="height: 550px; position: relative; z-index: 1"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!--lokasi_map-section-->

  <!-- CCTV Section -->
  <section id="cctv" style="padding-top: 0;">
    
    <!-- Unified VMS Master Sticky Header Bar (Clean 2-Row Master Deck) -->
    <header class="cctv-vms-command-center" id="cctv-filter-toolbar">
      
      <!-- Top Row: Brand Logo, Search Bar, Filters & User Account -->
      <div class="vms-bar-top">
        
        <!-- Left: Brand Logo + Search Input + Filters Group -->
        <div class="vms-brand-search-group">
          <!-- Brand Logo -->
          <a href="index.html" class="vms-brand-logo" title="LOEWIX Enterprise CCTV">
            <img src="assets/image/logo-loewix-white.png" alt="LOEWIX CCTV" style="height: 28px; width: auto;">
          </a>

          <div class="vms-header-divider"></div>
          
          <!-- Search Box -->
          <div class="vms-search-box" id="vms-search-box-wrap">
            <i class="fas fa-search vms-search-icon"></i>
            <input
              type="text"
              id="cctv-search-input"
              class="vms-search-input"
              placeholder="Cari CCTV / lokasi..."
              autocomplete="off" />
            <span class="vms-search-spinner" id="cctv-search-loading">
              <i class="fas fa-spinner fa-spin"></i>
            </span>
            <button
              type="button"
              class="vms-search-clear-btn"
              id="cctv-search-clear"
              aria-label="Clear search">
              <i class="fas fa-times"></i>
            </button>
            <div class="cctv-search-results vms-search-dropdown" id="cctv-search-results"></div>
          </div>

          <div class="vms-header-divider d-none d-md-block"></div>

          <!-- Filter Selects Group -->
          <div class="vms-select-group">
            <div class="vms-select-item" title="Filter Wilayah">
              <i class="fas fa-map-marker-alt"></i>
              <select class="vms-custom-select" id="filter-city" onchange="changeGlobalCity(this.value)">
                <option value="all" selected>Semua Wilayah</option>
                <option value="siantar">Pematangsiantar</option>
                <option value="jakarta">DKI Jakarta</option>
                <option value="medan">Kota Medan</option>
                <option value="bandung">Kota Bandung</option>
                <option value="bali">Bali / Denpasar</option>
              </select>
            </div>

            <div class="vms-select-item" title="Filter Platform">
              <i class="fas fa-server"></i>
              <select class="vms-custom-select" id="filter-platform">
                <option value="all">Platform: Semua</option>
                <option value="mediamtx">MediaMTX</option>
                <option value="ipcamlive">IPCamLive</option>
              </select>
            </div>

            <div class="vms-select-item" title="Filter Status">
              <i class="fas fa-circle-notch"></i>
              <select class="vms-custom-select" id="filter-status">
                <option value="all">Status: Semua</option>
                <option value="online">Online</option>
                <option value="offline">Offline</option>
              </select>
            </div>

            <div class="vms-select-item" title="Urutan CCTV">
              <i class="fas fa-sort-amount-down"></i>
              <select class="vms-custom-select" id="filter-sort">
                <option value="default">Urutan: Default</option>
                <option value="name-asc">Nama A-Z</option>
                <option value="name-desc">Nama Z-A</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Right: Dark Mode Toggle & User Auth Area -->
        <div class="vms-actions-deck ml-auto">
          <button id="dark-mode-toggle" class="btn btn-sm text-white vms-darkmode-btn" title="Toggle Dark Mode">
            <i class="fas fa-moon" id="dark-mode-icon"></i>
          </button>

          <div id="nav-user-area" class="d-flex align-items-center" style="gap: 5px;">
            <button class="btn btn-sm" onclick="showLoginGateView()" style="background: linear-gradient(135deg, #00d2ff, #0066ff); border: none; font-weight: 700; border-radius: 20px; padding: 4px 14px; color: #fff; box-shadow: 0 4px 12px rgba(0, 102, 255, 0.4); text-transform: uppercase; font-size: 11px; letter-spacing: 0.5px;">
              <i class="fas fa-sign-in-alt mr-1"></i> LOGIN
            </button>
          </div>
        </div>

      </div>

      <!-- Bottom Row: Tool Actions + Matrix View (Left) & Telemetry Cluster (Right) -->
      <div class="vms-bar-bottom">
        
        <!-- Left: Tool Actions (Refresh, Devices, Encode) + Matrix Layout Buttons -->
        <div class="d-flex align-items-center flex-nowrap" style="gap: 8px; flex-shrink: 0;">
          <button class="vms-refresh-all-btn vms-tool-btn" id="vms-btn-refresh-all" onclick="refreshAllVMSCCTV()" title="Segarkan & Hubungkan Ulang Semua Kamera CCTV di Layar">
            <i class="fas fa-rotate"></i> <span>Refresh ALL</span>
          </button>

          <button class="vms-devices-action-btn vms-tool-btn" onclick="toggleVMSDeviceSidebar()" title="Buka Daftar Kamera (Devices)">
            <i class="fas fa-video"></i> <span>Devices</span>
          </button>

          <button class="vms-encode-action-btn vms-tool-btn" onclick="openEncodeModal(1)" title="Buka Menu Encode (Stream & Compression Settings)">
            <i class="fas fa-sliders-h"></i> <span>Encode</span>
          </button>

          <div class="vms-header-divider"></div>

          <!-- Matrix Layout Buttons -->
          <div class="vms-layout-cluster">
            <span class="vms-layout-label">
              <i class="fas fa-th"></i> VIEW MATRIX:
            </span>
            <div class="vms-layout-matrix-buttons">
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(1)" data-layout="1" title="1 Kamera per baris"><i class="far fa-square"></i><span>1</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(2)" data-layout="2" title="2 Kamera per baris"><i class="fas fa-columns"></i><span>2</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(4)" data-layout="4" title="4 Kamera per baris"><i class="fas fa-th-large"></i><span>4</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(6)" data-layout="6" title="6 Kamera per baris"><i class="fas fa-th"></i><span>6</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(8)" data-layout="8" title="8 Kamera per baris"><i class="fas fa-border-all"></i><span>8</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(9)" data-layout="9" title="9 Kamera per baris"><i class="fas fa-grip-horizontal"></i><span>9</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(16)" data-layout="16" title="16 Kamera per baris"><span>16</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(25)" data-layout="25" title="25 Kamera per baris"><span>25</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(36)" data-layout="36" title="36 Kamera per baris"><span>36</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(64)" data-layout="64" title="64 Kamera per baris"><span>64</span></button>
              <button class="vms-layout-btn vms-matrix-btn" onclick="changeGridLayout(128)" data-layout="128" title="128 Kamera per baris"><span>128</span></button>
              <button class="vms-layout-btn vms-matrix-btn vms-fs-btn" onclick="toggleVMSFullscreen()" title="Fullscreen Matrix"><i class="fas fa-expand"></i></button>
            </div>
          </div>
        </div>

        <!-- Right: VMS Telemetry & Stream Quality Toggle & Clock -->
        <div class="vms-telemetry-cluster ml-auto">
          <div class="vms-telemetry-badge status-online" title="Surveillance Core Status">
            <span class="pulse-dot"></span>
            <span>VMS ONLINE</span>
          </div>
          <div class="vms-telemetry-badge speed-badge d-none d-sm-inline-flex" title="Bandwidth Siaran Live Real-Time">
            <i class="fas fa-gauge-high text-info speed-pulse-icon"></i>
            <span>SPEED: <strong id="vms-net-speed" class="text-white">0.0 Mbps</strong></span>
          </div>
          <div class="vms-telemetry-badge ping-badge d-none d-md-inline-flex" title="Latensi Jaringan Gateway">
            <span class="net-ping-dot"></span>
            <span id="vms-net-ping">14 ms</span>
          </div>
          <div class="vms-telemetry-badge codec-badge d-none d-md-inline-flex" onclick="openEncodeModal(1)" style="cursor: pointer;" title="Klik untuk Pengaturan Encode (H.265 / Bitrate / FPS)">
            <i class="fas fa-bolt text-warning mr-1"></i>
            <span>H.265</span>
          </div>
          <button id="global-quality-btn" class="vms-quality-toggle-pill is-sd" onclick="toggleGlobalStreamQuality()" title="Ganti Kualitas Semua CCTV (SD / HD)">
            <i class="fas fa-sliders-h"></i>
            <span>Kualitas: <strong id="global-quality-text">SD</strong></span>
          </button>
          <div class="vms-telemetry-badge clock-badge d-none d-xl-inline-flex" id="vms-live-clock" title="Waktu Server Real-Time">
            --:--:-- WIB
          </div>
        </div>

      </div>

      <div id="active-filters" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
    </header>

    <div class="Pricing-con dots-left-img" style="padding-top: 10px;">
      <div class="container-fluid px-xl-5 px-lg-4 px-md-3 px-2 overlay-content">
        <!-- Overlay untuk Pop-up -->
        <div id="popupOverlay" onclick="closeTrafficPopup()"></div>

        <!-- ===== MODAL PENGATURAN KAMERA RTSP / IP (CUSTOM OVERLAY) ===== -->
        <div id="cameraConfigModal" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.85); z-index: 999999; align-items: center; justify-content: center; backdrop-filter: blur(6px); pointer-events: auto;">
          <div style="background: #0f172a; color: #fff; width: 92%; max-width: 520px; border: 1px solid #334155; border-radius: 16px; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7); pointer-events: auto; position: relative;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #1e293b; padding-bottom: 14px;">
              <h5 id="camModalTitle" style="color: #20bf6b; font-weight: 700; margin: 0; font-size: 18px;"><i class="fas fa-video"></i> Konfigurasi IP / RTSP Kamera</h5>
              <button type="button" onclick="closeCameraConfigModal()" style="background: transparent; border: none; color: #94a3b8; font-size: 24px; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            <form id="camConfigForm" onsubmit="event.preventDefault(); saveCameraConfig();">
              <input type="hidden" id="cam-id">
              <div style="margin-bottom: 16px;">
                <label style="font-size: 13px; color: #94a3b8; font-weight: 600; display: block; margin-bottom: 6px;">Nama Kamera / Lokasi:</label>
                <input type="text" id="cam-title" style="width: 100%; background: #1e293b; color: #ffffff; border: 1px solid #475569; border-radius: 8px; padding: 10px 14px; font-size: 14px; outline: none; pointer-events: auto;" placeholder="Contoh: Simpang Dewa Ruci - Kuta Bali" required>
              </div>
              <div style="margin-bottom: 16px;">
                <label style="font-size: 13px; color: #94a3b8; font-weight: 600; display: block; margin-bottom: 6px;">Wilayah / Kota:</label>
                <select id="cam-city" style="width: 100%; background: #1e293b; color: #ffffff; border: 1px solid #475569; border-radius: 8px; padding: 10px 14px; font-size: 14px; outline: none; pointer-events: auto;">
                  <option value="siantar" style="color:#111;">Pematangsiantar</option>
                  <option value="jakarta" style="color:#111;">DKI Jakarta</option>
                  <option value="medan" style="color:#111;">Kota Medan</option>
                  <option value="bandung" style="color:#111;">Kota Bandung</option>
                  <option value="bali" style="color:#111;">Bali / Denpasar</option>
                </select>
              </div>
              <div style="margin-bottom: 16px;">
                <label style="font-size: 13px; color: #94a3b8; font-weight: 600; display: block; margin-bottom: 6px;">Stream Path / RTSP Stream ID / HLS URL:</label>
                <input type="text" id="cam-stream-path" style="width: 100%; background: #1e293b; color: #ffffff; border: 1px solid #475569; border-radius: 8px; padding: 10px 14px; font-size: 14px; outline: none; pointer-events: auto;" placeholder="Contoh: cam_bali_1 atau rtsp://admin:pass@IP:554/stream1" required>
                <small style="font-size: 11px; color: #94a3b8; display: block; margin-top: 4px;">Gunakan Stream Path MediaMTX (contoh: <code>cam_bali_1</code>), HLS URL (<code>.m3u8</code>), atau IPCamLive. <em>Catatan: Browser tidak bisa putar <code>rtsp://</code> langsung tanpa MediaMTX/IPCamLive gateway.</em></small>
              </div>
              <div style="display: flex; gap: 12px; margin-bottom: 20px;">
                <div style="flex: 1;">
                  <label style="font-size: 13px; color: #94a3b8; font-weight: 600; display: block; margin-bottom: 6px;">Latitude GPS:</label>
                  <input type="text" id="cam-lat" style="width: 100%; background: #1e293b; color: #ffffff; border: 1px solid #475569; border-radius: 8px; padding: 10px 14px; font-size: 14px; outline: none; pointer-events: auto;" placeholder="-8.7188">
                </div>
                <div style="flex: 1;">
                  <label style="font-size: 13px; color: #94a3b8; font-weight: 600; display: block; margin-bottom: 6px;">Longitude GPS:</label>
                  <input type="text" id="cam-lng" style="width: 100%; background: #1e293b; color: #ffffff; border: 1px solid #475569; border-radius: 8px; padding: 10px 14px; font-size: 14px; outline: none; pointer-events: auto;" placeholder="115.1783">
                </div>
              </div>
              <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #1e293b; padding-top: 16px;">
                <button type="button" onclick="closeCameraConfigModal()" style="background: #334155; color: #fff; border: none; border-radius: 8px; padding: 8px 18px; font-size: 14px; cursor: pointer;">Batal</button>
                <button type="submit" style="background: #20bf6b; color: #fff; border: none; border-radius: 8px; padding: 8px 20px; font-size: 14px; font-weight: 600; cursor: pointer;"><i class="fas fa-save"></i> Simpan Konfigurasi</button>
              </div>
            </form>
          </div>
        </div>

        <!-- ===== MODAL ENCODE PENGATURAN CCTV (XM / JFTECH / LOEWIX DVR ENCODE INTERFACE) ===== -->
        <div id="cameraEncodeModal" class="vms-encode-modal-overlay" style="display: none;">
          <div class="vms-encode-window">
            
            <!-- Title Bar -->
            <div class="vms-encode-titlebar">
              <div class="vms-encode-title">
                <i class="fas fa-microchip text-info mr-2"></i>
                <span>Encode</span>
              </div>
              <button type="button" class="vms-encode-close-btn" onclick="closeEncodeModal()" title="Tutup">&times;</button>
            </div>

            <!-- Window Body -->
            <div class="vms-encode-body">
              
              <!-- Top Channel Selector Row -->
              <div class="vms-encode-row align-items-center mb-3">
                <label class="vms-encode-label">Channel</label>
                <div style="flex: 1; max-width: 200px;">
                  <select id="encode-channel" class="vms-encode-select" onchange="loadChannelEncodeConfig(this.value)">
                    <option value="1">1</option>
                    <option value="2">2</option>
                    <option value="3">3</option>
                    <option value="4">4</option>
                    <option value="5">5</option>
                    <option value="6">6</option>
                    <option value="7">7</option>
                    <option value="8">8</option>
                    <option value="9">9</option>
                    <option value="16">16</option>
                  </select>
                </div>
              </div>

              <!-- Main vs Extra Stream Dual Columns Grid -->
              <div class="vms-encode-grid">
                
                <!-- Stream Column Headers -->
                <div class="vms-encode-header-row">
                  <div></div>
                  <div class="vms-encode-stream-header">Main Stream</div>
                  <div class="vms-encode-stream-header">Extra Stream</div>
                </div>

                <!-- Row 1: Compression -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">Compression</div>
                  <div>
                    <select id="enc-main-compression" class="vms-encode-select" onchange="onMainResolutionOrCompressionChange()">
                      <option value="H.265" selected>H.265</option>
                      <option value="H.264">H.264</option>
                      <option value="H.265+">H.265+</option>
                      <option value="H.265AI">H.265AI</option>
                      <option value="H.265X">H.265X</option>
                    </select>
                  </div>
                  <div>
                    <select id="enc-extra-compression" class="vms-encode-select" onchange="updateEncodeTelemetryFromUI()">
                      <option value="Extra Stream" selected>Extra Stream</option>
                      <option value="H.265">H.265</option>
                      <option value="H.264">H.264</option>
                    </select>
                  </div>
                </div>

                <!-- Row 2: Resolution -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">Resolution</div>
                  <div>
                    <select id="enc-main-resolution" class="vms-encode-select" onchange="onMainResolutionOrCompressionChange()">
                      <option value="6M" selected>6M</option>
                      <option value="4K">4K</option>
                      <option value="5M">5M</option>
                      <option value="4M">4M</option>
                      <option value="3M">3M</option>
                      <option value="1080P">1080P</option>
                      <option value="720P">720P</option>
                    </select>
                  </div>
                  <div>
                    <select id="enc-extra-resolution" class="vms-encode-select" onchange="onExtraResolutionChange()">
                      <option value="HD1" selected>HD1</option>
                      <option value="D1">D1</option>
                      <option value="CIF">CIF</option>
                      <option value="QVGA">QVGA</option>
                    </select>
                  </div>
                </div>

                <!-- Row 3: Frame Rate(FPS) -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">Frame Rate(FPS)</div>
                  <div>
                    <select id="enc-main-fps" class="vms-encode-select" onchange="updateEncodeTelemetryFromUI()">
                      <option value="20" selected>20</option>
                      <option value="25">25</option>
                      <option value="30">30</option>
                      <option value="15">15</option>
                      <option value="12">12</option>
                      <option value="10">10</option>
                    </select>
                  </div>
                  <div>
                    <select id="enc-extra-fps" class="vms-encode-select" onchange="updateEncodeTelemetryFromUI()">
                      <option value="20" selected>20</option>
                      <option value="25">25</option>
                      <option value="30">30</option>
                      <option value="15">15</option>
                      <option value="12">12</option>
                      <option value="10">10</option>
                    </select>
                  </div>
                </div>

                <!-- Row 4: Bit Rate Type -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">Bit Rate Type</div>
                  <div>
                    <select id="enc-main-bitrate-type" class="vms-encode-select">
                      <option value="VBR" selected>VBR</option>
                      <option value="CBR">CBR</option>
                    </select>
                  </div>
                  <div>
                    <select id="enc-extra-bitrate-type" class="vms-encode-select">
                      <option value="VBR" selected>VBR</option>
                      <option value="CBR">CBR</option>
                    </select>
                  </div>
                </div>

                <!-- Row 5: Quality -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">Quality</div>
                  <div>
                    <select id="enc-main-quality" class="vms-encode-select" onchange="onMainResolutionOrCompressionChange()">
                      <option value="high" selected>high</option>
                      <option value="best">best</option>
                      <option value="better">better</option>
                      <option value="good">good</option>
                      <option value="middle">middle</option>
                      <option value="low">low</option>
                      <option value="lowest">lowest</option>
                    </select>
                  </div>
                  <div>
                    <select id="enc-extra-quality" class="vms-encode-select" onchange="updateEncodeTelemetryFromUI()">
                      <option value="high" selected>high</option>
                      <option value="best">best</option>
                      <option value="better">better</option>
                      <option value="good">good</option>
                      <option value="middle">middle</option>
                      <option value="low">low</option>
                      <option value="lowest">lowest</option>
                    </select>
                  </div>
                </div>

                <!-- Row 6: Bit Rate(Kb/S) -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">Bit Rate(Kb/S)</div>
                  <div>
                    <input type="number" id="enc-main-bitrate" class="vms-encode-input" value="3316" oninput="updateEncodeTelemetryFromUI()">
                  </div>
                  <div>
                    <input type="number" id="enc-extra-bitrate" class="vms-encode-input" value="552" oninput="updateEncodeTelemetryFromUI()">
                  </div>
                </div>

                <!-- Row 7: I Frame Interval -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">I Frame Interval</div>
                  <div>
                    <select id="enc-main-iframe" class="vms-encode-select">
                      <option value="2" selected>2</option>
                      <option value="1">1</option>
                      <option value="3">3</option>
                      <option value="4">4</option>
                      <option value="5">5</option>
                      <option value="6">6</option>
                    </select>
                  </div>
                  <div>
                    <select id="enc-extra-iframe" class="vms-encode-select">
                      <option value="2" selected>2</option>
                      <option value="1">1</option>
                      <option value="3">3</option>
                      <option value="4">4</option>
                      <option value="5">5</option>
                      <option value="6">6</option>
                    </select>
                  </div>
                </div>

                <!-- Row 8: Video/Audio -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">Video/Audio</div>
                  <div class="d-flex align-items-center" style="gap: 14px;">
                    <label class="vms-encode-check"><input type="checkbox" id="enc-main-video" checked> <span>Video</span></label>
                    <label class="vms-encode-check"><input type="checkbox" id="enc-main-audio" checked> <span>Audio</span></label>
                  </div>
                  <div class="d-flex align-items-center" style="gap: 14px;">
                    <label class="vms-encode-check"><input type="checkbox" id="enc-extra-video" checked> <span>Video</span></label>
                    <label class="vms-encode-check"><input type="checkbox" id="enc-extra-audio" checked> <span>Audio</span></label>
                  </div>
                </div>

                <!-- Row 9: Smart Encode -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">Smart Encode</div>
                  <div>
                    <select id="enc-main-smart" class="vms-encode-select" onchange="onMainResolutionOrCompressionChange()">
                      <option value="H.265AI" selected>H.265AI</option>
                      <option value="H.265+">H.265+</option>
                      <option value="H.265X">H.265X</option>
                      <option value="H.264+">H.264+</option>
                      <option value="Off">Off</option>
                    </select>
                  </div>
                  <div>
                    <select id="enc-extra-smart" class="vms-encode-select">
                      <option value="H.265AI" selected>H.265AI</option>
                      <option value="H.265+">H.265+</option>
                      <option value="H.265X">H.265X</option>
                      <option value="H.264+">H.264+</option>
                      <option value="Off">Off</option>
                    </select>
                  </div>
                </div>

                <!-- Row 10: Display Mode / Aspect Ratio -->
                <div class="vms-encode-param-row">
                  <div class="vms-encode-param-name">Display Mode</div>
                  <div>
                    <select id="enc-main-displaymode" class="vms-encode-select">
                      <option value="cover" selected>Full Layar (Fill 16:9 - Tanpa Bar Hitam)</option>
                      <option value="contain">Original Aspect Ratio (Fit 4:3)</option>
                    </select>
                  </div>
                  <div>
                    <select id="enc-extra-displaymode" class="vms-encode-select">
                      <option value="cover" selected>Full Layar (Fill 16:9 - Tanpa Bar Hitam)</option>
                      <option value="contain">Original Aspect Ratio (Fit 4:3)</option>
                    </select>
                  </div>
                </div>

              </div>

              <!-- Advanced Drawer (Collapsible) -->
              <div id="vms-encode-advanced-drawer" style="display: none; margin-top: 14px; padding: 12px; background: rgba(0,0,0,0.35); border: 1px dashed rgba(56, 189, 248, 0.35); border-radius: 6px;">
                <div style="font-size: 11.5px; font-weight: 700; color: #38bdf8; margin-bottom: 8px;">
                  <i class="fas fa-cogs mr-1"></i> Advanced Stream & Compression Parameters
                </div>
                <div class="row">
                  <div class="col-md-6 mb-2">
                    <label style="font-size: 11px; color: #94a3b8; display: block; margin-bottom: 4px;">Audio Codec Format:</label>
                    <select id="enc-adv-audiocodec" class="vms-encode-select">
                      <option value="AAC" selected>AAC (High Fidelity 64Kbps)</option>
                      <option value="G.711A">G.711A (ALaw 8KHz)</option>
                      <option value="G.711U">G.711U (uLaw 8KHz)</option>
                    </select>
                  </div>
                  <div class="col-md-6 mb-2">
                    <label style="font-size: 11px; color: #94a3b8; display: block; margin-bottom: 4px;">GOP Size (Group of Pictures):</label>
                    <input type="number" id="enc-adv-gop" class="vms-encode-input" value="40">
                  </div>
                  <div class="col-12 d-flex flex-wrap" style="gap: 16px; margin-top: 6px;">
                    <label class="vms-encode-check"><input type="checkbox" id="enc-adv-roi" checked> <span>Enable ROI (Region of Interest AI Encoding)</span></label>
                    <label class="vms-encode-check"><input type="checkbox" id="enc-adv-watermark" checked> <span>Overlay Timestamp OSD</span></label>
                  </div>
                </div>
              </div>

              <!-- Live Bandwidth & Storage Telemetry Calculation Box -->
              <div class="vms-encode-telemetry-box mt-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px; font-size: 11px;">
                  <span><i class="fas fa-tachometer-alt text-warning mr-1"></i> Total Bitrate: <strong id="enc-calc-bitrate" class="text-white">3.87 Mbps</strong></span>
                  <span><i class="fas fa-hdd text-info mr-1"></i> Estimasi Storage / 24 Jam: <strong id="enc-calc-storage" class="text-white">40.8 GB</strong></span>
                  <span><i class="fas fa-network-wired text-success mr-1"></i> Core Codec: <strong class="text-success">H.265 AI Smart Engine</strong></span>
                </div>
              </div>

              <!-- Footer Buttons Row (matching screenshot: Advanced, OK, Cancel) -->
              <div class="vms-encode-actions">
                <div class="d-flex align-items-center" style="gap: 8px;">
                  <button type="button" class="vms-encode-btn btn-advanced" onclick="toggleEncodeAdvanced()">Advanced</button>
                  <button type="button" class="vms-encode-btn btn-copy" onclick="copyEncodeToAllChannels()" title="Terapkan ke semua channel">Copy to All Channels</button>
                </div>
                <div class="d-flex align-items-center ml-auto" style="gap: 8px;">
                  <button type="button" class="vms-encode-btn btn-ok" onclick="saveEncodeConfig()">OK</button>
                  <button type="button" class="vms-encode-btn btn-cancel" onclick="closeEncodeModal()">Cancel</button>
                </div>
              </div>

            </div>
          </div>
        </div>

        <!-- Dynamic CCTV Content Container -->
        <div id="cctv-container"></div>

        <!-- ===== XMEYE VMS FLOATING CONTROL DOCK [MERGED TO TOP TOOLBAR] ===== -->
        <div class="vms-dock-wrapper" style="display: none !important;">
          <div class="vms-control-dock" id="vms-control-dock">
            <div class="vms-dock-left">
              <div class="vms-stat-item"><span class="vms-stat-label">Loewix VMS:</span> <span class="vms-stat-val text-success">ONLINE</span></div>
              <div class="vms-stat-item d-none d-lg-block"><span class="vms-stat-label">Engine:</span> <span class="vms-stat-val text-info">H.265 HEVC</span></div>
              <div class="vms-stat-item">
                <span class="vms-stat-label">Kualitas:</span>
                <button id="global-quality-btn" class="vms-quality-pill is-sd" onclick="toggleGlobalStreamQuality()" title="Ganti Kualitas Semua CCTV (SD / HD)">
                  <span id="global-quality-text">SD</span>
                </button>
              </div>
            </div>

            <div class="vms-dock-center">
              <button class="vms-layout-btn" onclick="changeGridLayout(1)" data-layout="1" title="View 1 (1 Layar)"><i class="far fa-square"></i><span>1</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(2)" data-layout="2" title="View 2 (2 Layar)"><i class="fas fa-columns"></i><span>2</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(4)" data-layout="4" title="View 4 (2x2 Layar)"><i class="fas fa-th-large"></i><span>4</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(6)" data-layout="6" title="View 6 (3x2 Layar)"><i class="fas fa-th"></i><span>6</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(8)" data-layout="8" title="View 8 (4x2 Layar)"><i class="fas fa-border-all"></i><span>8</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(9)" data-layout="9" title="View 9 (3x3 Layar)"><i class="fas fa-grip-horizontal"></i><span>9</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(16)" data-layout="16" title="View 16 (4x4 Layar)"><span class="vms-badge-icon">16</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(25)" data-layout="25" title="View 25 (5x5 Layar)"><span class="vms-badge-icon">25</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(36)" data-layout="36" title="View 36 (6x6 Layar)"><span class="vms-badge-icon">36</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(64)" data-layout="64" title="View 64 (8x8 Layar)"><span class="vms-badge-icon">64</span></button>
              <button class="vms-layout-btn" onclick="changeGridLayout(128)" data-layout="128" title="View 128 Matrix"><span class="vms-badge-icon">128</span></button>
              <button class="vms-layout-btn vms-fs-btn" onclick="toggleVMSFullscreen()" title="Fullscreen Matrix"><i class="fas fa-expand"></i></button>
            </div>

            <div class="vms-dock-right">
              <button class="vms-tool-btn" onclick="toggleVMSDeviceSidebar()" title="Buka Daftar Kamera (Devices)">
                <i class="fas fa-video"></i> <span class="d-none d-md-inline">Devices</span>
              </button>
            </div>
          </div>
        </div>

        <!-- ===== VMS DEVICE TREE SLIDEOVER DRAWER ===== -->
        <div class="vms-device-overlay" id="vms-device-overlay" onclick="toggleVMSDeviceSidebar()"></div>
        <div class="vms-device-sidebar" id="vms-device-sidebar">
          <div class="vms-sidebar-header">
            <div class="d-flex align-items-center" style="gap: 10px;">
              <div class="vms-sidebar-icon-badge">
                <i class="fas fa-video"></i>
              </div>
              <div>
                <h6 class="vms-sidebar-title">Daftar Perangkat & Channel</h6>
                <small class="vms-sidebar-subtitle" id="vms-device-count-sub">Memuat data kamera...</small>
              </div>
            </div>
            <button class="vms-close-btn" onclick="toggleVMSDeviceSidebar()" title="Tutup Panel Devices">
              <i class="fas fa-times"></i>
            </button>
          </div>

          <div class="vms-sidebar-search">
            <div class="vms-sidebar-search-box">
              <i class="fas fa-search"></i>
              <input type="text" id="vms-device-search" placeholder="Cari nama kamera / channel..." onkeyup="filterVMSDevices(this.value)">
              <button type="button" class="vms-search-clear-mini" onclick="document.getElementById('vms-device-search').value=''; filterVMSDevices('');">
                <i class="fas fa-times"></i>
              </button>
            </div>
          </div>

          <div class="vms-device-tree custom-scrollbar" id="vms-device-tree-list">
            <!-- Dynamic VMS Device Tree -->
          </div>

          <div class="vms-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between">
              <span class="vms-stat-text"><i class="fas fa-shield-alt text-info mr-1"></i> Loewix VMS Core</span>
              <button class="btn btn-sm btn-outline-info" style="font-size: 11px; padding: 2px 10px; border-radius: 12px;" onclick="refreshAllVMSCCTV()">
                <i class="fas fa-rotate mr-1"></i> Refresh Semua
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!-- CCTV Section End -->



  <!--form-section [HIDDEN]-->
  <section id="wifi" style="display: none !important;">
    <div class="form-main-con dots-left-img">
      <div class="container overlay-content">
        <div class="form-title-con text-center wow slideInLeft">
          <h5>Lokasi Internet Publik</h5>
          <h2>
            <img
              src="assets/image/icon-wifi.svg"
              alt="Icon WIFI"
              class="icon"
              height="80"
              width="80" />
            WIFI
          </h2>

          <!-- WiFi Map Container -->
          <div class="Pricing-box-con col-12 mt-4">
            <div
              style="
                  overflow: hidden;
                  border-radius: 10px;
                  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
                ">
              <div
                id="mapid"
                class="Pricing-box-img text-center"
                style="height: 500px; position: relative; z-index: 1"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!--form-section-->

  <!-- Minimalist Fixed Bottom Copyright & Status Bar -->
  <footer class="loewix-minimal-footer">
    <div class="container">
      <p>
        © 2026 <strong>PT. LOEWIX INDONESIA</strong> — LOEWIX CCTV Security Systems. All Rights Reserved.
      </p>
    </div>
  </footer>

  <!-- Connection Status Indicator -->
  <div id="connection-status" class="connection-status"></div>

  <!-- Favorites Sidebar -->
  <button class="favorites-toggle-btn" id="favorites-toggle-btn" onclick="toggleFavoritesSidebar()" title="Favorit CCTV">
    <i class="fas fa-star"></i>
    <span class="badge" id="favorites-count">0</span>
  </button>
  <div class="favorites-sidebar" id="favorites-sidebar">
    <div class="favorites-header">
      <h4><i class="fas fa-star"></i> CCTV Favorit</h4>
      <button class="favorites-close" onclick="toggleFavoritesSidebar()">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div id="favorites-list"></div>
  </div>

  <!-- Share Modal -->
  <div class="share-modal" id="share-modal" onclick="if(event.target === this) closeShareModal()">
    <div class="share-modal-content" onclick="event.stopPropagation()">
      <h4><i class="fas fa-share-alt"></i> Bagikan CCTV</h4>
      <div class="share-options">
        <a href="#" class="share-option" id="share-whatsapp" target="_blank">
          <i class="fab fa-whatsapp" style="color: #25D366;"></i>
          <span>WhatsApp</span>
        </a>
        <a href="#" class="share-option" id="share-facebook" target="_blank">
          <i class="fab fa-facebook" style="color: #1877F2;"></i>
          <span>Facebook</span>
        </a>
        <a href="#" class="share-option" id="share-twitter" target="_blank">
          <i class="fab fa-twitter" style="color: #1DA1F2;"></i>
          <span>Twitter</span>
        </a>
        <a href="#" class="share-option" id="share-telegram" target="_blank">
          <i class="fab fa-telegram" style="color: #0088cc;"></i>
          <span>Telegram</span>
        </a>
      </div>
      <input type="text" class="share-link-input" id="share-link-input" readonly>
      <button class="share-copy-btn" onclick="copyShareLink()">
        <i class="fas fa-copy"></i> Salin Link
      </button>
      <button class="btn btn-sm mt-2" onclick="closeShareModal()" style="width: 100%; background: #6c757d; color: #fff; border: none; padding: 8px; border-radius: 6px;">
        Tutup
      </button>
    </div>
  </div>

  <!-- Script Libraries - Consolidated -->
  <script src="assets/js/jquery-3.6.0.min.js"></script>
  <script src="assets/js/popper.min.js"></script>
  <script src="assets/js/bootstrap.min.js"></script>
  <script src="assets/js/wow.js"></script>

  <!-- App Configuration -->
  <script>
    const ASSET_BASE = window.ASSET_BASE || 'assets';
  </script>

  <!-- Leaflet JS - Pastikan dimuat dengan benar -->
  <script
    src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"
    integrity="sha512-XQoYMqMTK8LvdxXYG3nZ448hOEQiglfqkJs1NOQV44cWnUrBc8PkAOcXy20w0vlaXaVUearIOBhiXZ5V3ynxwA=="
    crossorigin=""></script>

  <!-- Core App Javascript - Ultimate Version -->

  <!-- Core Modular VMS Application & Authentication Scripts -->
  <script src="assets/js/vms_app.js?v=4.0.3"></script>
  <script src="assets/js/vms_auth.js?v=4.0.3"></script>

  <!-- Dynamic Package Selector Controller (Real-time Synced with Super Admin) -->
  <script>
    window.selectedRegCycle = window.selectedRegCycle || 'annual';
    window.selectedRegPlan = window.selectedRegPlan || 'business_10';
    window.REG_PLANS_DATA = [
      { id: 'starter_4', name: 'Starter Cloud', cctv_quota: 4, price_monthly: 149000, price_annual: 1490000 },
      { id: 'business_10', name: 'Business Pro', cctv_quota: 10, price_monthly: 299000, price_annual: 2990000, badge: 'POPULER' },
      { id: 'enterprise_20', name: 'Enterprise Fleet', cctv_quota: 20, price_monthly: 549000, price_annual: 5490000, badge: 'ENTERPRISE' }
    ];

    window.loadRegistrationPlans = async function() {
      try {
        const res = await fetch('api/payment.php?action=get_plans');
        const data = await res.json();
        if (data.success && Array.isArray(data.plans) && data.plans.length > 0) {
          window.REG_PLANS_DATA = data.plans;
          window.renderRegistrationPlanCards();
        }
      } catch (e) {
        console.warn('Live plans fetch fallback:', e);
      }
    };

    window.renderRegistrationPlanCards = function() {
      const container = document.querySelector('.reg-plan-cards-grid');
      if (!container || !window.REG_PLANS_DATA || window.REG_PLANS_DATA.length === 0) return;

      const isAnnual = (window.selectedRegCycle === 'annual');
      
      const planExists = window.REG_PLANS_DATA.some(p => p.id === window.selectedRegPlan);
      if (!planExists) {
        const pop = window.REG_PLANS_DATA.find(p => p.badge && p.badge.toUpperCase().includes('POPULER'));
        window.selectedRegPlan = pop ? pop.id : window.REG_PLANS_DATA[0].id;
      }

      container.innerHTML = window.REG_PLANS_DATA.map(p => {
        const isActive = (p.id === window.selectedRegPlan);
        const priceNum = isAnnual ? (p.price_annual || (p.price_monthly * 10)) : p.price_monthly;
        const priceStr = 'Rp ' + Number(priceNum).toLocaleString('id-ID') + (isAnnual ? '/thn' : '/bln');
        
        return `
          <div class="reg-plan-card ${isActive ? 'active' : ''}" data-plan="${p.id}" onclick="selectRegistrationPlan('${p.id}')">
            ${p.badge ? `<div class="reg-plan-tag">${p.badge}</div>` : ''}
            <div class="reg-plan-title">${p.name}</div>
            <div class="reg-plan-cctv">${p.cctv_quota} CCTV</div>
            <div class="reg-plan-price">${priceStr}</div>
          </div>
        `;
      }).join('');

      window.updateRegPlanDisplay();
    };

    window.selectRegistrationCycle = function(cycle) {
      window.selectedRegCycle = cycle;
      const btnMonthly = document.getElementById('reg-cycle-monthly');
      const btnAnnual = document.getElementById('reg-cycle-annual');
      
      if (cycle === 'annual') {
        if (btnAnnual) btnAnnual.classList.add('active');
        if (btnMonthly) btnMonthly.classList.remove('active');
      } else {
        if (btnMonthly) btnMonthly.classList.add('active');
        if (btnAnnual) btnAnnual.classList.remove('active');
      }
      
      if (window.REG_PLANS_DATA && window.REG_PLANS_DATA.length > 0) {
        window.renderRegistrationPlanCards();
      } else {
        window.updateRegPlanDisplay();
      }
    };

    window.selectRegistrationPlan = function(planId) {
      window.selectedRegPlan = planId;
      document.querySelectorAll('.reg-plan-card').forEach(card => {
        if (card.getAttribute('data-plan') === planId) {
          card.classList.add('active');
        } else {
          card.classList.remove('active');
        }
      });
      window.updateRegPlanDisplay();
    };

    window.updateRegPlanDisplay = function() {
      let plan = null;
      if (window.REG_PLANS_DATA && window.REG_PLANS_DATA.length > 0) {
        plan = window.REG_PLANS_DATA.find(p => p.id === window.selectedRegPlan) || window.REG_PLANS_DATA[0];
      }
      
      if (!plan) {
        plan = {
          id: 'business_10',
          name: 'Business Pro',
          cctv_quota: 10,
          price_monthly: 299000,
          price_annual: 2990000
        };
      }

      const isAnnual = (window.selectedRegCycle === 'annual');
      const basePrice = isAnnual ? (plan.price_annual || (plan.price_monthly * 10)) : plan.price_monthly;
      const tax = Math.round(basePrice * 0.11);
      const total = basePrice + tax;

      const summaryText = document.getElementById('reg-summary-text');
      const summaryTotal = document.getElementById('reg-summary-total');
      
      if (summaryText) {
        summaryText.innerHTML = `<strong style="color:#ffffff;">${plan.name}</strong> (${plan.cctv_quota} CCTV) &bull; Periode ${isAnnual ? '1 Tahun' : '1 Bulan'}`;
      }
      if (summaryTotal) {
        summaryTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');
      }
    };

    window.toggleGatePasswordVisibility = function(inputId = 'gate-login-password', iconId = 'gate-toggle-pwd') {
      const pwdInput = document.getElementById(inputId);
      const eyeIcon = document.getElementById(iconId);
      if (!pwdInput) return;

      if (pwdInput.type === 'password') {
        pwdInput.type = 'text';
        if (eyeIcon) {
          eyeIcon.classList.remove('fa-eye');
          eyeIcon.classList.add('fa-eye-slash');
          eyeIcon.style.color = '#38bdf8';
        }
      } else {
        pwdInput.type = 'password';
        if (eyeIcon) {
          eyeIcon.classList.remove('fa-eye-slash');
          eyeIcon.classList.add('fa-eye');
          eyeIcon.style.color = '#94a3b8';
        }
      }
    };

    // Initialize real-time plan sync on load
    document.addEventListener('DOMContentLoaded', () => {
      window.loadRegistrationPlans();
      window.updateRegPlanDisplay();
    });
  </script>
</body>

</html>
