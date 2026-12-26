<?php
/**
 * Blog post.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    cf_part('page-hero', [
        'eyebrow' => 'Advice · ' . get_the_date() . ' · ' . cf_reading_time() . ' min read',
        'title'   => get_the_title(),
        'lead'    => cf_meta($id, 'lead'),
        'image_id' => get_post_thumbnail_id($id),
    ]);
    ?>
    <section class="pad">
        <div class="wrap two-col">
            <article class="prose"><?php the_content(); ?></article>
            <div class="side"><?php cf_part('side-quote'); ?></div>
        </div>
    </section>
    <?php
    cf_part('faq', ['alt' => true]);
    $related = get_posts(['post_type' => 'post', 'numberposts' => 3, 'post__not_in' => [$id], 'orderby' => 'date', 'order' => 'DESC']);
    if ($related) : ?>
        <section class="pad alt" aria-labelledby="rel-h">
            <div class="wrap">
                <h2 id="rel-h">More advice</h2>
                <div class="cards">
                    <?php foreach ($related as $r) { cf_part('card', ['card_post' => $r, 'kicker' => get_the_date('', $r), 'cta' => 'Read the article']); } ?>
                </div>
            </div>
        </section>
    <?php endif;
endwhile;
cf_part('sections', ['section' => 'cta']);
get_footer();
