<?php
/**
 * Case study (commercial project).
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    $chips = array_filter([cf_meta($id, 'sector'), cf_meta($id, 'place')]);
    cf_part('page-hero', [
        'eyebrow'  => 'Case study' . ($chips ? ' · ' . implode(' · ', $chips) : ''),
        'title'    => get_the_title(),
        'lead'     => cf_meta($id, 'lead'),
        'image_id' => get_post_thumbnail_id($id),
    ]);
    ?>
    <section class="pad">
        <div class="wrap two-col">
            <article class="prose"><?php the_content(); ?></article>
            <div class="side"><?php cf_part('side-quote', ['preset' => 'Commercial electrical work']); ?></div>
        </div>
    </section>
    <?php
    $cf_more_cases = get_posts(['post_type' => 'case_study', 'numberposts' => 3, 'post__not_in' => [$id], 'orderby' => 'rand']);
    if ($cf_more_cases) : ?>
        <section class="pad alt" aria-labelledby="more-h">
            <div class="wrap">
                <h2 id="more-h">More recent work</h2>
                <div class="cards">
                    <?php foreach ($cf_more_cases as $r) { cf_part('card', ['card_post' => $r, 'kicker' => cf_meta($r->ID, 'place'), 'cta' => 'See the project']); } ?>
                </div>
            </div>
        </section>
    <?php endif;
endwhile;
cf_part('sections', ['section' => 'cta']);
get_footer();
