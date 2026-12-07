<?php
/**
 * Template Name: Location - Gallatin
 *
 * Gallatin city page (Dec 2026 rewrite). Same section order and designs as
 * the Murfreesboro and Shelbyville pages, with the text written for Gallatin
 * and Sumner County wherever a section allows it.
 *
 * Shared with the other city pages and unchanged: the hero form, the proof
 * bar, the trust section (difference-section.php), the reviews carousel and
 * Areas We Serve. The market stats, situation cards and county resources use
 * the shared designs with Gallatin text passed in.
 *
 * Facts on this page and where they come from:
 *   - Recent sale: the owner's notes (recent-homes-data.php). ZIP code and month
 *     only, nothing about the seller beyond the notes, no dollar amounts.
 *   - Market figures: market-stats-data.php (Redfin, Zillow, Census), refreshed monthly.
 *   - City, county and state housing figures: U.S. Census Bureau ACS 5-year
 *     2020 to 2024 (tables B25034, B25035, B25003, B25024), pulled Dec 7, 2026.
 *     Census ZCTA to place relationship file (2020): 99.9% of Gallatin's land
 *     is in ZCTA 37066. Directions to nearby places from the Census Gazetteer.
 *   - Sumner County offices, checked Dec 7, 2026: sumnercountytn.gov (Register of
 *     Deeds incl. MyLandAlert, Trustee incl. tax relief and tax freeze, Assessor
 *     incl. greenbelt and the 5-year reappraisal, last 2024 and next 2029, Building
 *     and Codes) and sumnerchancerycourt.com (probate, small estate limited letters
 *     of authority, delinquent taxes after two years, one-year redemption). Divorce:
 *     Chancery Court (sumnerchancerycourt.com/civil) and Circuit Court (sumnercourts.com).
 *   - Tax freeze: Tennessee Comptroller tax freeze jurisdictions list (Sumner County
 *     and the City of Gallatin, both adopted 2008).
 *   - City of Gallatin, checked Dec 7, 2026: gallatintn.gov (Property Tax via the
 *     Recorder's Office at City Hall, due by the last day of February; Dangerous
 *     Buildings, incl. the bar on selling while a violation notice is unresolved;
 *     Historic District Commission, local H-1 districts East Main Street and
 *     Woodson Terrace, Certificate of Appropriateness incl. demolition).
 *   - Old Hickory Lake: managed by the U.S. Army Corps of Engineers, Nashville
 *     District; private docks need a Corps Shoreline Use Permit (36 CFR 327.30).
 *     Census TIGERweb: the lake lies south of the city (nearest mapped lake water
 *     about 1.3 km from the city boundary), so the page says "just south of the city".
 *   - Flood areas: FEMA National Flood Hazard Layer, Sumner County FIRM 47165C
 *     (Town Creek, Station Camp Creek, East Camp Creek, Rankin Branch, Bulls Creek,
 *     Albright Creek, Sink Hole Creek), queried Dec 7, 2026.
 *   - Foreclosure notice: Tenn. Code Ann. 35-5-101 (three publications in a county
 *     newspaper, the first at least 20 days before the sale).
 * No em or en dashes anywhere in the copy.
 */

$city = [
    'slug'       => 'gallatin',
    'county'     => 'Sumner',
    'name'       => 'Gallatin',
    'h1'         => 'Sell My House Fast in Gallatin TN',
    'meta_title' => 'Sell My House Fast in Gallatin TN | Cash Offer in 24 Hours',
    'meta_desc'  => 'We buy Gallatin houses for cash in any condition, anywhere in Sumner County, including homes with code problems. No repairs, no fees, your closing date.',
];

add_filter( 'pre_get_document_title', function( $title ) use ( $city ) {
    return $city['meta_title'];
}, 99 );
update_post_meta( get_the_ID(), '_tcfh_meta_desc', $city['meta_desc'] );
tcfh_set_page_area_served( array( 'Gallatin', 'Tennessee' ) );

get_header();

$slug    = $city['slug'];
$name    = $city['name'];
$gl_url  = function( $path ) { return esc_url( home_url( $path ) ); };
$check20 = '<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>';

