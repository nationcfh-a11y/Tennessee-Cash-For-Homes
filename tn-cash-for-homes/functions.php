<?php
/**
 * Tennessee Cash For Homes functions.php
 * Enqueues styles and scripts using WordPress best practices.
 */

function tcfh_enqueue_assets() {
    // Main stylesheet: serve the minified build; fall back to style.css if missing.
    // Loaded asynchronously — see tcfh_async_style_loader_tag() below, which
    // swaps rel="stylesheet" for the rel="preload" + onload trick so the
    // browser doesn't render-block on the 95KB file. Above-the-fold styles
    // are inlined separately by tcfh_inline_critical_css() in <head>.
    $min_path = get_template_directory() . '/style.min.css';
    $min_uri  = get_template_directory_uri() . '/style.min.css';
    if ( file_exists( $min_path ) ) {
        wp_enqueue_style(
            'tcfh-style',
            $min_uri,
            array(),
            (string) filemtime( $min_path )
        );
    } else {
        wp_enqueue_style(
            'tcfh-style',
            get_stylesheet_uri(),
            array(),
            '1.0'
        );
    }

    // Mobile-only overrides. Loaded after the main stylesheet so its
    // media-query rules win without touching desktop styles. The media
    // attribute below tells the browser this CSS is only needed at
    // ≤1024px — desktop browsers download it without render-blocking,
    // saving ~10ms LCP on desktop.
    $mobile_path = get_template_directory() . '/mobile-optimization.css';
    $mobile_uri  = get_template_directory_uri() . '/mobile-optimization.css';
    if ( file_exists( $mobile_path ) ) {
        wp_enqueue_style(
            'tcfh-mobile',
            $mobile_uri,
            array( 'tcfh-style' ),
            (string) filemtime( $mobile_path ),
            '(max-width: 1024px)'
        );
    }

    // Note: Poppins @font-face declarations are inlined as part of the
    // critical CSS in <head>, so a separate fonts/poppins.css enqueue is
    // not needed. The woff2 binaries themselves are preloaded in header.php.

    // Main site JavaScript — deferred external file, cached across pages.
    $js_path = get_template_directory() . '/js/main.js';
    $js_uri  = get_template_directory_uri() . '/js/main.js';
    if ( file_exists( $js_path ) ) {
        wp_enqueue_script(
            'tcfh-main',
            $js_uri,
            array(),
            (string) filemtime( $js_path ),
            true
        );
    }

    // Funnel instrumentation for GA4 + Clarity. Listens for the
    // tcfh:lead-success / tcfh:lead-error events dispatched by main.js,
    // so it must load alongside it.
    $analytics_path = get_template_directory() . '/js/analytics.js';
    $analytics_uri  = get_template_directory_uri() . '/js/analytics.js';
    if ( file_exists( $analytics_path ) ) {
        wp_enqueue_script(
            'tcfh-analytics',
            $analytics_uri,
            array(),
            (string) filemtime( $analytics_path ),
            true
        );
    }
}
add_action( 'wp_enqueue_scripts', 'tcfh_enqueue_assets' );

/**
 * Add defer to the main site script. With defer, it parses during HTML download
 * but executes after the document is parsed — non-blocking but still before
 * DOMContentLoaded, so inline onclick/onsubmit handlers remain safe.
 */
add_filter( 'script_loader_tag', function( $tag, $handle ) {
    if ( 'tcfh-main' === $handle ) {
        $tag = str_replace( ' src=', ' defer src=', $tag );
    }
    return $tag;
}, 10, 2 );

/**
 * Inline the critical above-the-fold CSS in <head> at very high priority so
 * the first paint does not wait for the main stylesheet. critical.min.css
 * covers nav, hero, and the form card across the homepage and inner-page
 * heroes — anything below the fold is styled by the async-loaded
 * style.min.css that follows.
 *
 * Wired with priority 1 so it lands in <head> before WordPress prints the
 * enqueued <link> tags (which happens at priority 8 via wp_print_styles).
 * Theme directory URL is substituted into the file via __THEME_URI__ so
 * absolute paths in url() references resolve correctly when inlined.
 */
function tcfh_inline_critical_css() {
    $path = get_template_directory() . '/critical.min.css';
    if ( ! file_exists( $path ) ) return;
    $css = file_get_contents( $path );
    $css = str_replace( '__THEME_URI__', get_template_directory_uri(), $css );
    echo "<style id=\"tcfh-critical\">" . $css . "</style>\n";
}
add_action( 'wp_head', 'tcfh_inline_critical_css', 1 );

/**
 * Hero intro paragraph with a one-line version for phones (Dec 2026 mobile
 * hero). Desktop shows the full text exactly as before. Phones (≤768px, see
 * "Mobile hero" in mobile-optimization.css) show only the short line, so the
 * offer form fits on the first screen. The full text stays in the HTML.
 *
 * $short: optional. When empty, the short line is the opening sentences that
 * fit in 46 characters. If none fit, phones show the full text.
 * Elements with class tcfh-m show on phones only, tcfh-d on desktop only.
 */
function tcfh_hero_intro( $full, $short = '' ) {
    $full = trim( $full );
    if ( '' === $short ) {
        foreach ( preg_split( '/(?<=[.!?])\s+/', $full ) as $sentence ) {
            $try = trim( $short . ' ' . $sentence );
            if ( strlen( $try ) > 46 ) {
                break;
            }
            $short = $try;
        }
    }
    if ( '' === $short || $short === $full ) {
        return esc_html( $full );
    }
    if ( 0 === strpos( $full, $short ) ) {
        // Short line is the start of the full text: no repeated words.
        return esc_html( $short ) . '<span class="tcfh-d">' . esc_html( substr( $full, strlen( $short ) ) ) . '</span>';
    }
    return '<span class="tcfh-d">' . esc_html( $full ) . '</span><span class="tcfh-m">' . esc_html( $short ) . '</span>';
}

/**
 * Phone size for a hero headline in Poppins Bold, so it wraps to 2 lines at
 * most. Returns a style attribute setting --tcfh-h1, which only the mobile
 * hero CSS reads (as min(27px, var(--tcfh-h1))); desktop ignores it.
 *
 * Estimates line breaks from Poppins Bold glyph widths (per 1000px of font
 * size) at a 360px-wide phone, where the headline is 332px wide, with 3%
 * slack. The size is in vw, so wider phones keep the same line breaks.
 * $ls_em: the headline's letter-spacing in em (foreclosure heroes use -0.015).
 */
function tcfh_hero_h1_style( $text, $ls_em = 0 ) {
    static $w = array(
        ' ' => 212, '!' => 392, '"' => 411, '#' => 904, '$' => 658, '%' => 870, '&' => 798, "'" => 221, '(' => 477, ')' => 477,
        '*' => 534, '+' => 628, ',' => 287, '-' => 580, '.' => 282, '/' => 453, '0' => 652, '1' => 376, '2' => 571, '3' => 605,
        '4' => 677, '5' => 650, '6' => 637, '7' => 535, '8' => 648, '9' => 615, ':' => 284, ';' => 347, '<' => 551, '=' => 696,
        '>' => 541, '?' => 538, '@' => 1080, 'A' => 737, 'B' => 659, 'C' => 762, 'D' => 727, 'E' => 541, 'F' => 547, 'G' => 762,
        'H' => 731, 'I' => 295, 'J' => 578, 'K' => 697, 'L' => 477, 'M' => 918, 'N' => 752, 'O' => 786, 'P' => 624, 'Q' => 788,
        'R' => 652, 'S' => 615, 'T' => 591, 'U' => 705, 'V' => 730, 'W' => 1052, 'X' => 715, 'Y' => 671, 'Z' => 596, '[' => 510,
        '\\' => 802, ']' => 510, '^' => 709, '_' => 780, '`' => 291, 'a' => 679, 'b' => 679, 'c' => 605, 'd' => 679, 'e' => 616,
        'f' => 360, 'g' => 679, 'h' => 674, 'i' => 295, 'j' => 294, 'k' => 618, 'l' => 295, 'm' => 1059, 'n' => 674, 'o' => 637,
        'p' => 679, 'q' => 679, 'r' => 428, 's' => 558, 't' => 406, 'u' => 674, 'v' => 626, 'w' => 866, 'x' => 588, 'y' => 632,
        'z' => 496, '{' => 499, '|' => 291, '}' => 499, '~' => 636,
    );
    $words = preg_split( '/\s+/', trim( wp_strip_all_tags( $text ) ) );
    $max_width = 332 * 0.97;
    for ( $size = 30; $size > 16; $size -= 0.25 ) {
        $lines = 1;
        $line  = 0;
        $space = ( $w[' '] / 1000 + $ls_em ) * $size;
        foreach ( $words as $word ) {
            $word_width = 0;
            foreach ( str_split( $word ) as $ch ) {
                $word_width += ( ( isset( $w[ $ch ] ) ? $w[ $ch ] : 650 ) / 1000 + $ls_em ) * $size;
            }
            if ( 0 == $line ) {
                $line = $word_width;
            } elseif ( $line + $space + $word_width <= $max_width ) {
                $line += $space + $word_width;
            } else {
                $lines++;
                $line = $word_width;
            }
        }
        if ( $lines <= 2 ) {
            break;
        }
    }
    return ' style="--tcfh-h1:' . round( $size / 3.6, 2 ) . 'vw"';
}

/**
 * Phone icon used by the phone-only "or call" buttons in the heroes.
 */
function tcfh_hero_phone_icon() {
    return '<svg class="tcfh-m" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>';
}

/**
 * Preconnect hints for the YouTube facade on the homepage only.
 * Saves the TCP+TLS handshake when the visitor taps Play, so the iframe
 * starts streaming faster. Gated on is_front_page() so other pages do
 * not pay the cost of two extra connections they will never use.
 */
add_action( 'wp_head', function() {
    if ( ! is_front_page() ) {
        return;
    }
    echo '<link rel="preconnect" href="https://www.youtube.com" crossorigin />' . "\n";
    echo '<link rel="preconnect" href="https://i.ytimg.com" crossorigin />' . "\n";
}, 3 );

/**
 * Convert the main stylesheet <link> to load asynchronously using the
 * rel="preload" → onload swap pattern. The browser fetches the CSS with
 * high priority but does NOT block render on it; once loaded the inline
 * onload handler promotes it to a real stylesheet. A <noscript> fallback
 * ensures users with JS disabled still get the full styles.
 *
 * Critical above-the-fold CSS is inlined by tcfh_inline_critical_css()
 * so first paint never has to wait on this download.
 */
// Nov 17 2026: async loading is OFF. When the page painted before this file
// arrived, the stats strip, situation heroes and other sections the critical
// CSS doesn't cover jumped into place (CLS up to 0.4). Loading it normally
// measured CLS 0.000 on home, Columbia, Sell As-Is and cash buyer vs agent,
// with LCP the same or faster. Set to true to restore the async swap.
if ( ! defined( 'TCFH_ASYNC_MAIN_CSS' ) ) {
    define( 'TCFH_ASYNC_MAIN_CSS', false );
}
add_filter( 'style_loader_tag', function( $tag, $handle ) {
    if ( 'tcfh-style' !== $handle || ! TCFH_ASYNC_MAIN_CSS ) {
        return $tag;
    }
    if ( ! preg_match( '/href=([\'\"])([^\'\"]+)\1/', $tag, $m ) ) {
        return $tag;
    }
    $href = $m[2];
    // Swap rel="stylesheet" for the preload+onload pattern. fetchpriority="low"
    // keeps this 16KB-gzipped preload from competing with the hero LCP image
    // for early bandwidth on mobile — the critical CSS already styled the
    // above-the-fold layout, so this fetch can slide in after LCP without
    // any visual impact. Handles both double- and single-quoted rel styles.
    $async_tag = preg_replace(
        '/\s+rel=([\'\"])stylesheet\1/',
        ' rel="preload" as="style" fetchpriority="low" onload="this.onload=null;this.rel=\'stylesheet\'"',
        $tag,
        1
    );
    $async_tag .= "<noscript><link rel='stylesheet' href='" . esc_url( $href ) . "'></noscript>";
    return $async_tag;
}, 10, 2 );

/**
 * Register /thank-you/ route so it works without a WP Page in the database.
 */
function tcfh_thank_you_rewrite() {
    add_rewrite_rule( '^thank-you/?$', 'index.php?tcfh_thank_you=1', 'top' );
}
add_action( 'init', 'tcfh_thank_you_rewrite' );

function tcfh_thank_you_query_var( $vars ) {
    $vars[] = 'tcfh_thank_you';
    return $vars;
}
add_filter( 'query_vars', 'tcfh_thank_you_query_var' );

function tcfh_thank_you_template( $template ) {
    if ( get_query_var( 'tcfh_thank_you' ) ) {
        $thank_you = locate_template( 'page-thank-you.php' );
        if ( $thank_you ) {
            return $thank_you;
        }
    }
    return $template;
}
add_filter( 'template_include', 'tcfh_thank_you_template' );

/**
 * /thank-you/ is a virtual route (no WP page in the DB), so Rank Math has
 * nothing to attach SEO meta to and falls back to the blog title — which
 * is why the tab was showing "Blog Home - Tennessee Cash For Homes".
 * Force the correct title and noindex the page so it stays out of Google.
 */
function tcfh_is_thank_you() {
    return (bool) get_query_var( 'tcfh_thank_you' );
}

function tcfh_thank_you_title( $title ) {
    if ( tcfh_is_thank_you() ) {
        return 'Thank You | Tennessee Cash For Homes';
    }
    return $title;
}
add_filter( 'pre_get_document_title', 'tcfh_thank_you_title', 100 );
add_filter( 'rank_math/frontend/title', 'tcfh_thank_you_title', 100 );

function tcfh_thank_you_robots( $robots ) {
    if ( tcfh_is_thank_you() ) {
        return array( 'noindex' => 'noindex', 'nofollow' => 'nofollow' );
    }
    return $robots;
}
add_filter( 'wp_robots', 'tcfh_thank_you_robots', 100 );
add_filter( 'rank_math/frontend/robots', function( $robots ) {
    if ( tcfh_is_thank_you() ) {
        return array( 'index' => 'noindex', 'follow' => 'nofollow' );
    }
    return $robots;
}, 100 );

/**
 * Flush rewrite rules on theme switch so the /thank-you/ route registers.
 */
function tcfh_flush_rewrites() {
    tcfh_thank_you_rewrite();
    flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'tcfh_flush_rewrites' );

/**
 * Output AJAX config inline (no jQuery dependency).
 *
 * The nonce baked into HTML can go stale two ways: (1) full-page caches
 * (Cloudflare APO / WP Rocket / host page cache) serve the same nonce to
 * every visitor, which fails for guests; (2) mobile tabs left open for >24h
 * outlive the nonce TTL. The JS layer therefore refreshes the nonce via
 * `nonce_url` immediately before each submit instead of trusting the cached
 * value. This `nonce` field stays as a best-effort warm value for the first
 * submit on an uncached request.
 */
add_action( 'wp_head', function() {
    echo '<script>var tcfh_ajax = ' . wp_json_encode( array(
        'ajax_url'      => admin_url( 'admin-ajax.php' ),
        'nonce'         => wp_create_nonce( 'tcfh_submit_lead' ),
        'nonce_url'     => home_url( '/?tcfh_nonce=1' ),
        'beacon_url'    => home_url( '/?tcfh_beacon=1' ),
        'thank_you_url' => home_url( '/thank-you/' ),
    ) ) . ';</script>' . "\n";
} );

/**
 * Fresh-nonce endpoint. Sends a no-store nonce response that bypasses any
 * page cache (the only cacheable bits live behind admin-ajax.php / wp_head,
 * neither of which honor query-string variants reliably). Called by the JS
 * submit pipeline right before each POST so the nonce check can't be defeated
 * by a stale cached nonce.
 */
add_action( 'init', function() {
    if ( ! isset( $_GET['tcfh_nonce'] ) ) return;
    nocache_headers();
    header( 'Content-Type: application/json; charset=utf-8' );
    header( 'X-Robots-Tag: noindex' );
    echo wp_json_encode( array(
        'nonce' => wp_create_nonce( 'tcfh_submit_lead' ),
        'ts'    => time(),
    ) );
    exit;
}, 1 );

/**
 * Beacon endpoint — last-resort capture for submissions that fail every
 * other path. The JS layer fires `navigator.sendBeacon()` with the raw form
 * payload right before redirecting; if PHP receives a beacon but no matching
 * row exists in wp_tcfh_leads, that's a dropped submission we can rescue by
 * hand. We intentionally do NOT check_ajax_referer here — the whole point of
 * the beacon is to catch nonce failures.
 */
add_action( 'init', function() {
    if ( ! isset( $_GET['tcfh_beacon'] ) ) return;
    if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
        status_header( 405 );
        exit;
    }
    if ( function_exists( 'tcfh_dropped_log_record' ) ) {
        tcfh_dropped_log_record( 'beacon', $_POST );
    }
    nocache_headers();
    status_header( 204 );
    exit;
}, 1 );

/**
 * Google Analytics 4 (GA4) tracking — fires on every page site-wide via wp_head.
 *
 * Replace G-XXXXXXXXXX with your actual GA4 Measurement ID from Google Analytics.
 *
 * To find your GA4 Measurement ID go to analytics.google.com → Admin →
 * Data Streams → select your stream → copy the Measurement ID starting with G-
 */
add_action( 'wp_head', function() {
    $ga4_measurement_id = 'G-ZP0J78KBTE';
    ?>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $ga4_measurement_id ); ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '<?php echo esc_js( $ga4_measurement_id ); ?>');
    </script>
    <?php
}, 1 );

/**
 * Microsoft Clarity — session recordings, scroll maps, click heatmaps and
 * rage/dead-click detection. Fires site-wide via wp_head.
 *
 * Dashboard: https://clarity.microsoft.com  (project "xuse8faz8t")
 *
 * Recordings can be filtered by traffic source, so paid Google Ads sessions
 * can be isolated from organic. js/analytics.js additionally stamps custom
 * Clarity tags (form_reached, form_abandoned_at, deepest_section) so sessions
 * that dropped at a specific form field can be pulled up directly.
 */
add_action( 'wp_head', function() {
    $clarity_project_id = 'xuse8faz8t';
    ?>
    <!-- Microsoft Clarity -->
    <script>
      (function(c,l,a,r,i,t,y){
        c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
        t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
        y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
      })(window, document, "clarity", "script", "<?php echo esc_js( $clarity_project_id ); ?>");
    </script>
    <?php
}, 1 );

/**
 * Google Preferred Sources — publisher.js library.
 *
 * Powers the opt-in button rendered by google-preferred-source.php at the end
 * of every blog post. Loaded on single blog posts only.
 *
 * The condition MUST stay identical to the guard at the top of
 * google-preferred-source.php.
 */
add_action( 'wp_head', function() {
    if ( ! is_singular( 'post' ) ) {
        return;
    }
    ?>
    <!-- Google Preferred Sources -->
    <script async src="https://news.google.com/swg/js/v1/publisher.js"></script>
    <?php
}, 1 );

/**
 * Preload the hero background image for each page template.
 * Most pages reference the hero via CSS url(); without a preload hint the
 * browser can't discover them until CSSOM is built, which delays LCP by
 * ~800–1500ms. The homepage uses a real <img class="hero__bg" srcset> so its
 * preload uses imagesrcset/imagesizes to match the responsive request exactly
 * (including high-DPR mobile, which media-aware preloads can't represent).
 */
