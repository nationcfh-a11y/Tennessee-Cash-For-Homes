<?php
/**
 * Template Name: Location - Shelbyville
 *
 * Shelbyville city page (Dec 2026 rewrite). Same section order and designs as
 * the Murfreesboro page, with the text written for Shelbyville and Bedford
 * County wherever a section allows it.
 *
 * Shared with the other city pages and unchanged: the hero form, the proof
 * bar, the trust section (difference-section.php), the reviews carousel and
 * Areas We Serve. The market stats, situation cards and county resources use
 * the shared designs with Shelbyville text passed in.
 *
 * Facts on this page and where they come from:
 *   - Recent sales: the owner's notes (recent-homes-data.php). ZIP code and month only.
 *   - Market figures: market-stats-data.php (Redfin, Zillow, Census), refreshed monthly.
 *   - City, county and state housing figures: U.S. Census Bureau ACS 5-year
 *     2020 to 2024 (tables B25034, B25035, B25003, B25024), pulled Dec 4, 2026.
 *     Census places in Bedford County: Shelbyville, Bell Buckle, Wartrace,
 *     Normandy, Unionville. Directions from the Census Gazetteer coordinates.
 *   - Bedford County offices: bedfordcountytn.gov (Register of Deeds, Trustee,
 *     Assessor, Chancery and Probate Court, Clerk and Master), checked Dec 4, 2026.
 *   - City taxes and historic overlay districts: shelbyvilletn.org, checked Dec 4, 2026.
 *   - Reappraisal cycle: Tennessee Comptroller reappraisal schedule (Bedford: 2026, every 5 years).
 *   - Flood areas: FEMA National Flood Hazard Layer, Bedford County FIRM 47003C
 *     (Duck River, Big Spring Creek, Holland Branch, Pettus Branch, Flat Creek, Bomar Creek).
 *   - Foreclosure notice timing: Tenn. Code Ann. 35-5-101. Tax delinquency: 67-5-2010.
 * No em or en dashes anywhere in the copy.
 */

$city = [
    'slug'       => 'shelbyville',
    'county'     => 'Bedford',
    'name'       => 'Shelbyville',
    'h1'         => 'Sell My House Fast in Shelbyville TN',
    'meta_title' => 'Sell My House Fast in Shelbyville TN | Cash Offer in 24 Hours',
    'meta_desc'  => 'We buy Shelbyville houses and land as-is for cash, anywhere in Bedford County. No repairs, no fees, and you choose the closing date.',
];

add_filter( 'pre_get_document_title', function( $title ) use ( $city ) {
    return $city['meta_title'];
}, 99 );
update_post_meta( get_the_ID(), '_tcfh_meta_desc', $city['meta_desc'] );
tcfh_set_page_area_served( array( 'Shelbyville', 'Tennessee' ) );

get_header();

$slug    = $city['slug'];
$name    = $city['name'];
$sv_url  = function( $path ) { return esc_url( home_url( $path ) ); };
$check20 = '<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>';

// Market figures (market-stats-data.php). Every number and every "higher /
// lower than a year earlier" comes from the data file, so the sentences stay
// true when the figures are refreshed.
$sv_card   = function( $key ) use ( $slug ) { return tcfh_market_card( $slug, $key ); };
$sv_price  = $sv_card( 'median_sale_price' );
$sv_dom    = $sv_card( 'median_dom' );
$sv_sold   = $sv_card( 'homes_sold' );
$sv_pop    = $sv_card( 'population' );
$sv_income = $sv_card( 'median_income' );
$sv_built  = $sv_card( 'median_year_built' );
$sv_change = function( $card, $more, $less ) {
    if ( ! $card || empty( $card['change'] ) || ! in_array( $card['trend'] ?? '', array( 'up', 'down' ), true ) ) {
        return '';
    }
    $amount = trim( preg_replace( '/\s*vs a year earlier$/', '', $card['change'] ) );
    $amount = preg_replace( '/^1 days$/', '1 day', $amount );
    return $amount . ' ' . ( 'up' === $card['trend'] ? $more : $less );
};
$sv_period   = ( $sv_price && preg_match( '/Redfin, (.+)$/', $sv_price['source'], $m ) ) ? $m[1] : '';
$sv_sold_n   = $sv_sold ? (int) str_replace( ',', '', $sv_sold['value'] ) : 0;
$sv_small    = $sv_sold_n && $sv_sold_n < 100; // a small market: say so next to the medians