// Market figures (market-stats-data.php). Every number and every "higher /
// lower than a year earlier" comes from the data file, so the sentences stay
// true when the figures are refreshed.
$gl_card   = function( $key ) use ( $slug ) { return tcfh_market_card( $slug, $key ); };
$gl_price  = $gl_card( 'median_sale_price' );
$gl_dom    = $gl_card( 'median_dom' );
$gl_sold   = $gl_card( 'homes_sold' );
$gl_s2l    = $gl_card( 'sale_to_list' );
$gl_pop    = $gl_card( 'population' );
$gl_income = $gl_card( 'median_income' );
$gl_built  = $gl_card( 'median_year_built' );
$gl_change = function( $card, $more, $less ) {
    if ( ! $card || empty( $card['change'] ) || ! in_array( $card['trend'] ?? '', array( 'up', 'down' ), true ) ) {
        return '';
    }
    $amount = trim( preg_replace( '/\s*vs a year earlier$/', '', $card['change'] ) );
    $amount = preg_replace( '/^1 days$/', '1 day', $amount );
    return $amount . ' ' . ( 'up' === $card['trend'] ? $more : $less );
};
$gl_period = ( $gl_price && preg_match( '/Redfin, (.+)$/', $gl_price['source'], $m ) ) ? $m[1] : '';
$gl_sold_n = $gl_sold ? (int) str_replace( ',', '', $gl_sold['value'] ) : 0;

// ── 1. Hero (offer form) and proof bar
get_template_part( 'location-hero', null, array(
    'type'           => 'city',
    'slug'           => $slug,
    'name'           => $name,
    'h1'             => $city['h1'],
    'subtitle'       => 'Inherited, worn out, facing code or county issues, or simply more house than you want to fix: we pay cash for Gallatin homes as they are, plus land anywhere in Sumner County. In December 2026 we met a Gallatin seller the day she called and closed in less than 14 days.',
    'subtitle_short' => 'Sumner County houses in any shape, any situation.',
    'id_prefix'      => 'loc',
) );
get_template_part( 'stats-strip' );

// ── 2. Gallatin Housing Market (shared design, Gallatin text)
$ms_name  = $name;
$ms_slug  = $slug;
$ms_type  = 'city';
$ms_intro = '';
if ( $gl_period && ( $gl_sold || $gl_price ) ) {
    $parts = array();
    if ( $gl_sold ) {
        $c = $gl_change( $gl_sold, 'more', 'fewer' );
        $parts[] = 'Redfin counted ' . $gl_sold['value'] . ' home sales in Gallatin from ' . $gl_period . ( $c ? ' (' . $c . ' than the same months a year earlier)' : '' ) . '.';
    }
    $s = array();
    if ( $gl_price ) {
        $c = $gl_change( $gl_price, 'higher', 'lower' );
        $s[] = 'The median sale price was ' . $gl_price['value'] . ( $c ? ' (' . $c . ' than a year before)' : '' );
    }
    if ( $gl_dom ) {
        $c = $gl_change( $gl_dom, 'more', 'fewer' );
        $s[] = ( $s ? 'the median home' : 'The median home' ) . ' spent ' . $gl_dom['value'] . ' on the market' . ( $c ? ' (' . $c . ' than a year before)' : '' );
    }
    if ( $s ) {
        $parts[] = implode( ', and ', $s ) . '.';
    }
    $ms_intro = implode( ' ', $parts ) . ' Each card below names its source.';
}
$ms_closing_html = 'About four in ten Gallatin homes were built in 2010 or later (Census Bureau), so an older house here is usually measured against something brand new. If yours is ready to show and you can wait, a listing could net you more, and we would rather you hear that from us up front. If it needs work first, our <a href="' . $gl_url( '/cash-buyer-vs-agent-tennessee/' ) . '">cash buyer vs agent comparison</a> shows what each route would leave in your pocket.';
include get_template_directory() . '/market-stats-section.php';

// ── 3. Why Gallatin Homeowners Choose Tennessee Cash For Homes (shared)
get_template_part( 'difference-section', null, array( 'place' => $name ) );

// ── 4. Reviews carousel (shared)
get_template_part( 'reviews-section' );