add_action( 'wp_head', function() {
    $base = get_template_directory_uri() . '/brand_assets/';

    if ( is_front_page() ) {
        printf(
            '<link rel="preload" as="image" imagesrcset="%s 800w, %s 1375w" imagesizes="100vw" fetchpriority="high" />' . "\n",
            esc_url( $base . 'New_Background-800w.webp' ),
            esc_url( $base . 'New_Background.webp' )
        );
        return;
    }

    // [desktop_filename, mobile_filename]
    $images = null;

    if ( is_page( 'facing-foreclosure' ) ) {
        $images = array( 'New_Background.webp', 'New_Background-800w.webp' );
    } elseif ( is_page( 'sell-your-land-1' ) || is_page( 'sell-your-land' ) || is_page( 'sell-my-land' ) ) {
        $images = array( 'Tennessee_Cash_For_Land.webp', 'Tennessee_Cash_For_Land-800w.webp' );
    } elseif ( is_page( 'about' ) ) {
        $images = array( 'team-photo.webp', 'team-photo-800w.webp' );
    } elseif ( is_page( 'where-we-buy' ) ) {
        $images = array( 'Where%20we%20buy%20background%20image.webp', 'Where%20we%20buy%20background%20image-800w.webp' );
    } elseif ( is_home() || is_archive() ) {
        $images = array( 'New_Background.webp', 'New_Background-800w.webp' );
    } else {
        $tpl = get_post_meta( get_the_ID(), '_wp_page_template', true );
        if ( $tpl && strpos( $tpl, 'foreclosure-pages/' ) === 0 ) {
            $images = array( 'New_Background.webp', 'New_Background-800w.webp' );
        }
    }

    if ( $images ) {
        // Media-aware preloads: browsers only download the variant that matches.
        // Matches the 800px breakpoint used in the CSS background overrides.
        printf(
            '<link rel="preload" as="image" href="%s" media="(min-width: 801px)" fetchpriority="high" />' . "\n",
            esc_url( $base . $images[0] )
        );
        printf(
            '<link rel="preload" as="image" href="%s" media="(max-width: 800px)" fetchpriority="high" />' . "\n",
            esc_url( $base . $images[1] )
        );
    }
}, 2 );

/**
 * Remove jQuery on the frontend (not needed — all JS is vanilla).
 */
add_action( 'wp_enqueue_scripts', function() {
    if ( ! is_admin() ) {
        wp_deregister_script( 'jquery' );
    }
} );

/**
 * Remove WordPress emoji scripts and styles (not used).
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/**
 * Remove unnecessary WordPress head tags.
 */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );

/**
 * Add theme support for title tag, post thumbnails, and HTML5 markup.
 */
function tcfh_theme_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'gallery', 'caption' ) );
}
add_action( 'after_setup_theme', 'tcfh_theme_setup' );

/**
 * Register nav menus so the nav can be managed from WP Admin > Appearance > Menus.
 */
function tcfh_register_menus() {
    register_nav_menus( array(
        'primary' => __( 'Primary Navigation', 'tcfh' ),
    ) );
}
add_action( 'after_setup_theme', 'tcfh_register_menus' );

/**
 * Force the Investors and Lenders menu item to point at /investors/ regardless
 * of what is saved in the WordPress menu settings, so legacy /investors-lenders/
 * links get corrected on the way out.
 */
function tcfh_fix_investors_menu_url( $items ) {
    foreach ( $items as $item ) {
        if ( ! empty( $item->url ) && false !== strpos( $item->url, '/investors-lenders' ) ) {
            $item->url = home_url( '/investors/' );
        }
    }
    return $items;
}
add_filter( 'wp_nav_menu_objects', 'tcfh_fix_investors_menu_url' );

/**
 * Airtable credentials for the lead pipeline.
 *
 * This repo is public, so the token must never be written in it. The token is
 * read, in order, from:
 *   1. A TCFH_AIRTABLE_TOKEN constant in wp-config.php (if the host allows it).
 *   2. The token an Administrator saves at Settings → Lead Integration
 *      (option tcfh_airtable_token, not autoloaded).
 * If neither exists, leads are still saved locally and emailed; the Airtable
 * step is marked failed and retried by cron. See tcfh_lead_save_and_sync().
 *
 * The base ID is not a secret (it is useless without a token), so it stays here.
 */
define( 'TCFH_AIRTABLE_DEFAULT_BASE_ID', 'appyw16Vp5IzJJpQc' );

function tcfh_airtable_token() {
    if ( defined( 'TCFH_AIRTABLE_TOKEN' ) && TCFH_AIRTABLE_TOKEN ) {
        return trim( (string) TCFH_AIRTABLE_TOKEN );
    }
    return trim( (string) get_option( 'tcfh_airtable_token', '' ) );
}

function tcfh_airtable_base_id() {
    if ( defined( 'TCFH_AIRTABLE_BASE_ID' ) && TCFH_AIRTABLE_BASE_ID ) {
        return (string) TCFH_AIRTABLE_BASE_ID;
    }
    return TCFH_AIRTABLE_DEFAULT_BASE_ID;
}

/**
 * Removes the token (and anything shaped like an Airtable token) from text
 * before it is logged, stored as last_error, or shown in admin.
 */
function tcfh_airtable_redact( $text ) {
    $text  = (string) $text;
    $token = tcfh_airtable_token();
    if ( $token !== '' ) {
        $text = str_replace( $token, '[redacted]', $text );
    }
    return preg_replace( '/pat[A-Za-z0-9]{8,}\.[A-Za-z0-9]{16,}/', '[redacted]', $text );
}

/**
 * AJAX handler for lead form submission.
 * Stores the lead locally, emails a notification, then attempts an Airtable
 * sync. Failed syncs are queued for cron retry. See the lead-pipeline section
 * at the bottom of this file for the full helper stack.
 */
function tcfh_handle_submit_lead() {
    // Soft nonce check: on failure, log the attempt and return a JSON error
    // with a recoverable code so the client can fetch a fresh nonce and retry.
    // The default check_ajax_referer() wp_die('-1') response would otherwise
    // crash the JSON parse on the client and look identical to a network drop.
    if ( ! check_ajax_referer( 'tcfh_submit_lead', 'nonce', false ) ) {
        tcfh_dropped_log_record( 'nonce_fail', $_POST );
        wp_send_json_error( array( 'error' => 'Session expired. Please try again.', 'code' => 'nonce_expired' ), 403 );
    }

    $name        = sanitize_text_field( $_POST['name'] ?? '' );
    $phone       = sanitize_text_field( $_POST['phone'] ?? '' );
    $address     = sanitize_text_field( $_POST['address'] ?? '' );
    $lead_source = sanitize_text_field( $_POST['lead_source'] ?? '' );

    if ( ! $name || ! $phone || ! $address ) {
        tcfh_dropped_log_record( 'validation_fail', $_POST );
        wp_send_json_error( array( 'error' => 'Please fill in all required fields.', 'code' => 'validation' ), 422 );
    }

    $row = array(
        'lead_type'   => 'lead',
        'name'        => $name,
        'phone'       => $phone,
        'email'       => '',
        'address'     => $address,
        'lead_source' => $lead_source,
        'payload'     => array(
            'Lead Name'    => $name,
            'Phone Number' => $phone,
            'Address'      => $address,
            'Lead Source'  => $lead_source,
            'Lead Status'  => "Haven't Called",
        ),
    );

    $result = tcfh_lead_save_and_sync( $row, 'CRM' );

    wp_send_json_success( array(
        'message' => 'Request received!',
        'row_id'  => $result['row_id'],
        'synced'  => $result['synced'],
    ) );
}
add_action( 'wp_ajax_tcfh_submit_lead',        'tcfh_handle_submit_lead' );
add_action( 'wp_ajax_nopriv_tcfh_submit_lead', 'tcfh_handle_submit_lead' );

/**
 * AJAX handler for investor (buyers list) form submission.
 */
function tcfh_handle_submit_investor() {
    if ( ! check_ajax_referer( 'tcfh_submit_lead', 'nonce', false ) ) {
        tcfh_dropped_log_record( 'nonce_fail', $_POST );
        wp_send_json_error( array( 'error' => 'Session expired. Please try again.', 'code' => 'nonce_expired' ), 403 );
    }

    $name     = sanitize_text_field( $_POST['name'] ?? '' );
    $email    = sanitize_email( $_POST['email'] ?? '' );
    $phone    = sanitize_text_field( $_POST['phone'] ?? '' );
    $market   = sanitize_text_field( $_POST['market'] ?? '' );
    $strategy = sanitize_text_field( $_POST['strategy'] ?? '' );
    $notes    = sanitize_textarea_field( $_POST['notes'] ?? '' );

    if ( ! $name || ! $email || ! $phone || ! $market || ! $strategy ) {
        tcfh_dropped_log_record( 'validation_fail', $_POST );
        wp_send_json_error( array( 'error' => 'Please fill in all required fields.', 'code' => 'validation' ), 422 );
    }

    $row = array(
        'lead_type'   => 'investor',
        'name'        => $name,
        'phone'       => $phone,
        'email'       => $email,
        'address'     => '',
        'lead_source' => 'Investors',
        'payload'     => array(
            'Name'             => $name,
            'Email'            => $email,
            'Phone'            => $phone,
            'Preferred Market' => $market,
            'Strategy'         => $strategy,
            'Notes'            => $notes,
            'Lead Source'      => 'Investors', // kept for the email; not sent to Airtable
        ),
    );

    // Field names are translated for the Investors table in tcfh_investor_airtable_fields().
    $result = tcfh_lead_save_and_sync( $row, 'Investors' );

    wp_send_json_success( array(
        'message' => 'Investor request received!',
        'row_id'  => $result['row_id'],
        'synced'  => $result['synced'],
    ) );
}
add_action( 'wp_ajax_tcfh_submit_investor',        'tcfh_handle_submit_investor' );
add_action( 'wp_ajax_nopriv_tcfh_submit_investor', 'tcfh_handle_submit_investor' );

/**
 * AJAX handler for lender (private money) form submission.
 */
function tcfh_handle_submit_lender() {
    if ( ! check_ajax_referer( 'tcfh_submit_lead', 'nonce', false ) ) {
        tcfh_dropped_log_record( 'nonce_fail', $_POST );
        wp_send_json_error( array( 'error' => 'Session expired. Please try again.', 'code' => 'nonce_expired' ), 403 );
    }

    $name   = sanitize_text_field( $_POST['name'] ?? '' );
    $email  = sanitize_email( $_POST['email'] ?? '' );
    $phone  = sanitize_text_field( $_POST['phone'] ?? '' );
    $budget = sanitize_text_field( $_POST['budget'] ?? '' );
    $notes  = sanitize_textarea_field( $_POST['notes'] ?? '' );

    if ( ! $name || ! $email || ! $phone || ! $budget ) {
        tcfh_dropped_log_record( 'validation_fail', $_POST );
        wp_send_json_error( array( 'error' => 'Please fill in all required fields.', 'code' => 'validation' ), 422 );
    }

    $row = array(
        'lead_type'   => 'lender',
        'name'        => $name,
        'phone'       => $phone,
        'email'       => $email,
        'address'     => '',
        'lead_source' => 'Lenders',
        'payload'     => array(
            'Name'        => $name,
            'Email'       => $email,
            'Phone'       => $phone,
            'Budget'      => $budget,
            'Notes'       => $notes,
            'Lead Source' => 'Lenders',
        ),
    );

    $result = tcfh_lead_save_and_sync( $row, 'Lenders' );

    wp_send_json_success( array(
        'message' => 'Lender request received!',
        'row_id'  => $result['row_id'],
        'synced'  => $result['synced'],
    ) );
}
add_action( 'wp_ajax_tcfh_submit_lender',        'tcfh_handle_submit_lender' );
add_action( 'wp_ajax_nopriv_tcfh_submit_lender', 'tcfh_handle_submit_lender' );

/**
 * ── SEO: Meta description, Open Graph, Twitter Card, Canonical ──
 */
add_action( 'wp_head', 'tcfh_seo_meta_tags', 1 );
function tcfh_seo_meta_tags() {
    $site_name   = 'Tennessee Cash For Homes';
    $default_img = get_template_directory_uri() . '/brand_assets/team-photo.webp';
    $phone       = '(615) 801-8126';

    if ( is_front_page() ) {
        // Rank Math prints the homepage description, og: and twitter: tags
        // (filtered to TCFH_HOME_TITLE / TCFH_HOME_DESC below). Printing them
        // here too gave the homepage two of each.
        return;
    } elseif ( is_page() ) {
        $title = wp_get_document_title();
        $desc  = get_post_meta( get_the_ID(), '_tcfh_meta_desc', true );
        if ( ! $desc ) {
            $desc = wp_trim_words( get_the_excerpt(), 30, '...' );
        }
        $url = get_permalink();
    } else {
        $title = wp_get_document_title();
        $desc  = get_bloginfo( 'description' );
        $url   = get_permalink();
    }

    // Meta description
    if ( $desc ) {
        echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n";
    }

    // Canonical: intentionally NOT emitted here. Rank Math owns the canonical
    // tag sitewide and is correct on every indexable URL (verified 212/212 on
    // 2026-08-14). This function used to echo a second canonical built from
    // $url, which is wrong on archives: on the posts page is_page() is false,
    // so $url fell through to a bare get_permalink() and returned the FIRST
    // POST IN THE LOOP rather than the archive. That made /blog/ declare the
    // newest blog post as its canonical, conflicting with Rank Math.
    // Open Graph and Twitter tags: intentionally NOT emitted here. Rank Math
    // prints one full set on every page; printing a second set here gave
    // every page two og:image, og:title and twitter: tags that disagreed.
    // The filters below feed this page's real title and description into
    // Rank Math's tags instead.
}

// The description this theme uses for a page's meta tag, for Rank Math's
// og:description and twitter:description when Rank Math has none.
function tcfh_page_meta_desc() {
    if ( ! is_page() || is_front_page() ) return '';
    $desc = get_post_meta( get_the_ID(), '_tcfh_meta_desc', true );
    return $desc ? $desc : wp_trim_words( get_the_excerpt(), 30, '...' );
}
foreach ( array( 'rank_math/opengraph/facebook/og_description', 'rank_math/opengraph/twitter/twitter_description' ) as $tcfh_hook ) {
    add_filter( $tcfh_hook, function( $desc ) {
        if ( ! empty( $desc ) ) return $desc;
        $page_desc = tcfh_page_meta_desc();
        return $page_desc ? $page_desc : $desc;
    }, 99 );
}

/**
 * ── SEO: Blog post title + description fallbacks ──
 *
 * Rank Math renders blog posts from its global Posts templates: the title is
 * "%title% %sep% %sitename%" and the description is the auto excerpt. Posts
 * published without hand-written SEO fields therefore got 100+ character
 * titles and descriptions cut mid-sentence out of the "Short Answer:" block
 * (every post as of 2026-10-15).
 *
 * Hand-written fields always win: if rank_math_title / rank_math_description
 * is set on the post (Rank Math editor, or POST /wp-json/rankmath/v1/updateMeta)
 * these filters leave it alone. Otherwise they keep the title to 60 characters
 * and build a description of whole sentences, 155 characters or fewer.
 */
const TCFH_SEO_TITLE_MAX = 60;
const TCFH_SEO_DESC_MAX  = 155;

function tcfh_post_lacks_seo_field( $meta_key ) {
    if ( ! is_singular( 'post' ) ) {
        return false;
    }
    return '' === trim( (string) get_post_meta( get_queried_object_id(), $meta_key, true ) );
}

function tcfh_plain_text( $html ) {
    $text = wp_strip_all_tags( str_replace( '<', ' <', strip_shortcodes( $html ) ) );
    $text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
    $text = preg_replace( '/[\s\x{00A0}]+/u', ' ', $text );
    // No en or em dashes in titles or descriptions; a post that still has one
    // in its opening paragraph gets a comma instead.
    $text = preg_replace( '/\s*[\x{2013}\x{2014}]\s*/u', ', ', $text );
    // Closing inline tags (</a>, </strong>) before punctuation left "Columbia , TN".
    return trim( preg_replace( '/\s+([,.;:!?])/', '$1', $text ) );
}

// Cut to whole words within $max, without leaving a dangling connector word.
function tcfh_trim_words_to( $text, $max ) {
    if ( mb_strlen( $text ) <= $max ) {
        return $text;
    }
    $out = '';
    foreach ( explode( ' ', $text ) as $word ) {
        $next = '' === $out ? $word : $out . ' ' . $word;
        if ( mb_strlen( $next ) > $max ) {
            break;
        }
        $out = $next;
    }
    $out = preg_replace( '/\s+(a|an|the|and|or|for|of|to|in|on|with|your|my|&)$/i', '', $out );
    return rtrim( $out, " ,;:-" );
}

function tcfh_short_post_title( $title ) {
    if ( mb_strlen( $title ) <= TCFH_SEO_TITLE_MAX ) {
        return $title;
    }
    // "Topic in Tennessee: A Complete Guide for Homeowners" -> "Topic in Tennessee"
    $head = trim( strstr( $title, ':', true ) ?: '' );
    if ( mb_strlen( $head ) >= 25 && mb_strlen( $head ) <= TCFH_SEO_TITLE_MAX ) {
        return $head;
    }
    // Keep the state in the title rather than cutting it off the end.
    $abbrev = str_replace( ' Tennessee', ' TN', $title );
    if ( mb_strlen( $abbrev ) <= TCFH_SEO_TITLE_MAX ) {
        return $abbrev;
    }
    return tcfh_trim_words_to( $title, TCFH_SEO_TITLE_MAX );
}

function tcfh_post_fallback_description( $post_id ) {
    $content = (string) get_post_field( 'post_content', $post_id );
    preg_match_all( '#<p[^>]*>(.*?)</p>#is', $content, $paras );

    // First real paragraph (posts open with a hero <figure>, and older ones with a heading).
    $text = '';
    foreach ( $paras[1] as $para ) {
        $candidate = tcfh_plain_text( $para );
        if ( mb_strlen( $candidate ) >= 60 ) {
            $text = $candidate;
            break;
        }
    }
    $text = preg_replace( '/^(short answer|quick answer|the short answer)\s*:\s*/i', '', $text );
    if ( '' === $text ) {
        return '';
    }

    $desc = '';
    foreach ( preg_split( '/(?<=[.!?])\s+/', $text ) as $sentence ) {
        $next = '' === $desc ? $sentence : $desc . ' ' . $sentence;
        if ( mb_strlen( $next ) > TCFH_SEO_DESC_MAX ) {
            break;
        }
        $desc = $next;
    }
    // Whole sentences came out too short ("In most cases, yes."): fill to the
    // limit on a word boundary and mark the cut.
    if ( mb_strlen( $desc ) < 100 && mb_strlen( $text ) > mb_strlen( $desc ) ) {
        $desc = tcfh_trim_words_to( $text, TCFH_SEO_DESC_MAX - 3 ) . '...';
    }
    return $desc;
}

add_filter( 'rank_math/frontend/title', function( $title ) {
    if ( ! tcfh_post_lacks_seo_field( 'rank_math_title' ) || mb_strlen( $title ) <= TCFH_SEO_TITLE_MAX ) {
        return $title;
    }
    $post_title = html_entity_decode( get_the_title( get_queried_object_id() ), ENT_QUOTES, 'UTF-8' );
    return tcfh_short_post_title( $post_title );
}, 20 );

add_filter( 'rank_math/frontend/description', function( $desc ) {
    if ( ! tcfh_post_lacks_seo_field( 'rank_math_description' ) ) {
        return $desc;
    }
    return tcfh_post_fallback_description( get_queried_object_id() ) ?: $desc;
}, 20 );

/**
 * ── Areas we serve: every city and county page under /where-we-buy/ ──
 * Shared by the areas-we-serve.php component and the "Nearby Areas We Buy In"
 * rows, so a new area page is added in one place. Each link's text is the
 * place name only. Until Dec 2026 it was a search phrase ("Sell my house fast
 * in Franklin").
 */
function tcfh_area_pages() {
    return array(
        'cities'   => array(
            'nashville'      => 'Nashville',
            'franklin'       => 'Franklin',
            'brentwood'      => 'Brentwood',
            'spring-hill'    => 'Spring Hill',
            'columbia'       => 'Columbia',
            'murfreesboro'   => 'Murfreesboro',
            'smyrna'         => 'Smyrna',
            'la-vergne'      => 'La Vergne',
            'clarksville'    => 'Clarksville',
            'hendersonville' => 'Hendersonville',
            'gallatin'       => 'Gallatin',
            'lebanon'        => 'Lebanon',
            'mount-juliet'   => 'Mt. Juliet',
            'springfield'    => 'Springfield',
            'dickson'        => 'Dickson',
            'shelbyville'    => 'Shelbyville',
            'tullahoma'      => 'Tullahoma',
            'cookeville'     => 'Cookeville',
        ),
        'counties' => array(
            'davidson-county'   => 'Davidson County',
            'williamson-county' => 'Williamson County',
            'maury-county'      => 'Maury County',
            'rutherford-county' => 'Rutherford County',
            'montgomery-county' => 'Montgomery County',
            'sumner-county'     => 'Sumner County',
            'wilson-county'     => 'Wilson County',
            'robertson-county'  => 'Robertson County',
            'dickson-county'    => 'Dickson County',
            'bedford-county'    => 'Bedford County',
            'coffee-county'     => 'Coffee County',
            'putnam-county'     => 'Putnam County',
        ),
    );
}

