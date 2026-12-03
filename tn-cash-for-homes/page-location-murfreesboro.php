<?php
/**
 * Template Name: Location - Murfreesboro
 *
 * Murfreesboro city page (pilot, Dec 2026). It uses the same section designs
 * as the other city pages (location-template.php), in the owner's order, with
 * the text written for Murfreesboro wherever a section allows it.
 *
 * Shared with the other city pages and unchanged: the hero form, the proof
 * bar, the trust section (difference-section.php), the reviews carousel and
 * Areas We Serve. The market stats, situation cards and county resources use
 * the shared designs with Murfreesboro text passed in.
 *
 * Facts on this page and where they come from:
 *   - Recent sales: the owner's notes (recent-homes-data.php). ZIP code only.
 *   - Market figures: market-stats-data.php (Redfin, Zillow, Census), refreshed monthly.
 *   - ZIP code housing figures: U.S. Census Bureau ACS 5-year 2020 to 2024
 *     (tables B25034, B25035, B25003, B25024), pulled Dec 3, 2026.
 *   - Rutherford County offices and tax dates: the county and city websites
 *     linked in the resources section, checked Dec 3, 2026.
 *   - Foreclosure notice timing: Tenn. Code Ann. 35-5-101.
 * No em or en dashes anywhere in the copy.
 */

$city = [
    'slug'       => 'murfreesboro',
    'county'     => 'Rutherford',
    'name'       => 'Murfreesboro',
    'h1'         => 'Sell My House Fast in Murfreesboro TN',
    'meta_title' => 'Sell My House Fast in Murfreesboro TN | Cash Offer in 24 Hours',
    'meta_desc'  => 'We buy Murfreesboro houses as-is for cash. Recent sales here closed in 14 and 18 days. No repairs, no fees, and you choose the closing date.',
];

add_filter( 'pre_get_document_title', function( $title ) use ( $city ) {
    return $city['meta_title'];
}, 99 );
update_post_meta( get_the_ID(), '_tcfh_meta_desc', $city['meta_desc'] );
tcfh_set_page_area_served( array( 'Murfreesboro', 'Tennessee' ) );

get_header();

$slug    = $city['slug'];
$name    = $city['name'];
$mb_url  = function( $path ) { return esc_url( home_url( $path ) ); };
$check20 = '<svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>';

// Market figures (market-stats-data.php). Every number and every "higher /
// lower than a year earlier" comes from the data file, so the sentences stay
// true when the figures are refreshed.
$mb_card   = function( $key ) use ( $slug ) { return tcfh_market_card( $slug, $key ); };
$mb_price  = $mb_card( 'median_sale_price' );
$mb_dom    = $mb_card( 'median_dom' );
$mb_sold   = $mb_card( 'homes_sold' );
$mb_pop    = $mb_card( 'population' );
$mb_income = $mb_card( 'median_income' );
$mb_built  = $mb_card( 'median_year_built' );
$mb_change = function( $card, $more, $less ) {
    if ( ! $card || empty( $card['change'] ) || ! in_array( $card['trend'] ?? '', array( 'up', 'down' ), true ) ) {
        return '';
    }
    $amount = trim( preg_replace( '/\s*vs a year earlier$/', '', $card['change'] ) );
    $amount = preg_replace( '/^1 days$/', '1 day', $amount );
    return $amount . ' ' . ( 'up' === $card['trend'] ? $more : $less );
};
$mb_period = ( $mb_price && preg_match( '/Redfin, (.+)$/', $mb_price['source'], $m ) ) ? $m[1] : '';

// ── 1. Hero (offer form) and proof bar
get_template_part( 'location-hero', null, array(
    'type'           => 'city',
    'slug'           => $slug,
    'name'           => $name,
    'h1'             => $city['h1'],
    'subtitle'       => 'We buy houses for cash all over Murfreesboro and the rest of Rutherford County, in any condition. Two recent Murfreesboro sales closed in 14 and 18 days, and you choose the closing date.',
    'subtitle_short' => 'Recent local sales closed in 14 and 18 days.',
    'id_prefix'      => 'loc',
) );
get_template_part( 'stats-strip' );