// ── 1. Hero (offer form) and proof bar
get_template_part( 'location-hero', null, array(
    'type'           => 'city',
    'slug'           => $slug,
    'name'           => $name,
    'h1'             => $city['h1'],
    'subtitle'       => 'Anywhere in Shelbyville or Bedford County, we pay cash for houses and land, big or small, nice or in rough shape. One Shelbyville seller was so happy with his first sale to us that he came back and sold us a second property.',
    'subtitle_short' => 'Houses and land, anywhere in Bedford County.',
    'id_prefix'      => 'loc',
) );
get_template_part( 'stats-strip' );

// ── 2. Shelbyville Housing Market (shared design, Shelbyville text)
$sv_bits = array();
if ( $sv_price ) {
    $c = $sv_change( $sv_price, 'higher', 'lower' );
    $sv_bits[] = 'half of the Shelbyville homes that sold went for less than ' . $sv_price['value'] . ( $c ? ' (the median was ' . $c . ' than a year before)' : '' );
}
if ( $sv_dom ) {
    $c = $sv_change( $sv_dom, 'more', 'fewer' );
    $sv_bits[] = 'half spent less than ' . $sv_dom['value'] . ' on the market' . ( $c ? ' (' . $c . ' than the year before)' : '' );
}
$ms_name  = $name;
$ms_slug  = $slug;
$ms_type  = 'city';
$ms_intro = '';
if ( $sv_bits && $sv_period ) {
    $ms_intro = 'In Redfin\'s figures for ' . $sv_period . ', ' . implode( ', and ', $sv_bits ) . '.';
    if ( $sv_small ) {
        $ms_intro .= ' With only ' . $sv_sold['value'] . ' sales in those three months, these figures can swing a lot from one quarter to the next.';
    }
    $ms_intro .= ' Each card shows where its number comes from.';
}
$ms_closing_html = 'A market this size moves at its own pace. When a Shelbyville house is ready to show and the owner has time to wait, an agent may well get a higher price, and we will say so. When it needs repairs or has to sell by a set date, our <a href="' . $sv_url( '/cash-buyer-vs-agent-tennessee/' ) . '">cash buyer vs agent comparison</a> lays the two routes side by side, by what you would actually keep.';
include get_template_directory() . '/market-stats-section.php';

// ── 3. Why Shelbyville Homeowners Choose Tennessee Cash For Homes (shared)
get_template_part( 'difference-section', null, array( 'place' => $name ) );

// ── 4. Reviews carousel (shared)
get_template_part( 'reviews-section' );