/** The place name for an area page slug: 'mount-juliet' gives 'Mt. Juliet', 'maury-county' gives 'Maury County'. */
function tcfh_area_name( $slug ) {
    $areas = tcfh_area_pages();
    if ( isset( $areas['cities'][ $slug ] ) ) {
        return $areas['cities'][ $slug ];
    }
    return isset( $areas['counties'][ $slug ] ) ? $areas['counties'][ $slug ] : '';
}

/** Map-pin icon used on every area chip. */
function tcfh_pin_icon() {
    return '<svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>';
}

/** One area chip: pin plus the link text (the place name), linking to {$base}{slug}/ (default /where-we-buy/). */
function tcfh_area_chip( $slug, $anchor, $base = '/where-we-buy/' ) {
    return sprintf(
        '<a href="%s" class="city-chip">%s<span>%s</span></a>',
        esc_url( home_url( $base . $slug . '/' ) ),
        tcfh_pin_icon(),
        esc_html( $anchor )
    );
}

/**
 * ── Market Stats data ──
 * market-stats-data.php is generated by market-stats/build_market_stats.py from
 * Redfin, Zillow, and the U.S. Census Bureau; every card carries its own source
 * and period. These read it for the About boxes and the foreclosure pages, so
 * every figure on a page comes from the same file as the Market Stats section.
 */
function tcfh_market_stats( $slug ) {
    static $all = null;
    if ( null === $all ) {
        $file = get_template_directory() . '/market-stats-data.php';
        $all  = file_exists( $file ) ? include $file : array();
    }
    return isset( $all['pages'][ $slug ] ) ? $all['pages'][ $slug ] : null;
}

/** One Market Stats card ('median_sale_price', 'median_dom', ...) for a page, or null. */
function tcfh_market_card( $slug, $key ) {
    $page = tcfh_market_stats( $slug );
    foreach ( $page ? $page['cards'] : array() as $card ) {
        if ( $card['key'] === $key ) {
            return $card;
        }
    }
    return null;
}

/** "Source: Redfin, July to September 2026 (Maury County data)" for a card. */
function tcfh_market_card_source( $card ) {
    return $card['source'] . ( ! empty( $card['scope'] ) ? ' (' . $card['scope'] . ')' : '' );
}

/**
 * ── SEO: Service-area business address ──
 * We have no storefront or office and the Google Business Profile hides the
 * address, so schema carries only the city, never a street address or geo.
 */
const TCFH_SERVICE_COUNTIES = array( 'Maury', 'Williamson', 'Davidson', 'Rutherford', 'Wilson', 'Sumner', 'Montgomery', 'Marshall', 'Bedford' );

function tcfh_schema_address() {
    return array(
        '@type'           => 'PostalAddress',
        'addressLocality' => 'Spring Hill',
        'addressRegion'   => 'TN',
        'addressCountry'  => 'US',
    );
}

/**
 * areaServed: any page-specific areas first, then the service counties.
 * A page area is typed so AI tools can't mistake it for a same-named place
 * elsewhere ("Columbia" becomes the City "Columbia, TN"). A county the page
 * already names is not repeated.
 */
function tcfh_area_served( $extra = array() ) {
    $areas = array();
    foreach ( (array) $extra as $name ) {
        if ( 'Tennessee' === $name ) {
            $areas[ $name ] = array( '@type' => 'State', 'name' => 'Tennessee' );
        } elseif ( preg_match( '/ County$/', $name ) ) {
            $areas[ $name ] = array( '@type' => 'AdministrativeArea', 'name' => $name . ', TN' );
        } else {
            $areas[ $name ] = array( '@type' => 'City', 'name' => $name . ', TN' );
        }
    }
    foreach ( TCFH_SERVICE_COUNTIES as $county ) {
        if ( ! isset( $areas[ $county . ' County' ] ) ) {
            $areas[ $county . ' County' ] = array( '@type' => 'AdministrativeArea', 'name' => $county . ' County, TN' );
        }
    }
    return array_values( $areas );
}

/**
 * Page-specific areaServed. City, county, foreclosure and situation templates
 * call tcfh_set_page_area_served() before get_header(); every other page
 * describes the business as serving Tennessee.
 */
function tcfh_set_page_area_served( $areas ) {
    $GLOBALS['tcfh_page_area_served'] = (array) $areas;
}
function tcfh_page_area_served() {
    return isset( $GLOBALS['tcfh_page_area_served'] ) ? $GLOBALS['tcfh_page_area_served'] : array( 'Tennessee' );
}

/**
 * Founder. The About page prints the full Person node with this @id; the
 * business node points to it so AI tools connect the owner to the company.
 */
function tcfh_founder_id() {
    return home_url( '/about/#karson-carmichael' );
}

/**
 * Profiles that are ours, checked live Nov 9, 2026. Only real profile pages
 * belong here: no search result URLs, no personal accounts.
 */
const TCFH_SAME_AS = array(
    'https://www.bbb.org/us/tn/murfreesboro/profile/home-buyers/tennessee-cash-for-homes-0573-37373815',
    'https://www.provenexpert.com/en-us/tennessee-cash-for-homes/',
    'https://springhillchambertn.chambermaster.com/list/member/tennessee-cash-for-homes-1659366',
    'https://mauryalliance.chambermaster.com/list/member/tennessee-cash-for-homes-14926',
    'https://web.nashvillechamber.com/atlas/directory/category/real-estate/tennessee-cash-for-homes-25770',
    'https://www.facebook.com/p/Tennessee-Cash-For-Homes-61557645432215/',
    'https://www.instagram.com/tennesseecashforhomes/',
    'https://www.youtube.com/@TennesseeCashForHomes',
    'https://www.tiktok.com/@tennesseecashforhomes',
);

/**
 * ── SEO: The one business node ──
 * The site describes one business with one @id, and it is printed once per
 * page: tcfh_rank_math_business_node() swaps it into Rank Math's graph in
 * place of Rank Math's own Organization node (tcfh_schema_business_fallback()
 * prints it if Rank Math's graph ever doesn't run).
 *
 * No AggregateRating or Review markup: ratings we publish about ourselves are
 * self-serving, and Google ignores them for LocalBusiness. Visible review
 * carousels stay; they just aren't marked up.
 */
function tcfh_build_localbusiness_schema( $args = array() ) {
    $defaults = array(
        'area_served' => 'Tennessee',
    );
    $a = array_merge( $defaults, $args );

    $logo_url = get_template_directory_uri() . '/brand_assets/Tennessee%20Cash%20For%20Homes%20Logo.png';

    return array(
        '@context'     => 'https://schema.org',
        '@type'        => array( 'LocalBusiness', 'Organization' ),
        '@id'          => home_url( '/#organization' ),
        'name'         => 'Tennessee Cash For Homes',
        'legalName'    => 'Tennessee Cash For Homes',
        'alternateName'=> 'TN Cash For Homes',
        'description'  => 'Tennessee Cash For Homes is a family-owned cash home buyer based in Spring Hill, Tennessee, buying houses in Middle Tennessee since 2017. We make cash offers on houses in any condition, with no repairs, agent commissions or fees.',
        'url'          => home_url( '/' ),
        'telephone'    => '+1-615-801-8126',
        'email'        => 'info@tncashforhomes.com',
        'foundingDate' => '2017-12-06',
        'founder'      => array(
            '@type' => 'Person',
            '@id'   => tcfh_founder_id(),
            'name'  => 'Karson Carmichael',
        ),
        'image'        => get_template_directory_uri() . '/brand_assets/team-photo.webp',
        'logo'         => array(
            '@type'      => 'ImageObject',
            '@id'        => home_url( '/#logo' ),
            'url'        => $logo_url,
            'contentUrl' => $logo_url,
            'width'      => 1024,
            'height'     => 1024,
            'caption'    => 'Tennessee Cash For Homes',
        ),
        'address'      => tcfh_schema_address(),
        'areaServed'   => tcfh_area_served( $a['area_served'] ),
        'priceRange'   => 'Free cash offer',
        'sameAs'       => TCFH_SAME_AS,
    );
}

function tcfh_print_jsonld( $schema ) {
    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . '</script>' . "\n";
}

/**
 * Replace Rank Math's Organization node with ours, so the business is
 * described once per page. Other Rank Math nodes (WebSite publisher, WebPage)
 * point at the same @id and keep working.
 */
function tcfh_rank_math_business_node( $data ) {
    foreach ( $data as $key => $entity ) {
        if ( is_array( $entity ) && ( $entity['@id'] ?? '' ) === home_url( '/#organization' ) ) {
            $node = tcfh_build_localbusiness_schema( array( 'area_served' => tcfh_page_area_served() ) );
            unset( $node['@context'] );
            $data[ $key ] = $node;
            $GLOBALS['tcfh_business_node_printed'] = true;
        }
    }
    return $data;
}

// Rank Math prints its graph early in wp_head; this runs last and prints the
// business node only if that graph didn't carry it.
add_action( 'wp_head', 'tcfh_schema_business_fallback', 999 );
function tcfh_schema_business_fallback() {
    if ( ! empty( $GLOBALS['tcfh_business_node_printed'] ) ) return;
    tcfh_print_jsonld( tcfh_build_localbusiness_schema( array( 'area_served' => tcfh_page_area_served() ) ) );
}

/**
 * ── FAQ data for the dedicated /faq/ page ──
 * Shared between the rendered accordion in page-faq.php and the FAQPage
 * JSON-LD schema, so the two can never drift apart.
 */
function tcfh_get_faq_page_items() {
    return array(
        array(
            'q' => 'How does selling your house for cash work in Tennessee?',
            'a' => 'Selling a house for cash in Tennessee is a direct sale to a real estate investor instead of a listing on the MLS. The process has four steps: (1) you submit basic property details, (2) the buyer schedules a quick walkthrough or virtual assessment, (3) the buyer presents a no-obligation cash offer, usually within 24 hours, and (4) closing happens through a Tennessee title company in as little as 7 days. There is no agent commission, no buyer financing contingency, and no required repairs or staging. Tennessee Cash For Homes follows this exact process across all 95 Tennessee counties.',
        ),
        array(
            'q' => 'How fast can I sell my house in Tennessee?',
            'a' => 'A traditional Tennessee listing takes as long as it takes to find a buyer, plus the buyer\'s loan closing, which often adds up to a few months; timing varies with the house, the price and the market. A direct cash sale skips the lender, appraisal, and inspection-driven repair negotiation, so it can close in as little as 7 days. Tennessee Cash For Homes delivers a cash offer within 24 hours and most sellers choose to close between 7 and 30 days, depending on what works best for their timeline.',
        ),
        array(
            'q' => 'What are the pros and cons of selling to a cash buyer?',
            'a' => 'Pros: closes in as little as 7 days, no repairs or cleanup needed, no real estate agent commission (a negotiable fee that is often the biggest cost of listing), no closing costs, no buyer financing or appraisal risk, and a closing date you pick. Cons: the offer is below full retail market value because the cash buyer takes on the repair, holding, and resale risk. A cash sale is the right move when speed, certainty, or property condition matters more than maximizing the last dollar of retail price.',
        ),
        array(
            'q' => 'Is Tennessee Cash For Homes legitimate?',
            'a' => 'Yes. Tennessee Cash For Homes is an A+ Better Business Bureau Accredited business based in Spring Hill and buying houses across Middle Tennessee, founded in 2017. The company has a 5-star Google rating from verified Tennessee homeowners, is family-owned and operated, and the team is named publicly: Karson Carmichael (Founder), Dowling Armstrong (licensed Tennessee real estate agent with over 1,000 transactions), and Davis Armstrong (Lipscomb University Finance graduate). All closings are handled through licensed Tennessee title companies. The BBB profile can be verified at bbb.org and reviews are public on Google.',
        ),
        array(
            'q' => 'How does the process work?',
            'a' => 'It\'s simple. You contact us, we schedule a quick walkthrough or virtual assessment of your home, and we present you with a fair no-obligation cash offer within 24 hours. If you accept, we handle all the paperwork and close on your timeline as fast as 7 days.',
        ),
        array(
            'q' => 'Is there any obligation when I request an offer?',
            'a' => 'Absolutely none. Our cash offer is completely free with zero pressure. You can take your time, ask questions, and decide what is best for you. We will never push you into a decision.',
        ),
        array(
            'q' => 'Do I need to make repairs before selling?',
            'a' => 'No. We buy homes in any condition including damaged, outdated, fire damaged, or unfinished. You do not need to lift a finger or spend a dime before closing.',
        ),
        array(
            'q' => 'How fast can you close?',
            'a' => 'We can close in as little as 7 days. If you need more time, that works too. We close on your schedule, not ours.',
        ),
        array(
            'q' => 'Will I have to pay any fees or commissions?',
            'a' => 'No agent commissions, no closing costs, no hidden fees. The number we offer is the number you walk away with.',
        ),
        array(
            'q' => 'How do you determine your offer price?',
            'a' => 'We look at the location, condition, and market value of your home along with recent comparable sales in the area. We make fair offers that reflect the real value of your property while accounting for the repairs and updates we will need to make.',
        ),
        array(
            'q' => 'What types of properties do you buy?',
            'a' => 'We buy all types of properties across Tennessee including single family homes, multi-family properties, rental properties, inherited homes, vacant land, and more. Any condition, any situation.',
        ),
        array(
            'q' => 'What if I am behind on mortgage payments or facing foreclosure?',
            'a' => 'We specialize in situations like this. We can move fast enough to stop the foreclosure process and protect your credit. Contact us as soon as possible so we have time to help.',
        ),
        array(
            'q' => 'What if I have tenants living in the property?',
            'a' => 'No problem. We buy rental properties with tenants in place. You do not need to handle evictions or wait for leases to end.',
        ),
        array(
            'q' => 'Do you buy land?',
            'a' => 'Yes. We buy vacant land and rural properties across Tennessee. Reach out and let us know what you have.',
        ),
        array(
            'q' => 'How is this different from listing with a real estate agent?',
            'a' => 'When you list with an agent, the sale usually takes months once you count the time to find a buyer and the buyer\'s loan closing, though timing varies with the house and the market. You pay the listing commission, which is negotiable, plus your share of closing costs, and you may make repairs, host showings and risk the buyer\'s financing falling through. With us, you get a cash offer usually within 24 hours, no repairs, no fees or commission, and a closing date you pick, with no loan or appraisal that can sink the deal. For costs, timelines and when each option makes sense, see our full cash buyer vs agent comparison.',
        ),
        array(
            'q' => 'Are you local?',
            'a' => 'Yes. We are a family-owned Tennessee business. You deal directly with local decision makers with no call centers, no out-of-state investors, and no runaround.',
        ),
        array(
            'q' => 'What areas of Tennessee do you buy in?',
            'a' => 'We buy across all of Middle Tennessee including Nashville, Clarksville, Murfreesboro, Franklin, Spring Hill, Columbia, Cookeville, and surrounding areas. The smaller cities are covered too, so whether you are looking for cash home buyers in Hendersonville, want to sell a house for cash in Smyrna, or need a fast cash offer in Shelbyville, we can help.',
        ),
        array(
            'q' => 'What if my house needs a lot of work?',
            'a' => 'That is actually our specialty. The more work a home needs, the harder it is to sell on the open market. We buy homes that need major repairs, full renovations, or even cleanup after a hoarding or estate situation.',
        ),
        array(
            'q' => 'How do I get started?',
            'a' => 'Just fill out the form on our website or give us a call at (615) 801-8126. We will reach out quickly to learn more about your property and get the process started.',
        ),
    );
}

/**
 * ── SEO: FAQ Schema ──
 * Emits FAQPage JSON-LD on the homepage (6 top-level FAQs) and on the
 * dedicated /faq/ page (full 15-item list from tcfh_get_faq_page_items()).
 */
add_action( 'wp_head', 'tcfh_schema_faq' );
function tcfh_schema_faq() {
    $faqs = null;

    if ( is_front_page() ) {
        $faqs = array(
            array(
                'q' => 'How does selling your house for cash work in Tennessee?',
                'a' => 'Selling a house for cash in Tennessee is a direct sale to a real estate investor instead of listing on the MLS. The typical process has four steps: (1) you submit basic property details, (2) the buyer schedules a quick walkthrough or virtual assessment, (3) the buyer presents a no-obligation cash offer, usually within 24 hours, and (4) closing happens through a Tennessee title company in as little as 7 days. Unlike a traditional sale, there are no repairs, no real estate agent commissions, no open houses, and no financing contingencies. Tennessee Cash For Homes follows this exact process and buys homes in all 95 Tennessee counties.',
            ),
            array(
                'q' => 'How fast can I sell my house in Tennessee?',
                'a' => 'A traditional listing in Tennessee takes as long as it takes to find a buyer, plus the buyer\'s loan closing, which often adds up to a few months; timing varies with the house, the price and the market. A direct cash sale can close in as little as 7 days because there is no lender, no appraisal, and no inspection-driven repair negotiation. Tennessee Cash For Homes typically delivers a cash offer within 24 hours and closes on the homeowner\'s preferred date. Most sellers choose between 7 and 30 days.',
            ),
            array(
                'q' => 'What are the pros and cons of selling to a cash buyer?',
                'a' => 'Pros of selling to a cash home buyer in Tennessee: (1) closes in as little as 7 days, (2) no repairs or cleanup needed, (3) no agent commission (a negotiable fee that is often the biggest cost of listing), (4) no closing costs, (5) no buyer financing or appraisal that can fall through, and (6) a closing date you pick. Cons: the offer will be below full retail market value because the buyer takes on the repair, holding, and resale risk. A cash sale is the right choice when speed, certainty, or condition of the home matters more than squeezing out the last dollar of retail price.',
            ),
            array(
                'q' => 'Is Tennessee Cash For Homes legitimate?',
                'a' => 'Yes. Tennessee Cash For Homes is a Better Business Bureau Accredited business with an A+ rating, based in Spring Hill and buying houses across Middle Tennessee, and founded in 2017. The company has a 5-star Google review average from real verified Tennessee homeowners, is family-owned and operated, and is run by a named, public team — Karson Carmichael (Founder), Dowling Armstrong (licensed Tennessee real estate agent with 1,000+ transactions), and Davis Armstrong. All transactions close through licensed Tennessee title companies. You can verify the BBB profile at bbb.org and read reviews on Google.',
            ),
            array(
                'q' => 'What types of homes do you buy?',
                'a' => 'Tennessee Cash For Homes buys single-family homes, condos, townhouses, duplexes, multi-family properties, rental properties (with or without tenants), inherited and probate homes, and vacant land across Tennessee. Properties are bought in any condition — move-in ready, outdated, fire-damaged, flood-damaged, with foundation issues, hoarder homes, and properties with code violations or liens.',
            ),
            array(
                'q' => 'Which areas of Tennessee do you serve?',
                'a' => 'Tennessee Cash For Homes buys houses across all 95 Tennessee counties, including Nashville, Memphis, Knoxville, Chattanooga, Murfreesboro, Franklin, Clarksville, Spring Hill, Hendersonville, Smyrna, Gallatin, Columbia, Lebanon, Jackson, Crossville, McMinnville, Cookeville, Johnson City, Kingsport, and Bristol.',
            ),
        );
    } elseif ( is_page_template( 'page-faq.php' ) || is_page( 'faq' ) ) {
        $faqs = tcfh_get_faq_page_items();
    }

    if ( empty( $faqs ) ) return;

    $entities = array();
    foreach ( $faqs as $faq ) {
        $entities[] = array(
            '@type'          => 'Question',
            'name'           => $faq['q'],
            'acceptedAnswer' => array(
                '@type' => 'Answer',
                'text'  => $faq['a'],
            ),
        );
    }

    tcfh_print_jsonld( array(
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => $entities,
    ) );
}

