<?php
/**
 * Template Name: Service area page
 * One service in one town. Links to the same service in other areas and other services in the same town.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    $town = cf_meta($id, 'town');
    $service = cf_meta($id, 'service');
    $parent = wp_get_post_parent_id($id);
    if (!$service && $parent) { $service = get_the_title($parent); }
    cf_part('page-hero', cf_hero_args(['show_cta' => true, 'eyebrow' => cf_meta($id, 'eyebrow', $service)]));
    ?>
    <section class="pad">
        <div class="wrap two-col">
            <div class="prose"><?php the_content(); ?></div>
            <div class="side"><?php cf_part('side-quote', ['preset' => cf_preset_for(get_post())]); ?></div>
        </div>
    </section>
    <?php
    cf_part('faq', ['alt' => true, 'title' => 'Questions about ' . ($service ?: 'this service') . ($town ? ' in ' . $town : '')]);
    $others = $parent ? array_filter(cf_children($parent), function ($p) use ($id) { return $p->ID !== $id; }) : [];
    if ($others) : ?>
        <section class="pad alt" aria-labelledby="other-areas">
            <div class="wrap">
                <h2 id="other-areas"><?php echo esc_html($service ?: 'This service'); ?> in other areas</h2>
                <ul class="chips">
                    <?php foreach ($others as $o) : ?><li><a href="<?php echo esc_url(get_permalink($o)); ?>"><?php echo esc_html(cf_meta($o->ID, 'town', get_the_title($o))); ?></a></li><?php endforeach; ?>
                    <?php if ($parent) : ?><li><a class="chip-strong" href="<?php echo esc_url(get_permalink($parent)); ?>">About <?php echo esc_html(get_the_title($parent)); ?></a></li><?php endif; ?>
                </ul>
            </div>
        </section>
    <?php endif;

    if ($town) {
        $same = get_posts(['post_type' => 'page', 'numberposts' => 12, 'meta_key' => '_cf_town', 'meta_value' => $town, 'post__not_in' => [$id], 'orderby' => 'title', 'order' => 'ASC']);
        $loc = get_posts(['post_type' => 'locations', 'numberposts' => 1, 'meta_key' => '_cf_town', 'meta_value' => $town]);
        if ($same || $loc) : ?>
            <section class="pad" aria-labelledby="in-town">
                <div class="wrap">
                    <h2 id="in-town">Other services in <?php echo esc_html($town); ?></h2>
                    <ul class="chips">
                        <?php if ($loc) : ?><li><a class="chip-strong" href="<?php echo esc_url(get_permalink($loc[0])); ?>">Electricians in <?php echo esc_html($town); ?></a></li><?php endif; ?>
                        <?php foreach ($same as $s) : ?><li><a href="<?php echo esc_url(get_permalink($s)); ?>"><?php echo esc_html(cf_meta($s->ID, 'service', get_the_title($s))); ?></a></li><?php endforeach; ?>
                    </ul>
                </div>
            </section>
        <?php endif;
    }
endwhile;
cf_part('sections', ['section' => 'reviews']);
cf_part('sections', ['section' => 'cta']);
get_footer();