// ── 5. Situations We Help With (shared design, Shelbyville card text)
$wwh_bg       = 'white';
$wwh_subtitle = 'Shelbyville sellers come to us for all kinds of reasons, from an estate to settle to a move out of state. Here is how a sale to us works in each one, and what is different about it in Bedford County.';
$wwh_copy     = array(
    '/sell-my-house-foreclosure-tennessee/'  => 'Tennessee lenders can usually foreclose without going to court. The notice of sale has to run in a newspaper three times, and the first notice can appear just 20 days before the sale. If you are behind on a Shelbyville mortgage, selling to us before that date pays off the loan at closing, and you agree on the price instead of leaving it to bids at an auction.',
    '/sell-my-house-divorce-tennessee/'      => 'In Bedford County, divorce cases are heard in Chancery Court or Circuit Court, both in Shelbyville. If the house is part of the settlement, we can buy it in its current condition on whatever date the agreement or final decree calls for. At closing, the mortgage is paid first and the rest is divided as the decree directs.',
    '/sell-inherited-house-tennessee/'       => 'We bought land in the 37160 ZIP code in July 2026 from a man who had inherited it from his mother. He was handling her estate, wasn\'t familiar with the usual sales process, and a realtor he talked to told him we would be a better fit. It took about 21 days from his first call to the sale.',
    '/sell-my-house-relocating-tennessee/'   => 'The same seller came back in September 2026 and sold us his own property, so he could move out of state. We closed in less than a month, and he moved on to his next opportunity without listing the property or waiting on a buyer.',
    '/sell-house-as-is-tennessee/'           => 'About one in five homes in Shelbyville was built before 1960, according to the U.S. Census Bureau. Old wiring, plumbing, roofs and foundations are what a buyer\'s inspector writes up, and a buyer with a loan may need them fixed before closing. We buy the house as it is, without repairs or cleaning.',
    '/sell-rental-property-tennessee/'       => 'Census figures show 49% of Shelbyville\'s occupied homes are rentals, compared with 33% statewide. If you own one of them and are ready to be done as a landlord, we buy it with the tenants still living there. No waiting out the lease, no turnover and no make-ready repairs.',
    '/sell-house-behind-on-taxes-tennessee/' => 'County property taxes are paid to the Bedford County Trustee on the Shelbyville square, and homes inside the city limits also get a separate city bill. Taxes that stay unpaid are eventually sued for in Chancery Court, where the Clerk and Master can sell the property to cover them. If you sell to us first, the back taxes come out of the sale at closing.',
    '/sell-my-house-downsizing-tennessee/'   => 'If you are 65 or older, disabled, or a disabled veteran, the Bedford County Trustee runs the state\'s property tax relief program, so ask about it for your next home if you are staying in the county. We buy the house you are leaving as-is. Take the furniture you want, leave whatever you don\'t, and set the closing for the week you move.',
    '/sell-house-probate-tennessee/'         => 'Bedford County estates go through the Chancery and Probate Court, where the Clerk and Master issues the letters that let an executor or administrator act for the estate. We coordinate with whoever is handling the estate and their attorney, take the property as-is, and close once the estate can legally sell.',
);
$ms_type = 'city';
include get_template_directory() . '/who-we-help-section.php';

// ── 6. Recent Properties We've Bought in Shelbyville (story in recent-homes-data.php)
$rh_slug = $slug;
$rh_name = $name;
include get_template_directory() . '/recent-homes-section.php';

// ── 7. Parts of Shelbyville and Bedford County (Census ACS 5-year, 2020 to 2024).
// Shelbyville has one main ZIP code (37160; 37162 is PO boxes only), so the
// city is compared with the county and the state instead of ZIP by ZIP.
// The smaller towns are too small for reliable Census figures, so they are named only.
$sv_labels = array( 'Homes', 'Median year built', 'Built before 1960', 'Renter-occupied', 'Mobile homes' );
$sv_places = array(
    array(
        'place' => 'Shelbyville',
        'area'  => 'The city and county seat, ZIP 37160',
        'stats' => array( '9,498', '1985', '22%', '49%', '8%' ),
        'text'  => 'About half the homes in the city are rented, far more than in the county or the state. Both of our 2026 purchases from one seller were in the 37160 ZIP code, which also takes in the countryside around the city.',
    ),
    array(
        'place' => 'Bedford County',
        'area'  => 'The whole county, Shelbyville included',
        'stats' => array( '20,488', '1990', '16%', '28%', '11%' ),
        'text'  => 'Outside the city, most homes are owner-occupied, and about one home in nine in the county is a mobile home. We buy houses, mobile homes and land anywhere in the county.',
    ),
    array(
        'place' => 'Tennessee',
        'area'  => 'The whole state, for comparison',
        'stats' => array( '3,143,670', '1987', '18%', '33%', '8%' ),
        'text'  => 'The same five figures for the state, so you can see where Shelbyville stands. The city\'s homes are about the same age as the state\'s, but far more of them are rented.',
    ),
);
?>

