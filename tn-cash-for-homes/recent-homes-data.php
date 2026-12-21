<?php
/**
 * Recent Homes We've Bought: real case studies, shown by recent-homes-section.php.
 *
 * Each story is written once and listed by the pages that show it. No street
 * names, addresses, or anything else that could identify a seller.
 *
 * Quotes are shown as plain text with no review schema unless the same words
 * are confirmed as a Google review (the guardian's quote below is not yet).
 *
 * Facts are the company's own figures, worded exactly as given: "over 100"
 * and "7+ years". Do not round them up or add others.
 */
$tcfh_maury_facts = array(
    array( 'value' => 'Over 100', 'label' => 'Homes bought in Maury County' ),
    array( 'value' => '7+ years', 'label' => 'Buying houses in Maury County' ),
);

return array(
    'stories' => array(
        'spring-hill-foreclosure' => array(
            'title' => 'Helping a family facing foreclosure in Spring Hill',
            'date'  => 'September 2026',
            'body'  => 'After an unexpected loss in the family, a Spring Hill homeowner fell behind on payments and was one month away from a foreclosure auction. We came out to see the house the same day they called, made an offer that met their goals, and started the process immediately. We helped postpone the foreclosure, worked through the title being in a late spouse\'s name, helped resolve a vehicle issue tied to the situation, and paid off what was owed so the family could start a new chapter. The house needed a lot of work, which is exactly what we buy.',
            'quote' => array( 'text' => 'Amazing company. I would definitely recommend.', 'by' => 'Seller\'s guardian' ),
        ),
        'columbia-widow' => array(
            'title' => 'Helping a widow with a house that needed major repairs',
            'date'  => 'September 2026',
            'body'  => 'An elderly Columbia homeowner had lost her husband, and the house needed more repairs than she could afford. We worked closely with her son, handled the title still being in her late husband\'s name, and put together a sale that solved her problems. Closed in about a month, as-is.',
        ),
        'columbia-out-of-state' => array(
            'title' => 'Helping an out-of-state seller who needed to move fast',
            'date'  => 'April 2026',
            'body'  => 'A seller who had bought a Columbia home with cash a year earlier had a family emergency back home and needed to sell immediately. Her agent\'s listing wasn\'t getting the price she needed, so she and her agent reached out to us. The house only needed paint and landscaping. We closed in under three weeks and handled the belongings she left behind.',
        ),
        'columbia-quick-sale' => array(
            'title' => 'A quick, simple sale for a seller who valued time',
            'date'  => 'August 2026',
            'body'  => 'This seller wanted the speed and convenience of a cash sale rather than paying for repairs and waiting on the market. The house needed paint, flooring, landscaping, and minor repairs. We cleared a secondary HVAC lien at closing and closed in about a month.',
        ),
        // Murfreesboro: ZIP code only, as the owner asked (Dec 2026). No street, no names.
        'murfreesboro-inherited-out-of-state' => array(
            'title' => 'Three siblings sold their mother\'s house without coming back to Tennessee',
            'date'  => 'August 2026 · 37128 area',
            'body'  => 'After their mother passed away, three adult children in their 20s inherited her house. All three lived out of state and couldn\'t come see the house or make repairs. We went out to the property, sent them photos of its current condition, and agreed on a price that worked for everyone. The house meant a lot to them, but managing it from across the country had become a burden. We closed in 14 days and sent a mobile notary to them, so they could sell without coming back to Tennessee.',
        ),
        'murfreesboro-relocation' => array(
            'title' => 'A couple who needed to move to Chattanooga right away',
            'date'  => 'September 2026 · 37130 area',
            'body'  => 'The seller had lost her job and could no longer afford the mortgage. She and her husband found new jobs in Chattanooga and needed to relocate right away. We went out the next day to see the house and talk with them. As part of the deal, we paid for and arranged their moving trucks, so that was one less thing to worry about. We closed in 18 days, and they moved into their new apartment in Chattanooga two days before she started her new job.',
        ),
        // Shelbyville: the owner's notes (Dec 2026), told as one story about a
        // repeat seller. ZIP code and month only. Nothing about what was done
        // with either property after the purchase.
        'shelbyville-repeat-seller' => array(
            'title' => 'He sold us his mother\'s land, then came back to sell us his own property',
            'date'  => 'July and September 2026 · 37160 area',
            'body'  => 'A man inherited a piece of land from his mother after she passed away. He was handling probate and her estate, wasn\'t familiar with the traditional sales process, and wanted a cash offer for its speed and convenience. A realtor he spoke with recommended he call us, because we would be a better fit for his situation. From his first call to the sale took about 21 days. He was so happy with how that sale went, with the speed, the efficiency and how honest and transparent we were with him, that in September he sold us his own property too. We closed in less than a month, which let him move out of state and on to his next opportunity.',
        ),
        // Gallatin: the owner's notes (Dec 2026). ZIP code and month only. Told with
        // care: nothing about the seller, her children or her finances beyond the
        // notes, and no dollar amounts.
        'gallatin-widowed-mother' => array(
            'title' => 'Helping a recently widowed mother move her family forward',
            'date'  => 'December 2026 · 37066 area',
            'body'  => 'A recently widowed single mother of two found us online and needed help fast. We met with her the same day she called. Her house had serious condition problems and needed to be torn down or completely gutted, and the county was taking action on it, so she needed to sell as soon as possible. Selling was her best way forward for her family. We agreed on a price that was higher than she expected, helped her with money before closing so she could get through the move, and closed in less than 14 days.',
        ),
        'columbia-bankruptcy' => array(
            'title' => 'Helping a seller through bankruptcy',
            'date'  => 'May 2026',
            'body'  => 'A Columbia homeowner going through bankruptcy had run out of money, and their house needed roof, foundation, basement, and upstairs work, so listing it wasn\'t realistic. We worked directly with their bankruptcy attorney, closed in about 30 days, put money in the seller\'s pocket, and helped them find a new place to live.',
        ),
        // Clarksville: only the owner's facts (Dec 14 2026). All five are in ZIP 37042,
        // confirmed by the owner (story 1 against public property listings, 2 to 5
        // against the CRM records); the ZIP is named once, in the section subtitle.
        // 'body' is the short blurb; 'more' is the rest of the story, shown by the
        // expand control: 'This purchase' holds only the owner's facts, 'In general'
        // explains that kind of sale and makes no claim about this purchase.
        // Months were not supplied, so no dates. No photos (owner's decision). No
        // seller details, addresses, motivations, extra property details, terms,
        // quotes or timeframes beyond the facts given. Subject-to text: the loan
        // stayed in place, was not paid off or transferred, and stays in the
        // original borrower's name; no assumption and no release (owner to approve).
        // Related guides were read before linking (Dec 15 2026).
        'clarksville-extensive-work' => array(
            'title'   => 'A Clarksville property that needed extensive work',
            'body'    => 'This property needed extensive work, and the purchase closed in less than 14 days.',
            'more'    => array(
                array( 'label' => 'This purchase', 'text' => 'Our team met on site and looked at the property, then made an offer.' ),
                array( 'label' => 'In general', 'text' => 'An owner whose house needs major work can pay for repairs before selling or sell it as it is. In an as-is sale, the buyer takes the property in its current condition, so the seller does not have to fund repairs or wait for them before closing. Condition can also limit who is able to buy: FHA and VA loans have minimum property standards, so a house with serious problems may not qualify for that financing until it is repaired.' ),
            ),
            'related' => array( 'url' => '/sell-as-is-vs-fix-up-tennessee/', 'text' => 'Sell As-Is or Fix Up in Tennessee: Costs and Risks Compared' ),
        ),
        'clarksville-subject-to' => array(
            'title'   => 'A purchase subject to the existing financing',
            'body'    => 'We bought this property while the loan already on it stayed in place, and the purchase closed in less than 30 days.',
            'more'    => array(
                array( 'label' => 'This purchase', 'text' => 'That is what buying subject to the existing financing means. The loan was not paid off when the sale closed, and it was not transferred to us or taken over in our name. It stayed in the original borrower’s name.' ),
                array( 'label' => 'In general', 'text' => 'This is not a loan assumption, where the lender approves a new borrower to take over the loan. In a subject-to sale, the original borrower stays legally responsible for the loan until it is paid off, and missed payments would show up on that borrower’s credit. Most mortgages also include a due-on-sale clause, which lets the lender require the full balance when the property changes hands. Anyone considering this kind of sale should have a real estate attorney review it first.' ),
            ),
            'related' => array( 'url' => '/should-i-sell-my-house-subject-to/', 'text' => 'Should I Sell My House Subject-To?' ),
        ),
        'clarksville-investor-referral' => array(
            'title'   => 'A property another investor brought to us',
            'body'    => 'This property reached us through another investor, and we bought it.',
            'more'    => array(
                array( 'label' => 'This purchase', 'text' => 'We bought it subject to the existing financing, so the loan already on it stayed in place and was not paid off at closing.' ),
                array( 'label' => 'In general', 'text' => 'When a loan stays in place after a sale, three details matter: who makes the monthly payments, how the seller can confirm they are being made, and what happens if they stop. Those terms belong in the written purchase agreement, signed before closing. The loan remains in the original borrower’s name until it is paid off, for example when the property is sold again or refinanced.' ),
            ),
        ),
        'clarksville-agent-listing' => array(
            'title'   => 'A listed property, through an agent who knew our team',
            'body'    => 'This property was already listed for sale when its listing agent reached out to us.',
            'more'    => array(
                array( 'label' => 'This purchase', 'text' => 'The agent already knew our team, and we bought the property. Being listed with an agent did not rule out a sale to us.' ),
                array( 'label' => 'In general', 'text' => 'If your Clarksville house is listed and you would like an offer from us, your listing agent can contact us, as this agent did. Your listing agreement stays in effect for its term, and it sets the commission owed if the house sells, including a sale to a cash buyer. Read its terms, or ask your agent, before you accept an offer.' ),
            ),
            'related' => array( 'url' => '/cash-buyer-vs-agent-tennessee/', 'text' => 'Cash Buyer vs Agent in Tennessee: Costs Compared' ),
        ),
        'clarksville-off-market-cash' => array(
            'title'   => 'An off-market property bought for cash',
            'body'    => 'We bought this property for cash, and the sale closed very quickly.',
            'more'    => array(
                array( 'label' => 'This purchase', 'text' => 'It was off-market, meaning it was not listed for sale. Because we paid cash, no buyer’s loan was involved.' ),
                array( 'label' => 'In general', 'text' => 'Selling off-market skips the public listing, the open houses and the run of showings. A cash purchase does not depend on a buyer’s loan approval or a lender’s appraisal, so those steps drop out of the timeline. What still sets the pace is the title work: the title search, payoff statements for any loans, and clearing anything recorded against the property.' ),
            ),
            'related' => array( 'url' => '/what-cash-for-homes-means-in-middle-tennessee/', 'text' => 'What Cash for Homes Means When Selling a House in Middle Tennessee' ),
        ),
    ),
    'pages' => array(
        'columbia'     => array(
            'eyebrow'  => 'Columbia Sales in 2026',
            // The four sales closed from April to September 2026 (owner, Dec 21), so no "past few months".
            'subtitle' => 'Four sales we closed in Columbia in 2026, from April to September. We leave out names and addresses to protect our sellers’ privacy.',
            'stories'  => array( 'columbia-widow', 'columbia-quick-sale', 'columbia-bankruptcy', 'columbia-out-of-state' ), // newest first
            'facts'    => $tcfh_maury_facts,
        ),
        'murfreesboro' => array(
            'stories' => array( 'murfreesboro-relocation', 'murfreesboro-inherited-out-of-state' ), // newest first
        ),
        'shelbyville'  => array(
            // The first purchase was land, so the heading says properties, not homes.
            'heading' => 'Recent Properties We’ve Bought in Shelbyville',
            'stories' => array( 'shelbyville-repeat-seller' ),
            'facts'   => array(
                array( 'value' => '2', 'label' => 'Properties bought from one Shelbyville seller' ),
                array( 'value' => 'About 21 days', 'label' => 'From his first call to the first sale' ),
                array( 'value' => 'Under a month', 'label' => 'To close the second sale' ),
            ),
        ),
        'gallatin'     => array(
            'eyebrow' => 'A Recent Gallatin Sale',
            'stories' => array( 'gallatin-widowed-mother' ),
            'facts'   => array(
                array( 'value' => 'Same day', 'label' => 'We met with her the day she called' ),
                array( 'value' => 'Under 14 days', 'label' => 'To close the sale' ),
            ),
        ),
        'spring-hill'  => array(
            'stories' => array( 'spring-hill-foreclosure' ),
            'facts'   => $tcfh_maury_facts,
        ),
        'maury-county' => array(
            'stories' => array( 'spring-hill-foreclosure', 'columbia-widow' ),
            'facts'   => $tcfh_maury_facts,
            'more'    => array(
                array( 'url' => '/where-we-buy/columbia/#recent-homes', 'text' => 'Columbia' ),
                array( 'url' => '/where-we-buy/spring-hill/#recent-homes', 'text' => 'Spring Hill' ),
            ),
        ),
        'clarksville'  => array(
            'eyebrow'     => 'Five Clarksville Purchases',
            'heading'     => 'Properties We’ve Bought in Clarksville',
            // No "past few months": the months have not been confirmed.
            'subtitle'    => 'Five purchases we made in Clarksville’s 37042 ZIP code. Open a card to see how that purchase came together and how that kind of sale works in general. Every sale is different, and we leave out names and addresses to protect our sellers’ privacy.',
            'center_last' => true, // rows of two, two, then one centered (one column on phones)
            'stories'     => array( 'clarksville-extensive-work', 'clarksville-subject-to', 'clarksville-investor-referral', 'clarksville-agent-listing', 'clarksville-off-market-cash' ), // owner's order; reorder newest first once months are known
        ),
    ),
);