// ── 2. Murfreesboro Housing Market (shared design, Murfreesboro text)
$mb_bits = array();
if ( $mb_price ) {
    $c = $mb_change( $mb_price, 'higher', 'lower' );
    $mb_bits[] = 'the median Murfreesboro home sold for ' . $mb_price['value'] . ( $c ? ', ' . $c . ' than a year earlier' : '' );
}
if ( $mb_dom ) {
    $c = $mb_change( $mb_dom, 'longer', 'shorter' );
    $mb_bits[] = 'homes spent a median of ' . $mb_dom['value'] . ' on the market' . ( $c ? ', ' . $c : '' );
}
$ms_name  = $name;
$ms_slug  = $slug;
$ms_type  = 'city';
$ms_intro = ( $mb_bits && $mb_period ) ? 'From ' . $mb_period . ', ' . implode( ', and ', $mb_bits ) . '. Every card below names its source and the period it covers.' : '';
$ms_closing_html = 'These figures are for homes sold on the open market. A listing still means showings, a buyer&rsquo;s inspection and, when the buyer has a loan, an appraisal and loan approval before anyone closes. If your house is in good shape and you have time, listing it will often net you more, and we will tell you so. Our <a href="' . $mb_url( '/cash-buyer-vs-agent-tennessee/' ) . '">cash buyer vs agent comparison</a> shows how to weigh both on what you actually keep.';
include get_template_directory() . '/market-stats-section.php';

// ── 3. Why Murfreesboro Homeowners Choose Tennessee Cash For Homes (shared)
get_template_part( 'difference-section', null, array( 'place' => $name ) );

// ── 4. Reviews carousel (shared)
get_template_part( 'reviews-section' );

// ── 5. Situations We Help With (shared design, Murfreesboro card text)
$wwh_bg       = 'white';
$wwh_subtitle = 'We buy houses all over Middle Tennessee, and we buy a lot of them in Murfreesboro, so we see every kind of situation here, from divorce to inheritance. Here is how we help in each one.';
$wwh_copy     = array(
    '/sell-my-house-foreclosure-tennessee/'  => 'Most Tennessee foreclosures happen outside of court, and the first newspaper notice of the sale can run as little as 20 days before it. If you are behind on your Murfreesboro mortgage, selling to us before the sale date pays off the loan at closing and lets you keep equity a foreclosure sale could wipe out.',
    '/sell-my-house-divorce-tennessee/'      => 'When neither of you wants to keep the Murfreesboro house, we buy it as-is and close on a date that fits your settlement. The title company pays off the mortgage and divides what is left the way your agreement or court order says, and nobody has to keep the house ready for showings while the case is open.',
    '/sell-inherited-house-tennessee/'       => 'In August 2026 we bought a house in 37128 that three siblings had inherited from their mother. All three lived out of state, so we sent them photos of the house, agreed on a price and sent a mobile notary to them. We closed in 14 days, and no one had to come back to Tennessee.',
    '/sell-my-house-relocating-tennessee/'   => 'In September 2026, a couple in 37130 with new jobs in Chattanooga needed to move right away. We saw the house the next day, paid for and arranged their moving trucks, and closed in 18 days. They moved into their new apartment two days before her new job started.',
    '/sell-house-as-is-tennessee/'           => 'More than a third of the homes in 37130 were built before 1980, according to the U.S. Census Bureau. Original roofs, HVAC, wiring and plumbing are the kind of things a buyer\'s inspector flags, and a sinkhole or drainage problem can end a financed sale. We buy the house as it is, with no repairs and no cleaning.',
    '/sell-rental-property-tennessee/'       => 'Almost half of the occupied homes in Murfreesboro are rented, and in the 37130 ZIP code it is half, according to the U.S. Census Bureau. If you are done being a landlord, we buy the house with the tenants in place, so you don\'t have to wait out a lease, turn the unit over or fix it up first.',
    '/sell-house-behind-on-taxes-tennessee/' => 'Homes inside the Murfreesboro city limits get two property tax bills, one from the Rutherford County Trustee and one from the city. Both are due by the end of February, with 1.5% a month interest from March 1. If you are behind, the past-due taxes are paid at closing out of the sale.',
    '/sell-my-house-downsizing-tennessee/'   => 'If the house is more than you want to keep up, we buy it as-is, you take what you want and leave the rest, and you pick a closing date that lines up with your move. Staying in Rutherford County? If you are 65 or older, ask the Trustee about the senior tax freeze and the state tax relief program for your next home.',
    '/sell-house-probate-tennessee/'         => 'In Rutherford County, the General Sessions judges also serve as the probate judge, and estate papers are filed with the County Clerk. If you are the executor or administrator, we work with you and the estate\'s attorney, buy the house as-is and close once you have the authority to sell.',
);
$ms_type = 'city';
include get_template_directory() . '/who-we-help-section.php';