/**
 * ── SEO: BreadcrumbList Schema (location + county pages) ──
 */
add_action( 'wp_head', 'tcfh_schema_breadcrumbs' );
function tcfh_schema_breadcrumbs() {
    if ( is_front_page() ) return;
    if ( ! is_page() ) return;

    $items   = array();
    $items[] = array(
        '@type'    => 'ListItem',
        'position' => 1,
        'name'     => 'Home',
        'item'     => home_url( '/' ),
    );

    $template = get_post_meta( get_the_ID(), '_wp_page_template', true );

    if ( $template && strpos( $template, 'city-pages/' ) === 0 ) {
        $items[] = array(
            '@type'    => 'ListItem',
            'position' => 2,
            'name'     => 'Where We Buy',
            'item'     => home_url( '/where-we-buy/' ),
        );
        $items[] = array(
            '@type'    => 'ListItem',
            'position' => 3,
            'name'     => get_the_title(),
        );
    } elseif ( $template && strpos( $template, 'county-pages/' ) === 0 ) {
        $items[] = array(
            '@type'    => 'ListItem',
            'position' => 2,
            'name'     => 'Where We Buy',
            'item'     => home_url( '/where-we-buy/' ),
        );
        $items[] = array(
            '@type'    => 'ListItem',
            'position' => 3,
            'name'     => get_the_title(),
        );
    } else {
        $items[] = array(
            '@type'    => 'ListItem',
            'position' => 2,
            'name'     => get_the_title(),
        );
    }

    $schema = array(
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => $items,
    );

    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . '</script>' . "\n";
}

/**
 * ── Reviews: one list for every carousel ──
 * Real customers from public Google reviews. 'shown_on' says which carousel
 * shows each one: 'home' is the 15-card carousel on the homepage, How It
 * Works and Where We Buy; 'section' is reviews-section.php, the 9-card
 * carousel on About, the land page, and the city, county, situation and
 * foreclosure templates. Both carousels render from this list. None of it
 * is marked up as Review schema (removed Nov 10, 2026).
 */
function tcfh_get_reviews() {
    return array(
        array( 'author' => 'Nathan Krager', 'initials' => 'NK', 'rating' => 5, 'date' => '2024-08-12', 'shown_on' => array( 'home', 'section' ),
               'body' => 'Great company to work with, these guys actually care about you and will take care of you. Great character as well!' ),
        array( 'author' => 'JP JP', 'initials' => 'JP', 'rating' => 5, 'shown_on' => array( 'home' ),
               'body' => 'We couldn\'t recommend Karson any higher! We contacted him when we were preparing to sell our home and he was so honest to tell us that in our particular case, it would make more sense to sell with a traditional agent. He set us up with Chris, who we really like, and decided to go that route. Thanks for the honest assessment and referral! I\'ll definitely recommend Tennessee Cash for Homes to anyone that needs to get a property sold quickly.' ),
        array( 'author' => 'Trish Haberman', 'initials' => 'TH', 'rating' => 5, 'date' => '2024-09-04', 'shown_on' => array( 'home', 'section' ),
               'body' => 'Such a great group to work with. They were able to give me a fair deal with no hassles. Thank you Karson for going above and beyond.' ),
        array( 'author' => 'Clayton Daniels', 'initials' => 'CD', 'rating' => 5, 'date' => '2024-10-21', 'shown_on' => array( 'home', 'section' ),
               'body' => 'These guys were absolutely amazing. I sold my house without having to do a single repair and they even helped me find my next place to live!' ),
        array( 'author' => 'Joe Hafner', 'initials' => 'JH', 'rating' => 5, 'shown_on' => array( 'home' ),
               'body' => 'I\'ve known and worked with TN Cash for Homes and the people behind it for many years. I greatly appreciate their integrity and attention to detail. They genuinely want to help the homeowners they work with and always do everything in their power to create win-win situations for their investors. Best of all, they consistently think outside the box to come up with innovative solutions for those whom they serve. I cannot recommend them highly enough.' ),
        array( 'author' => 'Lisa Daniels', 'initials' => 'LD', 'rating' => 5, 'date' => '2024-11-02', 'shown_on' => array( 'home', 'section' ),
               'body' => 'If you need to sell a home quickly, they\'re professional, fair, and truly care about making things easy for the seller. Highly recommend.' ),
        array( 'author' => 'Nancy Hughes', 'initials' => 'NH', 'rating' => 5, 'date' => '2025-01-17', 'shown_on' => array( 'home', 'section' ),
               'body' => 'The team at TN Cash for Homes were outstanding! I was in a bad situation with my home loan and after one call with this company they created a custom solution that resolved my issues. They were professional, efficient and understanding. I highly recommend this company.' ),
        array( 'author' => 'John Peterson', 'initials' => 'JP', 'rating' => 5, 'date' => '2025-03-08', 'shown_on' => array( 'home', 'section' ),
               'body' => 'Really enjoyed working with Tennessee Cash For Homes. They helped me sell my house in Clarksville fast for cash! Highly recommend working with them.' ),
        array( 'author' => 'Dowling Armstrong', 'initials' => 'DA', 'rating' => 5, 'date' => '2025-05-14', 'shown_on' => array( 'home', 'section' ),
               'body' => 'They bought my father\'s rental portfolio! Paid cash and closed on multiple homes in less than 3 weeks! They also took them with the tenants which is really tough to find someone willing to buy a rental with leases in place. Would highly recommend this company to anyone who doesn\'t want to deal with listing a home!' ),
        array( 'author' => 'Christopher Payne', 'initials' => 'CP', 'rating' => 5, 'date' => '2025-07-22', 'shown_on' => array( 'home', 'section' ),
               'body' => 'Great experience working with these guys. The whole process went super fast, and easy. Both Davis and Dowling were true to their word which is very important when doing business. I would work with them again any day.' ),
        array( 'author' => 'Taylor Broyles', 'initials' => 'TB', 'rating' => 5, 'shown_on' => array( 'home' ),
               'body' => 'Working with Karson at Tennessee Cash for Homes has been an absolute pleasure. From the very beginning, he was professional, honest, and genuinely cared about helping me find the best solution for selling my house. He made the entire process simple and stress-free, explaining everything clearly and being there every step of the way. It\'s rare to find someone in this business who is not only knowledgeable but also truly compassionate. I highly recommend Karson and his team to anyone looking to sell their home quickly and with confidence.' ),
        array( 'author' => 'Josh Tully', 'initials' => 'JT', 'rating' => 5, 'shown_on' => array( 'home' ),
               'body' => 'I inherited a property that needed a lot of work and didn\'t know what to do with it. Karson walked me through all my options and made a fair cash offer that saved me time and stress. He handled everything and made the process incredibly smooth. Super grateful I found him.' ),
        array( 'author' => 'Kayla Wright', 'initials' => 'KW', 'rating' => 5, 'shown_on' => array( 'home' ),
               'body' => 'I had an amazing experience with this company. My sisters and I were selling our mother\'s home who had passed. They made it very easy, we got a fair offer and they even allowed us to get a few of our mother\'s belongings we forgot after the closing. I highly recommend this company. The folks there are great to work with, unlike a lot of the scammy companies we had tried to sell to before.' ),
        array( 'author' => 'Tsms Official', 'initials' => 'TO', 'rating' => 5, 'shown_on' => array( 'home' ),
               'body' => 'Very professional. Karson was absolutely amazing to work with and helped me and my family out tremendously! We were able to get a cash offer and move to our new residence without having to do any repairs to our old house! He closed in less than two weeks and was honest and open about the process the entire time. He was also extremely communicative throughout the entire process.' ),
        array( 'author' => 'Kylie', 'initials' => 'K', 'rating' => 5, 'shown_on' => array( 'home' ),
               'body' => 'Karson is wonderful! Honest and up front about the offer he gave. I got quotes from other companies and they all came back to renegotiate the numbers. Highly recommend Tennessee Cash For Homes!' ),
        array( 'author' => 'Chris Iannotti', 'initials' => 'CI', 'rating' => 5, 'date' => '2025-09-03', 'shown_on' => array( 'section' ),
               'body' => 'Nothing but a great experience start to finish. All of my questions were answered and they were quick to respond when needed.' ),
    );
}

// The reviews one carousel shows ('home' or 'section'), in display order.
function tcfh_reviews_for( $carousel ) {
    return array_values( array_filter( tcfh_get_reviews(), function( $r ) use ( $carousel ) {
        return in_array( $carousel, $r['shown_on'], true );
    } ) );
}

/**
 * ── Google review total shown in visible text ──
 * Update the number here and every "N five-star Google reviews" link on the
 * site changes with it. Not used in schema: the site publishes no rating
 * markup about itself.
 */
const TCFH_GOOGLE_REVIEW_TOTAL = 112;
const TCFH_GOOGLE_REVIEWS_URL  = 'https://www.google.com/maps/search/?api=1&query=Tennessee+Cash+For+Homes';

function tcfh_google_reviews_link( $label = '%d five-star Google reviews' ) {
    return sprintf(
        '<a href="%s" target="_blank" rel="noopener">%s</a>',
        esc_url( TCFH_GOOGLE_REVIEWS_URL ),
        esc_html( sprintf( $label, TCFH_GOOGLE_REVIEW_TOTAL ) )
    );
}

// Review markup was removed Nov 10, 2026 (see tcfh_build_localbusiness_schema).
// The carousels still show these reviews as plain text.

/**
 * ── SEO/AEO: Service schema ──
 * Tells search and AI engines exactly what services we offer and where.
 * Helps surface us in answers like "who buys houses for cash in Tennessee".
 */
add_action( 'wp_head', 'tcfh_schema_service' );
function tcfh_schema_service() {
    if ( ! is_front_page() ) return;

    $schema = array(
        '@context'        => 'https://schema.org',
        '@type'           => 'Service',
        'name'            => 'Cash Home Buying in Tennessee',
        'serviceType'     => 'Cash Home Buyer',
        'description'     => 'Tennessee Cash For Homes buys houses for cash from homeowners in Middle Tennessee. We make a no-obligation offer within 24 hours, buy houses in any condition with no repairs required, charge no agent commissions or closing costs, and can close in as little as 7 days.',
        'provider'        => array( '@id' => home_url( '/#organization' ) ),
        'areaServed'      => tcfh_area_served(),
        'audience'        => array(
            '@type'        => 'Audience',
            'audienceType' => 'Tennessee homeowners selling a house for cash',
        ),
        'offers'          => array(
            '@type'         => 'Offer',
            'price'         => '0',
            'priceCurrency' => 'USD',
            'description'   => 'Free, no-obligation cash offer within 24 hours.',
            'availability'  => 'https://schema.org/InStock',
        ),
        'hasOfferCatalog' => array(
            '@type'           => 'OfferCatalog',
            'name'            => 'Cash Home Buying Services',
            'itemListElement' => array(
                array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => 'Sell my house fast for cash' ) ),
                array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => 'Sell house as-is, no repairs' ) ),
                array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => 'Stop foreclosure by selling for cash' ) ),
                array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => 'Sell inherited or probate house in Tennessee' ) ),
                array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => 'Sell rental property with tenants in place' ) ),
                array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => 'Sell vacant land in Tennessee' ) ),
            ),
        ),
    );

    tcfh_print_jsonld( $schema );
}

/**
 * ── SEO/AEO: Person schema for team members on the about page ──
 * AI engines weight Person/Author entities heavily for E-E-A-T. Surfacing the
 * founder and licensed-agent team members as named, qualified people improves
 * the chance of being cited as a trusted source.
 */
add_action( 'wp_head', 'tcfh_schema_persons' );
function tcfh_schema_persons() {
    if ( ! is_page( 'about' ) && get_page_template_slug() !== 'page-about.php' ) return;

    $org = array( '@id' => home_url( '/#organization' ) );

    $people = array(
        array(
            'name'        => 'Karson Carmichael',
            'jobTitle'    => 'Founder',
            'description' => 'Founder of Tennessee Cash For Homes. Bachelor\'s degree in Business Management. Nearly 3 years of hands-on Tennessee real estate experience focused on direct cash purchases of homes in any condition.',
            'image'       => get_template_directory_uri() . '/brand_assets/Karson%20Tennessee%20Cash%20For%20Homes.webp',
            'id'          => tcfh_founder_id(),
            'sameAs'      => array(
                'https://www.bbb.org/us/tn/murfreesboro/profile/home-buyers/tennessee-cash-for-homes-0573-37373815',
            ),
        ),
        array(
            'name'        => 'Dowling Armstrong',
            'jobTitle'    => 'Licensed Real Estate Agent and Investor',
            'description' => 'Licensed Tennessee real estate agent with 9 years of experience and over 1,000 transactions across residential and commercial real estate. Active investor for 5+ years.',
            'image'       => get_template_directory_uri() . '/brand_assets/Dowling%20Tennessee%20Cash%20For%20Homes.webp',
        ),
        array(
            'name'        => 'Davis Armstrong',
            'jobTitle'    => 'Real Estate Investor',
            'description' => 'Lipscomb University Finance graduate. 6 years of Tennessee real estate investing with involvement in over 500 transactions, focused on the investment side of acquisitions.',
            'image'       => get_template_directory_uri() . '/brand_assets/Davis%20Tennessee%20Cash%20For%20Homes.webp',
        ),
    );

    foreach ( $people as $p ) {
        $schema = array(
            '@context'    => 'https://schema.org',
            '@type'       => 'Person',
            'name'        => $p['name'],
            'jobTitle'    => $p['jobTitle'],
            'description' => $p['description'],
            'image'       => $p['image'],
            'worksFor'    => $org,
        );
        if ( ! empty( $p['id'] ) ) {
            $schema = array_merge( array( '@context' => 'https://schema.org', '@id' => $p['id'] ), $schema );
        }
        if ( ! empty( $p['sameAs'] ) ) {
            $schema['sameAs'] = $p['sameAs'];
        }
        tcfh_print_jsonld( $schema );
    }
}

/**
 * ── SEO: XML Sitemap ──
 */
add_action( 'init', 'tcfh_sitemap_rewrite' );
function tcfh_sitemap_rewrite() {
    add_rewrite_rule( 'sitemap\.xml$', 'index.php?tcfh_sitemap=1', 'top' );
}

add_filter( 'query_vars', function( $vars ) {
    $vars[] = 'tcfh_sitemap';
    return $vars;
} );

/**
 * Demote any <h1> appearing inside post/page content to <h2>.
 *
 * page.php already emits the canonical page H1 (the post title); a second H1
 * inside the_content() is always a duplicate-H1 SEO issue. This filter is the
 * safe net for pages whose body was authored with an extra H1 (e.g. /contact-us/).
 */
add_filter( 'the_content', 'tcfh_demote_inline_h1', 99 );
function tcfh_demote_inline_h1( $content ) {
    return preg_replace( '#<h1\b([^>]*)>(.*?)</h1>#is', '<h2$1>$2</h2>', $content );
}

/**
 * Legacy-URL 301 redirects.
 *
 * .htaccess isn't honored on WordPress.com staging, and adding entries through
 * the Redirection plugin requires WP-admin access — so the canonical map lives
 * here. Runs early on template_redirect so a 404'd request can be rewritten
 * before WP renders the 404 template.
 */