// ── 5. Situations We Help With (shared design, Gallatin card text)
$wwh_bg       = 'white';
$wwh_subtitle = 'Owners in Gallatin call us for all sorts of reasons. Each card explains how a sale to us works in that situation, along with what is particular to Sumner County.';
$wwh_copy     = array(
    '/sell-my-house-foreclosure-tennessee/'  => 'A Tennessee lender usually forecloses through a trustee\'s sale it schedules itself, not through a lawsuit. State law has the sale advertised three times in a newspaper published in the county, starting at least 20 days ahead. Selling your Gallatin house to us before then pays the lender from the sale, and if you owe more than the house is worth, ask us about a short sale.',
    '/sell-my-house-divorce-tennessee/'      => 'A Sumner County divorce can be filed in Chancery Court or Circuit Court. Whichever one has your case, if the settlement or decree says the Gallatin house has to be sold, we can buy it in its present condition and close when the agreement requires. The loan is paid off at the closing table, and the remaining money is divided according to the decree.',
    '/sell-inherited-house-tennessee/'       => 'An inherited Gallatin house usually can\'t be sold until someone has legal authority over the estate (see Probate Sale below). If you live in another state, you don\'t have to come back for the closing: we can send a mobile notary to you. Leave the furniture and belongings you don\'t want, and we will deal with them after we buy the house.',
    '/sell-my-house-relocating-tennessee/'   => 'Moving away from Gallatin for work or family? Set the closing for the week you leave and take only what you want with you. When a move costs money before the sale closes, ask us what we can do: for a Gallatin seller in December 2026, we helped with money before closing so she could get through her move.',
    '/sell-house-as-is-tennessee/'           => 'Gallatin\'s homes are young for Tennessee, with a median build year of 2004, so an older one stands out next to the new construction. In December 2026 we bought a house in the 37066 ZIP code that needed to be torn down or completely gutted, with the county already taking action on it. No repairs, no cleanup and no inspection list to negotiate.',
    '/sell-rental-property-tennessee/'       => 'Gallatin rents more than its county does: 43% of the city\'s occupied homes are rented, against 28% across Sumner County (Census Bureau). Selling a rental with tenants in it is routine for us. Their lease comes with the house, and you skip the vacancy and the cleanup between tenants.',
    '/sell-house-behind-on-taxes-tennessee/' => 'The Sumner County Trustee collects county property taxes, and interest starts adding up on March 1. Inside Gallatin\'s city limits there is a second bill from the city\'s Recorder\'s Office, due by the end of February. County taxes left unpaid for two years go to Chancery Court and can end in a tax sale, so selling first lets the back taxes come out of your proceeds.',
    '/sell-my-house-downsizing-tennessee/'   => 'Sumner County and the City of Gallatin have both adopted Tennessee\'s property tax freeze, an income-based program for homeowners 65 and older, and the Trustee also runs the state\'s tax relief program. If your smaller place will be in the county too, ask the Trustee what it would qualify for. We will take the house you are moving out of as it is, on the week that suits your move.',
    '/sell-house-probate-tennessee/'         => 'When a Gallatin homeowner dies, the estate is opened in Sumner County Chancery Court, which appoints a personal representative to handle it; a small estate can ask for a limited letter of authority instead. We work with the personal representative and the estate\'s attorney, buy the house in whatever condition it is in, and close as soon as the estate is allowed to sell it.',
);
$ms_type = 'city';
include get_template_directory() . '/who-we-help-section.php';

// ── 6. Recent Homes We've Bought in Gallatin (story in recent-homes-data.php)
$rh_slug = $slug;
$rh_name = $name;
include get_template_directory() . '/recent-homes-section.php';

// ── 7. Gallatin vs Sumner County (Census ACS 5-year, 2020 to 2024).
// 99.9% of Gallatin's land is in one ZIP code, 37066, so a ZIP-by-ZIP table
// would show a single row. The city is compared with its county and the state.
$gl_labels = array( 'Homes', 'Median year built', 'Built 2010 or later', 'Detached houses', 'Renter-occupied' );
$gl_places = array(
    array(
        'place' => 'Gallatin',
        'area'  => 'Inside the city limits, ZIP 37066',
        'stats' => array( '20,937', '2004', '41%', '56%', '43%' ),
        'text'  => 'The city has grown fast, and its housing mix shows it. Only a little over half of Gallatin\'s homes are detached houses; about one in four is in a building with five or more units, and more than four in ten occupied homes are rented.',
    ),
    array(
        'place' => 'Sumner County',
        'area'  => 'The whole county, Gallatin included',
        'stats' => array( '83,236', '1995', '25%', '73%', '28%' ),
        'text'  => 'Take Gallatin out and the rest of the county is mostly owner-occupied houses: about four in five homes are detached, and fewer than one in four is rented. We buy in all of it, in town or out in the country.',
    ),
    array(
        'place' => 'Tennessee',
        'area'  => 'Statewide, for scale',
        'stats' => array( '3,143,670', '1987', '15%', '68%', '33%' ),
        'text'  => 'Gallatin\'s median home is 17 years newer than the state\'s, and the share built since 2010 is nearly three times the statewide figure.',
    ),
);
?>