<!-- ── 7. PARTS OF SHELBYVILLE AND BEDFORD COUNTY ── -->
<section class="section sv-areas" id="shelbyville-areas">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow">Shelbyville and Bedford County</p>
      <h2 class="section__title">Parts of Shelbyville and Bedford County We Buy In</h2>
      <p class="section__subtitle">Shelbyville has a single main ZIP code, 37160, so instead of comparing ZIP codes, here is how the city stacks up against the rest of Bedford County and Tennessee as a whole, using the same five figures.</p>
    </div>

    <div class="sv-places">
      <?php foreach ( $sv_places as $p ) : ?>
      <article class="sv-place">
        <header class="sv-place__head">
          <h3 class="sv-place__name"><?php echo esc_html( $p['place'] ); ?></h3>
          <p class="sv-place__area"><?php echo esc_html( $p['area'] ); ?></p>
        </header>
        <dl class="sv-place__stats">
          <?php foreach ( $sv_labels as $i => $label ) : ?>
          <div class="sv-place__row">
            <dt><?php echo esc_html( $label ); ?></dt>
            <dd><?php echo esc_html( $p['stats'][ $i ] ); ?></dd>
          </div>
          <?php endforeach; ?>
        </dl>
        <p class="sv-place__text"><?php echo esc_html( $p['text'] ); ?></p>
      </article>
      <?php endforeach; ?>
    </div>

    <p class="sv-source">Figures from the U.S. Census Bureau&rsquo;s 2020 to 2024 American Community Survey (5-year). Renter-occupied counts occupied homes only; mobile homes counts all homes.</p>

    <p class="sv-outside">Outside the city, we also buy in Unionville to the northwest, Bell Buckle to the northeast, Wartrace and Normandy to the east, and anywhere else in <a href="<?php echo $sv_url( '/where-we-buy/bedford-county/' ); ?>">Bedford County</a>.</p>
  </div>
</section>

<?php
// ── 8. What Shelbyville Homes Are Selling For (the "About" design from location-template.php)
$sv_lead = 'As the Bedford County seat and home of the Tennessee Walking Horse National Celebration, Shelbyville'
    . ( $sv_pop ? ' has ' . $sv_pop['value'] . ' residents' . ( $sv_income ? ', a median household income of ' . $sv_income['value'] : '' ) : ' is a county seat' )
    . ( $sv_built ? ', and a housing stock with a median build year of ' . $sv_built['value'] : '' )
    . ' (Census Bureau). Roughly half of its occupied homes are rentals.';
$sv_insight = 'About one home in five in Shelbyville was built before 1960, according to the U.S. Census Bureau.';
if ( $sv_sold && $sv_period ) {
    $c = $sv_change( $sv_sold, 'more', 'fewer' );
    $sv_insight = $sv_sold['value'] . ' homes sold in Shelbyville from ' . $sv_period . ( $c ? ', ' . $c . ' than a year earlier' : '' ) . ', according to Redfin.';
}
$sv_body  = 'A buyer with a loan needs the appraisal to come in at the price, and FHA and VA loans also have condition rules, so a failing roof or old wiring can cost you a financed buyer late in the process. Our offers don\'t depend on a lender or an appraiser, and the closing day is yours to pick.';
$sv_pills = array( 'Downtown Shelbyville', 'Unionville (nearby)', 'Bell Buckle (nearby)', 'Wartrace (nearby)', 'Normandy (nearby)' );
?>

