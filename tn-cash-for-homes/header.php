<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1" />
  <link rel="icon" type="image/png" href="<?php echo get_template_directory_uri(); ?>/brand_assets/Favicon.png" />
  <link rel="apple-touch-icon" href="<?php echo get_template_directory_uri(); ?>/brand_assets/Favicon.png" />
  <link rel="preload" href="<?php echo esc_url( get_template_directory_uri() ); ?>/fonts/poppins-600.woff2" as="font" type="font/woff2" crossorigin />
  <link rel="preload" href="<?php echo esc_url( get_template_directory_uri() ); ?>/fonts/poppins-700.woff2" as="font" type="font/woff2" crossorigin />
  <link rel="preconnect" href="https://www.googletagmanager.com" crossorigin />
  <link rel="preconnect" href="https://www.google-analytics.com" crossorigin />
  <link rel="preconnect" href="https://www.clarity.ms" crossorigin />
  <link rel="dns-prefetch" href="https://www.clarity.ms" />
  <link rel="preconnect" href="https://seal-nashville.bbb.org" crossorigin />
  <link rel="dns-prefetch" href="https://seal-nashville.bbb.org" />
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#site-main">Skip to content</a>

<!-- ── NAVBAR ── -->
<nav class="nav">
  <div class="container">
    <div class="nav__inner">
      <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="nav__logo">
        <picture>
          <source type="image/webp" srcset="<?php echo esc_url( get_template_directory_uri() ); ?>/brand_assets/Tennessee%20Cash%20For%20Homes%20Logo.webp" />
          <img src="<?php echo esc_url( get_template_directory_uri() ); ?>/brand_assets/Tennessee%20Cash%20For%20Homes%20Logo.png" alt="Tennessee Cash For Homes" width="256" height="256" decoding="async" fetchpriority="low" />
        </picture>
        <span class="nav__logo-text" style="display:none;"><span style="color: #000000;">Tennessee</span> <span style="color: #84CC9C;">Cash</span> <span style="color: #000000;">For</span> <span style="color: #000000;">Homes</span></span>
      </a>
      <ul class="nav__links" id="navLinks">
        <li><a href="<?php echo esc_url( home_url( '/how-it-works/' ) ); ?>" <?php if ( is_page( 'how-it-works' ) ) echo 'class="active"'; ?>>How It Works</a></li>
        <li><a href="<?php echo esc_url( home_url( '/where-we-buy/' ) ); ?>" <?php if ( is_page( 'where-we-buy' ) ) echo 'class="active"'; ?>>Where We Buy</a></li>
        <li><a href="<?php echo esc_url( home_url( '/sell-your-land-1/' ) ); ?>" <?php if ( is_page( 'sell-your-land-1' ) ) echo 'class="active"'; ?>>Sell Your Land</a></li>
        <li class="nav__dropdown">
          <button class="nav__dropdown-toggle" aria-expanded="false" aria-haspopup="true">Resources <svg class="nav__dropdown-arrow" width="10" height="6" viewBox="0 0 10 6" fill="none" aria-hidden="true"><path d="M1 1l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
          <ul class="nav__dropdown-menu" role="menu">
            <li role="none"><a role="menuitem" href="<?php echo esc_url( home_url( '/faq/' ) ); ?>" <?php if ( is_page( 'faq' ) ) echo 'class="active"'; ?>>FAQ</a></li>
            <li role="none"><a role="menuitem" href="<?php echo esc_url( home_url( '/about/' ) ); ?>" <?php if ( is_page( 'about' ) ) echo 'class="active"'; ?>>About</a></li>
            <li role="none"><a role="menuitem" href="<?php echo esc_url( home_url( '/blog/' ) ); ?>" <?php if ( is_home() || is_archive() || is_single() ) echo 'class="active"'; ?>>Blog</a></li>
            <li role="none"><a role="menuitem" href="<?php echo esc_url( home_url( '/cash-buyer-vs-agent-tennessee/' ) ); ?>" <?php if ( is_page( 'cash-buyer-vs-agent-tennessee' ) ) echo 'class="active"'; ?>>Cash Buyer vs Agent</a></li>
            <li role="none"><a role="menuitem" href="<?php echo esc_url( home_url( '/facing-foreclosure/' ) ); ?>" <?php if ( is_page( 'facing-foreclosure' ) ) echo 'class="active"'; ?>>Facing Foreclosure</a></li>
            <li role="none"><a role="menuitem" href="<?php echo esc_url( home_url( '/investors/' ) ); ?>" <?php if ( is_page( array( 'investors-lenders', 'investors' ) ) ) echo 'class="active"'; ?>>Investors &amp; Lenders</a></li>
          </ul>
        </li>
        <li class="nav__cta-item"><a href="tel:+16158018126" class="nav__cta">(615) 801-8126</a></li>
      </ul>
      <div class="nav__hamburger" id="hamburger" aria-label="Menu" role="button" tabindex="0" aria-expanded="false" aria-controls="navLinks">
        <span></span><span></span><span></span>
      </div>
    </div>
  </div>
</nav>

<main id="site-main" class="site-main">