<!-- ── 7. GALLATIN VS SUMNER COUNTY ── -->
<section class="section gl-areas" id="gallatin-areas">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow">Gallatin vs Sumner County</p>
      <h2 class="section__title">Gallatin Homes Compared With Sumner County</h2>
      <p class="section__subtitle">Nearly all of Gallatin sits in one ZIP code, 37066, so a ZIP-by-ZIP breakdown would tell you very little. These cards set the city&rsquo;s homes beside the county around it and the state.</p>
    </div>

    <div class="gl-places">
      <?php foreach ( $gl_places as $p ) : ?>
      <article class="gl-place">
        <header class="gl-place__head">
          <h3 class="gl-place__name"><?php echo esc_html( $p['place'] ); ?></h3>
          <p class="gl-place__area"><?php echo esc_html( $p['area'] ); ?></p>
        </header>
        <dl class="gl-place__stats">
          <?php foreach ( $gl_labels as $i => $label ) : ?>
          <div class="gl-place__row">
            <dt><?php echo esc_html( $label ); ?></dt>
            <dd><?php echo esc_html( $p['stats'][ $i ] ); ?></dd>
          </div>
          <?php endforeach; ?>
        </dl>
        <p class="gl-place__text"><?php echo esc_html( $p['text'] ); ?></p>
      </article>
      <?php endforeach; ?>
    </div>

    <p class="gl-source">All figures are U.S. Census Bureau estimates from the 2020 to 2024 American Community Survey. Renter-occupied is a share of occupied homes; the other percentages are shares of all homes.</p>

    <p class="gl-outside">Past the city limits, we buy in Cottontown to the northwest, Bethpage to the northeast, Castalian Springs to the east, <a href="<?php echo $gl_url( '/where-we-buy/hendersonville/' ); ?>">Hendersonville</a> to the southwest, and everywhere else in <a href="<?php echo $gl_url( '/where-we-buy/sumner-county/' ); ?>">Sumner County</a>.</p>
  </div>
</section>

<?php
// ── 8. What Gallatin Homes Are Selling For (the "About" design from location-template.php)
$gl_lead = 'Gallatin, the seat of Sumner County, has'
    . ( $gl_pop ? ' ' . $gl_pop['value'] . ' residents' . ( $gl_income ? ', a median household income of ' . $gl_income['value'] . ',' : '' ) . ' and' : '' )
    . ' homes that are newer than the county\'s or the state\'s'
    . ( $gl_built ? ': the median build year is ' . $gl_built['value'] . ' (Census Bureau)' : '' )
    . '.';
$gl_insight = 'About four in ten Gallatin homes were built in 2010 or later, according to the U.S. Census Bureau.';
if ( $gl_s2l && $gl_period ) {
    $gl_insight = 'From ' . $gl_period . ', Gallatin homes sold for ' . $gl_s2l['value'] . ' of their asking price on average, by Redfin\'s count.';
}
$gl_body  = 'With so much of Gallatin built since 2010, a buyer looking at an older house can usually find a newer one nearby to compare it with, and the inspection report becomes the next round of negotiating. We see the house before we make our offer, so the repairs are already counted in it, and there is no lender or appraiser between you and the closing.';
$gl_pills = array( 'Downtown Gallatin', 'Old Hickory Lake (nearby)', 'Cottontown (nearby)', 'Bethpage (nearby)', 'Castalian Springs (nearby)' );
?>