<!-- ── 8. WHAT SHELBYVILLE HOMES ARE SELLING FOR ── -->
<section class="section loc-about" id="shelbyville-market">
  <div class="container">
    <div class="loc-about__grid">

      <div class="loc-about__left">
        <p class="section__eyebrow">Shelbyville Home Prices</p>
        <h2 class="section__title">What Shelbyville Homes Are Selling For</h2>

        <p class="loc-about__lead"><?php echo esc_html( $sv_lead ); ?></p>
        <p class="loc-about__body"><?php echo esc_html( $sv_insight . ' ' . $sv_body ); ?></p>

        <div class="loc-about__more" id="loc-more-wrap">
          <div class="loc-about__more-body" id="loc-more-body">
            <p class="loc-about__body">The Duck River runs through Shelbyville, and FEMA&rsquo;s flood maps mark high-risk flood areas along it and along several creeks in and around town. If a house sits in one, any buyer whose mortgage is federally backed must buy flood insurance. The city also has historic overlay districts, where exterior changes need a Certificate of Appropriateness from its Historic Zoning Commission, which matters to a buyer who plans to renovate. Neither one stops us from buying. For more on flood zones, read <a href="<?php echo $sv_url( '/selling-a-house-in-a-flood-zone-in-tennessee/' ); ?>">selling a house in a flood zone</a>.</p>
          </div>
          <button class="loc-about__toggle" id="loc-toggle" type="button" aria-expanded="false" aria-controls="loc-more-body">
            <span class="loc-about__toggle-text">Read more</span>
            <svg class="loc-about__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
        </div>

        <div class="loc-about__pills">
          <?php foreach ( $sv_pills as $_n ) : ?>
            <span class="loc-about__pill"><?php echo esc_html( $_n ); ?></span>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="loc-about__right">
        <div class="loc-about__insight">
          <span class="loc-about__insight-label">Market Insight</span>
          <p class="loc-about__insight-text"><?php echo esc_html( $sv_insight ); ?></p>
        </div>

        <?php if ( $sv_price ) : ?>
        <div class="loc-about__hero-stat">
          <span class="loc-about__hero-stat-value"><?php echo esc_html( $sv_price['value'] ); ?></span>
          <span class="loc-about__hero-stat-label">Median Sale Price</span>
        </div>
        <?php endif; ?>

        <div class="loc-about__mini-stats">
          <?php if ( $sv_dom ) : ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value"><?php echo esc_html( (int) $sv_dom['value'] ); ?></span>
            <span class="loc-about__mini-label">Median Days on Market</span>
          </div>
          <?php endif; ?>
          <?php if ( $sv_sold ) : ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value"><?php echo esc_html( $sv_sold['value'] ); ?></span>
            <span class="loc-about__mini-label">Homes Sold</span>
          </div>
          <?php endif; ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value">2</span>
            <span class="loc-about__mini-label">Properties Bought From One Repeat Shelbyville Seller</span>
          </div>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value">$0</span>
            <span class="loc-about__mini-label">Fees &amp; Commissions</span>
          </div>
        </div>
        <?php if ( $sv_price || $sv_dom || $sv_sold ) : ?>
        <p class="loc-about__stat-source"><?php echo esc_html( tcfh_market_card_source( $sv_price ?: ( $sv_dom ?: $sv_sold ) ) ); ?></p>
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
      <p class="section__eyebrow land-section__eyebrow">Bedford County Land</p>
      <h2 class="land-section__title">Sell Your Land in Shelbyville for Cash</h2>
      <p class="land-section__body">Our land purchases cover Shelbyville, Bedford County and the rest of Middle Tennessee: a lot in town, acreage out in the county, or family land you inherited and don't plan to keep. The seller in our Shelbyville story above started by selling us land he had inherited. Wooded, overgrown or landlocked land is fine, and so is land with back taxes or a lien; those get settled from the sale proceeds when we close. If the land is in the greenbelt program, ask the Bedford County Assessor's office about rollback taxes before you sell.</p>
      <ul class="land-section__list">
        <li><?php echo $check20; ?> Lots, acreage and farmland anywhere in Bedford County</li>
        <li><?php echo $check20; ?> A cash offer within 24 hours</li>
        <li><?php echo $check20; ?> No commissions, and we cover closing costs</li>
        <li><?php echo $check20; ?> You pick the closing date</li>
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
            <input type="text" id="land-address-<?php echo esc_attr( $slug ); ?>" name="address" placeholder="123 Acres Rd, Shelbyville, TN" required />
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
// ── 10. Deeds, Probate and Property Taxes in Bedford County (shared resource-row design)
$gov_name       = $name;
$gov_county_key = $city['county'];
$gov_type       = 'city';
$gov_eyebrow    = 'County Offices in Shelbyville';
$gov_title      = 'Deeds, Probate and Property Taxes in Bedford County';
$gov_intro      = 'Most of the county offices that touch a sale are in the Courthouse Annex on the west side of the Shelbyville square, and the Clerk and Master is on North Creek Drive. Here is what each one does when you sell.';
$gov_rows       = array(
    array(
        'icon'  => 'register',
        'label' => 'Bedford County Register of Deeds',
        'url'   => 'https://www.bedfordcountytn.gov/government/register_of_deeds/index.php',
        'desc'  => 'Keeps the county\'s deed, mortgage and lien records, on the third floor of the Courthouse Annex. The title company searches these records before closing. The office also offers free fraud alerts that tell you when a property transfer is recorded under your name, which is worth signing up for if you own land you don\'t live on.',
        'tag'   => 'Liens, Inherited Property, Land',
    ),
    array(
        'icon'  => 'chancery',
        'label' => 'Bedford County Chancery and Probate Court, Clerk and Master',
        'url'   => 'https://www.bedfordcountytn.gov/courts/chancery_court/probate.php',
        'desc'  => 'Handles probate in Bedford County. The Clerk and Master issues letters testamentary and letters of administration, which give an executor or administrator the authority to act for the estate, and accepts small estate affidavits. Probate hearings are scheduled by calling the office.',
        'tag'   => 'Inherited Property, Probate',
    ),
    array(
        'icon'  => 'trustee',
        'label' => 'Bedford County Trustee',
        'url'   => 'https://www.bedfordcountytn.gov/government/trustee/index.php',
        'desc'  => 'Bills and takes payment for county property taxes on the first floor of the Courthouse Annex, and opens Saturday mornings in January and February for tax season. Homeowners 65 or older, disabled homeowners and disabled veterans can apply here for state property tax relief.',
        'tag'   => 'Downsizing, Behind on Taxes',
    ),
    array(
        'icon'  => 'trustee',
        'label' => 'City of Shelbyville Tax Payments',
        'url'   => 'https://www.shelbyvilletn.org/departments/property_tax_payments.php',
        'desc'  => 'Inside the city limits there is a second, separate tax bill, payable at City Hall, 201 North Spring Street, or online. The title company checks both the county and the city bill, and anything owed is settled from the sale.',
        'tag'   => 'Back Taxes',
    ),
    array(
        'icon'  => 'chancery',
        'label' => 'Delinquent Taxes, Bedford County Chancery Court',
        'url'   => 'https://www.bedfordcountytn.gov/courts/chancery_court/delinquent_taxes.php',
        'desc'  => 'When county or city taxes go unpaid, the lawsuit to collect them is filed here. The Clerk and Master then collects the taxes plus interest, penalties, court costs and attorney fees, and sells the property when the court orders it. Selling before that point lets the sale cover what is owed.',
        'tag'   => 'Tax Sales, Back Taxes',
    ),
    array(
        'icon'  => 'assessor',
        'label' => 'Bedford County Assessor of Property',
        'url'   => 'https://www.bedfordcountytn.gov/government/property_assessor/index.php',
        'desc'  => 'Appraises every property in the county for tax purposes, including greenbelt appraisals for farm and forest land. On the Tennessee Comptroller\'s schedule, Bedford County reappraises every five years; the last countywide reappraisal was in 2026. The assessed value is not what a buyer will pay.',
        'tag'   => 'Property Taxes, Land',
    ),
);
include get_template_directory() . '/gov-resources-section.php';

