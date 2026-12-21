<?php
/**
 * Template Name: Location - Columbia
 *
 * Columbia city page (Dec 2026 rewrite). Same section order and designs as
 * the Murfreesboro, Shelbyville and Gallatin pages, with the text written for
 * Columbia and Maury County wherever a section allows it.
 *
 * Shared with the other city pages and unchanged: the hero form, the proof
 * bar, the trust section (difference-section.php), the reviews carousel and
 * Areas We Serve. The market stats, situation cards and county resources use
 * the shared designs with Columbia text passed in.
 *
 * Facts on this page and where they come from:
 *   - Recent sales: the owner's notes (recent-homes-data.php): September, August,
 *     May and April 2026, each closed in about a month or less. No addresses,
 *     no names, no dollar amounts. Company figures "Over 100" homes bought in
 *     Maury County and "7+ years" are used exactly as given.
 *   - Market figures: market-stats-data.php (Redfin, Zillow, Census), refreshed monthly.
 *   - City, county and state housing figures: U.S. Census Bureau ACS 5-year
 *     2020 to 2024 (tables B25001, B25003, B25024, B25034, B25035), pulled Dec 11, 2026.
 *     Counts are housing units (houses, apartments and mobile homes, occupied or
 *     vacant), labeled as estimates; see section 7 for the margins of error.
 *     Census ZCTA to place relationship file (2020): 99.95% of Columbia's land is
 *     in ZCTA 38401, whose land area is about nine times the city's. Directions
 *     to nearby places from the Census Gazetteer (2024).
 *   - Maury County offices, checked Dec 11, 2026, maurycounty-tn.gov: Register of
 *     Deeds (/155, 1 Public Square, Room 108), Trustee (/327, One Public Square;
 *     notices mailed in October to the owner of record on January 1; payment from
 *     the first Monday of October through the last day of February; partial
 *     payments; delinquent March 1 with 1.5% penalty and interest that grows each
 *     month; turned over to Chancery Court April 1; Tax Relief Program help),
 *     Assessor (/203, 6 Public Square; reappraisal every four years, 2026 is the
 *     current reappraisal year; appeals to the local board of equalization, then
 *     the State Board; greenbelt applications), Clerk and Master (/210; probate;
 *     delinquent taxes for Maury County and the cities of Columbia, Mount Pleasant
 *     and Spring Hill), Circuit Court (/206; divorces; courts and clerks moved
 *     Oct 14, 2024 to the justice center at 1115 S. Main St.).
 *   - City of Columbia, checked Dec 11, 2026, columbiatn.gov: Property Tax (/213;
 *     due without penalty November 1 through December 15; owners in the city
 *     pay city and county taxes; 0.5% through December, 0.5% more January 1,
 *     1% a month from February 1), City Recorder (/197, City Hall, 700 N Garden
 *     Street), Codes Enforcement (/217; ICC codes; common violations), Historic
 *     Zoning Commission (/281 and its Certificate of Appropriateness application:
 *     no building or demolition permit without an approved COA in a historic
 *     district; pre-application meeting for demolition or relocation).
 *   - Tax freeze: Tennessee Comptroller tax freeze jurisdictions list (2026):
 *     neither Maury County nor the City of Columbia is on it, so the page does
 *     not mention a freeze for Columbia.
 *   - Flood areas: FEMA National Flood Hazard Layer, Maury County FIRM 47119C,
 *     queried inside the Columbia city boundary Dec 11, 2026: high-risk (AE)
 *     zones and floodway; studied streams include the Duck River, Little Bigby
 *     Creek and Rutherford Creek.
 *   - Foreclosure notice: Tenn. Code Ann. 35-5-101 (three publications in a county
 *     newspaper, the first at least 20 days before the sale).
 * No em or en dashes anywhere in the copy.
 */

$city = [
    'slug'       => 'columbia',
    'county'     => 'Maury',
    'name'       => 'Columbia',
    'h1'         => 'Sell My House Fast in Columbia TN',
    'meta_title' => 'Sell My House Fast in Columbia TN | Cash Offer in 24 Hours',
    'meta_desc'  => 'We buy Columbia houses for cash as they are, anywhere in Maury County: estates, liens, bankruptcy, big repairs. No fees. You pick the closing date.',
];

add_filter( 'pre_get_document_title', function( $title ) use ( $city ) {
    return $city['meta_title'];
}, 99 );
update_post_meta( get_the_ID(), '_tcfh_meta_desc', $city['meta_desc'] );
tcfh_set_page_area_served( array( 'Columbia', 'Tennessee' ) );

get_header();