<!-- ── 8. WHAT GALLATIN HOMES ARE SELLING FOR ── -->
<section class="section loc-about" id="gallatin-market">
  <div class="container">
    <div class="loc-about__grid">

      <div class="loc-about__left">
        <p class="section__eyebrow">Prices and Market Pace</p>
        <h2 class="section__title">What Gallatin Homes Are Selling For</h2>

        <p class="loc-about__lead"><?php echo esc_html( $gl_lead ); ?></p>
        <p class="loc-about__body"><?php echo esc_html( $gl_insight . ' ' . $gl_body ); ?></p>

        <div class="loc-about__more" id="loc-more-wrap">
          <div class="loc-about__more-body" id="loc-more-body">
            <p class="loc-about__body">Old Hickory Lake, a Cumberland River reservoir managed by the U.S. Army Corps of Engineers, lies just south of the city. A private dock on the lake needs a Shoreline Use Permit from the Corps, so a buyer of a lakeside home will ask about it. Away from the lake, FEMA&rsquo;s flood maps for Sumner County mark high-risk flood areas along Town Creek, Station Camp Creek, East Camp Creek and several smaller streams in and around the city. A buyer whose mortgage is federally backed has to carry flood insurance on a house in one of those areas. Gallatin also has two local historic districts, East Main Street and Woodson Terrace, where exterior work, tearing a building down included, can need a Certificate of Appropriateness from the city&rsquo;s Historic District Commission. None of these keeps us from buying. There is more on this in <a href="<?php echo $gl_url( '/selling-a-house-in-a-flood-zone-in-tennessee/' ); ?>">selling a house in a flood zone</a>, one of our seller guides.</p>
          </div>
          <button class="loc-about__toggle" id="loc-toggle" type="button" aria-expanded="false" aria-controls="loc-more-body">
            <span class="loc-about__toggle-text">Read more</span>
            <svg class="loc-about__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
        </div>

        <div class="loc-about__pills">
          <?php foreach ( $gl_pills as $_n ) : ?>
            <span class="loc-about__pill"><?php echo esc_html( $_n ); ?></span>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="loc-about__right">
        <div class="loc-about__insight">
          <span class="loc-about__insight-label">Market Insight</span>
          <p class="loc-about__insight-text"><?php echo esc_html( $gl_insight ); ?></p>
        </div>

        <?php if ( $gl_price ) : ?>
        <div class="loc-about__hero-stat">
          <span class="loc-about__hero-stat-value"><?php echo esc_html( $gl_price['value'] ); ?></span>
          <span class="loc-about__hero-stat-label">Median Sale Price</span>
        </div>
        <?php endif; ?>

        <div class="loc-about__mini-stats">
          <?php if ( $gl_dom ) : ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value"><?php echo esc_html( (int) $gl_dom['value'] ); ?></span>
            <span class="loc-about__mini-label">Median Days on Market</span>
          </div>
          <?php endif; ?>
          <?php if ( $gl_sold ) : ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value"><?php echo esc_html( $gl_sold['value'] ); ?></span>
            <span class="loc-about__mini-label">Homes Sold</span>
          </div>
          <?php endif; ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value">&lt;14</span>
            <span class="loc-about__mini-label">Days to Close Our December 2026 Gallatin Purchase</span>
          </div>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value">$0</span>
            <span class="loc-about__mini-label">Fees &amp; Commissions</span>
          </div>
        </div>
        <?php if ( $gl_price || $gl_dom || $gl_sold ) : ?>
        <p class="loc-about__stat-source"><?php echo esc_html( tcfh_market_card_source( $gl_price ?: ( $gl_dom ?: $gl_sold ) ) ); ?></p>
        <?php endif; ?>
      </div>

    </div>
  </div>
</section>
<script>
(function(){
  var btn=document.getElementById('loc-toggle');if(!btn)return;
  var body=document.getElementById('loc-more-body');
  var txt=btn.querySelector('.loc-about__toggle-text');
  btn.addEventListener('click',function(){
    var open=body.classList.toggle('is-open');
    btn.setAttribute('aria-expanded',open);
    txt.textContent=open?'Read less':'Read more';
  });
})();
</script>

<!-- ── 9. SELL YOUR LAND ── -->
<section class="land-section land-section--lazy" id="sell-land">
  <div class="land-section__overlay"></div>
  <div class="container land-section__inner">
    <div class="land-section__content">
      <p class="section__eyebrow land-section__eyebrow">Lots, Acreage and Farms</p>
      <h2 class="land-section__title">Sell Your Land in Gallatin for Cash</h2>
      <p class="land-section__body">Besides houses, we buy land in and around Gallatin and across Sumner County: a vacant lot inside the city, a few acres out toward Castalian Springs or Bethpage, or a farm that came to you through a family estate. It can be wooded, overgrown, without road frontage or behind on taxes; what is owed gets paid from the sale. If the land is on greenbelt, check with the Sumner County Assessor of Property about whether rollback taxes would apply once it changes hands.</p>
      <ul class="land-section__list">
        <li><?php echo $check20; ?> Building lots, acreage and family land across Sumner County</li>
        <li><?php echo $check20; ?> Your offer in writing within a day</li>
        <li><?php echo $check20; ?> We pay the closing costs, and no one charges you a commission</li>
        <li><?php echo $check20; ?> Close on the date that suits you</li>
      </ul>
    </div>
    <div class="land-section__form-wrap">
      <div class="hero__form-card">
        <h2 class="form-card__title">Get Your Land Cash Offer</h2>
        <p class="form-card__sub">Takes less than 60 seconds. No obligation.</p>
        <form onsubmit="handleSubmit(event)">
          <input type="hidden" name="lead_source" value="<?php echo esc_attr( $name ); ?>" />
          <div class="form-group">
            <label for="land-address-<?php echo esc_attr( $slug ); ?>">Property Address</label>
            <input type="text" id="land-address-<?php echo esc_attr( $slug ); ?>" name="address" placeholder="123 Farm Rd, Gallatin, TN" required />
          </div>
          <div class="form-group">
            <label for="land-name-<?php echo esc_attr( $slug ); ?>">Your Name</label>
            <input type="text" id="land-name-<?php echo esc_attr( $slug ); ?>" name="name" placeholder="John Smith" required />
          </div>
          <div class="form-group">
            <label for="land-phone-<?php echo esc_attr( $slug ); ?>">Phone Number</label>
            <input type="tel" id="land-phone-<?php echo esc_attr( $slug ); ?>" name="phone" placeholder="(615) 555-0123" required />
          </div>
          <button type="submit" class="btn-primary btn-primary--block">Get My Cash Offer &rarr;</button>
        </form>
        <p class="form-disclaimer">&#128274; Your info is private and never shared.</p>
      </div>
    </div>
  </div>