// parse_request runs before Rank Math's redirector (which hooks later and had
// homepage rules for some old Wix /post/ URLs), so this map always wins.
add_action( 'parse_request', 'tcfh_handle_legacy_redirects', 1 );
function tcfh_handle_legacy_redirects() {
    static $map = array(
        'privacy-policy-ppc'    => '/privacy-policy/',
        'terms-of-service-ppc'  => '/privacy-policy/',
        'our-solutions'         => '/how-it-works/',
        // Empty leftover Page from before the blog index moved to /blog/.
        // It still resolves (so it never 404s on its own) and was linked
        // from the nav, so send it on rather than leaving a blank page.
        'blog-home'             => '/blog/',
        // Old agent-vs-cash post, retired into the comparison page.
        'the-difference-between-selling-your-house-with-an-agent-vs-selling-to-a-cash-buyer' => '/cash-buyer-vs-agent-tennessee/',
        // Its old dated permalink still drew search impressions; it was a 404.
        '2024/03/16/the-difference-between-selling-your-house-with-an-agent-vs-selling-to-a-cash-buyer' => '/cash-buyer-vs-agent-tennessee/',
        // Old Wix URL. WordPress used to guess its way to the post; with the
        // post retired it 404'd, so send it straight to the new page.
        'post/the-difference-between-selling-your-house-with-an-agent-vs-selling-to-a-cash-buyer' => '/cash-buyer-vs-agent-tennessee/',
        // Nov 2026: three repair and as-is posts merged into the sell as-is vs fix up page,
        // and two as-is sales posts retired into the Sell As-Is page. Each has its
        // current slug, its old dated permalink and its old Wix /post/ URL.
        'selling-a-house-in-poor-condition-unlocking-the-value-of-as-is-sales' => '/sell-as-is-vs-fix-up-tennessee/',
        '2024/12/31/selling-a-house-in-poor-condition-unlocking-the-value-of-as-is-sales' => '/sell-as-is-vs-fix-up-tennessee/',
        'post/selling-a-house-in-poor-condition-unlocking-the-value-of-as-is-sales' => '/sell-as-is-vs-fix-up-tennessee/',
        'top-10-home-improvements-to-boost-your-property-s-value-before-selling' => '/sell-as-is-vs-fix-up-tennessee/',
        '2024/03/12/top-10-home-improvements-to-boost-your-property-s-value-before-selling' => '/sell-as-is-vs-fix-up-tennessee/',
        'post/top-10-home-improvements-to-boost-your-property-s-value-before-selling' => '/sell-as-is-vs-fix-up-tennessee/',
        'how-to-prepare-for-a-quick-home-sale-in-tennessee' => '/sell-as-is-vs-fix-up-tennessee/',
        '2024/04/28/how-to-prepare-for-a-quick-home-sale-in-tennessee' => '/sell-as-is-vs-fix-up-tennessee/',
        'post/how-to-prepare-for-a-quick-home-sale-in-tennessee' => '/sell-as-is-vs-fix-up-tennessee/',
        'selling-homes-as-is-condition' => '/sell-house-as-is-tennessee/',
        '2024/02/29/selling-homes-as-is-condition' => '/sell-house-as-is-tennessee/',
        'post/selling-homes-as-is-condition' => '/sell-house-as-is-tennessee/',
        'why-tennessee-cash-for-homes-is-your-best-choice-for-selling-ugly-houses' => '/sell-house-as-is-tennessee/',
        '2024/03/08/why-tennessee-cash-for-homes-is-your-best-choice-for-selling-ugly-houses' => '/sell-house-as-is-tennessee/',
        'post/why-tennessee-cash-for-homes-is-your-best-choice-for-selling-ugly-houses' => '/sell-house-as-is-tennessee/',
        // Dec 2026: old Wix /post/ URLs that Rank Math was sending to the homepage
        // (88 of them) or that 404'd (1). Each now goes to the same article, or to the
        // page that article was merged into. List: seo-reports/data/not-indexed-2026-12-08/
        // post-redirect-fixes.json (not-indexed report, Dec 8 2026).
        'post/are-we-buy-homes-for-cash-legit' => '/are-we-buy-homes-for-cash-legit/',
        'post/asbestos-in-tennessee-homes-risks-removal-and-how-tennessee-cash-for-homes-can-help' => '/asbestos-in-tennessee-homes-risks-removal-and-how-tennessee-cash-for-homes-can-help/',
        'post/avoiding-common-home-selling-mistakes-a-comprehensive-guide-for-homeowners' => '/avoiding-common-home-selling-mistakes-a-comprehensive-guide-for-homeowners/',
        'post/challenges-of-needing-to-relocate' => '/challenges-of-needing-to-relocate/',
        'post/comparing-the-benefits-real-estate-agent-vs-direct-sale-for-your-property' => '/comparing-the-benefits-real-estate-agent-vs-direct-sale-for-your-property/',
        'post/do-i-have-to-pay-taxes-on-money-made-from-selling-my-home-a-guide-for-tennessee-homeowners' => '/do-i-have-to-pay-taxes-on-money-made-from-selling-my-home-a-guide-for-tennessee-homeowners/',
        'post/downsizing-to-a-smaller-home-a-comprehensive-guide' => '/downsizing-to-a-smaller-home-a-comprehensive-guide/',
        'post/fair-cash-offer-for-your-home-which-route-to-take' => '/fair-cash-offer-for-your-home-which-route-to-take/',
        'post/from-offer-to-closing-the-timeline-of-a-cash-home-sale-in-tennessee' => '/from-offer-to-closing-the-timeline-of-a-cash-home-sale-in-tennessee/',
        'post/high-interest-rates-why-now-is-the-right-time-to-sell-your-home' => '/high-interest-rates-why-now-is-the-right-time-to-sell-your-home/',
        'post/how-foreclosure-affects-your-credit-score-and-what-to-do-about-it' => '/how-foreclosure-affects-your-credit-score-and-what-to-do-about-it/',
        'post/how-to-know-when-selling-your-home-for-cash-makes-sense-in-2025' => '/how-to-know-when-selling-your-home-for-cash-makes-sense-in-2025/',
        'post/how-to-sell-a-house-with-water-damage-a-guide-for-tennessee-homeowners' => '/how-to-sell-a-house-with-water-damage-a-guide-for-tennessee-homeowners/',
        'post/how-to-sell-your-house-fast-in-tennessee' => '/how-to-sell-your-house-fast-in-tennessee/',
        'post/how-to-sell-your-house-for-cash' => '/how-to-sell-your-house-for-cash/',
        'post/inheriting-a-house-that-is-paid-off-what-you-need-to-know' => '/inheriting-a-house-that-is-paid-off-what-you-need-to-know/',
        'post/is-selling-your-home-for-cash-a-good-idea-a-complete-guide-for-tennessee-homeowners' => '/is-selling-your-home-for-cash-a-good-idea-a-complete-guide-for-tennessee-homeowners/',
        'post/lead-paint-understanding-the-risks-and-taking-action' => '/lead-paint-understanding-the-risks-and-taking-action/',
        'post/managing-properties-with-large-liens' => '/managing-properties-with-large-liens/',
        'post/mold-in-the-home-understanding-the-risks' => '/mold-in-the-home-understanding-the-risks/',
        'post/mortgage-interest-rates-how-to-plan-in-2024' => '/mortgage-interest-rates-how-to-plan-in-2024/',
        'post/navigating-real-estate-decisions-selling-your-house-before-or-after-a-divorce' => '/navigating-real-estate-decisions-selling-your-house-before-or-after-a-divorce/',
        'post/navigating-real-estate-transactions-with-promissory-notes-insights-from-tennessee-cash-for-homes' => '/navigating-real-estate-transactions-with-promissory-notes-insights-from-tennessee-cash-for-homes/',
        'post/navigating-the-2025-tennessee-real-estate-market-a-comprehensive-guide-for-sellers' => '/why-are-interest-rates-so-high-tennessee-cash-for-homes-2027-mortgage-rate-predictions/',
        'post/planning-to-upgrade-a-guide-for-homeowners' => '/sell-my-house-relocating-tennessee/',
        'post/process-of-selling-your-house-for-cash-what-it-looks-like' => '/process-of-selling-your-house-for-cash-what-it-looks-like/',
        'post/radon-in-the-house-the-invisible-threat-in-tennessee-homes' => '/radon-in-the-house-the-invisible-threat-in-tennessee-homes/',
        'post/relocating-after-selling-your-house-with-tennessee-cash-for-homes-a-comprehensive-guide' => '/relocating-after-selling-your-house-with-tennessee-cash-for-homes-a-comprehensive-guide/',
        'post/selling-a-distressed-property-for-fast-cash-a-comprehensive-guide' => '/selling-a-distressed-property-for-fast-cash-a-comprehensive-guide/',
        'post/selling-a-hoarder-home-for-cash-a-step-by-step-guide-for-tennessee-homeowners' => '/selling-a-hoarder-home-for-cash-a-step-by-step-guide-for-tennessee-homeowners/',
        'post/selling-a-home-with-code-violations-a-guide-for-tennessee-homeowners' => '/selling-a-home-with-code-violations-a-guide-for-tennessee-homeowners/',
        'post/selling-a-house-after-a-failed-inspection-in-tennessee-your-guide-to-moving-forward' => '/selling-a-house-after-a-failed-inspection-in-tennessee-your-guide-to-moving-forward/',
        'post/selling-a-house-in-probate-a-complete-guide-for-tennessee-homeowners' => '/selling-a-house-in-probate-a-complete-guide-for-tennessee-homeowners/',
        'post/selling-a-house-with-a-lien-in-tennessee-a-comprehensive-guide' => '/selling-a-house-with-a-lien-in-tennessee-a-comprehensive-guide/',
        'post/selling-a-house-with-foundation-issues-in-tennessee-what-homeowners-need-to-know' => '/selling-a-house-with-foundation-issues-in-tennessee-what-homeowners-need-to-know/',
        'post/selling-a-house-with-structural-damage-in-tennessee-what-homeowners-need-to-know' => '/selling-a-house-with-structural-damage-in-tennessee-what-homeowners-need-to-know/',
        'post/selling-a-house-with-unpermitted-work-in-tennessee-a-complete-guide-to-your-options' => '/selling-a-house-with-unpermitted-work-in-tennessee-a-complete-guide-to-your-options/',
        'post/selling-a-rental-property-with-problem-tenants-in-tennessee-what-landlords-need-to-know' => '/selling-a-rental-property-with-problem-tenants-in-tennessee-what-landlords-need-to-know/',
        'post/selling-a-vacant-house-in-tennessee-challenges-solutions-and-how-to-simplify-the-process' => '/selling-a-vacant-house-in-tennessee-challenges-solutions-and-how-to-simplify-the-process/',
        'post/selling-an-inherited-property-for-cash' => '/selling-an-inherited-property-for-cash/',
        'post/selling-your-fire-damaged-home-for-cash-in-tennessee' => '/selling-your-fire-damaged-home-for-cash-in-tennessee/',
        'post/selling-your-home-in-tennessee-understanding-market-trends-and-cash-sale-benefits' => '/selling-your-home-in-tennessee-understanding-market-trends-and-cash-sale-benefits/',
        'post/selling-your-home-without-a-realtor-in-tennessee-a-step-by-step-guide' => '/selling-your-home-without-a-realtor-in-tennessee-a-step-by-step-guide/',
        'post/selling-your-house-for-cash-in-tennessee-a-comprehensive-guide-for-2025' => '/selling-your-house-for-cash-in-tennessee-a-comprehensive-guide-for-2025/',
        'post/selling-your-house-in-tennessee-in-2025-what-homeowners-need-to-know-for-a-successful-sale' => '/how-to-get-the-most-money-when-you-sell-your-house-in-tennessee/',
        'post/selling-your-tennessee-home-for-cash-how-the-seasons-impact-your-sale' => '/how-long-does-it-take-to-sell-a-house-in-tennessee/',
        'post/should-i-accept-a-cash-offer-for-my-house' => '/should-i-accept-a-cash-offer-for-my-house/',
        'post/should-i-sell-my-house-subject-to' => '/should-i-sell-my-house-subject-to/',
        'post/subject-to-deals-in-tennessee-a-comprehensive-guide' => '/subject-to-deals-in-tennessee-a-comprehensive-guide/',
        'post/tennessee-ice-storm-damage-and-what-it-means-for-the-real-estate-market' => '/tennessee-ice-storm-damage-and-what-it-means-for-the-real-estate-market/',
        'post/tennessee-state-foreclosure-laws' => '/tennessee-state-foreclosure-laws/',
        'post/the-comprehensive-home-loan-guide-for-future-homeowners-in-tennessee' => '/why-are-interest-rates-so-high-tennessee-cash-for-homes-2027-mortgage-rate-predictions/',
        'post/the-difference-between-seller-financing-and-subject-to-a-comprehensive-guide-for-homeowner' => '/the-difference-between-seller-financing-and-subject-to-a-comprehensive-guide-for-homeowner/',
        'post/the-digital-shift-how-online-home-searches-impact-homebuying' => '/blog/',
        'post/the-emotional-side-of-selling-your-home-what-tennessee-homeowners-should-know' => '/blog/',
        'post/the-growing-trend-of-cash-home-sales-a-closer-look-at-the-numbers' => '/cash-buyer-vs-agent-tennessee/',
        'post/the-hidden-costs-of-selling-your-home-the-traditional-way' => '/the-hidden-costs-of-selling-your-home-the-traditional-way/',
        'post/the-modern-approach-to-property-sales-for-cash' => '/the-modern-approach-to-property-sales-for-cash/',
        'post/the-professional-choice-we-buy-houses-in-tennessee' => '/the-professional-choice-we-buy-houses-in-tennessee/',
        'post/the-pros-and-cons-of-selling-your-home-for-cash' => '/the-pros-and-cons-of-selling-your-home-for-cash/',
        'post/the-role-of-junk-removal-services-in-streamlining-cash-home-sales-in-tennessee' => '/the-role-of-junk-removal-services-in-streamlining-cash-home-sales-in-tennessee/',
        'post/the-silent-killer-carbon-monoxide-in-tennessee-homes' => '/selling-as-is-in-tennessee-disclosure-requirements/',
        'post/the-tennessee-foreclosure-process' => '/the-tennessee-foreclosure-process/',
        'post/top-5-reasons-tennessee-homeowners-are-selling-for-cash-in-2025' => '/top-5-reasons-tennessee-homeowners-are-selling-for-cash-in-2025/',
        'post/top-5-reasons-to-sell-your-home-to-a-cash-buyer-in-tennessee' => '/top-5-reasons-to-sell-your-home-to-a-cash-buyer-in-tennessee/',
        'post/top-reasons-homeowners-choose-cash-buyers-in-tennessee-over-realtors' => '/top-reasons-homeowners-choose-cash-buyers-in-tennessee-over-realtors/',
        'post/top-reasons-to-sell-your-distressed-house-to-a-cash-home-buyer-in-tennessee' => '/top-reasons-to-sell-your-distressed-house-to-a-cash-home-buyer-in-tennessee/',
        'post/top-reasons-to-sell-your-house-for-cash-a-quick-and-hassle-free-guide' => '/top-reasons-to-sell-your-house-for-cash-a-quick-and-hassle-free-guide/',
        'post/understanding-owner-financing-a-unique-way-to-sell-your-home' => '/understanding-owner-financing-a-unique-way-to-sell-your-home/',
        'post/understanding-residential-septic-systems-a-guide-for-tennessee-homeowners' => '/understanding-residential-septic-systems-a-guide-for-tennessee-homeowners/',
        'post/understanding-the-tennessee-real-estate-market-trends-and-predictions' => '/why-are-interest-rates-so-high-tennessee-cash-for-homes-2027-mortgage-rate-predictions/',
        'post/what-happens-when-you-inherit-a-house-with-a-mortgage-in-tennessee' => '/what-happens-when-you-inherit-a-house-with-a-mortgage-in-tennessee/',
        'post/what-happens-when-you-sell-a-home-in-pre-foreclosure-in-tennessee' => '/what-happens-when-you-sell-a-home-in-pre-foreclosure-in-tennessee/',
        'post/what-not-to-say-when-selling-a-house-avoid-these-common-seller-mistakes' => '/what-not-to-say-when-selling-a-house-avoid-these-common-seller-mistakes/',
        'post/why-2025-is-the-best-year-to-sell-your-home-with-tennessee-cash-for-homes' => '/cash-buyer-vs-agent-tennessee/',
        'post/why-cash-for-homes-is-the-easiest-way-to-sell-your-property-in-tennessee' => '/why-cash-for-homes-is-the-easiest-way-to-sell-your-property-in-tennessee/',
        'post/why-selling-your-house-for-cash-in-tennessee-is-the-smart-choice' => '/why-selling-your-house-for-cash-in-tennessee-is-the-smart-choice/',
        'post/why-selling-your-house-quickly-might-be-your-best-option' => '/why-selling-your-house-quickly-might-be-your-best-option/',
        'post/why-tennessee-cash-for-homes-is-the-best-choice-for-selling-your-home-in-tennessee' => '/why-tennessee-cash-for-homes-is-the-best-choice-for-selling-your-home-in-tennessee/',
        'post/why-tennessee-homeowners-are-choosing-cash-sales-insights-from-tennessee-cash-for-homes' => '/why-tennessee-homeowners-are-choosing-cash-sales-insights-from-tennessee-cash-for-homes/',
        // Dec 30 2026: 14 thin posts retired (blog cleanup REMOVE list, approved by
        // Karson Dec 22). Each 301s to the page in seo-reports/blog-cleanup-plan.md:
        // its current slug and, for the older posts, its dated permalink and Wix /post/ URL.
        'understanding-the-tennessee-real-estate-market-trends-and-predictions' => '/why-are-interest-rates-so-high-tennessee-cash-for-homes-2027-mortgage-rate-predictions/',
        '2024/04/28/understanding-the-tennessee-real-estate-market-trends-and-predictions' => '/why-are-interest-rates-so-high-tennessee-cash-for-homes-2027-mortgage-rate-predictions/',
        'planning-to-upgrade-a-guide-for-homeowners' => '/sell-my-house-relocating-tennessee/',
        '2024/05/29/planning-to-upgrade-a-guide-for-homeowners' => '/sell-my-house-relocating-tennessee/',
        'navigating-tennessee-s-2025-property-tax-changes-what-homeowners-need-to-know' => '/selling-a-house-with-delinquent-property-taxes-in-tennessee-a-guide-for-homeowners-behind-on-their-taxes/',
        '2025/04/11/navigating-tennessee-s-2025-property-tax-changes-what-homeowners-need-to-know' => '/selling-a-house-with-delinquent-property-taxes-in-tennessee-a-guide-for-homeowners-behind-on-their-taxes/',
        'post/navigating-tennessee-s-2025-property-tax-changes-what-homeowners-need-to-know' => '/selling-a-house-with-delinquent-property-taxes-in-tennessee-a-guide-for-homeowners-behind-on-their-taxes/',
        'the-comprehensive-home-loan-guide-for-future-homeowners-in-tennessee' => '/why-are-interest-rates-so-high-tennessee-cash-for-homes-2027-mortgage-rate-predictions/',
        '2024/04/07/the-comprehensive-home-loan-guide-for-future-homeowners-in-tennessee' => '/why-are-interest-rates-so-high-tennessee-cash-for-homes-2027-mortgage-rate-predictions/',
        'selling-your-tennessee-home-for-cash-how-the-seasons-impact-your-sale' => '/how-long-does-it-take-to-sell-a-house-in-tennessee/',
        '2025/08/08/selling-your-tennessee-home-for-cash-how-the-seasons-impact-your-sale' => '/how-long-does-it-take-to-sell-a-house-in-tennessee/',
        'a-seasonal-home-maintenance-checklist-for-tennessee-homeowners' => '/sell-as-is-vs-fix-up-tennessee/',
        'navigating-the-2025-tennessee-real-estate-market-a-comprehensive-guide-for-sellers' => '/why-are-interest-rates-so-high-tennessee-cash-for-homes-2027-mortgage-rate-predictions/',
        '2025/05/14/navigating-the-2025-tennessee-real-estate-market-a-comprehensive-guide-for-sellers' => '/why-are-interest-rates-so-high-tennessee-cash-for-homes-2027-mortgage-rate-predictions/',
        'selling-your-house-in-tennessee-in-2025-what-homeowners-need-to-know-for-a-successful-sale' => '/how-to-get-the-most-money-when-you-sell-your-house-in-tennessee/',
        '2025/04/23/selling-your-house-in-tennessee-in-2025-what-homeowners-need-to-know-for-a-successful-sale' => '/how-to-get-the-most-money-when-you-sell-your-house-in-tennessee/',
        'the-emotional-side-of-selling-your-home-what-tennessee-homeowners-should-know' => '/blog/',
        '2025/02/05/the-emotional-side-of-selling-your-home-what-tennessee-homeowners-should-know' => '/blog/',
        'why-2025-is-the-best-year-to-sell-your-home-with-tennessee-cash-for-homes' => '/cash-buyer-vs-agent-tennessee/',
        '2024/12/31/why-2025-is-the-best-year-to-sell-your-home-with-tennessee-cash-for-homes' => '/cash-buyer-vs-agent-tennessee/',
        'the-silent-killer-carbon-monoxide-in-tennessee-homes' => '/selling-as-is-in-tennessee-disclosure-requirements/',
        '2024/03/26/the-silent-killer-carbon-monoxide-in-tennessee-homes' => '/selling-as-is-in-tennessee-disclosure-requirements/',
        'the-digital-shift-how-online-home-searches-impact-homebuying' => '/blog/',
        '2024/03/05/the-digital-shift-how-online-home-searches-impact-homebuying' => '/blog/',
        'the-growing-trend-of-cash-home-sales-a-closer-look-at-the-numbers' => '/cash-buyer-vs-agent-tennessee/',
        '2024/03/05/the-growing-trend-of-cash-home-sales-a-closer-look-at-the-numbers' => '/cash-buyer-vs-agent-tennessee/',
        'what-to-do-when-your-tennessee-home-listing-expires' => '/cash-buyer-vs-agent-tennessee/',
        // Merged articles: these go to the page that replaced them.
        'post/how-to-identify-the-top-cash-home-buyers-in-murfreesboro-tn' => '/where-we-buy/murfreesboro/',
        'post/how-to-sell-a-home-in-tennessee-fast-tips-for-2025' => '/how-to-sell-your-house-fast-in-tennessee/',
        'post/how-to-sell-your-house-fast' => '/how-to-sell-your-house-fast-in-tennessee/',
        'post/how-to-sell-your-house-fast-in-tennessee-insider-tips-for-a-quick-hassle-free-sale' => '/how-to-sell-your-house-fast-in-tennessee/',
        'post/navigating-the-financial-landscape-understanding-the-cost-of-living-in-murfreesboro-tennessee' => '/where-we-buy/murfreesboro/',
        'post/navigating-the-property-landscape-insights-into-clarksville-s-real-estate-market' => '/where-we-buy/clarksville/',
        'post/navigating-the-tennessee-real-estate-market-a-guide-to-selling-your-home-fast' => '/how-to-sell-your-house-fast-in-tennessee/',
        'post/sell-your-house-fast-for-cash-a-step-by-step-guide-for-success' => '/how-to-sell-your-house-fast-in-tennessee/',
        'post/the-cost-of-living-in-clarksville-tennessee' => '/where-we-buy/clarksville/',
    );

    $path = trim( wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ?? '', '/' );
    if ( isset( $map[ $path ] ) ) {
        // Carry the query string through, so an ad click keeps its click ID
        // (gclid) and UTM tags. Without it the conversion can't be credited.
        $target = home_url( $map[ $path ] );
        $query  = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY );
        if ( $query ) {
            $target .= '?' . $query;
        }
        wp_safe_redirect( $target, 301 );
        exit;
    }
}

add_action( 'template_redirect', 'tcfh_render_sitemap' );
function tcfh_render_sitemap() {
    if ( ! get_query_var( 'tcfh_sitemap' ) ) return;

    header( 'Content-Type: application/xml; charset=utf-8' );
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    // Homepage
    echo '<url><loc>' . esc_url( home_url( '/' ) ) . '</loc><changefreq>weekly</changefreq><priority>1.0</priority></url>' . "\n";

    // Static pages
    $pages = get_pages( array( 'post_status' => 'publish' ) );
    foreach ( $pages as $page ) {
        $url = get_permalink( $page->ID );
        echo '<url><loc>' . esc_url( $url ) . '</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>' . "\n";
    }

    // Blog posts
    $posts = get_posts( array( 'post_status' => 'publish', 'numberposts' => -1 ) );
    foreach ( $posts as $post ) {
        $url = get_permalink( $post->ID );
        echo '<url><loc>' . esc_url( $url ) . '</loc><lastmod>' . get_the_modified_date( 'Y-m-d', $post ) . '</lastmod><changefreq>monthly</changefreq><priority>0.6</priority></url>' . "\n";
    }

    echo '</urlset>';
    exit;
}