$slug    = $city['slug'];
$name    = $city['name'];
$cb_url  = function( $path ) { return esc_url( home_url( $path ) ); };
$check20 = '<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>';

// Market figures (market-stats-data.php). Every number and every "more /
// fewer than a year earlier" comes from the data file, so the sentences stay
// true when the figures are refreshed.
$cb_card   = function( $key ) use ( $slug ) { return tcfh_market_card( $slug, $key ); };
$cb_price  = $cb_card( 'median_sale_price' );
$cb_dom    = $cb_card( 'median_dom' );
$cb_sold   = $cb_card( 'homes_sold' );
$cb_s2l    = $cb_card( 'sale_to_list' );
$cb_pop    = $cb_card( 'population' );
$cb_income = $cb_card( 'median_income' );
$cb_built  = $cb_card( 'median_year_built' );
$cb_change = function( $card, $more, $less ) {
    if ( ! $card || empty( $card['change'] ) || ! in_array( $card['trend'] ?? '', array( 'up', 'down' ), true ) ) {
        return '';
    }
    $amount = trim( preg_replace( '/\s*vs a year earlier$/', '', $card['change'] ) );
    $amount = preg_replace( '/^1 days$/', '1 day', $amount );
    return $amount . ' ' . ( 'up' === $card['trend'] ? $more : $less );
};
$cb_period = ( $cb_price && preg_match( '/Redfin, (.+)$/', $cb_price['source'], $m ) ) ? $m[1] : '';

// ── 1. Hero (offer form) and proof bar
get_template_part( 'location-hero', null, array(
    'type'           => 'city',
    'slug'           => $slug,
    'name'           => $name,
    'h1'             => $city['h1'],
    'subtitle'       => 'Repairs you can\'t afford, a deed still in a late spouse\'s name, a bankruptcy or a move back home: we pay cash for Columbia houses in the shape they are in, all over Maury County. The four Columbia sales on this page each closed in about a month or less.',
    'subtitle_short' => 'Cash for Maury County houses, as they are.',
    'id_prefix'      => 'loc',
) );
get_template_part( 'stats-strip' );

// ── 2. Columbia Housing Market (shared design, Columbia text)
$ms_name  = $name;
$ms_slug  = $slug;
$ms_type  = 'city';
$ms_intro = '';
if ( $cb_period && ( $cb_sold || $cb_price ) ) {
    $parts = array();
    if ( $cb_sold ) {
        $c = $cb_change( $cb_sold, 'more', 'fewer' );
        $parts[] = 'Redfin\'s tally for the ' . $cb_period . ' period: ' . $cb_sold['value'] . ' Columbia homes sold' . ( $c ? ', ' . $c . ' than in the same stretch a year earlier' : '' ) . '.';
    }
    $s = array();
    if ( $cb_price ) {
        $c = $cb_change( $cb_price, 'higher', 'lower' );
        $s[] = 'Half of them went for more than ' . $cb_price['value'] . ' and half for less' . ( $c ? ' (that midpoint is ' . $c . ' than a year before)' : '' );
    }
    if ( $cb_dom ) {
        $c = $cb_change( $cb_dom, 'longer', 'shorter' );
        $s[] = ( $s ? 'the typical listing' : 'The typical listing' ) . ' needed ' . $cb_dom['value'] . ' to find a buyer' . ( $c ? ', ' . $c . ' than the year before' : '' );
    }
    if ( $s ) {
        $parts[] = implode( '; ', $s ) . '.';
    }
    $ms_intro = implode( ' ', $parts ) . ' The source for each figure is on its card.';
}
$ms_closing_html = 'Columbia&rsquo;s homes are older than Tennessee&rsquo;s as a whole, and up the road in Spring Hill nearly half the housing units date from 2010 or later (Census Bureau). So a dated Columbia house can end up competing with new construction a short drive away. When yours is move-in ready and there is no rush, listing it may bring the higher price, and we will tell you so. When it needs work, our <a href="' . $cb_url( '/cash-buyer-vs-agent-tennessee/' ) . '">cash buyer vs agent comparison</a> sets the two routes side by side so you can see which leaves you more.';
include get_template_directory() . '/market-stats-section.php';

// ── 3. Why Columbia Homeowners Choose Tennessee Cash For Homes (shared)
get_template_part( 'difference-section', null, array( 'place' => $name ) );

// ── 4. Reviews carousel (shared)
get_template_part( 'reviews-section' );