</section>

<?php
// ── 10. Deeds, Probate and Property Taxes in Sumner County (shared resource-row design)
$gov_name       = $name;
$gov_county_key = $city['county'];
$gov_type       = 'city';
$gov_eyebrow    = 'Records, Courts and Taxes';
$gov_title      = 'Deeds, Probate and Property Taxes in Sumner County';
$gov_intro      = 'Nearly every county office involved in a sale shares one building at 355 North Belvedere Drive in Gallatin. Probate and tax suits go through the Clerk and Master at the courthouse on East Main Street, and city taxes are paid at City Hall.';
$gov_rows       = array(
    array(
        'icon'  => 'register',
        'label' => 'Sumner County Register of Deeds',
        'url'   => 'https://sumnercountytn.gov/departments/register-of-deeds/',
        'desc'  => 'In Suite 201, this office records every deed, mortgage and lien, and its files are certified back to September 1989; the title company searches them before any closing. Its free MyLandAlert service emails you when a document is recorded with your name on it. Owners of a vacant house or land they don\'t live on should consider signing up.',
        'tag'   => 'Liens, Land, Vacant Homes',
    ),
    array(
        'icon'  => 'chancery',
        'label' => 'Probate: Sumner County Chancery Court, Clerk and Master',
        'url'   => 'https://sumnerchancerycourt.com/probate/',
        'desc'  => 'Probate in Sumner County runs through Chancery Court. The Clerk and Master\'s office, in Room 3600 of the courthouse at 155 East Main Street, handles the order appointing the personal representative and the letters that go with it, and offers a petition for a limited letter of authority for small estates.',
        'tag'   => 'Inherited Property, Probate',
    ),
    array(
        'icon'  => 'trustee',
        'label' => 'Sumner County Trustee',
        'url'   => 'https://sumnercountytn.gov/departments/trustee/',
        'desc'  => 'Collects county property taxes in Room 107; unpaid balances begin to accrue interest on March 1. The Trustee also takes applications for the state tax relief program, open to owners who are 65 or older, disabled, or disabled veterans, and for the county\'s tax freeze program.',
        'tag'   => 'Behind on Taxes, Downsizing, Tax Freeze',
    ),
    array(
        'icon'  => 'trustee',
        'label' => 'City of Gallatin Property Tax',
        'url'   => 'https://www.gallatintn.gov/474/Property-Tax',
        'desc'  => 'Every home within Gallatin\'s city limits gets a city tax bill too, from the Recorder\'s Office at City Hall, 132 West Main Street. It is due by the last day of February and can be paid online. Before closing, the title company checks the city bill as well as the county one, and the sale pays whatever is owed.',
        'tag'   => 'City Taxes, Back Taxes',
    ),
    array(
        'icon'  => 'chancery',
        'label' => 'Sumner County Chancery Court, Delinquent Taxes',
        'url'   => 'https://sumnerchancerycourt.com/delinquent-taxes/',
        'desc'  => 'County taxes that are still unpaid after two years are filed in Chancery Court, and tax sales are held at the Sumner County Courthouse. Once the Chancellor confirms a sale, the former owner has one year to redeem. Selling before it gets that far lets the sale pay the back taxes instead.',
        'tag'   => 'Tax Sales, Redemption',
    ),
    array(
        'icon'  => 'assessor',
        'label' => 'Sumner County Assessor of Property',
        'url'   => 'https://sumnercountytn.gov/departments/assessor-of-property/',
        'desc'  => 'Values every property in the county for taxes, from its second-floor office, and takes greenbelt applications for farm, forest and open space land. Sumner County reappraises every five years: the last reappraisal was in 2024, and the next is scheduled for 2029. An assessment is a tax figure, not a sale price.',
        'tag'   => 'Property Taxes, Land',
    ),
    array(
        'icon'  => 'circuit',
        'label' => 'Sumner County Building and Codes',
        'url'   => 'https://sumnercountytn.gov/departments/building-codes/',
        'desc'  => 'Besides permits, this department handles health and safety and property maintenance violations, in Room 210. If the county has sent you a notice about a house in poor condition, it is worth reading closely and calling the office before you decide what to do with the property.',
        'tag'   => 'Code Violations, Major Repairs',
    ),
    array(
        'icon'  => 'circuit',
        'label' => 'City of Gallatin Dangerous Buildings',
        'url'   => 'https://www.gallatintn.gov/1962/Dangerous-Buildings',
        'desc'  => 'Inside the city, a building found dangerous and unfit must be vacated and secured until it is repaired or demolished. The city\'s rules also say a property with an unresolved violation notice can\'t be sold or transferred until the notice is complied with, so the city asks owners to contact its Codes Department to work out a plan.',
        'tag'   => 'Code Violations',
    ),
);
include get_template_directory() . '/gov-resources-section.php';