// ── 6. Recent Homes We've Bought in Murfreesboro (stories in recent-homes-data.php)
$rh_slug = $slug;
$rh_name = $name;
include get_template_directory() . '/recent-homes-section.php';

// ── 7. ZIP by ZIP (Census ACS 5-year, 2020 to 2024). Same five figures, same order, on every card.
$mb_zip_labels = array( 'Homes', 'Median year built', 'Built 2000 or later', 'Built before 1980', 'Renter-occupied' );
$mb_zips = array(
    array(
        'zip'   => '37130',
        'area'  => 'Downtown, the public square and the east side',
        'stats' => array( '26,334', '1991', '34%', '36%', '50%' ),
        'text'  => 'The oldest housing in the city, with about 15% built before 1960, and the highest share of rentals of the four. Our September 2026 sale was here.',
    ),
    array(
        'zip'   => '37128',
        'area'  => 'West and southwest Murfreesboro',
        'stats' => array( '30,651', '2008', '70%', '5%', '36%' ),
        'text'  => 'The newest part of town, so the houses here usually need less work. Our August 2026 sale here was an inherited house.',
    ),
    array(
        'zip'   => '37129',
        'area'  => 'North and northwest Murfreesboro',
        'stats' => array( '25,557', '1999', '49%', '18%', '35%' ),
        'text'  => 'A mix of older and newer houses. We buy both, with or without repairs.',
    ),
    array(
        'zip'   => '37127',
        'area'  => 'Southeast Murfreesboro',
        'stats' => array( '7,589', '2001', '52%', '15%', '23%' ),
        'text'  => 'The smallest of the four and the most owner-occupied, with the highest share of single-family houses and of mobile homes. We buy both, and land too.',
    ),
);
?>

<!-- ── 7. MURFREESBORO, ZIP BY ZIP ── -->
<section class="section mb-areas" id="murfreesboro-areas">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow">Murfreesboro, ZIP by ZIP</p>
      <h2 class="section__title">We Buy Houses in Every Part of Murfreesboro</h2>
      <p class="section__subtitle">Each Murfreesboro ZIP code has its own mix of older and newer houses, owners and renters. Here is how the four compare, with the same five figures for each.</p>
    </div>

    <div class="mb-zips">
      <?php foreach ( $mb_zips as $z ) : ?>
      <article class="mb-zip">
        <header class="mb-zip__head">
          <p class="mb-zip__code"><?php echo esc_html( $z['zip'] ); ?></p>
          <h3 class="mb-zip__area"><?php echo esc_html( $z['area'] ); ?></h3>
        </header>
        <dl class="mb-zip__stats">
          <?php foreach ( $mb_zip_labels as $i => $label ) : ?>
          <div class="mb-zip__row">
            <dt><?php echo esc_html( $label ); ?></dt>
            <dd><?php echo esc_html( $z['stats'][ $i ] ); ?></dd>
          </div>
          <?php endforeach; ?>
        </dl>
        <p class="mb-zip__text"><?php echo esc_html( $z['text'] ); ?></p>
      </article>
      <?php endforeach; ?>
    </div>

    <p class="mb-source">Source: U.S. Census Bureau, American Community Survey 5-year estimates, 2020 to 2024. Renter-occupied is the share of occupied homes. Directions are from the center of the city, and ZIP code areas include some homes outside the city limits.</p>

    <p class="mb-outside">Outside the city, we also buy in Rockvale, Christiana and Walterhill, in <a href="<?php echo $mb_url( '/where-we-buy/smyrna/' ); ?>">Smyrna</a> and <a href="<?php echo $mb_url( '/where-we-buy/la-vergne/' ); ?>">La Vergne</a>, and anywhere else in <a href="<?php echo $mb_url( '/where-we-buy/rutherford-county/' ); ?>">Rutherford County</a>.</p>
  </div>
</section>