// ── 5. Situations We Help With (shared design, Columbia card text)
$wwh_bg       = 'white';
$wwh_subtitle = 'Here is what usually brings a Columbia owner to us, how a cash sale plays out in each case, and the Maury County details worth knowing first.';
$wwh_copy     = array(
    '/sell-my-house-foreclosure-tennessee/'  => 'Most Tennessee foreclosures skip the courtroom. The trustee named in your deed of trust auctions the house after advertising it three times in a local paper, with the first notice running at least 20 days before the auction. Up to that day, a sale to us can pay the lender off at closing, and the earlier you call, the more room there is to close before the auction date.',
    '/sell-my-house-divorce-tennessee/'      => 'Maury County divorces go through the Circuit Court Clerk at the justice center on South Main Street, and Chancery Court handles some divorce matters too. When the decree or a settlement calls for selling the Columbia house, we can buy it without repairs and close on the schedule the order sets. The mortgage is paid off from the sale, and the rest is split the way the order says.',
    '/sell-inherited-house-tennessee/'       => 'A title problem often comes along with an inherited house. In September 2026 we bought a Columbia house from a widow whose late husband\'s name was still on the title, and we worked through the sale with her son. Leave behind whatever you don\'t want, and if you live out of state, the closing papers can come to you instead of you coming to Columbia.',
    '/sell-my-house-relocating-tennessee/'   => 'Our April 2026 Columbia seller had owned the house about a year when a family emergency called her back to another state. Her listing wasn\'t bringing the price she needed, so she and her agent called us; we closed in under three weeks and took care of the things she left behind. Pick a closing date that fits your move and leave the rest to us.',
    '/sell-house-as-is-tennessee/'           => 'Nearly a quarter of Columbia\'s housing units were built before 1960 (Census Bureau), and age shows up as roofs, foundations and old systems. In May 2026 we bought a Columbia house that needed roof, foundation, basement and upstairs work, and in August one that needed paint, flooring, landscaping and smaller repairs. Both closed in about a month, with no repairs by the sellers.',
    '/sell-rental-property-tennessee/'       => 'More than a third of Columbia\'s occupied housing units are rentals, a bigger share than Maury County\'s 29% or the state\'s 33% (Census Bureau). Ready to stop managing tenants? We can buy the house with the tenant still living there and the lease in place, so you skip the empty months, the turnover repairs and the showings.',
    '/sell-house-behind-on-taxes-tennessee/' => 'A Columbia house has two tax bills. The city\'s is due by December 15 at City Hall, and the Maury County Trustee\'s turns delinquent on March 1, when penalty and interest start adding up every month. County taxes still unpaid are sent to Chancery Court on April 1. Selling lets both bills, and everything added to them, be settled at closing.',
    '/sell-my-house-downsizing-tennessee/'   => 'Columbia owners who are 65 or older may qualify for property tax relief through the State of Tennessee and an extra amount from the city, with applications due January 20. The Maury County Trustee helps qualifying owners apply for the state program. If keeping up the place has become too much, we will take it in its current condition and close the week your move is ready.',
    '/sell-house-probate-tennessee/'         => 'Here, estates are probated in Chancery Court. The Clerk and Master\'s office takes the filings and publishes the county\'s probate procedures. Once someone has authority to sell for the estate, we coordinate with them and the estate\'s attorney, buy the house with its contents, and close when the estate is ready.',
);
$ms_type = 'city';
include get_template_directory() . '/who-we-help-section.php';

// ── 6. Recent Homes We've Bought in Columbia (stories in recent-homes-data.php)
$rh_slug = $slug;
$rh_name = $name;
include get_template_directory() . '/recent-homes-section.php';

// ── 7. Columbia vs Spring Hill and Maury County (Census ACS 5-year, 2020 to 2024).
// 99.95% of Columbia's land is in one ZIP code area, 38401, so a ZIP-by-ZIP table
// would show a single row. The city is compared with its neighbor and its county.
// The first row counts housing units (B25001 and B25024 totals): every house,
// apartment and mobile home, occupied or vacant. B25024 margins of error (90%,
// as given by the owner Dec 21, 2026): Columbia city 19,918 +/-412, Spring Hill
// city 20,536 +/-738. The gap (618) is smaller than its own margin of error
// (about 845, the square root of 412 squared plus 738 squared), so the page
// says the two cities have almost the same number and never that one has fewer.
$cb_labels = array( 'Housing units (estimate)', 'Median year built', 'Built before 1960', 'Built 2010 or later', 'Renter-occupied' );
$cb_places = array(
    array(
        'place' => 'Columbia',
        'area'  => 'Inside the city limits',
        'stats' => array( '19,918', '1981', '23%', '22%', '37%' ),
        'text'  => 'Old and new side by side. Close to a quarter of the housing units predate 1960, while roughly one in five has been built since 2010. More than a third of occupied units are rented, and about one unit in twenty is a mobile home.',
    ),
    array(
        'place' => 'Spring Hill',
        'area'  => 'The whole city, across two counties',
        'stats' => array( '20,536', '2009', '2%', '47%', '27%' ),
        'text'  => 'About the same number of housing units as Columbia, but nearly half were built in 2010 or later and almost none before 1960. Part of the city lies in Williamson County.',
    ),
    array(
        'place' => 'Maury County',
        'area'  => 'The whole county, Columbia included',
        'stats' => array( '46,159', '1994', '17%', '26%', '29%' ),
        'text'  => 'Countywide, 72% of housing units are detached houses and fewer than three in ten occupied units are rented. We buy across all of it, from Columbia\'s older streets to farms at the county line.',
    ),
);
?>