// ── 11. FAQ: Shelbyville questions only, built from what people searched for
// when Google showed this page (Search Console, Aug to Dec 2026). Plain text,
// so the FAQPage schema matches the page.
$sv_faq_market = '';
if ( $sv_price && $sv_dom && $sv_period ) {
    $sv_faq_market = 'Redfin\'s numbers for ' . $sv_period . ' put the median Shelbyville sale at ' . $sv_price['value'] . ', with a median of ' . $sv_dom['value'] . ' on the market.'
        . ( $sv_small ? ' Only ' . $sv_sold['value'] . ' homes sold in those three months, so the median can move a lot from one quarter to the next.' : '' )
        . ' Those figures are for homes sold on the open market. If yours needs repairs or has to sell by a fixed date, we will put our cash number next to what a listing would likely net you.';
}
$faq_name     = $name;
$faq_base     = false;
$faq_eyebrow  = 'Shelbyville FAQ';
$faq_title    = 'Questions About Selling in Shelbyville and Bedford County';
$faq_subtitle = 'What Shelbyville and Bedford County owners ask us before they sell.';
$faq_extra    = array_values( array_filter( array(
    array(
        'q' => 'How fast can you buy my house in Shelbyville?',
        'a' => 'Our first purchase from one Shelbyville seller took about 21 days from his first call to the sale, and his second closed in less than a month. We typically close in about 30 days and have closed in as few as 7. The title search usually decides how fast we can go, and you pick the date.',
    ),
    array(
        'q' => 'Do you also buy outside the city, anywhere in Bedford County?',
        'a' => 'We do: Shelbyville, Unionville, Bell Buckle, Wartrace, Normandy and everywhere else in Bedford County, in town or out in the country. Land on its own is fine too.',
    ),
    array(
        'q' => 'My Shelbyville house is facing foreclosure. Can I still sell it?',
        'a' => 'Usually, yes, as long as the sale closes before the foreclosure date. Tennessee requires the sale notice to be published three times, and the first one may appear only 20 days ahead of the sale, so call us as soon as you see it. At closing the lender is paid off out of the sale, and what is left after any other liens is yours.',
    ),
    array(
        'q' => 'How does selling to a cash home buyer in Shelbyville work?',
        'a' => 'You call us or fill out the form, we come look at the property, and we give you a written cash offer. If you accept, a local title company checks the Bedford County records and handles the closing. There are no showings, no repairs and no commissions, and we pay the closing costs.',
    ),
    array(
        'q' => 'How do you decide what to offer on a Shelbyville house?',
        'a' => 'We look at what similar homes nearby have sold for in good condition, then subtract the repairs your house actually needs, our costs to hold and resell it, and our profit. We walk you through those numbers with the offer, so you can check our math.',
    ),
    $sv_faq_market ? array(
        'q' => 'What is the median sale price in Shelbyville?',
        'a' => $sv_faq_market,
    ) : null,
    array(
        'q' => 'Can I sell inherited property in Bedford County while the estate is still in probate?',
        'a' => 'Often, yes. Our first Shelbyville seller was handling his mother\'s estate when we bought the land he inherited. In Bedford County the Clerk and Master handles probate, and once the person in charge of the estate has the authority to sell, we work with them and the estate\'s attorney to close.',
    ),
    array(
        'q' => 'Should I list my Shelbyville house with a realtor or sell it for cash?',
        'a' => 'It depends on the house and your timeline. If it is move-in ready and you can wait, listing may bring a higher price. If it needs work, or you want speed and convenience, a cash sale may fit better, which is why a realtor recommended that our first Shelbyville seller call us. We will tell you honestly which way we think leaves you with more.',
    ),
    array(
        'q' => 'Do you buy land in Shelbyville and Bedford County?',
        'a' => 'Yes. We buy lots, acreage and farmland all over Shelbyville, Bedford County and Middle Tennessee, including land that is wooded, overgrown, landlocked or behind on taxes.',
    ),
) ) );
include get_template_directory() . '/faq-section.php';

