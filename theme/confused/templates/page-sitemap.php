<?php
/**
 * Template Name: HTML sitemap
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    cf_part('page-hero', cf_hero_args());
    ?>
    <section class="pad">
        <div class="wrap two-col-lists">
            <div>
                <h2 class="h3">Pages</h2>
                <?php $ty = get_page_by_path('thank-you'); ?>
                <ul class="plain-list"><?php wp_list_pages(['title_li' => '', 'sort_column' => 'menu_order,post_title', 'exclude' => $ty ? (string) $ty->ID : '']); ?></ul>
            </div>
            <div>
                <h2 class="h3">Areas</h2>
                <ul class="plain-list">
                    <?php foreach (get_posts(['post_type' => 'locations', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']) as $p) : ?><li><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(get_the_title($p)); ?></a></li><?php endforeach; ?>
                </ul>
                <h2 class="h3 mt">Projects</h2>
                <ul class="plain-list">
                    <?php foreach (get_posts(['post_type' => 'case_study', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC']) as $p) : ?><li><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(get_the_title($p)); ?></a></li><?php endforeach; ?>
                </ul>
                <h2 class="h3 mt">Advice</h2>
                <ul class="plain-list">
                    <?php foreach (get_posts(['numberposts' => -1]) as $p) : ?><li><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(get_the_title($p)); ?></a></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>
    <?php
endwhile;
get_footer();