<!-- ── 7. COLUMBIA VS SPRING HILL AND MAURY COUNTY ── -->
<section class="section cb-areas" id="columbia-areas">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow">Columbia Next to Its Neighbors</p>
      <h2 class="section__title">How Columbia&rsquo;s Housing Units Compare With Spring&nbsp;Hill and Maury County</h2>
      <p class="section__subtitle">Columbia and Spring Hill have almost the same number of housing units, built decades apart. The cards below put the two cities beside the county they share.</p>
    </div>

    <div class="cb-places">
      <?php foreach ( $cb_places as $p ) : ?>
      <article class="cb-place">
        <header class="cb-place__head">
          <h3 class="cb-place__name"><?php echo esc_html( $p['place'] ); ?></h3>
          <p class="cb-place__area"><?php echo esc_html( $p['area'] ); ?></p>
        </header>
        <dl class="cb-place__stats">
          <?php foreach ( $cb_labels as $i => $label ) : ?>
          <div class="cb-place__row">
            <dt><?php echo esc_html( $label ); ?></dt>
            <dd><?php echo esc_html( $p['stats'][ $i ] ); ?></dd>
          </div>
          <?php endforeach; ?>
        </dl>
        <p class="cb-place__text"><?php echo esc_html( $p['text'] ); ?></p>
      </article>
      <?php endforeach; ?>
    </div>

    <p class="cb-source">Figures are U.S. Census Bureau American Community Survey 5-year estimates for 2020 to 2024, for each area as labeled on its card. Housing units count every house, apartment and mobile home, whether occupied or vacant. The renter-occupied row covers occupied units only; the other percentages cover all housing units. Statewide, for comparison, the median year built is 1987, with 18% of housing units built before 1960 and 15% in 2010 or later.</p>

    <p class="cb-outside">The 38401 ZIP code runs far beyond the city line, over an area about nine times the size of Columbia itself, and we buy in all of it. We also buy in <a href="<?php echo $cb_url( '/where-we-buy/spring-hill/' ); ?>">Spring Hill</a> to the northeast, Mount Pleasant to the southwest, Culleoka, Santa Fe, Hampshire and the rest of <a href="<?php echo $cb_url( '/where-we-buy/maury-county/' ); ?>">Maury County</a>.</p>
  </div>
</section>

<?php
// ── 8. What Columbia Homes Are Selling For (the "About" design from location-template.php)
$cb_lead = 'The seat of Maury County is Columbia'
    . ( $cb_pop ? ', a city of ' . $cb_pop['value'] . ' residents' . ( $cb_income ? ' with a median household income of ' . $cb_income['value'] : '' ) : '' )
    . '. Its housing stock is'
    . ' older than both Maury County\'s and Tennessee\'s'
    . ( $cb_built ? ', with a median build year of ' . $cb_built['value'] . ' against 1994 for the county and 1987 for the state' : '' )
    . ' (Census Bureau).';
$cb_insight = 'Close to one Columbia home in four was built before 1960, according to the U.S. Census Bureau.';
if ( $cb_s2l && $cb_period ) {
    $cb_insight = 'In the ' . $cb_period . ' period, the average Columbia sale closed at ' . $cb_s2l['value'] . ' of its asking price, according to Redfin.';
}
$cb_body  = 'Where so many houses are decades old, a buyer\'s inspection usually turns up a long list: roof, wiring, plumbing, foundation. Each item can turn into a request for repairs or a credit, and a loan can stall until certain repairs are done. Our offer is based on what we saw at the walkthrough, and because we pay cash, no lender has to approve the house before closing.';
$cb_pills = array( 'All of Columbia', 'Mount Pleasant (nearby)', 'Culleoka (nearby)', 'Santa Fe (nearby)', 'Hampshire (nearby)' );
?>

