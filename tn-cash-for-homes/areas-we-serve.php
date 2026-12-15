<?php
/**
 * Areas We Serve: city chips, then county chips, linking every page under
 * /where-we-buy/. Used on the homepage and the city, county, situation, and
 * Where We Buy pages.
 *
 * $args (get_template_part):
 *   background  'alt' (default, light gray) or 'white', to alternate with the
 *               section above it.
 *   exclude     area slugs to leave out because the page already links them
 *               just above (its "Nearby Areas We Buy In" row).
 *
 * The page's own area is always left out, so a city or county page never
 * links to itself here.
 *
 * On phones only the first 6 cities and 4 counties show until the visitor
 * taps "Show all areas we serve". It is a CSS checkbox toggle, so every link
 * is in the page HTML from the start.
 */
$tcfh_areas = tcfh_area_pages();
$tcfh_bg    = ( ! empty( $args['background'] ) && 'white' === $args['background'] ) ? '' : ' section--alt';
$tcfh_skip  = ! empty( $args['exclude'] ) ? (array) $args['exclude'] : array();
$tcfh_here  = untrailingslashit( (string) get_permalink( get_queried_object_id() ) );
foreach ( array( 'cities', 'counties' ) as $tcfh_kind ) {
    foreach ( array_keys( $tcfh_areas[ $tcfh_kind ] ) as $tcfh_slug ) {
        if ( in_array( $tcfh_slug, $tcfh_skip, true ) || untrailingslashit( home_url( '/where-we-buy/' . $tcfh_slug . '/' ) ) === $tcfh_here ) {
            unset( $tcfh_areas[ $tcfh_kind ][ $tcfh_slug ] );
        }
    }
}
?>
<!-- ── AREAS WE SERVE ── -->
<section class="section areas-serve<?php echo esc_attr( $tcfh_bg ); ?>" id="areas-we-serve">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow">Statewide Coverage</p>
      <h2 class="section__title">We Buy Houses for Cash Across Middle Tennessee</h2>
      <p class="section__subtitle">Sell your house fast for cash in any of these cities and counties. Pick your area for local details, or reach out from anywhere in the state.</p>
    </div>

    <input type="checkbox" id="areas-serve-toggle" class="areas-serve__toggle">

    <h3 class="areas-serve__subhead">Cities We Serve</h3>
    <div class="area-chips area-chips--cities">
      <?php foreach ( $tcfh_areas['cities'] as $slug => $name ) : ?>
        <?php echo tcfh_area_chip( $slug, $name ); ?>
      <?php endforeach; ?>
    </div>

    <h3 class="areas-serve__subhead">Counties We Serve</h3>
    <div class="area-chips area-chips--counties">
      <?php foreach ( $tcfh_areas['counties'] as $slug => $name ) : ?>
        <?php echo tcfh_area_chip( $slug, $name ); ?>
      <?php endforeach; ?>
    </div>

    <label for="areas-serve-toggle" class="areas-serve__more">
      <span class="areas-serve__more-open">Show all areas we serve</span>
      <span class="areas-serve__more-close">Show fewer</span>
    </label>

    <p class="areas-footnote">Don&rsquo;t see your city? <a href="<?php echo esc_url( home_url( '/where-we-buy/tennessee/' ) ); ?>">See every area we serve in Tennessee</a>, or <a href="<?php echo esc_url( home_url( '/#hero-form' ) ); ?>">request your cash offer</a> today.</p>
  </div>
</section>
