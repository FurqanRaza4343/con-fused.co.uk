<?php
/**
 * Template Name: Gallery
 * Use the Gallery block in the editor; images open in a lightbox.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    cf_part('page-hero', cf_hero_args());
    ?>
    <section class="pad">
        <div class="wrap">
            <div class="prose prose-wide gallery-page" data-lightbox><?php the_content(); ?></div>
        </div>
    </section>
    <?php
endwhile;
cf_part('sections', ['section' => 'cta']);
get_footer();