<?php
// ── 8. What Murfreesboro Homes Are Selling For (the "About" design from location-template.php)
$mb_lead = $mb_pop
    ? 'Murfreesboro is the Rutherford County seat, with ' . $mb_pop['value'] . ' residents' . ( $mb_income ? ' and a median household income of ' . $mb_income['value'] : '' ) . ', according to the U.S. Census Bureau.'
    : 'Murfreesboro is the Rutherford County seat.';
$mb_lead .= $mb_built
    ? ' The median home in the city was built in ' . $mb_built['value'] . ', and 48% of occupied homes are rented.'
    : ' Almost half of the occupied homes in the city, 48%, are rented.';
$mb_insight = 'More than half of Murfreesboro\'s homes were built in 2000 or later, so an older house that needs work is up against a lot of newer ones.';
$mb_body    = 'When a house needs a roof, HVAC or foundation work, a buyer\'s inspection often turns into a repair request or a lower offer, and a buyer with a loan also needs the appraisal to come in. We buy the house as it is, with no lender and no appraisal, and you choose the closing date.';
$mb_pills   = array( 'Downtown Murfreesboro', 'Blackman', 'Rockvale (nearby)', 'Christiana (nearby)', 'Walterhill (nearby)', 'Eagleville (nearby)' );
?>

