<?php
/**
 * Default page (privacy policy and other plain pages).
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    cf_part('page-hero', [
        'eyebrow' => cf_meta(get_the_ID(), 'eyebrow'),
        'title'   => cf_meta(get_the_ID(), 'h1', get_the_title()),
        'lead'    => cf_meta(get_the_ID(), 'lead'),
    ]);
    ?>
    <section class="pad">
        <div class="wrap narrow">
            <div class="prose"><?php the_content(); ?></div>
        </div>
    </section>
    <?php
    cf_part('faq', ['alt' => true]);
endwhile;
cf_part('sections', ['section' => 'cta']);
get_footer();