<!-- ── 8. WHAT COLUMBIA HOMES ARE SELLING FOR ── -->
<section class="section loc-about" id="columbia-market">
  <div class="container">
    <div class="loc-about__grid">

      <div class="loc-about__left">
        <p class="section__eyebrow">Prices, Pace and Older Homes</p>
        <h2 class="section__title">What Columbia Homes Are Selling For</h2>

        <p class="loc-about__lead"><?php echo esc_html( $cb_lead ); ?></p>
        <p class="loc-about__body"><?php echo esc_html( $cb_insight . ' ' . $cb_body ); ?></p>

        <div class="loc-about__more" id="loc-more-wrap">
          <div class="loc-about__more-body" id="loc-more-body">
            <p class="loc-about__body">Three things in Columbia can catch a seller off guard. First, water: FEMA&rsquo;s Maury County flood maps put parts of the city in high-risk zones, and the streams studied for those maps include the Duck River, Little Bigby Creek and Rutherford Creek. A lender making a federally backed loan on a house in one of those zones requires flood insurance, and the premium becomes part of the buyer&rsquo;s math. Second, history: inside the city&rsquo;s historic districts, no building or demolition permit is issued until the Historic Zoning Commission approves a Certificate of Appropriateness, and a plan to tear down or move a main building begins with a required pre-application meeting. Third, upkeep: the city&rsquo;s Codes Enforcement office applies property maintenance codes, and tall grass, trash or debris and cars that don&rsquo;t run are the violations it lists as most common. We still buy in every one of these cases. The flood question has a page of its own: <a href="<?php echo $cb_url( '/selling-a-house-in-a-flood-zone-in-tennessee/' ); ?>">selling a house in a flood zone in Tennessee</a>.</p>
          </div>
          <button class="loc-about__toggle" id="loc-toggle" type="button" aria-expanded="false" aria-controls="loc-more-body">
            <span class="loc-about__toggle-text">Read more</span>
            <svg class="loc-about__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
        </div>

        <div class="loc-about__pills">
          <?php foreach ( $cb_pills as $_n ) : ?>
            <span class="loc-about__pill"><?php echo esc_html( $_n ); ?></span>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="loc-about__right">
        <div class="loc-about__insight">
          <span class="loc-about__insight-label">Market Insight</span>
          <p class="loc-about__insight-text"><?php echo esc_html( $cb_insight ); ?></p>
        </div>

        <?php if ( $cb_price ) : ?>
        <div class="loc-about__hero-stat">
          <span class="loc-about__hero-stat-value"><?php echo esc_html( $cb_price['value'] ); ?></span>
          <span class="loc-about__hero-stat-label">Median Sale Price</span>
        </div>
        <?php endif; ?>

        <div class="loc-about__mini-stats">
          <?php if ( $cb_dom ) : ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value"><?php echo esc_html( (int) $cb_dom['value'] ); ?></span>
            <span class="loc-about__mini-label">Median Days on Market</span>
          </div>
          <?php endif; ?>
          <?php if ( $cb_sold ) : ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value"><?php echo esc_html( $cb_sold['value'] ); ?></span>
            <span class="loc-about__mini-label">Homes Sold</span>
          </div>
          <?php endif; ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value">&lt;21</span>
            <span class="loc-about__mini-label">Days to Close for Our Out-of-State Columbia Seller</span>
          </div>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value">$0</span>
            <span class="loc-about__mini-label">Fees &amp; Commissions</span>
          </div>
        </div>
        <?php if ( $cb_price || $cb_dom || $cb_sold ) : ?>
        <p class="loc-about__stat-source"><?php echo esc_html( tcfh_market_card_source( $cb_price ?: ( $cb_dom ?: $cb_sold ) ) ); ?></p>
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
      <p class="section__eyebrow land-section__eyebrow">Land Anywhere in Maury County</p>
      <h2 class="land-section__title">Sell Your Land in Columbia for Cash</h2>
      <p class="land-section__body">Lots and acreage are part of what we buy, in Columbia and everywhere around it: an empty lot in town, acreage out toward Culleoka or Santa Fe, or a family farm anywhere in Maury County. Woods, brush, no road access or unpaid taxes are all fine, and any taxes owed are settled at closing. Land enrolled in greenbelt as farm or forest land can owe rollback taxes when it changes hands, so ask the Maury County Assessor of Property how that would work for yours.</p>
      <ul class="land-section__list">
        <li><?php echo $check20; ?> Lots, acreage and inherited land anywhere in Maury County</li>
        <li><?php echo $check20; ?> A written offer, usually within a day</li>
        <li><?php echo $check20; ?> No commission to pay, and we cover the closing costs</li>
        <li><?php echo $check20; ?> You choose when we close</li>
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
            <input type="text" id="land-address-<?php echo esc_attr( $slug ); ?>" name="address" placeholder="123 Farm Rd, Columbia, TN" required />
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
// ── 10. Deeds, Probate and Property Taxes in Maury County (shared resource-row design)
$gov_name       = $name;
$gov_county_key = $city['county'];
$gov_type       = 'city';
$gov_eyebrow    = 'Maury County and City Offices';
$gov_title      = 'Deeds, Probate and Property Taxes in Maury County';
$gov_intro      = 'Because Columbia is the county seat, the Register of Deeds, Trustee and Assessor are all on the Public Square downtown. The Circuit Court moved to a justice center on South Main Street in 2024, and city taxes are paid at City Hall on North Garden Street.';
$gov_rows       = array(
    array(
        'icon'  => 'register',
        'label' => 'Maury County Register of Deeds',
        'url'   => 'https://www.maurycounty-tn.gov/155/Register-of-Deeds',
        'desc'  => 'Room 108, 1 Public Square. Deeds, deeds of trust, liens and the other documents that decide who owns a piece of real estate are recorded and archived here, and the public can view and print them. The title company searches these records before closing for anything that has to be paid off or released. The office\'s page also links to a fraud alert service for property owners.',
        'tag'   => 'Deeds, Liens, Title',
    ),
    array(
        'icon'  => 'chancery',
        'label' => 'Maury County Clerk and Master (Probate)',
        'url'   => 'https://www.maurycounty-tn.gov/210/Clerk-Master',
        'desc'  => 'Estates here are handled in Chancery Court, and the Clerk and Master\'s office has a probate clerk and posts the county\'s probate procedures. When a house belongs to an estate, the sale usually waits until someone has legal authority to sign for it; the estate\'s attorney can tell you what that takes in your case.',
        'tag'   => 'Estates, Inherited Houses',
    ),
    array(
        'icon'  => 'trustee',
        'label' => 'Maury County Trustee',
        'url'   => 'https://www.maurycounty-tn.gov/327/Trustee',
        'desc'  => 'At One Public Square, the Trustee collects the county\'s property taxes. Notices are mailed in October to whoever owned the property on January 1, and the payment period runs from the first Monday in October through the last day of February. Partial payments are accepted. The office also helps qualifying elderly and disabled owners, disabled veterans and their widows apply for the state\'s Tax Relief Program.',
        'tag'   => 'Behind on Taxes, Tax Relief',
    ),
    array(
        'icon'  => 'trustee',
        'label' => 'City of Columbia Property Tax',
        'url'   => 'https://www.columbiatn.gov/213/Property-Tax',
        'desc'  => 'Inside the city limits you owe city taxes on top of the county\'s. The City Recorder collects them at City Hall, 700 North Garden Street, and they can be paid without penalty from November 1 through December 15. After that, 0.5% is added for the rest of December, another 0.5% on January 1, and 1% more every month from February 1.',
        'tag'   => 'City Tax Bills, Late Penalties',
    ),
    array(
        'icon'  => 'chancery',
        'label' => 'Maury County Clerk and Master, Delinquent Taxes',
        'url'   => 'https://www.maurycounty-tn.gov/210/Clerk-Master',
        'desc'  => 'On April 1 the Trustee turns unpaid county taxes over to Chancery Court. From then on the Clerk and Master collects them; the same office handles delinquent taxes for the cities of Columbia, Mount Pleasant and Spring Hill. Selling the house first means the overdue amounts come out of the sale instead.',
        'tag'   => 'Delinquent Taxes',
    ),
    array(
        'icon'  => 'assessor',
        'label' => 'Maury County Assessor of Property',
        'url'   => 'https://www.maurycounty-tn.gov/203/Assessor',
        'desc'  => 'At 6 Public Square, this office sets the values your property taxes are based on and takes greenbelt applications for farm and forest land. Maury County reappraises every four years, and 2026 is the current reappraisal year. An owner who disagrees with a value can appeal to the local board of equalization, then to the State Board. A tax value is not the same as what a buyer would pay.',
        'tag'   => 'Reappraisal, Greenbelt Land',
    ),
    array(
        'icon'  => 'circuit',
        'label' => 'Maury County Circuit Court',
        'url'   => 'https://www.maurycounty-tn.gov/206/Circuit-Court',
        'desc'  => 'Divorces are among the cases this court handles. In October 2024 the Circuit Court and the Circuit Court Clerk\'s office moved from the historic courthouse to the new justice center at 1115 South Main Street. Chancery Court also hears some divorce matters. If a decree says the house must be sold, the sale follows its terms.',
        'tag'   => 'Divorce',
    ),
    array(
        'icon'  => 'circuit',
        'label' => 'City of Columbia Codes Enforcement',
        'url'   => 'https://www.columbiatn.gov/217/Codes-Enforcement',
        'desc'  => 'Applies the International Code Council property maintenance codes the city has adopted. Overgrown grass, trash or debris and inoperable vehicles are the violations the city names as most common. If you have a notice from this office, send us a copy when you call so we can see what it involves.',
        'tag'   => 'Code Violations',
    ),
    array(
        'icon'  => 'register',
        'label' => 'City of Columbia Historic Zoning Commission',
        'url'   => 'https://www.columbiatn.gov/281/Historic-Zoning-Commission',
        'desc'  => 'For a structure in one of Columbia\'s historic districts, the city cannot issue a building or demolition permit without a Certificate of Appropriateness from this commission, and demolishing or relocating a main building requires a pre-application meeting first. If you were weighing a teardown or a big exterior project before selling, a sale as is leaves that process to the buyer.',
        'tag'   => 'Historic Homes, Demolition',
    ),
);
include get_template_directory() . '/gov-resources-section.php';