// ── 12. Nearby Areas We Buy In (same chip design as the other city pages)
$sv_area_pages = tcfh_area_pages();
$sv_nearby     = array(
    tcfh_area_chip( 'bedford-county', $sv_area_pages['counties']['bedford-county'] ),
    tcfh_area_chip( 'tullahoma', $sv_area_pages['cities']['tullahoma']['anchor'] ),
    tcfh_area_chip( 'coffee-county', $sv_area_pages['counties']['coffee-county'] ),
    tcfh_area_chip( 'murfreesboro', $sv_area_pages['cities']['murfreesboro']['anchor'] ),
    tcfh_area_chip( 'rutherford-county', $sv_area_pages['counties']['rutherford-county'] ),
    tcfh_area_chip( 'columbia', $sv_area_pages['cities']['columbia']['anchor'] ),
);
?>

<!-- ── 12. NEARBY AREAS ── -->
<section class="section nearby-areas">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow">Near Shelbyville</p>
      <h2 class="section__title">Nearby Areas We Buy In</h2>
      <p class="section__subtitle">Beyond Bedford County, our buying area takes in the cities around it, from Murfreesboro to the north to Tullahoma to the southeast and Columbia to the west.</p>
    </div>
    <div class="area-chips">
      <?php echo implode( "\n      ", $sv_nearby ); ?>
    </div>
  </div>