// ── 11. FAQ: Gallatin questions only, built from what people searched for
// when Google showed this page (Search Console, Aug to Dec 2026). Plain text,
// so the FAQPage schema matches the page.
$gl_faq_market = '';
if ( $gl_price && $gl_period ) {
    $gl_faq_market = 'Redfin puts the median Gallatin sale at ' . $gl_price['value'] . ' for ' . $gl_period
        . ( $gl_dom ? ', with the median listing on the market for ' . $gl_dom['value'] : '' ) . '.'
        . ' Those are homes that sold on the open market, most of them in good condition. A house that needs major work sells for less, and we will show you how we got to our number and what a listing would likely leave you after repairs and fees.';
}
$faq_name     = $name;
$faq_base     = false;
$faq_eyebrow  = 'Gallatin FAQ';
$faq_title    = 'Questions About Selling a House in Gallatin';
$faq_subtitle = 'Answers to what Gallatin and Sumner County homeowners search for before they call us.';
$faq_extra    = array_values( array_filter( array(
    array(
        'q' => 'I need to sell my house fast in Gallatin, TN. How soon can you close?',
        'a' => 'In December 2026 we met a Gallatin seller the same day she called and closed in less than 14 days. Our closings usually take about 30 days, and the fastest have taken 7. What sets the pace is the title work and the date you choose.',
    ),
    array(
        'q' => 'What happens when I call a cash house buyer in Gallatin?',
        'a' => 'We ask a few questions about the house and your timing, then come see it, often the same day or the next. You get a written cash offer with the numbers behind it. If you say yes, a title company handles the closing, and we pay the closing costs. You never list the house, make repairs or pay a commission.',
    ),
    array(
        'q' => 'Can I sell my Gallatin house if I owe more than it is worth?',
        'a' => 'Possibly, through a short sale, where your lender agrees to accept less than the loan balance. The lender has to approve the price, so it takes longer than a normal sale. Tell us what you owe when you call, and we can talk through whether a short sale makes sense or whether the house has enough equity to sell outright.',
    ),
    array(
        'q' => 'Is it too late to sell if my Gallatin house is in foreclosure?',
        'a' => 'Not until the trustee\'s sale happens. A sale that closes before that date pays off the loan, and anything left after the other liens goes to you instead of being decided at an auction. The first newspaper notice can be published just 20 days before the sale date, so the sooner you call, the more options you have.',
    ),
    array(
        'q' => 'The county or the city is taking action on my house. Can I still sell it?',
        'a' => 'Often, yes. In December 2026 we bought a house in the 37066 ZIP code that the county was taking action on, one that needed to be torn down or completely gutted, and closed in less than 14 days. Start with the notice itself. Sumner County\'s Building and Codes department handles property maintenance violations in the county. Inside Gallatin\'s city limits, the city\'s rules say a house under an unresolved violation notice can\'t be sold until the notice is complied with, so call the city\'s Codes Department first. Send us a copy of the notice when you call, and we will tell you plainly what we can do.',
    ),
    array(
        'q' => 'Do you buy houses all over Sumner County?',
        'a' => 'Yes: Gallatin, Hendersonville, Portland, White House, Westmoreland, Cottontown, Bethpage, Castalian Springs and every other part of the county, whatever shape the house is in. Land counts too.',
    ),
    $gl_faq_market ? array(
        'q' => 'What are Gallatin homes selling for right now?',
        'a' => $gl_faq_market,
    ) : null,
    array(
        'q' => 'How do I sell an inherited house in Sumner County?',
        'a' => 'Someone first needs legal authority over the estate. In Sumner County, probate goes through Chancery Court, where the Clerk and Master\'s office handles the order and the letters giving the executor or administrator that authority; a small estate can use a limited letter of authority instead. Once that is in place, we make an offer, work with the estate\'s attorney, and buy the house as it is, including anything left inside.',
    ),
    array(
        'q' => 'Do you buy land in Gallatin?',
        'a' => 'We do: lots inside the city, acreage and farmland around it, and land anywhere else in Sumner County, including wooded tracts and land with back taxes or no road access.',
    ),
) ) );
include get_template_directory() . '/faq-section.php';

