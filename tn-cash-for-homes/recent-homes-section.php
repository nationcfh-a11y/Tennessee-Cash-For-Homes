<?php
/**
 * "Recent Homes We've Bought": real local case studies from recent-homes-data.php.
 * Shown only on pages listed there; nothing renders anywhere else.
 *
 * Expected variables before include:
 *   $rh_slug  page slug ("columbia", "maury-county")
 *   $rh_name  display name ("Columbia", "Maury County")
 *
 * A page entry can set 'heading' to replace the standard section title, and
 * 'eyebrow' to replace the small "Local Proof" label above it.
 *
 * Optional, opt-in (pages that set none of these print exactly what they did before):
 *   page 'subtitle'     replaces the standard subtitle (which says "past few months")
 *   page 'center_last'  true: with an odd number of cards, the last one is centered
 *                       under the two-column rows on desktop (one column on phones)
 *   story 'date'        may be left out; the small tag line is then not printed
 *   story 'more'        list of paragraphs: a "More about this purchase" control
 *                       (native <details>/<summary>, keyboard and screen reader
 *                       ready, no script) expands the card to show them. The text
 *                       is in the page HTML from the start, so search engines read it.
 *                       A paragraph may be array( 'label' => ..., 'text' => ... ):
 *                       the label prints in bold before the text.
 *   story 'related'     array( 'url' => ..., 'text' => ... ): one related-guide link
 *                       at the end of the expanded text
 *
 * Quotes print as plain text. No review schema: a quote gets schema only once
 * it is confirmed as a Google review.
 */
$rh_data = include get_template_directory() . '/recent-homes-data.php';
if ( empty( $rh_data['pages'][ $rh_slug ] ) ) return;

$rh_page    = $rh_data['pages'][ $rh_slug ];
$rh_stories = array_filter( array_map( function( $id ) use ( $rh_data ) {
    return isset( $rh_data['stories'][ $id ] ) ? $rh_data['stories'][ $id ] : null;
}, $rh_page['stories'] ) );
if ( ! $rh_stories ) return;
$rh_count = count( $rh_stories );
$rh_has_more  = (bool) array_filter( array_column( $rh_stories, 'more' ) );
$rh_extra_css = ! empty( $rh_page['center_last'] ) || $rh_has_more;
?>
<!-- ── RECENT HOMES WE'VE BOUGHT ── -->
<section class="section recent-homes" id="recent-homes">
  <div class="container">
    <div class="section__header section__header--center">
      <p class="section__eyebrow"><?php echo esc_html( ! empty( $rh_page['eyebrow'] ) ? $rh_page['eyebrow'] : 'Local Proof' ); ?></p>
      <?php if ( ! empty( $rh_page['heading'] ) ) : ?>
      <h2 class="section__title"><?php echo esc_html( $rh_page['heading'] ); ?></h2>
      <?php else : ?>
      <h2 class="section__title">Recent Homes We&rsquo;ve Bought in <?php echo esc_html( $rh_name ); ?></h2>
      <?php endif; ?>
      <p class="section__subtitle"><?php echo ! empty( $rh_page['subtitle'] ) ? esc_html( $rh_page['subtitle'] ) : 'Real sales from the past few months. We leave out names and addresses to protect our sellers&rsquo; privacy.'; ?></p>
    </div>

    <?php if ( ! empty( $rh_page['facts'] ) ) : ?>
    <div class="recent-homes__facts">
      <?php foreach ( $rh_page['facts'] as $rh_fact ) : ?>
      <div class="recent-homes__fact">
        <span class="recent-homes__fact-value"><?php echo esc_html( $rh_fact['value'] ); ?></span>
        <span class="recent-homes__fact-label"><?php echo esc_html( $rh_fact['label'] ); ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="recent-homes__grid recent-homes__grid--<?php echo (int) min( $rh_count, 2 ); ?><?php echo ! empty( $rh_page['center_last'] ) ? ' recent-homes__grid--center-last' : ''; ?>">
      <?php foreach ( $rh_stories as $rh_story ) : ?>
      <article class="recent-homes__card<?php echo ! empty( $rh_story['more'] ) ? ' recent-homes__card--story' : ''; ?>">
<?php // Tag line printed exactly as before when set; a story may leave it out.
if ( isset( $rh_story['date'] ) && '' !== $rh_story['date'] ) { echo '        <p class="recent-homes__date">' . esc_html( $rh_story['date'] ) . "</p>\n"; } ?>
        <h3 class="recent-homes__title"><?php echo esc_html( $rh_story['title'] ); ?></h3>
        <p class="recent-homes__body"><?php echo esc_html( $rh_story['body'] ); ?></p>