/**
 * ── SEO: keep Jetpack's sitemap to final, indexable URLs ──
 *
 * Jetpack, not the tcfh_sitemap route above, is what actually answers
 * /sitemap.xml. Left alone it lists:
 *   - Every upload with no parent post in image-sitemap-1.xml. Jetpack falls
 *     back to the attachment page as the <loc>, and Rank Math 301s attachment
 *     pages to the homepage, so each one shows in Search Console as a redirect.
 *   - Pages that only exist to redirect (see tcfh_handle_legacy_redirects)
 *     or are noindex (/thank-you/).
 */
function tcfh_sitemap_excluded_slugs() {
    return array( 'blog-home', 'thank-you' );
}

add_filter( 'jetpack_sitemap_skip_post', function( $skip, $post ) {
    if ( in_array( $post->post_name, tcfh_sitemap_excluded_slugs(), true ) ) {
        return true;
    }
    $robots = get_post_meta( $post->ID, 'rank_math_robots', true );
    if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
        return true;
    }
    return $skip;
}, 10, 2 );

function tcfh_sitemap_skip_orphan_media( $skip, $post ) {
    if ( empty( $post->post_parent ) ) {
        return true;
    }
    // Customizer crops (site icon, logo) are parented to the original upload,
    // whose attachment page Rank Math also 301s. get_post_status() reports an
    // unattached attachment as 'publish', so check the type explicitly.
    $parent = get_post( $post->post_parent );
    if ( ! $parent || 'attachment' === $parent->post_type || 'publish' !== get_post_status( $parent ) ) {
        return true;
    }
    return $skip;
}
add_filter( 'jetpack_sitemap_image_skip_post', 'tcfh_sitemap_skip_orphan_media', 10, 2 );
add_filter( 'jetpack_sitemap_video_skip_post', 'tcfh_sitemap_skip_orphan_media', 10, 2 );

/**
 * ── SEO: robots.txt ──
 * Every search and AI crawler is allowed, including GPTBot, OAI-SearchBot,
 * ChatGPT-User, ClaudeBot, PerplexityBot, Google-Extended and
 * Applebot-Extended (owner's decision, Nov 6, 2026: we want to show up in AI
 * search answers). Do not add rules that block any of them.
 *
 * Runs last so nothing else (a WordPress.com privacy setting, Jetpack, or a
 * plugin) can append disallow rules for AI crawlers. The Sitemap lines come
 * from Jetpack, which prints them above this output (do_robotstxt), so they
 * are not repeated here.
 */
add_filter( 'robots_txt', function( $output, $public ) {
    $output  = "User-agent: *\n";
    $output .= "Allow: /\n";
    $output .= "Disallow: /wp-admin/\n";
    $output .= "Allow: /wp-admin/admin-ajax.php\n";
    return $output;
}, PHP_INT_MAX, 2 );

/**
 * ── SEO: Homepage title, description, and social tags ──
 * One source for every homepage title/description Rank Math prints
 * (<title>, meta description, og:, twitter:). Title stays under 60
 * characters and description under 155.
 */
const TCFH_HOME_TITLE = 'Sell My House Fast Tennessee | Tennessee Cash For Homes';
const TCFH_HOME_DESC  = 'Cash home buyers in Tennessee. We buy houses in any condition, pay closing costs, and close in as little as 7 days. Get your free cash offer today.';

add_filter( 'pre_get_document_title', function( $title ) {
    return is_front_page() ? TCFH_HOME_TITLE : $title;
}, 99 );

foreach ( array( 'rank_math/frontend/title', 'rank_math/opengraph/facebook/og_title', 'rank_math/opengraph/twitter/twitter_title' ) as $tcfh_hook ) {
    add_filter( $tcfh_hook, function( $title ) {
        return is_front_page() ? TCFH_HOME_TITLE : $title;
    }, 99 );
}
foreach ( array( 'rank_math/frontend/description', 'rank_math/opengraph/facebook/og_description', 'rank_math/opengraph/twitter/twitter_description' ) as $tcfh_hook ) {
    add_filter( $tcfh_hook, function( $desc ) {
        return is_front_page() ? TCFH_HOME_DESC : $desc;
    }, 99 );
}

/**
 * ── SEO: City and county page social titles ──
 * Rank Math builds og:title and twitter:title from the WordPress page name
 * ("Where We Buy Columbia TN - Tennessee Cash For Homes"), while the real
 * <title> comes from each template's meta_title. On every page under
 * /where-we-buy/ (not the index itself), copy the real title into both
 * social tags so they always match.
 */
function tcfh_is_area_page() {
    if ( ! is_page() ) return false;
    $uri = get_page_uri( get_queried_object_id() );
    return 0 === strpos( $uri, 'where-we-buy/' );
}
// Since Nov 10, 2026 the same holds on every page (situation, foreclosure,
// about, FAQ and the rest): the theme used to print its own og:title from the
// real title, and that was the one social sites read. Now Rank Math's single
// set carries it.
foreach ( array( 'rank_math/opengraph/facebook/og_title', 'rank_math/opengraph/twitter/twitter_title' ) as $tcfh_hook ) {
    add_filter( $tcfh_hook, function( $title ) {
        $is_inner_page = is_page() && ! is_front_page();
        return ( $is_inner_page || tcfh_is_area_page() ) ? html_entity_decode( wp_get_document_title(), ENT_QUOTES, 'UTF-8' ) : $title;
    }, 99 );
}

// Rank Math's Organization node is replaced by the theme's one business node
// (tcfh_rank_math_business_node). Rank Math also adds an Article to every
// page; pages already have a WebPage node, so the Article stays only on blog
// posts.
add_filter( 'rank_math/json_ld', function( $data ) {
    $data = tcfh_rank_math_business_node( $data );
    foreach ( $data as $key => $entity ) {
        if ( ! is_array( $entity ) ) continue;
        if ( is_page() && ( $entity['@type'] ?? '' ) === 'Article' ) {
            unset( $data[ $key ] );
        }
        // The comparison pages are written by the company, not a person:
        // name the business node as their author.
        if ( ( is_page_template( 'page-cash-buyer-vs-agent-tennessee.php' ) || is_page_template( 'page-sell-as-is-vs-fix-up-tennessee.php' ) ) && ( $entity['@type'] ?? '' ) === 'WebPage' ) {
            $data[ $key ]['author'] = array( '@id' => home_url( '/#organization' ) );
        }
    }
    return $data;
}, 99 );

/**
 * Align the main WordPress query on the blog/category archives with the
 * custom grid query in home.php (9 posts per page). Without this, WP's main
 * query uses the admin "Blog pages show at most" setting — if that differs
 * from 9, requests like /blog/page/N/ can 404 (falling back to index.php's
 * "No content found") even though the grid template would happily render.
 */
add_action( 'pre_get_posts', function( $q ) {
    if ( is_admin() || ! $q->is_main_query() ) return;
    if ( $q->is_home() || $q->is_category() ) {
        $q->set( 'posts_per_page', 9 );
    }
} );

/**
 * Remove first image from single post content (featured image already shown by template).
 */
add_filter( 'the_content', function( $content ) {
    if ( ! is_single() || ! in_the_loop() || ! is_main_query() ) return $content;
    // Remove the first <figure> containing an <img>, or a standalone <img>
    $content = preg_replace( '/<figure[^>]*>.*?<img[^>]*>.*?<\/figure>/is', '', $content, 1, $count );
    if ( ! $count ) {
        $content = preg_replace( '/<img[^>]*>/i', '', $content, 1 );
    }
    return $content;
} );

/**
 * Register page templates from subfolders
 */
add_filter( 'theme_page_templates', function( $templates, $theme, $post ) {
    $subdirs = [ 'city-pages', 'county-pages', 'foreclosure-pages' ];
    foreach ( $subdirs as $subdir ) {
        $dir = get_template_directory() . '/' . $subdir;
        if ( ! is_dir( $dir ) ) continue;
        foreach ( glob( $dir . '/page-*.php' ) as $file ) {
            $headers = get_file_data( $file, [ 'Template Name' => 'Template Name' ] );
            if ( ! empty( $headers['Template Name'] ) ) {
                $key = $subdir . '/' . basename( $file );
                $templates[ $key ] = $headers['Template Name'];
            }
        }
    }
    return $templates;
}, 10, 3 );

/**
 * Load page templates from subfolders
 */
add_filter( 'template_include', function( $template ) {
    $page_template = get_post_meta( get_the_ID(), '_wp_page_template', true );
    if ( empty( $page_template ) ) return $template;
    $subdirs = [ 'city-pages', 'county-pages', 'foreclosure-pages' ];
    foreach ( $subdirs as $subdir ) {
        if ( strpos( $page_template, $subdir . '/' ) === 0 ) {
            $full_path = get_template_directory() . '/' . $page_template;
            if ( file_exists( $full_path ) ) return $full_path;
        }
    }
    return $template;
} );

/* ────────────────────────────────────────────────────────────────────────
 * LEAD CAPTURE PIPELINE
 *
 * Reliability stack for the three lead-capture forms (CRM / Investors /
 * Lenders). Every submission lands in a local table first, fires an email
 * notification, then attempts a live Airtable sync. Failed syncs are queued
 * for cron retry so a transient Airtable issue can never drop a lead.
 *
 *   tcfh_lead_save_and_sync()    — entry point used by the AJAX handlers
 *   tcfh_lead_insert_row()       — local DB write (source of truth)
 *   tcfh_lead_send_email()       — wp_mail notification
 *   tcfh_lead_airtable_post()    — single Airtable POST attempt
 *   tcfh_lead_do_retry()         — wp-cron retry handler
 *
 * Admin dashboard lives at WP Admin → Leads. Background crons handle the
 * weekly summary and the daily failure-threshold alert.
 * ──────────────────────────────────────────────────────────────────────── */

define( 'TCFH_LEAD_DB_VERSION',          '1' );
define( 'TCFH_LEAD_ALERT_EMAIL',         'karson@tncashforhomes.com' );
define( 'TCFH_LEAD_AIRTABLE_TIMEOUT',    10 ); // synchronous attempt
define( 'TCFH_LEAD_RETRY_TIMEOUT',       30 ); // cron retries
define( 'TCFH_LEAD_MAX_ATTEMPTS',        4 );  // 1 sync + 3 cron retries
define( 'TCFH_LEAD_FAILURE_THRESHOLD',   3 );  // alert when daily failures ≥ this

/**
 * Returns the leads table name with the WP prefix.
 */
function tcfh_leads_table() {
    global $wpdb;
    return $wpdb->prefix . 'tcfh_leads';
}

/**
 * Installs or upgrades the leads table. Idempotent.
 */
function tcfh_leads_install() {
    $installed = get_option( 'tcfh_leads_db_version' );
    if ( $installed === TCFH_LEAD_DB_VERSION ) {
        return;
    }

    global $wpdb;
    $table   = tcfh_leads_table();
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table} (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        submitted_at DATETIME NOT NULL,
        lead_type VARCHAR(20) NOT NULL DEFAULT 'lead',
        name VARCHAR(190) NOT NULL DEFAULT '',
        phone VARCHAR(40) NOT NULL DEFAULT '',
        email VARCHAR(190) NOT NULL DEFAULT '',
        address VARCHAR(255) NOT NULL DEFAULT '',
        lead_source VARCHAR(190) NOT NULL DEFAULT '',
        payload LONGTEXT NULL,
        airtable_id VARCHAR(40) NOT NULL DEFAULT '',
        sync_status VARCHAR(20) NOT NULL DEFAULT 'pending',
        attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        last_error TEXT NULL,
        last_attempt_at DATETIME NULL,
        PRIMARY KEY  (id),
        KEY sync_status (sync_status),
        KEY submitted_at (submitted_at),
        KEY lead_type (lead_type)
    ) {$charset};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );

    update_option( 'tcfh_leads_db_version', TCFH_LEAD_DB_VERSION );
}
add_action( 'after_setup_theme', 'tcfh_leads_install' );

/**
 * Ensures the recurring crons are scheduled. Runs once per request and is a
 * no-op when the events are already on the schedule.
 */
function tcfh_leads_ensure_cron() {
    if ( ! wp_next_scheduled( 'tcfh_weekly_summary' ) ) {
        wp_schedule_event( strtotime( 'next monday 8:00am' ), 'weekly', 'tcfh_weekly_summary' );
    }
    if ( ! wp_next_scheduled( 'tcfh_daily_failure_check' ) ) {
        wp_schedule_event( time() + 3600, 'daily', 'tcfh_daily_failure_check' );
    }
}
add_action( 'init', 'tcfh_leads_ensure_cron' );

/**
 * Primary entry point — called by the three submit handlers.
 *
 * @param array  $row             Row data (lead_type, name, phone, email,
 *                                address, lead_source, payload).
 * @param string $airtable_table  Airtable table name (CRM | Investors | Lenders).
 * @return array { row_id: int, synced: bool }
 */
function tcfh_lead_save_and_sync( array $row, $airtable_table ) {
    $row_id = tcfh_lead_insert_row( $row );

    if ( ! $row_id ) {
        // DB insert failed — extremely rare, but still alert because the lead
        // is at risk of being lost. The email below is our fallback.
        error_log( '[TCFH Lead] Local DB insert failed: ' . print_r( $row, true ) );
    } else {
        // Secondary "paper trail" email — fires only on confirmed DB success,
        // independent of Airtable and clearly tagged so it can be filtered
        // separately from the primary lead alert below.
        tcfh_lead_send_db_confirm_email( $row, $row_id );
    }

    // Always email before touching Airtable so a slow/broken Airtable can never
    // suppress the notification.
    tcfh_lead_send_email( $row, $row_id, 'pending' );

    $api_token = tcfh_airtable_token();
    $base_id   = tcfh_airtable_base_id();

    if ( ! $api_token || ! $base_id ) {
        error_log( '[TCFH Lead] Airtable token not set — lead saved locally only (row ' . $row_id . ').' );
        if ( $row_id ) {
            tcfh_lead_update_status( $row_id, array(
                'sync_status'     => 'failed',
                'attempts'        => 1,
                'last_error'      => 'Airtable token not set (Settings → Lead Integration)',
                'last_attempt_at' => current_time( 'mysql' ),
            ) );
            wp_schedule_single_event( time() + 300, 'tcfh_lead_retry_sync', array( $row_id ) );
        }
        return array( 'row_id' => $row_id, 'synced' => false );
    }

    $synced = tcfh_lead_airtable_post(
        $row_id,
        $airtable_table,
        $row['payload'],
        TCFH_LEAD_AIRTABLE_TIMEOUT,
        1 // attempt number
    );

    if ( ! $synced && $row_id ) {
        wp_schedule_single_event( time() + 300, 'tcfh_lead_retry_sync', array( $row_id ) );
    }

    return array( 'row_id' => $row_id, 'synced' => $synced );
}

/**
 * Inserts a row into the leads table. Returns the new ID or 0 on failure.
 */
function tcfh_lead_insert_row( array $row ) {
    global $wpdb;
    $now = current_time( 'mysql' );

    $payload_json = isset( $row['payload'] ) ? wp_json_encode( $row['payload'] ) : '';

    $ok = $wpdb->insert(
        tcfh_leads_table(),
        array(
            'submitted_at' => $now,
            'lead_type'    => $row['lead_type'] ?? 'lead',
            'name'         => $row['name'] ?? '',
            'phone'        => $row['phone'] ?? '',
            'email'        => $row['email'] ?? '',
            'address'      => $row['address'] ?? '',
            'lead_source'  => $row['lead_source'] ?? '',
            'payload'      => $payload_json,
            'sync_status'  => 'pending',
            'attempts'     => 0,
        ),
        array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
    );

    return $ok ? (int) $wpdb->insert_id : 0;
}

/**
 * Updates an existing row with sync state changes.
 */
function tcfh_lead_update_status( $row_id, array $fields ) {
    if ( ! $row_id ) return false;
    global $wpdb;
    return $wpdb->update( tcfh_leads_table(), $fields, array( 'id' => (int) $row_id ) );
}

/**
 * Sends an Airtable POST. Updates the DB row with the outcome. Returns bool.
 */
function tcfh_lead_airtable_post( $row_id, $airtable_table, array $fields, $timeout, $attempt_number ) {
    $api_token = tcfh_airtable_token();
    $base_id   = tcfh_airtable_base_id();

    if ( ! $api_token || ! $base_id ) {
        tcfh_lead_update_status( $row_id, array(
            'sync_status'     => 'failed',
            'attempts'        => $attempt_number,
            'last_error'      => 'Airtable token not set (Settings → Lead Integration)',
            'last_attempt_at' => current_time( 'mysql' ),
        ) );
        return false;
    }

    if ( 'Investors' === $airtable_table ) {
        // The Investors table uses its own field names. Translate at send time
        // so live submissions, retries and the one-time import all match it.
        $fields = tcfh_investor_airtable_fields( $fields, tcfh_lead_submitted_at( $row_id ) );
    } elseif ( empty( $fields['Submitted At'] ) ) {
        // Stamp a 'Submitted At' value if not already in the payload, so retried
        // syncs preserve the original submission time.
        $fields['Submitted At'] = current_time( 'c' );
    }

    $response = wp_remote_post(
        'https://api.airtable.com/v0/' . $base_id . '/' . rawurlencode( $airtable_table ),
        array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_token,
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode( array(
                'records' => array( array( 'fields' => $fields ) ),
            ) ),
            'timeout' => (int) $timeout,
        )
    );

    if ( is_wp_error( $response ) ) {
        $err = tcfh_airtable_redact( $response->get_error_message() );
        error_log( '[TCFH Airtable] Transport error (row ' . $row_id . ', attempt ' . $attempt_number . '): ' . $err );
        tcfh_lead_update_status( $row_id, array(
            'sync_status'     => 'failed',
            'attempts'        => $attempt_number,
            'last_error'      => substr( 'Transport: ' . $err, 0, 1000 ),
            'last_attempt_at' => current_time( 'mysql' ),
        ) );
        return false;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );

    if ( $code >= 200 && $code < 300 ) {
        $decoded = json_decode( $body, true );
        $rec_id  = '';
        if ( is_array( $decoded ) && ! empty( $decoded['records'][0]['id'] ) ) {
            $rec_id = $decoded['records'][0]['id'];
        }
        tcfh_lead_update_status( $row_id, array(
            'sync_status'     => 'success',
            'attempts'        => $attempt_number,
            'airtable_id'     => $rec_id,
            'last_error'      => '',
            'last_attempt_at' => current_time( 'mysql' ),
        ) );
        return true;
    }

    $body = tcfh_airtable_redact( $body );
    if ( 401 === (int) $code || 403 === (int) $code ) {
        // Wrong, revoked, or under-scoped token. Say so plainly in admin.
        $body = 'Airtable rejected the token. Check Settings → Lead Integration. ' . $body;
    }
    error_log( '[TCFH Airtable] HTTP ' . $code . ' (row ' . $row_id . ', attempt ' . $attempt_number . '): ' . substr( $body, 0, 600 ) );
    tcfh_lead_update_status( $row_id, array(
        'sync_status'     => 'failed',
        'attempts'        => $attempt_number,
        'last_error'      => substr( 'HTTP ' . $code . ': ' . $body, 0, 1000 ),
        'last_attempt_at' => current_time( 'mysql' ),
    ) );
    return false;
}

/**
 * Secondary "paper trail" email — fires the instant a row lands in the local
 * DB, before any Airtable work. Independent of Airtable by construction, and
 * tagged "[DB-CONFIRM #N]" in the subject so it's trivially filterable in the
 * inbox vs. the primary lead alert that follows. The goal is real-time proof
 * that the lead exists in our database, no matter what happens downstream.
 */