// ── 11. FAQ: Columbia questions only, built from what people searched for
// when Google showed this page (Search Console, Aug to Dec 2026). Plain text,
// so the FAQPage schema matches the page.
$cb_faq_market = '';
if ( $cb_price && $cb_period ) {
    $cb_faq_market = 'For ' . $cb_period . ', Redfin\'s median Columbia sale was ' . $cb_price['value']
        . ( $cb_dom ? ', and the median home needed ' . $cb_dom['value'] . ' to sell' : '' ) . '.'
        . ' That figure comes from open-market sales, which are mostly houses a buyer could move right into. A house with big repairs ahead is worth less, so we show you how we reached our offer next to what a listing would probably net you.';
}
$faq_name     = $name;
$faq_base     = false;
$faq_eyebrow  = 'Ask Us About Columbia';
$faq_title    = 'Selling a Columbia House: Common Questions';
$faq_subtitle = 'Based on what people in Columbia and the rest of Maury County search for before they reach out to us.';
$faq_extra    = array_values( array_filter( array(
    array(
        'q' => 'How quickly can you close on my Columbia house?',
        'a' => 'The four Columbia purchases on this page closed in anywhere from under three weeks to about a month. Across all our purchases, closing generally takes about 30 days and has taken as few as 7. The title work and the date you need are what set the pace, so tell us your deadline on the first call.',
    ),
    array(
        'q' => 'Will you make a cash offer on a Columbia house that needs a lot of work?',
        'a' => 'Yes. In May 2026 we bought a Columbia house that needed roof, foundation, basement and upstairs work from an owner going through bankruptcy. We walk through the house first, figure the repairs into the offer and show you that math. You don\'t fix, clean or empty anything.',
    ),
    array(
        'q' => 'How do you work out a cash offer on a Columbia home?',
        'a' => 'We look at what comparable Maury County homes have sold for, then take out what the house needs and the costs of the sale, and we will walk you through each number. Get every offer in writing, ours included, and hold it up against what listing would leave you once repairs, commissions and months of mortgage, taxes and utilities are paid.',
    ),
    array(
        'q' => 'Can you buy my house if there is a lien on it besides the mortgage?',
        'a' => 'Usually. The title company finds the liens and pays them out of the sale at closing. On an August 2026 Columbia purchase, that included a secondary lien tied to the HVAC system, and we still closed in about a month.',
    ),
    array(
        'q' => 'My spouse died and the house is still in their name. Can I sell it?',
        'a' => 'Often, yes. In September 2026 we bought a Columbia house from a widow whose late husband\'s name was still on the title, working through it with her son. What it takes depends on how the deed was written and whether an estate has to be opened, and the title company will spell out what it needs. The house can be sold as it is.',
    ),
    array(
        'q' => 'Can I sell my Columbia house while I am in bankruptcy?',
        'a' => 'It can be done with your bankruptcy attorney involved. In May 2026 we worked directly with a Columbia seller\'s bankruptcy attorney, closed in about 30 days, put money in the seller\'s pocket and helped them find a new place to live. Talk to your attorney first; they will know what your case requires before a sale.',
    ),
    array(
        'q' => 'Do you buy houses outside the Columbia city limits?',
        'a' => 'Yes. We have bought over 100 homes in Maury County and have been buying here for 7+ years: Columbia, the countryside around it in the 38401 ZIP code, Spring Hill, Mount Pleasant, Culleoka, Santa Fe, Hampshire and the rest of the county. Land and farms too.',
    ),
    $cb_faq_market ? array(
        'q' => 'What is my Columbia house worth right now?',
        'a' => $cb_faq_market,
    ) : null,
    array(
        'q' => 'I am behind on property taxes in Columbia. Can I still sell?',
        'a' => 'Yes, and the sale can pay them. A house inside the city has two bills: the city\'s, due by December 15 at City Hall, and the county\'s, collected by the Maury County Trustee and delinquent after the last day of February. Unpaid county taxes go to Chancery Court on April 1. Whatever is owed on either bill comes out of your proceeds at closing.',
    ),
    array(
        'q' => 'Do you buy land around Columbia?',
        'a' => 'We do: lots in town, acreage outside it and farmland anywhere in Maury County, wooded or cleared, with or without road access, and with back taxes or without.',
    ),
) ) );
include get_template_directory() . '/faq-section.php';