</section>

<?php
// ── 13. We Buy Houses for Cash Across Middle Tennessee (shared)
get_template_part( 'areas-we-serve', null, array( 'background' => 'white' ) );
?>

<style>
/* ── Shelbyville page (this template only) ── */

/* Backgrounds alternate down the page */
.recent-homes { background: var(--bg-light); }
.loc-about { border-top: 1px solid var(--border); }
.nearby-areas { background: var(--bg-light); }

.market-overview__closing a,
.sv-outside a,
.loc-about__body a { color: var(--green-dark); font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }

/* Parts of Shelbyville and Bedford County */
.sv-places { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; max-width: 1080px; margin: 40px auto 0; }
.sv-place { background: #fff; border: 1px solid #e8e8e8; border-radius: 12px; padding: 24px 22px; display: flex; flex-direction: column; }
.sv-place__head { min-height: 4.2em; margin-bottom: 14px; }
.sv-place__name { font-family: 'Poppins', sans-serif; font-size: 1.5rem; font-weight: 700; color: var(--charcoal); margin: 0 0 4px; line-height: 1.15; }
.sv-place__area { font-family: 'Poppins', sans-serif; font-size: 0.92rem; font-weight: 600; color: var(--green-dark); margin: 0; line-height: 1.35; }
.sv-place__stats { margin: 0 0 16px; padding: 0; border-top: 1px solid #eee; }
.sv-place__row { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 9px 0; border-bottom: 1px solid #eee; }
.sv-place__row dt { font-size: 0.86rem; color: #5a5a5a; }
.sv-place__row dd { margin: 0; font-size: 0.95rem; font-weight: 700; color: #1a1a1a; font-variant-numeric: tabular-nums; }
.sv-place__text { font-size: 0.9rem; color: #555; line-height: 1.6; margin: 0; }
.sv-source { max-width: 820px; margin: 20px auto 0; text-align: center; font-size: 12.5px; color: #6B7280; line-height: 1.55; }
.sv-outside { max-width: 820px; margin: 24px auto 0; padding: 16px 22px; background: var(--bg-light); border-radius: 12px; text-align: center; font-size: 0.98rem; color: #444; line-height: 1.65; }

/* Sell your land (same overrides as location-template.php) */
.land-section__overlay { position: absolute; inset: 0; background: rgba(0, 0, 0, 0.25); pointer-events: none; }
.land-section__content { flex-direction: column; gap: 0; }
.land-section__eyebrow { color: var(--green); margin-bottom: 12px; }
.land-section__list { flex-direction: column; gap: 10px; }
.land-section__list li { color: rgba(255,255,255,0.9); font-size: 15px; font-weight: 500; gap: 8px; }
.land-section__list li svg { color: var(--green); flex-shrink: 0; }

@media (max-width: 900px) {
  .sv-places { grid-template-columns: 1fr; max-width: 560px; gap: 16px; margin-top: 28px; }
  .sv-place__head { min-height: 0; }
}
@media (max-width: 600px) {
  .sv-source, .sv-outside { text-align: left; }
}
</style>

<?php get_footer(); ?>