function tcfh_lead_send_db_confirm_email( array $row, $row_id ) {
    $name        = $row['name'] ?? '';
    $phone       = $row['phone'] ?? '';
    $email       = $row['email'] ?? '';
    $address     = $row['address'] ?? '';
    $lead_source = $row['lead_source'] ?? '';
    $lead_type   = $row['lead_type'] ?? 'lead';

    $label = ( $address ?: $name ?: 'lead' );
    $subject = sprintf( '[DB-CONFIRM #%d] %s — %s', (int) $row_id, ucfirst( $lead_type ), $label );

    $body_lines = array(
        'A lead has been written to the local database. This email is your',
        'independent paper trail — sent the moment the row hits wp_tcfh_leads,',
        'before any Airtable sync is attempted.',
        '',
        'Row ID:        ' . (int) $row_id,
        'Lead type:     ' . $lead_type,
        'Name:          ' . $name,
        'Phone:         ' . $phone,
    );
    if ( $email )       $body_lines[] = 'Email:         ' . $email;
    if ( $address )     $body_lines[] = 'Address:       ' . $address;
    if ( $lead_source ) $body_lines[] = 'Lead source:   ' . $lead_source;
    $body_lines[] = 'Submitted:     ' . current_time( 'Y-m-d H:i:s T' );
    $body_lines[] = '';
    $body_lines[] = 'A separate "New Lead" email with the formatted summary will follow.';
    $body_lines[] = 'View in WP Admin → Leads.';

    $to = apply_filters( 'tcfh_lead_alert_email', TCFH_LEAD_ALERT_EMAIL );

    $sent = wp_mail( $to, $subject, implode( "\n", $body_lines ) );
    if ( ! $sent ) {
        error_log( '[TCFH Lead] DB-confirm email failed for row ' . $row_id );
    }
}

/**
 * Sends a notification email for a single submission. Fires before the
 * Airtable attempt so a broken sync can never suppress the notification.
 */
function tcfh_lead_send_email( array $row, $row_id, $sync_status ) {
    $name        = $row['name'] ?? '';
    $phone       = $row['phone'] ?? '';
    $email       = $row['email'] ?? '';
    $address     = $row['address'] ?? '';
    $lead_source = $row['lead_source'] ?? '';
    $lead_type   = $row['lead_type'] ?? 'lead';

    switch ( $lead_type ) {
        case 'investor':
            $subject = 'New Investor — ' . ( $name ?: 'no name' );
            break;
        case 'lender':
            $subject = 'New Lender — ' . ( $name ?: 'no name' );
            break;
        default:
            $subject = 'New Lead — ' . ( $address ?: 'no address' );
    }

    $body_lines = array(
        'Lead type:     ' . $lead_type,
        'Name:          ' . $name,
        'Phone:         ' . $phone,
    );
    if ( $email )       $body_lines[] = 'Email:         ' . $email;
    if ( $address )     $body_lines[] = 'Address:       ' . $address;
    if ( $lead_source ) $body_lines[] = 'Lead source:   ' . $lead_source;
    $body_lines[] = 'Submitted:     ' . current_time( 'Y-m-d H:i:s T' );
    $body_lines[] = 'Local row ID:  ' . ( $row_id ?: '(insert failed)' );
    $body_lines[] = 'Airtable:      ' . $sync_status;

    if ( ! empty( $row['payload'] ) && is_array( $row['payload'] ) ) {
        $extras = array();
        foreach ( $row['payload'] as $k => $v ) {
            if ( in_array( $k, array( 'Lead Name', 'Name', 'Phone Number', 'Phone', 'Email', 'Address', 'Lead Source' ), true ) ) continue;
            if ( is_scalar( $v ) && $v !== '' ) $extras[] = $k . ': ' . $v;
        }
        if ( $extras ) {
            $body_lines[] = '';
            $body_lines[] = 'Additional fields:';
            $body_lines = array_merge( $body_lines, $extras );
        }
    }

    $body_lines[] = '';
    $body_lines[] = 'View / retry in WP Admin → Leads.';

    $to = apply_filters( 'tcfh_lead_alert_email', TCFH_LEAD_ALERT_EMAIL );

    $sent = wp_mail( $to, $subject, implode( "\n", $body_lines ) );
    if ( ! $sent ) {
        error_log( '[TCFH Lead] Notification email failed for row ' . $row_id );
    }
}

/**
 * WP-Cron callback. Retries Airtable sync for a single row.
 */
function tcfh_lead_do_retry( $row_id ) {
    global $wpdb;
    $row_id = (int) $row_id;
    if ( ! $row_id ) return;

    $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . tcfh_leads_table() . ' WHERE id = %d', $row_id ), ARRAY_A );
    if ( ! $row ) return;
    if ( $row['sync_status'] === 'success' ) return;
    if ( (int) $row['attempts'] >= TCFH_LEAD_MAX_ATTEMPTS ) return;

    $payload = json_decode( $row['payload'], true );
    if ( ! is_array( $payload ) ) $payload = array();

    $airtable_table = tcfh_lead_table_for_type( $row['lead_type'] );
    $attempt_no     = (int) $row['attempts'] + 1;

    $ok = tcfh_lead_airtable_post( $row_id, $airtable_table, $payload, TCFH_LEAD_RETRY_TIMEOUT, $attempt_no );

    if ( $ok ) return;

    // Schedule next retry with backoff: 15m, 30m, 60m for attempts 3, 4, 5.
    $next_delays = array( 900, 1800, 3600 );
    if ( $attempt_no < TCFH_LEAD_MAX_ATTEMPTS ) {
        $idx   = min( $attempt_no - 1, count( $next_delays ) - 1 );
        $delay = $next_delays[ $idx ];
        wp_schedule_single_event( time() + $delay, 'tcfh_lead_retry_sync', array( $row_id ) );
    } else {
        // Final failure — alert.
        $subject = '[ACTION NEEDED] Lead sync to Airtable exhausted retries — row ' . $row_id;
        $body    = "A lead submission could not be synced to Airtable after " . TCFH_LEAD_MAX_ATTEMPTS . " attempts.\n\n"
                 . "Row ID: {$row_id}\n"
                 . "Name:   {$row['name']}\n"
                 . "Phone:  {$row['phone']}\n"
                 . "Email:  {$row['email']}\n"
                 . "Addr:   {$row['address']}\n"
                 . "Source: {$row['lead_source']}\n"
                 . "Last error: {$row['last_error']}\n\n"
                 . "Open WP Admin → Leads and click 'Retry Sync' once the underlying issue is resolved.";
        wp_mail( apply_filters( 'tcfh_lead_alert_email', TCFH_LEAD_ALERT_EMAIL ), $subject, $body );
    }
}
add_action( 'tcfh_lead_retry_sync', 'tcfh_lead_do_retry', 10, 1 );

/**
 * Local (site time zone) submission time of a stored lead, as 'Y-m-d H:i:s'.
 * Falls back to now when the row is missing (e.g. the DB insert failed).
 */
function tcfh_lead_submitted_at( $row_id ) {
    global $wpdb;
    $at = $row_id ? $wpdb->get_var( $wpdb->prepare( 'SELECT submitted_at FROM ' . tcfh_leads_table() . ' WHERE id = %d', (int) $row_id ) ) : '';
    return $at ? (string) $at : current_time( 'mysql' );
}

/**
 * Builds the Airtable record for the Investors table from a stored investor
 * payload. Stored payloads use the form's own keys (Name, Email, Phone,
 * Preferred Market, Strategy, Notes); the Investors table uses the names below.
 * "Lead Source" is not sent (the table is investors-only).
 */
function tcfh_investor_airtable_fields( array $p, $submitted_local ) {
    $pick = function ( $keys ) use ( $p ) {
        foreach ( (array) $keys as $k ) {
            if ( isset( $p[ $k ] ) && is_scalar( $p[ $k ] ) && trim( (string) $p[ $k ] ) !== '' ) {
                return trim( (string) $p[ $k ] );
            }
        }
        return '';
    };

    $fields = array(
        'Full Name'                     => $pick( array( 'Full Name', 'Name' ) ),
        'Email Address'                 => $pick( array( 'Email Address', 'Email' ) ),
        'Phone Number'                  => $pick( array( 'Phone Number', 'Phone' ) ),
        'Preferred Market'              => $pick( 'Preferred Market' ),
        'Primary Strategy'              => $pick( array( 'Primary Strategy', 'Strategy' ) ),
        'Anything Else We Should Know?' => $pick( array( 'Anything Else We Should Know?', 'Notes' ) ),
        'Lead Status'                   => 'Not Called',
        // Date-only field: send the local (Central) calendar date of submission.
        'Submitted Date'                => substr( (string) $submitted_local, 0, 10 ),
    );

    return array_filter( $fields, function ( $v ) { return $v !== ''; } );
}

/**
 * One-time catch-up for investor leads that never reached Airtable.
 * Returns array( 'send' => rows, 'skip' => rows with 'dup_of' set ).
 * A row is skipped as a duplicate when a LATER investor row has the same email.
 */
function tcfh_investor_import_plan() {
    global $wpdb;
    $table = tcfh_leads_table();
    $all   = $wpdb->get_results(
        "SELECT id, submitted_at, name, email, airtable_id, sync_status FROM {$table}
          WHERE lead_type = 'investor' ORDER BY submitted_at ASC, id ASC",
        ARRAY_A
    );

    $latest_by_email = array();
    foreach ( $all as $r ) {
        $key = strtolower( trim( $r['email'] ) );
        if ( $key !== '' ) $latest_by_email[ $key ] = (int) $r['id'];
    }

    $plan = array( 'send' => array(), 'skip' => array() );
    foreach ( $all as $r ) {
        if ( $r['airtable_id'] !== '' || in_array( $r['sync_status'], array( 'success', 'skipped' ), true ) ) {
            continue; // already in Airtable, or already handled
        }
        $key = strtolower( trim( $r['email'] ) );
        if ( $key !== '' && $latest_by_email[ $key ] !== (int) $r['id'] ) {
            $r['dup_of']    = $latest_by_email[ $key ];
            $plan['skip'][] = $r;
        } else {
            $plan['send'][] = $r;
        }
    }
    return $plan;
}

/**
 * Map a stored lead_type to the Airtable table name.
 */
function tcfh_lead_table_for_type( $lead_type ) {
    switch ( $lead_type ) {
        case 'investor': return 'Investors';
        case 'lender':   return 'Lenders';
        default:         return 'CRM';
    }
}

/* ── Weekly summary ───────────────────────────────────────────────────── */

function tcfh_weekly_summary_send() {
    global $wpdb;
    $table = tcfh_leads_table();
    $since = gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS );

    $total   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE submitted_at >= %s", $since ) );
    $success = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE submitted_at >= %s AND sync_status = 'success'", $since ) );
    $failed  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE submitted_at >= %s AND sync_status = 'failed'", $since ) );
    $pending = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE submitted_at >= %s AND sync_status = 'pending'", $since ) );

    $subject = 'Weekly lead summary — ' . $total . ' leads, ' . $failed . ' failed';
    $body    = "Lead activity for the past 7 days:\n\n"
             . "Total received:     {$total}\n"
             . "Synced to Airtable: {$success}\n"
             . "Failed (need attn): {$failed}\n"
             . "Still pending:      {$pending}\n\n";

    if ( $failed > 0 ) {
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, submitted_at, name, address, last_error FROM {$table}
              WHERE submitted_at >= %s AND sync_status = 'failed'
              ORDER BY submitted_at DESC LIMIT 25",
            $since
        ), ARRAY_A );
        $body .= "Failed submissions:\n";
        foreach ( $rows as $r ) {
            $body .= "  #{$r['id']}  {$r['submitted_at']}  {$r['name']}  {$r['address']}\n"
                  .  "         {$r['last_error']}\n";
        }
        $body .= "\nReview at WP Admin → Leads.\n";
    }

    wp_mail( apply_filters( 'tcfh_lead_alert_email', TCFH_LEAD_ALERT_EMAIL ), $subject, $body );
}
add_action( 'tcfh_weekly_summary', 'tcfh_weekly_summary_send' );

/* ── Daily failure-threshold alert ─────────────────────────────────────── */

function tcfh_daily_failure_check_run() {
    global $wpdb;
    $table = tcfh_leads_table();
    $since = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );

    $failed = (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$table}
          WHERE submitted_at >= %s
            AND sync_status = 'failed'
            AND attempts >= %d",
        $since,
        TCFH_LEAD_MAX_ATTEMPTS
    ) );

    if ( $failed < TCFH_LEAD_FAILURE_THRESHOLD ) {
        return;
    }

    // Throttle: at most one alert per 12 hours so a sustained outage doesn't
    // hammer the inbox.
    $last = (int) get_option( 'tcfh_last_failure_alert', 0 );
    if ( $last && time() - $last < 12 * HOUR_IN_SECONDS ) {
        return;
    }
    update_option( 'tcfh_last_failure_alert', time(), false );

    $subject = '[ALERT] ' . $failed . ' Airtable sync failures in the last 24h';
    $body    = "{$failed} lead(s) have failed to sync to Airtable in the past 24 hours "
             . "(after exhausting all " . TCFH_LEAD_MAX_ATTEMPTS . " retry attempts).\n\n"
             . "Review and retry from WP Admin → Leads.\n";

    wp_mail( apply_filters( 'tcfh_lead_alert_email', TCFH_LEAD_ALERT_EMAIL ), $subject, $body );
}
add_action( 'tcfh_daily_failure_check', 'tcfh_daily_failure_check_run' );

/* ── Admin: WP Admin → Leads ──────────────────────────────────────────── */

function tcfh_leads_admin_menu() {
    add_menu_page(
        'Leads',
        'Leads',
        'manage_options',
        'tcfh-leads',
        'tcfh_leads_admin_page',
        'dashicons-list-view',
        26
    );
}
add_action( 'admin_menu', 'tcfh_leads_admin_menu' );

/**
 * Handles "Retry Sync" button submissions before page render.
 */
function tcfh_leads_admin_handle_actions() {
    if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'tcfh-leads' ) return;
    if ( ! current_user_can( 'manage_options' ) ) return;

    if ( isset( $_POST['tcfh_action'] ) && $_POST['tcfh_action'] === 'retry' ) {
        check_admin_referer( 'tcfh_leads_retry' );
        $row_id = isset( $_POST['row_id'] ) ? (int) $_POST['row_id'] : 0;
        if ( $row_id ) {
            global $wpdb;
            // Reset attempts counter and status so the cron handler will run
            // a fresh round.
            $wpdb->update(
                tcfh_leads_table(),
                array( 'sync_status' => 'pending', 'attempts' => 0, 'last_error' => '' ),
                array( 'id' => $row_id )
            );
            // Kick off an immediate retry.
            wp_schedule_single_event( time() + 5, 'tcfh_lead_retry_sync', array( $row_id ) );
            // Also try once synchronously for instant feedback.
            $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . tcfh_leads_table() . ' WHERE id = %d', $row_id ), ARRAY_A );
            if ( $row ) {
                $payload = json_decode( $row['payload'], true );
                if ( ! is_array( $payload ) ) $payload = array();
                tcfh_lead_airtable_post( $row_id, tcfh_lead_table_for_type( $row['lead_type'] ), $payload, TCFH_LEAD_RETRY_TIMEOUT, 1 );
            }
            wp_safe_redirect( add_query_arg( array( 'page' => 'tcfh-leads', 'tcfh_msg' => 'retried' ), admin_url( 'admin.php' ) ) );
            exit;
        }
    }

    if ( isset( $_POST['tcfh_action'] ) && $_POST['tcfh_action'] === 'export' ) {
        check_admin_referer( 'tcfh_leads_export' );
        tcfh_leads_admin_export_csv();
        exit;
    }
}
add_action( 'admin_init', 'tcfh_leads_admin_handle_actions' );

/* ── Settings → Lead Integration (Airtable token) ─────────────────────────
 *
 * Administrators paste the Airtable token here. It is stored in the database
 * (option tcfh_airtable_token, not autoloaded), never printed back in full,
 * and never written to the repo. A TCFH_AIRTABLE_TOKEN constant in
 * wp-config.php, if present, overrides the saved value.
 * ──────────────────────────────────────────────────────────────────────── */

function tcfh_lead_integration_menu() {
    add_options_page(
        'Lead Integration',
        'Lead Integration',
        'manage_options',
        'tcfh-lead-integration',
        'tcfh_lead_integration_page'
    );
}
add_action( 'admin_menu', 'tcfh_lead_integration_menu' );

/**
 * Masked display: "pat…••••" plus the last 4 characters.
 */
function tcfh_airtable_token_mask( $token ) {
    $token = (string) $token;
    if ( $token === '' ) return '';
    return 'pat…••••••••' . substr( $token, -4 );
}

/**
 * Handles Save / Clear / Check token. Admin-only, nonce-checked.
 */
function tcfh_lead_integration_handle_post() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'You do not have permission to change this setting.', 403 );
    }
    check_admin_referer( 'tcfh_lead_integration' );

    $do  = isset( $_POST['tcfh_do'] ) ? sanitize_key( wp_unslash( $_POST['tcfh_do'] ) ) : '';
    $msg = 'nothing';

    if ( 'save' === $do ) {
        // Tokens contain only letters, digits and a dot; strip anything else
        // (spaces, line breaks) that sneaks in when pasting.
        $raw   = isset( $_POST['tcfh_airtable_token'] ) ? (string) wp_unslash( $_POST['tcfh_airtable_token'] ) : '';
        $token = preg_replace( '/[^A-Za-z0-9.]/', '', $raw );
        if ( $token === '' ) {
            $msg = 'empty';
        } elseif ( ! preg_match( '/^pat[A-Za-z0-9]{8,}\.[A-Za-z0-9]{16,}$/', $token ) ) {
            $msg = 'format';
        } else {
            if ( false === get_option( 'tcfh_airtable_token', false ) ) {
                add_option( 'tcfh_airtable_token', $token, '', false );
            } else {
                update_option( 'tcfh_airtable_token', $token, false );
            }
            $msg = 'saved';
        }
    } elseif ( 'clear' === $do ) {
        delete_option( 'tcfh_airtable_token' );
        $msg = 'cleared';
    } elseif ( 'check' === $do ) {
        $token = tcfh_airtable_token();
        if ( $token === '' ) {
            $msg = 'check_missing';
        } else {
            // whoami works with any valid token, whatever its scopes, and
            // reads no lead data.
            $res = wp_remote_get( 'https://api.airtable.com/v0/meta/whoami', array(
                'headers' => array( 'Authorization' => 'Bearer ' . $token ),
                'timeout' => 10,
            ) );
            if ( is_wp_error( $res ) ) {
                $msg = 'check_unreachable';
                error_log( '[TCFH Airtable] Token check transport error: ' . tcfh_airtable_redact( $res->get_error_message() ) );
            } else {
                $code = (int) wp_remote_retrieve_response_code( $res );
                if ( 200 === $code )                    $msg = 'check_ok';
                elseif ( 401 === $code || 403 === $code ) $msg = 'check_rejected';
                else                                     $msg = 'check_other';
            }
        }
    }

    $extra = array();
    if ( 'import_investors' === $do ) {
        // Lock so a double click can't send the same rows twice.
        if ( get_transient( 'tcfh_investor_import_lock' ) ) {
            $msg = 'import_busy';
        } else {
            set_transient( 'tcfh_investor_import_lock', 1, 5 * MINUTE_IN_SECONDS );
            $plan = tcfh_investor_import_plan();
            $ok = 0; $failed = 0; $skipped = 0;

            foreach ( $plan['skip'] as $r ) {
                tcfh_lead_update_status( (int) $r['id'], array(
                    'sync_status'     => 'skipped',
                    'last_error'      => 'Duplicate of #' . (int) $r['dup_of'] . ' (same email); not sent to Airtable.',
                    'last_attempt_at' => current_time( 'mysql' ),
                ) );
                $skipped++;
            }

            global $wpdb;
            foreach ( $plan['send'] as $r ) {
                $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . tcfh_leads_table() . ' WHERE id = %d', (int) $r['id'] ), ARRAY_A );
                if ( ! $row || $row['airtable_id'] !== '' ) continue;
                $payload = json_decode( $row['payload'], true );
                if ( ! is_array( $payload ) ) $payload = array();
                $sent = tcfh_lead_airtable_post( (int) $row['id'], 'Investors', $payload, TCFH_LEAD_RETRY_TIMEOUT, (int) $row['attempts'] + 1 );
                $sent ? $ok++ : $failed++;
            }

            delete_transient( 'tcfh_investor_import_lock' );
            $msg   = $failed ? 'import_partial' : 'import_done';
            $extra = array( 'ok' => $ok, 'failed' => $failed, 'skipped' => $skipped );
        }
    }

    wp_safe_redirect( add_query_arg(
        array_merge( array( 'page' => 'tcfh-lead-integration', 'tcfh_li' => $msg ), $extra ),
        admin_url( 'options-general.php' )
    ) );
    exit;
}
add_action( 'admin_post_tcfh_lead_integration', 'tcfh_lead_integration_handle_post' );