// ── 12. Nearby Areas We Buy In (same chip design as the other city pages)
$gl_area_pages = tcfh_area_pages();
$gl_nearby     = array(
    tcfh_area_chip( 'sumner-county', $gl_area_pages['counties']['sumner-county'] ),
    tcfh_area_chip( 'hendersonville', $gl_area_pages['cities']['hendersonville']['anchor'] ),
    tcfh_area_chip( 'mount-juliet', $gl_area_pages['cities']['mount-juliet']['anchor'] ),
    tcfh_area_chip( 'lebanon', $gl_area_pages['cities']['lebanon']['anchor'] ),
    tcfh_area_chip( 'springfield', $gl_area_pages['cities']['springfield']['anchor'] ),
    tcfh_area_chip( 'nashville', $gl_area_pages['cities']['nashville']['anchor'] ),
);
?>

<!-- ── 12. NEARBY AREAS ── -->
<section class="section nearby-areas">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow">Around Gallatin</p>
      <h2 class="section__title">Nearby Areas We Buy In</h2>
      <p class="section__subtitle">From Gallatin, our buying area reaches Hendersonville and Nashville to the southwest, Mt. Juliet to the south, Lebanon to the southeast and Springfield to the west.</p>
    </div>
    <div class="area-chips">
      <?php echo implode( "\n      ", $gl_nearby ); ?>
    </div>
  </div>
</section>

<?php
// ── 13. We Buy Houses for Cash Across Middle Tennessee (shared)
get_template_part( 'areas-we-serve', null, array( 'background' => 'white' ) );
?>

<style>
/* ── Gallatin page (this template only) ── */

/* Backgrounds alternate down the page */
.recent-homes { background: var(--bg-light); }
.loc-about { border-top: 1px solid var(--border); }
.nearby-areas { background: var(--bg-light); }

.market-overview__closing a,
.gl-outside a,
.loc-about__body a { color: var(--green-dark); font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }

/* Gallatin vs Sumner County */
.gl-places { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; max-width: 1080px; margin: 40px auto 0; }
.gl-place { background: #fff; border: 1px solid #e8e8e8; border-radius: 12px; padding: 24px 22px; display: flex; flex-direction: column; }
.gl-place__head { min-height: 4.2em; margin-bottom: 14px; }
.gl-place__name { font-family: 'Poppins', sans-serif; font-size: 1.5rem; font-weight: 700; color: var(--charcoal); margin: 0 0 4px; line-height: 1.15; }
.gl-place__area { font-family: 'Poppins', sans-serif; font-size: 0.92rem; font-weight: 600; color: var(--green-dark); margin: 0; line-height: 1.35; }
.gl-place__stats { margin: 0 0 16px; padding: 0; border-top: 1px solid #eee; }
.gl-place__row { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 9px 0; border-bottom: 1px solid #eee; }
.gl-place__row dt { font-size: 0.86rem; color: #5a5a5a; }
.gl-place__row dd { margin: 0; font-size: 0.95rem; font-weight: 700; color: #1a1a1a; font-variant-numeric: tabular-nums; }
.gl-place__text { font-size: 0.9rem; color: #555; line-height: 1.6; margin: 0; }
.gl-source { max-width: 820px; margin: 20px auto 0; text-align: center; font-size: 12.5px; color: #6B7280; line-height: 1.55; }
.gl-outside { max-width: 820px; margin: 24px auto 0; padding: 16px 22px; background: var(--bg-light); border-radius: 12px; text-align: center; font-size: 0.98rem; color: #444; line-height: 1.65; }

/* Sell your land (same overrides as location-template.php) */
.land-section__overlay { position: absolute; inset: 0; background: rgba(0, 0, 0, 0.25); pointer-events: none; }
.land-section__content { flex-direction: column; gap: 0; }
.land-section__eyebrow { color: var(--green); margin-bottom: 12px; }
.land-section__list { flex-direction: column; gap: 10px; }
.land-section__list li { color: rgba(255,255,255,0.9); font-size: 15px; font-weight: 500; gap: 8px; }
.land-section__list li svg { color: var(--green); flex-shrink: 0; }

@media (max-width: 900px) {
  .gl-places { grid-template-columns: 1fr; max-width: 560px; gap: 16px; margin-top: 28px; }
  .gl-place__head { min-height: 0; }
}
@media (max-width: 600px) {
  .gl-source, .gl-outside { text-align: left; }
}
</style>

<?php get_footer(); ?>
