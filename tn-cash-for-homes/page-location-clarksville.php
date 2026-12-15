<?php
/**
 * Template Name: Location - Clarksville
 *
 * SEO: printed by this template (meta_title / meta_desc below). The live page
 * served these on Dec 14 2026, so Rank Math has no saved override for it.
 *   Meta Title:       Sell My House Fast in Clarksville TN | As-Is Cash Offer
 *   Meta Description: We buy Clarksville houses as-is for cash. No repairs, no fees, no obligation. You pick the closing date. A 7-day close is possible, not guaranteed.
 *
 * Dec 14 2026 (draft, not live): offer and closing wording made exact, using
 * the opt-in variables the shared sections already read ($faq_base, $wwh_copy,
 * hero_subtitle). Only this page changes. Rollback: restore this file.
 */

$city = [
    'slug'          => 'clarksville',
    'county'        => 'Montgomery',
    'name'          => 'Clarksville',
    'image_file'    => 'Clarksville.webp',
    'h1'            => 'Sell Your House For Cash In Clarksville, TN',
    'meta_title'    => 'Sell My House Fast in Clarksville TN | As-Is Cash Offer',
    'meta_desc'     => 'We buy Clarksville houses as-is for cash. No repairs, no fees, no obligation. You pick the closing date. A 7-day close is possible, not guaranteed.',
    'hero_subtitle' => 'We buy Clarksville houses as-is for cash, with no repairs, fees or commissions. The offer comes with no obligation, and you pick the closing date. A 7-day closing is possible but not guaranteed.',
    'hero_subtitle_short' => 'As-is cash offer. You pick the closing date.',
    'desc1'         => 'Clarksville is Tennessee\'s fifth-largest city and one of the fastest-growing communities in the state, shaped by its deep connection to Fort Campbell and a rapidly diversifying economy. The base supports over 26,000 active-duty soldiers and thousands of civilian employees, but Clarksville\'s growth story now extends well beyond the military. LG Chem and Dongwha Electrolyte have committed to major manufacturing facilities in the area, bringing hundreds of new jobs and fresh investment to Montgomery County. Neighborhoods range from the high-turnover military housing clusters in North Clarksville near Gate 4 to the sought-after Rossview corridor known for its top-rated schools and new construction, to the more rural, affordable parcels out in Woodlawn. That mix of housing gives Clarksville a real estate market unlike anywhere else in Middle Tennessee.',
    'desc2'         => 'The Clarksville real estate market moves fast, but not always in a seller\'s favor. Frequent PCS relocations and deployment orders mean many homeowners need to sell on short timelines that do not align with the traditional listing process. How long a listing takes depends on the house, its condition, and the buyer\'s financing. If you need to sell your house in Clarksville quickly, whether due to military orders or any other reason, cash home buyers in Clarksville like Tennessee Cash For Homes remove the uncertainty. There are no showings to schedule, no financing contingencies to worry about, and no agent commissions reducing your proceeds.',
    'desc3'         => 'No matter what brought you to this decision, whether it is a PCS move, a rental property you are ready to let go of, or a house that needs more work than you can take on, we buy houses throughout all of Clarksville in any condition. From starter homes near Austin Peay State University to properties in Liberty Park and everything in between, Tennessee Cash For Homes will make you a fair cash offer and close when you are ready.',
    'land_para'     => 'Clarksville\'s booming economy, proximity to Nashville, and strong military presence have made it one of the fastest-growing cities in Tennessee. As new development continues, landowners in Clarksville are finding more interest from builders and investors looking to purchase acreage and lots. However, land sales can take time without the right buyer lined up. Tennessee Cash For Homes buys land in Clarksville for cash, making it easy to sell quickly without commissions, delays, or lengthy negotiations.',
    'neighborhoods'  => ['St. Bethlehem', 'Sango', 'Rossview', 'New Providence', 'Tiny Town', 'Exit 11'],
    // $faq_base = false (below) drops the five shared questions, so the three
    // kept unchanged are repeated here word for word. Rewritten: closing and fees.
    // Added: "Do I have to accept your offer?"
    'faq_extra'    => [
        ['q' => 'How much will you pay for my house in Clarksville?', 'a' => 'Every property in Clarksville is different, so our offers are based on the home\'s condition, location, and current market trends. We aim to provide a fair cash offer that reflects the true value of your property. There are no obligations. Request your free offer and decide if it works for you.'],
        ['q' => 'How fast can you close on a house in Clarksville?', 'a' => 'You choose the closing date. Across every area we buy in, a typical closing with us takes about 30 days, and our fastest have closed in 7. Whether your sale can close that quickly comes down to the title search and to any payoffs or estate paperwork being ready, so 7 days is possible but not guaranteed. If you need more time, such as until your report date on PCS orders, you can have it.'],
        ['q' => 'Do I have to accept your offer?', 'a' => 'No. Our cash offer comes with no obligation. You can compare it with listing the house or with other offers, take time to decide, and say no if it is not right for you.'],
        ['q' => 'Do I need to make repairs before selling my Clarksville home?', 'a' => 'Absolutely not. We buy houses in Clarksville in any condition, whether it needs minor cosmetic updates or major structural repairs. You do not need to spend a dime fixing up your property. We handle all of that after closing.'],
        ['q' => 'Are there any fees or commissions when selling to you in Clarksville?', 'a' => 'No. You pay no agent commissions, no closing costs, and no fees to us. Anything already owed on the house, like a mortgage, a lien, or unpaid property taxes, is paid off from the sale at closing, as in any home sale, so what you receive is the price minus those payoffs.'],
        ['q' => 'What types of properties do you buy in Clarksville?', 'a' => 'We buy all types of properties in Clarksville including single-family homes, duplexes, multi-family properties, townhomes, mobile homes, and vacant land. No matter the type or condition, we are interested in making you an offer.'],
        ['q' => 'Do you work with military families selling homes in Clarksville?', 'a' => 'Yes. Clarksville is home to Fort Campbell and we regularly help military families who need to sell quickly due to PCS orders or deployment. We can close on a timeline that matches your military schedule.'],
        ['q' => 'Is Clarksville\'s rapid growth good for sellers looking for cash offers?', 'a' => 'Clarksville is one of Tennessee\'s fastest-growing cities, which means strong property values. Our cash offers reflect this growth. You get a competitive price without waiting months for a traditional sale.'],
    ],

];

// Read by faq-section.php: show only the questions above (no shared five).
$faq_base = false;

// Read by who-we-help-section.php: replaces this page's Relocating card,
// whose shared text says "can close in days". Other cards are unchanged.
$wwh_copy = array(
    '/sell-my-house-relocating-tennessee/' => 'Leaving Clarksville on PCS orders or for a new job? We buy the house as-is, so there is no listing to manage from far away, and you set the closing date around your move.',
);

include( get_template_directory() . '/location-template.php' );