<!-- ── 8. WHAT MURFREESBORO HOMES ARE SELLING FOR ── -->
<section class="section loc-about" id="murfreesboro-market">
  <div class="container">
    <div class="loc-about__grid">

      <div class="loc-about__left">
        <p class="section__eyebrow">We Buy Houses in Murfreesboro</p>
        <h2 class="section__title">What Murfreesboro Homes Are Selling For</h2>

        <p class="loc-about__lead"><?php echo esc_html( $mb_lead ); ?></p>
        <p class="loc-about__body"><?php echo esc_html( $mb_insight . ' ' . $mb_body ); ?></p>

        <div class="loc-about__more" id="loc-more-wrap">
          <div class="loc-about__more-body" id="loc-more-body">
            <p class="loc-about__body">Two local conditions can slow down a Murfreesboro sale. The city sits on limestone karst, the kind of ground where sinkholes form, and the city names sinkholes, the West Fork Stones River and Lytle Creek as its major sources of flooding. A sinkhole, a drainage problem or a flood zone that turns up in an inspection or a survey can make a financed buyer back out, and a buyer with a federally backed mortgage on a house in a high-risk flood area has to carry flood insurance. We buy those houses as-is. Our guide to <a href="<?php echo $mb_url( '/selling-a-house-in-a-flood-zone-in-tennessee/' ); ?>">selling a house in a flood zone</a> explains what it means for a sale.</p>
          </div>
          <button class="loc-about__toggle" id="loc-toggle" type="button" aria-expanded="false" aria-controls="loc-more-body">
            <span class="loc-about__toggle-text">Read more</span>
            <svg class="loc-about__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
        </div>

        <div class="loc-about__pills">
          <?php foreach ( $mb_pills as $_n ) : ?>
            <span class="loc-about__pill"><?php echo esc_html( $_n ); ?></span>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="loc-about__right">
        <div class="loc-about__insight">
          <span class="loc-about__insight-label">Market Insight</span>
          <p class="loc-about__insight-text"><?php echo esc_html( $mb_insight ); ?></p>
        </div>

        <?php if ( $mb_price ) : ?>
        <div class="loc-about__hero-stat">
          <span class="loc-about__hero-stat-value"><?php echo esc_html( $mb_price['value'] ); ?></span>
          <span class="loc-about__hero-stat-label">Median Sale Price</span>
        </div>
        <?php endif; ?>

        <div class="loc-about__mini-stats">
          <?php if ( $mb_dom ) : ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value"><?php echo esc_html( (int) $mb_dom['value'] ); ?></span>
            <span class="loc-about__mini-label">Median Days on Market</span>
          </div>
          <?php endif; ?>
          <?php if ( $mb_sold ) : ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value"><?php echo esc_html( $mb_sold['value'] ); ?></span>
            <span class="loc-about__mini-label">Homes Sold</span>
          </div>
          <?php endif; ?>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value">14 and 18</span>
            <span class="loc-about__mini-label">Days to Close Our Two Recent Murfreesboro Sales</span>
          </div>
          <div class="loc-about__mini-card">
            <span class="loc-about__mini-value">$0</span>
            <span class="loc-about__mini-label">Fees &amp; Commissions</span>
          </div>
        </div>
        <?php if ( $mb_price || $mb_dom || $mb_sold ) : ?>
        <p class="loc-about__stat-source"><?php echo esc_html( tcfh_market_card_source( $mb_price ?: ( $mb_dom ?: $mb_sold ) ) ); ?></p>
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
      <p class="section__eyebrow land-section__eyebrow">Murfreesboro Land Buyers</p>
      <h2 class="land-section__title">Sell Your Land in Murfreesboro for Cash</h2>
      <p class="land-section__body">We buy land in Murfreesboro and all over Rutherford County: a vacant lot in town, acreage in Rockvale, Christiana or Walterhill, or family farmland you inherited and don't plan to keep. It doesn't have to be cleared or have road frontage. We buy overgrown, wooded and landlocked land, and land with back taxes or liens, which are paid off at closing out of the sale. A sinkhole or a flood zone on the property doesn't stop us from making an offer either.</p>
      <ul class="land-section__list">
        <li><?php echo $check20; ?> Lots, acreage and farmland in Rutherford County</li>
        <li><?php echo $check20; ?> Cash offer within 24 hours</li>
        <li><?php echo $check20; ?> Zero commissions or closing costs</li>
        <li><?php echo $check20; ?> Close on your timeline</li>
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
            <input type="text" id="land-address-<?php echo esc_attr( $slug ); ?>" name="address" placeholder="123 Acres Rd, Murfreesboro, TN" required />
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
// ── 10. Deeds, Probate and Property Taxes in Rutherford County (shared resource-row design)
$gov_name       = $name;
$gov_county_key = $city['county'];
$gov_type       = 'city';
$gov_eyebrow    = 'Rutherford County';
$gov_title      = 'Deeds, Probate and Property Taxes in Rutherford County';
$gov_intro      = 'Murfreesboro is the Rutherford County seat, so the offices that handle your deed, an estate and your property taxes are in town. Here is what each one does and how it affects a sale.';
$gov_rows       = array(
    array(
        'icon'  => 'register',
        'label' => 'Rutherford County Register of Deeds',
        'url'   => 'https://rutherfordcountytn.gov/register-deeds',
        'desc'  => 'Records deeds, mortgages and liens, including federal and state tax liens, at the County Office Building, 319 N. Maple St. The title company searches these records before closing, and that search usually sets how soon you can close.',
        'tag'   => 'Liens, Inherited Property',
    ),
    array(
        'icon'  => 'circuit',
        'label' => 'Rutherford County Probate and County Clerk',
        'url'   => 'https://rutherfordcountytn.gov/estate-wills',
        'desc'  => 'The General Sessions judges also serve as the probate judge, and estate papers are filed with the County Clerk. If the owner has passed away, the estate may need to be opened in probate before the heirs can sell.',
        'tag'   => 'Probate, Inherited Property',
    ),
    array(
        'icon'  => 'trustee',
        'label' => 'Rutherford County Trustee',
        'url'   => 'https://rctrustee.com/payment-information',
        'desc'  => 'Collects county property taxes, due October 1 through the last day of February, with 1.5% a month interest from March 1. Partial payments are accepted, and homeowners 65 and older can apply here for the senior tax freeze and state tax relief.',
        'tag'   => 'Behind on Taxes, Downsizing',
    ),
    array(
        'icon'  => 'trustee',
        'label' => 'City of Murfreesboro Property Taxes',
        'url'   => 'https://www.murfreesborotn.gov/136/Property-Taxes',
        'desc'  => 'Homes inside the city limits get a separate city tax bill on the same schedule, due by the end of February with 1.5% a month interest from March 1. Both bills are checked and paid at closing.',
        'tag'   => 'Behind on Taxes',
    ),
    array(
        'icon'  => 'chancery',
        'label' => 'Rutherford County Chancery Court, Clerk and Master',
        'url'   => 'https://rcchancery.com/delinquent_sales',
        'desc'  => 'About a year after county or city taxes go delinquent, they are turned over to the Chancery Court for collection, and the Clerk and Master holds a tax sale about once a year. Selling first lets you pay the taxes out of the sale.',
        'tag'   => 'Behind on Taxes, Tax Sales',
    ),
    array(
        'icon'  => 'assessor',
        'label' => 'Rutherford County Assessor of Property',
        'url'   => 'https://rcpatn.com/',
        'desc'  => 'Sets the value your property taxes are based on. The county reappraises every four years, most recently in 2026, according to the Tennessee Comptroller. That value is not the price a buyer will pay.',
        'tag'   => 'Property Taxes',
    ),
);
include get_template_directory() . '/gov-resources-section.php';