// ── 12. Nearby Areas We Buy In (same chip design as the other city pages)
$cb_nearby = array( 'maury-county', 'spring-hill', 'franklin', 'nashville', 'shelbyville', 'dickson' );
?>

<!-- ── 12. NEARBY AREAS ── -->
<section class="section nearby-areas">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow">Beyond Columbia</p>
      <h2 class="section__title">Nearby Areas We Buy In</h2>
      <p class="section__subtitle">North of Columbia we buy in Spring Hill, Franklin and Nashville. Shelbyville lies to the east and Dickson to the northwest.</p>
    </div>
    <div class="area-chips">
      <?php foreach ( $cb_nearby as $cb_slug ) : ?>
        <?php echo tcfh_area_chip( $cb_slug, tcfh_area_name( $cb_slug ) ); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php
// ── 13. We Buy Houses for Cash Across Middle Tennessee (shared)
get_template_part( 'areas-we-serve', null, array( 'background' => 'white', 'exclude' => $cb_nearby ) );
?>

<style>
/* ── Columbia page (this template only) ── */

/* Backgrounds alternate down the page */
.recent-homes { background: var(--bg-light); }
.loc-about { border-top: 1px solid var(--border); }
.nearby-areas { background: var(--bg-light); }

.market-overview__closing a,
.cb-outside a,
.loc-about__body a { color: var(--green-dark); font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }

/* Columbia vs Spring Hill and Maury County */
.cb-places { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; max-width: 1080px; margin: 40px auto 0; }
.cb-place { background: #fff; border: 1px solid #e8e8e8; border-radius: 12px; padding: 24px 22px; display: flex; flex-direction: column; }
.cb-place__head { min-height: 4.2em; margin-bottom: 14px; }
.cb-place__name { font-family: 'Poppins', sans-serif; font-size: 1.5rem; font-weight: 700; color: var(--charcoal); margin: 0 0 4px; line-height: 1.15; }
.cb-place__area { font-family: 'Poppins', sans-serif; font-size: 0.92rem; font-weight: 600; color: var(--green-dark); margin: 0; line-height: 1.35; }
.cb-place__stats { margin: 0 0 16px; padding: 0; border-top: 1px solid #eee; }
.cb-place__row { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 9px 0; border-bottom: 1px solid #eee; }
.cb-place__row dt { font-size: 0.86rem; color: #5a5a5a; }
.cb-place__row dd { margin: 0; font-size: 0.95rem; font-weight: 700; color: #1a1a1a; font-variant-numeric: tabular-nums; }
.cb-place__text { font-size: 0.9rem; color: #555; line-height: 1.6; margin: 0; }
.cb-source { max-width: 820px; margin: 20px auto 0; text-align: center; font-size: 12.5px; color: #6B7280; line-height: 1.55; }
.cb-outside { max-width: 820px; margin: 24px auto 0; padding: 16px 22px; background: var(--bg-light); border-radius: 12px; text-align: center; font-size: 0.98rem; color: #444; line-height: 1.65; }

/* Sell your land (same overrides as location-template.php) */
.land-section__overlay { position: absolute; inset: 0; background: rgba(0, 0, 0, 0.25); pointer-events: none; }
.land-section__content { flex-direction: column; gap: 0; }
.land-section__eyebrow { color: var(--green); margin-bottom: 12px; }
.land-section__list { flex-direction: column; gap: 10px; }
.land-section__list li { color: rgba(255,255,255,0.9); font-size: 15px; font-weight: 500; gap: 8px; }
.land-section__list li svg { color: var(--green); flex-shrink: 0; }

@media (max-width: 900px) {
  .cb-places { grid-template-columns: 1fr; max-width: 560px; gap: 16px; margin-top: 28px; }
  .cb-place__head { min-height: 0; }
}
@media (max-width: 600px) {
  .cb-source, .cb-outside { text-align: left; }
}
</style>

<?php get_footer(); ?>
