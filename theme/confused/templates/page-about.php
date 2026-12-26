<?php
/**
 * Template Name: About
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    cf_part('page-hero', cf_hero_args(['show_cta' => true, 'facts' => true]));
    ?>
    <section class="pad">
        <div class="wrap narrow"><div class="prose"><?php the_content(); ?></div></div>
    </section>
    <?php
    cf_part('faq', ['alt' => true]);
endwhile;
cf_part('sections', ['section' => 'onsite']);
cf_part('sections', ['section' => 'why']);
cf_part('sections', ['section' => 'reviews']);
cf_part('sections', ['section' => 'steps']);
cf_part('sections', ['section' => 'quote']);
get_footer();