// ── 11. FAQ: Murfreesboro questions only, built from what Murfreesboro sellers
// search for in Google (Search Console, Aug to Nov 2026). Plain text, so the
// FAQPage schema matches the page.
$mb_faq_market = '';
if ( $mb_price && $mb_dom && $mb_period ) {
    $mb_faq_market = 'From ' . $mb_period . ', the median Murfreesboro home sold for ' . $mb_price['value'] . ' and spent a median of ' . $mb_dom['value'] . ' on the market, according to Redfin. Those are homes sold on the open market. A house that needs work, or one that has to close by a certain date, is a different calculation, and we are glad to show you both numbers.';
}
$faq_name     = $name;
$faq_base     = false;
$faq_eyebrow  = 'Murfreesboro Questions';
$faq_title    = 'Selling a House in Murfreesboro: Your Questions';
$faq_subtitle = 'The questions Murfreesboro homeowners ask us most before they sell.';
$faq_extra    = array_values( array_filter( array(
    array(
        'q' => 'How fast can I sell my house in Murfreesboro?',
        'a' => 'Two recent Murfreesboro purchases closed in 14 and 18 days. Most of our closings take about 30 days, the fastest about 7, and you choose the date. The title search usually sets the pace, so if the deed and liens are clear we can move quickly, and if you need more time you can have it.',
    ),
    array(
        'q' => 'Do you buy older houses in Murfreesboro?',
        'a' => 'Yes. More than a third of the homes in the 37130 ZIP code were built before 1980, according to the U.S. Census Bureau, and we buy them as they are: original kitchens and baths, old roofs, aging HVAC, foundation or plumbing problems. You don\'t need to fix or clean anything first.',
    ),
    array(
        'q' => 'Will you buy a Murfreesboro house that is in rough shape?',
        'a' => 'Yes. The condition changes our offer, not whether we make one. We buy houses that need major repairs, houses with tenants, and houses still full of belongings. You can leave behind anything you don\'t want.',
    ),
    array(
        'q' => 'Do you buy in Blackman, Rockvale and the rest of Rutherford County?',
        'a' => 'Yes. We buy in every Murfreesboro ZIP code (37127, 37128, 37129 and 37130), including the Blackman area, and in Rockvale, Christiana, Walterhill, Smyrna, La Vergne and the rest of Rutherford County.',
    ),
    array(
        'q' => 'How much will you pay for my Murfreesboro house?',
        'a' => 'We start with what the house would sell for once it is fully repaired, based on recent sales near you. From that we subtract the repairs it actually needs, the cost of holding and reselling it, and our margin. We pay the closing costs and charge no fees, so you know exactly what you will walk away with after any mortgage or liens are paid off. We will show you our numbers when we make the offer.',
    ),
    $mb_faq_market ? array(
        'q' => 'What are homes selling for in Murfreesboro right now?',
        'a' => $mb_faq_market,
    ) : null,
    array(
        'q' => 'What happens after I accept your offer?',
        'a' => 'A local title company opens a file and searches the Rutherford County records for liens and anything else that has to be cleared. Once the title is clear, you pick the closing date. If you live out of state, we can send a mobile notary to you so you never have to come back to sign.',
    ),
    array(
        'q' => 'Will title problems or unpermitted work stop my sale?',
        'a' => 'They slow financed sales down, but they don\'t stop a sale to us. Common ones are an old lien, a mortgage from an earlier refinance that was never formally released, heirs who never transferred the deed, and work done without a permit, such as a garage conversion. Tell us early so the title company can start clearing them.',
    ),
    array(
        'q' => 'How do I check out a cash home buyer in Murfreesboro?',
        'a' => 'Before anyone tours the house, look up their Google reviews and their Better Business Bureau profile, and ask them to put the offer in writing and explain how they reached the number. We put our offer in writing, explain how we got there, and close through a local title company.',
    ),
) ) );
include get_template_directory() . '/faq-section.php';