<?php if ( ! empty( $rh_story['more'] ) ) : ?>
        <details class="recent-homes__story">
          <summary class="recent-homes__toggle"><span class="recent-homes__toggle-row"><span><span class="recent-homes__toggle-closed">More about this purchase</span><span class="recent-homes__toggle-open">Show less</span><span class="visually-hidden">: <?php echo esc_html( $rh_story['title'] ); ?></span></span><svg class="recent-homes__chev" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
          <div class="recent-homes__story-body">
            <?php foreach ( $rh_story['more'] as $rh_p ) : ?>
            <p><?php echo is_array( $rh_p ) ? '<strong class="recent-homes__story-label">' . esc_html( $rh_p['label'] ) . ':</strong> ' . esc_html( $rh_p['text'] ) : esc_html( $rh_p ); ?></p>
            <?php endforeach; ?>
            <?php if ( ! empty( $rh_story['related'] ) ) : ?>
            <p class="recent-homes__related">Related guide: <a href="<?php echo esc_url( home_url( $rh_story['related']['url'] ) ); ?>"><?php echo esc_html( $rh_story['related']['text'] ); ?></a></p>
            <?php endif; ?>
          </div>
        </details>
<?php endif; ?>
        <?php if ( ! empty( $rh_story['quote'] ) ) : ?>
        <blockquote class="recent-homes__quote">
          <p>&ldquo;<?php echo esc_html( $rh_story['quote']['text'] ); ?>&rdquo;</p>
          <cite><?php echo esc_html( $rh_story['quote']['by'] ); ?></cite>
        </blockquote>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>

    <?php if ( ! empty( $rh_page['more'] ) ) : ?>
    <p class="recent-homes__more">Read more recent sales on our
      <?php
      $rh_links = array_map( function( $l ) {
          return '<a href="' . esc_url( home_url( $l['url'] ) ) . '">' . esc_html( $l['text'] ) . '</a>';
      }, $rh_page['more'] );
      echo implode( ' and ', $rh_links );
      ?>
      pages.</p>
    <?php endif; ?>
  </div>
</section>
<?php if ( $rh_extra_css ) : ?>
<style>
/* Opt-in extras (center_last, more). Only pages that use them print this. */
/* center_last: rows of two, then the odd last card centered at the same width. */
.recent-homes__grid--center-last > .recent-homes__card:last-child:nth-child(odd) {
  grid-column: 1 / -1;
  justify-self: center;
  width: 100%;
  max-width: calc((100% - 20px) / 2);
}
/* more: closed cards in a row stay equal height with the control at the bottom.
   When one card opens, the other card in its row keeps its own height
   instead of stretching into an empty box. */
.recent-homes__card--story { display: flex; flex-direction: column; }
.recent-homes__story { margin-top: auto; padding-top: 16px; }
.recent-homes__grid--2 > .recent-homes__card:nth-child(odd):has(+ .recent-homes__card > .recent-homes__story[open]),
.recent-homes__grid--2 > .recent-homes__card:nth-child(odd):has(> .recent-homes__story[open]) + .recent-homes__card { align-self: start; }
.recent-homes__toggle { display: block; list-style: none; cursor: pointer; border-radius: 8px; }
.recent-homes__toggle::-webkit-details-marker { display: none; }
.recent-homes__toggle::marker { content: ""; }
.recent-homes__toggle-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-height: 44px;
  padding: 10px 14px;
  border: 1px solid #1E5E3B;
  border-radius: 8px;
  background: #F3FAF6;
  color: #1E5E3B;
  font-size: 15px;
  font-weight: 700;
  line-height: 1.3;
}
.recent-homes__toggle:hover .recent-homes__toggle-row { background: #E3F4EA; }
.recent-homes__toggle:focus { outline: none; }
.recent-homes__toggle:focus-visible .recent-homes__toggle-row { outline: 3px solid #1E5E3B; outline-offset: 2px; }
.recent-homes__chev { flex-shrink: 0; transition: transform 0.2s ease; }
.recent-homes__story[open] .recent-homes__chev { transform: rotate(180deg); }
.recent-homes__story[open] .recent-homes__toggle-closed,
.recent-homes__story:not([open]) .recent-homes__toggle-open { display: none; }
.recent-homes__story-body { padding: 14px 2px 0; }
.recent-homes__story-body p { margin: 0 0 10px; font-size: 15px; line-height: 1.65; color: var(--charcoal-light); }
.recent-homes__story-body p:last-child { margin-bottom: 0; }
.recent-homes__story-label { color: var(--charcoal); font-weight: 700; }
.recent-homes__related a { color: #1E5E3B; font-weight: 600; text-decoration: underline; }
@media (prefers-reduced-motion: reduce) { .recent-homes__chev { transition: none; } }
@media (max-width: 760px) {
  .recent-homes__grid--center-last > .recent-homes__card:last-child:nth-child(odd) { max-width: none; }
}
</style>
<?php endif; ?>
