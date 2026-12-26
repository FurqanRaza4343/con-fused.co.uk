<?php
/**
 * Location page (CPT "locations"): electrician in one town, plus links to every service.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    $town = cf_meta($id, 'town', preg_replace('/^Electrician\s+/i', '', get_the_title()));
    cf_part('page-hero', [
        'eyebrow'  => 'Local electricians',
        'title'    => get_the_title(),
        'lead'     => cf_meta($id, 'lead'),
        'image_id' => get_post_thumbnail_id($id),
        'show_cta' => true,
    ]);
    ?>
    <section class="pad">
        <div class="wrap two-col">
            <article class="prose"><?php the_content(); ?></article>
            <div class="side"><?php cf_part('side-quote'); ?></div>
        </div>
    </section>
    <?php
    cf_part('faq', ['alt' => true, 'title' => 'Questions about electricians in ' . $town]);
    $in_town = get_posts(['post_type' => 'page', 'numberposts' => 12, 'meta_key' => '_cf_town', 'meta_value' => $town, 'orderby' => 'title', 'order' => 'ASC']);
    if ($in_town) : ?>
        <section class="pad alt" aria-labelledby="town-h">
            <div class="wrap">
                <h2 id="town-h">Services in <?php echo esc_html($town); ?></h2>
                <ul class="chips">
                    <?php foreach ($in_town as $p) : ?><li><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(cf_meta($p->ID, 'service', get_the_title($p))); ?></a></li><?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif;
endwhile;
cf_part('sections', ['section' => 'reviews']);
cf_part('sections', ['section' => 'cta']);
get_footer();