// ── 12. Nearby Areas We Buy In (same chip design as the other city pages)
$mb_area_pages = tcfh_area_pages();
$mb_nearby     = array(
    tcfh_area_chip( 'smyrna', $mb_area_pages['cities']['smyrna']['anchor'] ),
    tcfh_area_chip( 'la-vergne', $mb_area_pages['cities']['la-vergne']['anchor'] ),
    tcfh_area_chip( 'rutherford-county', $mb_area_pages['counties']['rutherford-county'] ),
    tcfh_area_chip( 'lebanon', $mb_area_pages['cities']['lebanon']['anchor'] ),
    tcfh_area_chip( 'shelbyville', $mb_area_pages['cities']['shelbyville']['anchor'] ),
    tcfh_area_chip( 'tullahoma', $mb_area_pages['cities']['tullahoma']['anchor'] ),
);
?>

<!-- ── 12. NEARBY AREAS ── -->
<section class="section nearby-areas">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow">Near Murfreesboro</p>
      <h2 class="section__title">Nearby Areas We Buy In</h2>
      <p class="section__subtitle">Smyrna and La Vergne share Rutherford County with Murfreesboro. We also buy in the towns around it, from Lebanon to the north to Shelbyville and Tullahoma to the south.</p>
    </div>
    <div class="area-chips">
      <?php echo implode( "\n      ", $mb_nearby ); ?>
    </div>
  </div>
</section>

<?php
// ── 13. We Buy Houses for Cash Across Middle Tennessee (shared)
get_template_part( 'areas-we-serve', null, array( 'background' => 'white' ) );
?>

<style>
/* ── Murfreesboro page (this template only) ── */

/* Backgrounds alternate down the page */
.recent-homes { background: var(--bg-light); }
.loc-about { border-top: 1px solid var(--border); }
.nearby-areas { background: var(--bg-light); }

.market-overview__closing a,
.mb-outside a,
.loc-about__body a { color: var(--green-dark); font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }

/* ZIP by ZIP */
.mb-zips { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-top: 40px; }
.mb-zip { background: #fff; border: 1px solid #e8e8e8; border-radius: 12px; padding: 24px 22px; display: flex; flex-direction: column; }
.mb-zip__head { min-height: 4.6em; margin-bottom: 14px; }
.mb-zip__code { font-family: 'Poppins', sans-serif; font-size: 1.75rem; font-weight: 700; color: var(--charcoal); margin: 0 0 4px; line-height: 1.1; }
.mb-zip__area { font-family: 'Poppins', sans-serif; font-size: 0.92rem; font-weight: 600; color: var(--green-dark); margin: 0; line-height: 1.35; }
.mb-zip__stats { margin: 0 0 16px; padding: 0; border-top: 1px solid #eee; }
.mb-zip__row { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 9px 0; border-bottom: 1px solid #eee; }
.mb-zip__row dt { font-size: 0.86rem; color: #5a5a5a; }
.mb-zip__row dd { margin: 0; font-size: 0.95rem; font-weight: 700; color: #1a1a1a; font-variant-numeric: tabular-nums; }
.mb-zip__text { font-size: 0.9rem; color: #555; line-height: 1.6; margin: 0; }
.mb-source { max-width: 820px; margin: 20px auto 0; text-align: center; font-size: 12.5px; color: #6B7280; line-height: 1.55; }
.mb-outside { max-width: 820px; margin: 24px auto 0; padding: 16px 22px; background: var(--bg-light); border-radius: 12px; text-align: center; font-size: 0.98rem; color: #444; line-height: 1.65; }

/* Sell your land (same overrides as location-template.php) */
.land-section__overlay { position: absolute; inset: 0; background: rgba(0, 0, 0, 0.25); pointer-events: none; }
.land-section__content { flex-direction: column; gap: 0; }
.land-section__eyebrow { color: var(--green); margin-bottom: 12px; }
.land-section__list { flex-direction: column; gap: 10px; }
.land-section__list li { color: rgba(255,255,255,0.9); font-size: 15px; font-weight: 500; gap: 8px; }
.land-section__list li svg { color: var(--green); flex-shrink: 0; }

@media (max-width: 1024px) {
  .mb-zips { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 600px) {
  .mb-zips { grid-template-columns: 1fr; gap: 16px; margin-top: 28px; }
  .mb-zip__head { min-height: 0; }
  .mb-source, .mb-outside { text-align: left; }
}
</style>

<?php get_footer(); ?>