function tcfh_lead_integration_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    global $wpdb;
    $table       = tcfh_leads_table();
    $from_config = defined( 'TCFH_AIRTABLE_TOKEN' ) && TCFH_AIRTABLE_TOKEN;
    $saved       = (string) get_option( 'tcfh_airtable_token', '' );
    $active      = tcfh_airtable_token();

    $since       = gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS );
    $failed_7d   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE submitted_at >= %s AND sync_status = 'failed'", $since ) );
    $last_failed = $wpdb->get_row( "SELECT id, submitted_at, last_error FROM {$table} WHERE sync_status = 'failed' ORDER BY submitted_at DESC LIMIT 1", ARRAY_A );
    $last_ok     = $wpdb->get_var( "SELECT submitted_at FROM {$table} WHERE sync_status = 'success' ORDER BY submitted_at DESC LIMIT 1" );

    // Fixed messages only; nothing from the URL is echoed.
    $messages = array(
        'saved'             => array( 'success', 'Token saved. Click "Check token" to confirm Airtable accepts it.' ),
        'cleared'           => array( 'warning', 'Saved token removed. Leads will still be saved and emailed, but not sent to Airtable.' ),
        'empty'             => array( 'error',   'Nothing was pasted, so the saved token was not changed.' ),
        'format'            => array( 'error',   'That does not look like an Airtable personal access token (it should start with "pat" and contain a dot). Nothing was saved.' ),
        'check_ok'          => array( 'success', 'Airtable accepted the token. Submit one test lead to confirm it can write to the CRM table.' ),
        'check_rejected'    => array( 'error',   'Airtable rejected the token (revoked, mistyped, or expired). Paste a new one.' ),
        'check_missing'     => array( 'error',   'No token is set yet.' ),
        'check_unreachable' => array( 'warning', 'Could not reach Airtable from the server. Try again in a minute.' ),
        'check_other'       => array( 'warning', 'Airtable gave an unexpected answer. Try again, then submit a test lead.' ),
        'import_busy'       => array( 'warning', 'An import is already running. Wait a minute, then refresh this page.' ),
        'import_done'       => array( 'success', '' ),
        'import_partial'    => array( 'error',   '' ),
    );
    $key = isset( $_GET['tcfh_li'] ) ? sanitize_key( wp_unslash( $_GET['tcfh_li'] ) ) : '';
    if ( 'import_done' === $key || 'import_partial' === $key ) {
        $messages[ $key ][1] = sprintf(
            'Investor import: %d sent to Airtable, %d skipped as duplicates, %d failed.%s',
            isset( $_GET['ok'] ) ? (int) $_GET['ok'] : 0,
            isset( $_GET['skipped'] ) ? (int) $_GET['skipped'] : 0,
            isset( $_GET['failed'] ) ? (int) $_GET['failed'] : 0,
            'import_partial' === $key ? ' See Leads → Failed for the error, then click the button again to retry only the failed ones.' : ''
        );
    }
    $plan = tcfh_investor_import_plan();
    ?>
    <div class="wrap">
        <h1>Lead Integration</h1>
        <?php if ( isset( $messages[ $key ] ) ) : ?>
            <div class="notice notice-<?php echo esc_attr( $messages[ $key ][0] ); ?> is-dismissible"><p><?php echo esc_html( $messages[ $key ][1] ); ?></p></div>
        <?php endif; ?>

        <p>Website leads are always saved in WordPress (Leads menu) and emailed first. This token lets the site also copy each lead into Airtable. Only Administrators can see this page.</p>

        <h2>Airtable token</h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">Status</th>
                <td>
                    <?php if ( $from_config ) : ?>
                        <strong>Set in wp-config.php</strong> (<?php echo esc_html( tcfh_airtable_token_mask( $active ) ); ?>). This overrides anything saved below.
                    <?php elseif ( $saved !== '' ) : ?>
                        <strong>Saved</strong>: <code><?php echo esc_html( tcfh_airtable_token_mask( $saved ) ); ?></code>
                    <?php else : ?>
                        <strong style="color:#b32d2e">Not set.</strong> Leads are saved and emailed but not sent to Airtable.
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th scope="row">Base</th>
                <td><code><?php echo esc_html( tcfh_airtable_base_id() ); ?></code> (tables: CRM, Investors, Lenders)</td>
            </tr>
            <tr>
                <th scope="row">Recent sync health</th>
                <td>
                    Last lead synced to Airtable: <?php echo $last_ok ? esc_html( $last_ok ) : 'none yet'; ?><br>
                    Failed syncs in the last 7 days: <strong><?php echo (int) $failed_7d; ?></strong>
                    <?php if ( $last_failed ) : ?>
                        <br>Most recent failure (#<?php echo (int) $last_failed['id']; ?>, <?php echo esc_html( $last_failed['submitted_at'] ); ?>):
                        <code><?php echo esc_html( substr( tcfh_airtable_redact( $last_failed['last_error'] ), 0, 200 ) ); ?></code>
                    <?php endif; ?>
                    <br><a href="<?php echo esc_url( admin_url( 'admin.php?page=tcfh-leads&status=failed' ) ); ?>">Open failed leads to retry them</a>
                </td>
            </tr>
        </table>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'tcfh_lead_integration' ); ?>
            <input type="hidden" name="action" value="tcfh_lead_integration">
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="tcfh_airtable_token"><?php echo $saved !== '' ? 'Replace token' : 'Paste token'; ?></label></th>
                    <td>
                        <input type="password" id="tcfh_airtable_token" name="tcfh_airtable_token" value="" class="regular-text" autocomplete="new-password" spellcheck="false" placeholder="pat…">
                        <p class="description">Airtable → Builder hub → Personal access tokens. Scope <code>data.records:write</code>, access limited to this base. The full token is never shown again after saving.</p>
                    </td>
                </tr>
            </table>
            <p>
                <button type="submit" name="tcfh_do" value="save" class="button button-primary">Save token</button>
                <button type="submit" name="tcfh_do" value="check" class="button">Check token</button>
                <?php if ( $saved !== '' ) : ?>
                    <button type="submit" name="tcfh_do" value="clear" class="button button-link-delete" onclick="return confirm('Remove the saved Airtable token? Leads will still be saved and emailed.');">Remove saved token</button>
                <?php endif; ?>
            </p>
        </form>

        <?php if ( $plan['send'] || $plan['skip'] ) : ?>
            <h2>Past investor leads not yet in Airtable</h2>
            <p>These investor sign-ups are saved in WordPress but never reached the Airtable <strong>Investors</strong> table. Sending them creates one record each with Lead Status "Not Called" and the original submission date.</p>
            <table class="widefat striped" style="max-width:640px">
                <thead><tr><th>Lead #</th><th>Submitted</th><th>First name</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ( array_merge( $plan['send'], $plan['skip'] ) as $r ) :
                    $first = strtok( trim( $r['name'] ), " \t" ); ?>
                    <tr>
                        <td><?php echo (int) $r['id']; ?></td>
                        <td><?php echo esc_html( $r['submitted_at'] ); ?></td>
                        <td><?php echo esc_html( $first ?: '—' ); ?></td>
                        <td><?php echo isset( $r['dup_of'] ) ? esc_html( 'Skip: duplicate of #' . (int) $r['dup_of'] ) : 'Send'; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
                <?php wp_nonce_field( 'tcfh_lead_integration' ); ?>
                <input type="hidden" name="action" value="tcfh_lead_integration">
                <input type="hidden" name="tcfh_do" value="import_investors">
                <button type="submit" class="button button-primary"
                    onclick="this.disabled=true;this.form.submit();this.textContent='Sending… (up to a minute)';"
                    <?php disabled( '' === tcfh_airtable_token() ); ?>>
                    Send <?php echo count( $plan['send'] ); ?> past investor leads to Airtable
                </button>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

function tcfh_leads_admin_export_csv() {
    global $wpdb;
    $rows = $wpdb->get_results( 'SELECT * FROM ' . tcfh_leads_table() . ' ORDER BY submitted_at DESC', ARRAY_A );

    nocache_headers();
    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=tcfh-leads-' . gmdate( 'Y-m-d' ) . '.csv' );

    $out = fopen( 'php://output', 'w' );
    fputcsv( $out, array( 'id', 'submitted_at', 'lead_type', 'name', 'phone', 'email', 'address', 'lead_source', 'airtable_id', 'sync_status', 'attempts', 'last_error', 'last_attempt_at' ) );
    foreach ( $rows as $r ) {
        fputcsv( $out, array(
            $r['id'], $r['submitted_at'], $r['lead_type'], $r['name'], $r['phone'], $r['email'],
            $r['address'], $r['lead_source'], $r['airtable_id'], $r['sync_status'], $r['attempts'],
            $r['last_error'], $r['last_attempt_at'],
        ) );
    }
    fclose( $out );
}

function tcfh_leads_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    global $wpdb;
    $table = tcfh_leads_table();

    $filter = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
    $where  = '';
    if ( in_array( $filter, array( 'pending', 'success', 'failed' ), true ) ) {
        $where = $wpdb->prepare( 'WHERE sync_status = %s', $filter );
    }

    $total    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
    $n_succ   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE sync_status='success'" );
    $n_fail   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE sync_status='failed'" );
    $n_pend   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE sync_status='pending'" );

    $rows = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY submitted_at DESC LIMIT 200", ARRAY_A );
    $msg  = isset( $_GET['tcfh_msg'] ) ? sanitize_key( $_GET['tcfh_msg'] ) : '';

    ?>
    <div class="wrap">
      <h1>Leads</h1>
      <?php if ( $msg === 'retried' ): ?>
        <div class="notice notice-success is-dismissible"><p>Retry queued. Refresh in a few seconds to see the updated status.</p></div>
      <?php endif; ?>

      <p>
        <strong>Total:</strong> <?php echo $total; ?> &nbsp;|&nbsp;
        <strong>Synced:</strong> <?php echo $n_succ; ?> &nbsp;|&nbsp;
        <strong>Pending:</strong> <?php echo $n_pend; ?> &nbsp;|&nbsp;
        <strong style="color:#b32d2e;">Failed:</strong> <?php echo $n_fail; ?>
      </p>

      <p>
        Filter:
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcfh-leads' ) ); ?>">All</a> |
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcfh-leads&status=pending' ) ); ?>">Pending</a> |
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcfh-leads&status=success' ) ); ?>">Synced</a> |
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcfh-leads&status=failed' ) ); ?>">Failed</a>

        &nbsp;&nbsp;
        <form method="post" style="display:inline;">
          <?php wp_nonce_field( 'tcfh_leads_export' ); ?>
          <input type="hidden" name="tcfh_action" value="export" />
          <button class="button">Export CSV</button>
        </form>
      </p>

      <table class="widefat striped">
        <thead>
          <tr>
            <th>ID</th>
            <th>Submitted</th>
            <th>Type</th>
            <th>Name</th>
            <th>Phone</th>
            <th>Email</th>
            <th>Address</th>
            <th>Source</th>
            <th>Status</th>
            <th>Attempts</th>
            <th>Last error</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if ( ! $rows ): ?>
          <tr><td colspan="12">No submissions yet.</td></tr>
        <?php else: foreach ( $rows as $r ):
          $status_color = $r['sync_status'] === 'success' ? '#1a7e2a' : ( $r['sync_status'] === 'failed' ? '#b32d2e' : '#8a6d00' );
        ?>
          <tr>
            <td><?php echo (int) $r['id']; ?></td>
            <td><?php echo esc_html( $r['submitted_at'] ); ?></td>
            <td><?php echo esc_html( $r['lead_type'] ); ?></td>
            <td><?php echo esc_html( $r['name'] ); ?></td>
            <td><?php echo esc_html( $r['phone'] ); ?></td>
            <td><?php echo esc_html( $r['email'] ); ?></td>
            <td><?php echo esc_html( $r['address'] ); ?></td>
            <td><?php echo esc_html( $r['lead_source'] ); ?></td>
            <td><span style="color:<?php echo $status_color; ?>;font-weight:600;"><?php echo esc_html( $r['sync_status'] ); ?></span></td>
            <td><?php echo (int) $r['attempts']; ?></td>
            <td style="max-width:280px;font-size:11px;color:#666;"><?php echo esc_html( $r['last_error'] ); ?></td>
            <td>
              <?php if ( $r['sync_status'] !== 'success' ): ?>
                <form method="post" style="margin:0;">
                  <?php wp_nonce_field( 'tcfh_leads_retry' ); ?>
                  <input type="hidden" name="tcfh_action" value="retry" />
                  <input type="hidden" name="row_id" value="<?php echo (int) $r['id']; ?>" />
                  <button class="button button-small">Retry Sync</button>
                </form>
              <?php else: ?>
                <span style="color:#888;">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
      <p style="color:#666;font-size:12px;">Showing the most recent 200 rows. Use Export CSV for the full history.</p>

      <?php tcfh_dropped_admin_render(); ?>
    </div>
    <?php
}

/* ────────────────────────────────────────────────────────────────────────
 * DROPPED SUBMISSION LOG
 *
 * Records every submission attempt that *didn't* reach the leads table:
 *   nonce_fail      — stale or missing nonce (cached HTML, expired session)
 *   validation_fail — missing required field (autofill races, weird inputs)
 *   beacon          — last-resort sendBeacon from the client after a
 *                     fetch() failure; the row in wp_tcfh_leads will be
 *                     absent if the original request never reached PHP.
 *
 * Rendered at the bottom of WP Admin → Leads so dropped attempts are
 * visible right next to successful ones — no more silent loss.
 * ──────────────────────────────────────────────────────────────────────── */

define( 'TCFH_DROPPED_DB_VERSION', '1' );

function tcfh_dropped_table() {
    global $wpdb;
    return $wpdb->prefix . 'tcfh_dropped';
}

function tcfh_dropped_install() {
    $installed = get_option( 'tcfh_dropped_db_version' );
    if ( $installed === TCFH_DROPPED_DB_VERSION ) return;

    global $wpdb;
    $table   = tcfh_dropped_table();
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table} (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        recorded_at DATETIME NOT NULL,
        reason VARCHAR(40) NOT NULL DEFAULT '',
        ip VARCHAR(64) NOT NULL DEFAULT '',
        user_agent VARCHAR(255) NOT NULL DEFAULT '',
        referer VARCHAR(255) NOT NULL DEFAULT '',
        payload LONGTEXT NULL,
        PRIMARY KEY  (id),
        KEY recorded_at (recorded_at),
        KEY reason (reason)
    ) {$charset};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );

    update_option( 'tcfh_dropped_db_version', TCFH_DROPPED_DB_VERSION );
}
add_action( 'after_setup_theme', 'tcfh_dropped_install' );

/**
 * Records a dropped submission attempt. Best-effort; never throws.
 */
function tcfh_dropped_log_record( $reason, $raw_post ) {
    global $wpdb;

    // Strip the nonce + action so we don't store auth bits.
    $payload = is_array( $raw_post ) ? $raw_post : array();
    unset( $payload['nonce'], $payload['action'], $payload['_wp_http_referer'] );

    // Sanitize every scalar value.
    $clean = array();
    foreach ( $payload as $k => $v ) {
        $key = sanitize_key( $k );
        if ( is_scalar( $v ) ) {
            $clean[ $key ] = sanitize_text_field( (string) $v );
        }
    }

    $ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? substr( (string) $_SERVER['REMOTE_ADDR'], 0, 64 ) : '';
    $ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( (string) $_SERVER['HTTP_USER_AGENT'], 0, 255 ) : '';
    $ref = isset( $_SERVER['HTTP_REFERER'] ) ? substr( (string) $_SERVER['HTTP_REFERER'], 0, 255 ) : '';

    $wpdb->insert(
        tcfh_dropped_table(),
        array(
            'recorded_at' => current_time( 'mysql' ),
            'reason'      => substr( (string) $reason, 0, 40 ),
            'ip'          => $ip,
            'user_agent'  => $ua,
            'referer'     => $ref,
            'payload'     => wp_json_encode( $clean ),
        ),
        array( '%s', '%s', '%s', '%s', '%s', '%s' )
    );

    // For beacons specifically: email the owner so dropped leads turn up in
    // the inbox even when nobody is checking the admin dashboard. Deduped
    // by payload hash for 24h so a stuck localStorage replay can't flood
    // the inbox with the same lead over and over.
    if ( $reason === 'beacon' ) {
        $name    = $clean['name']    ?? '';
        $phone   = $clean['phone']   ?? '';
        $email   = $clean['email']   ?? '';
        $address = $clean['address'] ?? '';

        $dedup_key = 'tcfh_rescue_' . md5( $name . '|' . $phone . '|' . $email . '|' . $address );
        if ( ! get_transient( $dedup_key ) ) {
            set_transient( $dedup_key, 1, DAY_IN_SECONDS );

            $subject = '[RESCUE] Dropped lead via beacon — ' . ( $address ?: $name ?: 'no address' );
            $body    = "A lead submission failed every primary path and reached us only via the sendBeacon fallback. "
                     . "The visitor is gone — follow up by hand.\n\n"
                     . "Name:    {$name}\n"
                     . "Phone:   {$phone}\n"
                     . "Email:   {$email}\n"
                     . "Address: {$address}\n"
                     . "UA:      {$ua}\n"
                     . "Page:    {$ref}\n\n"
                     . "Full row: WP Admin → Leads (Dropped submissions section).";
            wp_mail( apply_filters( 'tcfh_lead_alert_email', TCFH_LEAD_ALERT_EMAIL ), $subject, $body );
        }
    }
}

/**
 * Renders the dropped-submission table under the main Leads view.
 */
function tcfh_dropped_admin_render() {
    global $wpdb;
    $table = tcfh_dropped_table();

    $rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY recorded_at DESC LIMIT 50", ARRAY_A );

    echo '<h2 style="margin-top:30px;">Dropped submissions</h2>';
    echo '<p style="color:#666;">Submissions that never reached the leads table. Beacon entries are likely real leads — follow up by hand.</p>';

    if ( ! $rows ) {
        echo '<p><em>None — your submit pipeline is currently clean.</em></p>';
        return;
    }

    echo '<table class="widefat striped"><thead><tr>'
       . '<th>When</th><th>Reason</th><th>Name</th><th>Phone</th><th>Email</th>'
       . '<th>Address</th><th>Page</th><th>Device</th>'
       . '</tr></thead><tbody>';
    foreach ( $rows as $r ) {
        $payload = json_decode( (string) $r['payload'], true );
        $payload = is_array( $payload ) ? $payload : array();
        $reason_color = $r['reason'] === 'beacon' ? '#b32d2e' : '#8a6d00';
        echo '<tr>'
           . '<td>' . esc_html( $r['recorded_at'] ) . '</td>'
           . '<td><span style="color:' . esc_attr( $reason_color ) . ';font-weight:600;">' . esc_html( $r['reason'] ) . '</span></td>'
           . '<td>' . esc_html( $payload['name']    ?? '' ) . '</td>'
           . '<td>' . esc_html( $payload['phone']   ?? '' ) . '</td>'
           . '<td>' . esc_html( $payload['email']   ?? '' ) . '</td>'
           . '<td>' . esc_html( $payload['address'] ?? '' ) . '</td>'
           . '<td style="max-width:240px;font-size:11px;color:#666;word-break:break-all;">' . esc_html( $r['referer'] ) . '</td>'
           . '<td style="max-width:240px;font-size:11px;color:#666;">' . esc_html( $r['user_agent'] ) . '</td>'
           . '</tr>';
    }
    echo '</tbody></table>';
}

/* ──────────────────────────────────────────────────────────────────────────
 * Daily/monthly/yearly stats email reports.
 * GA4 + Google Ads + Search Console → HTML email on WP-Cron.
 * Admin UI: Settings → Daily Reports.
 * ────────────────────────────────────────────────────────────────────────── */
require_once get_template_directory() . '/reports.php';
