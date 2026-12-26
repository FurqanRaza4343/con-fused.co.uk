<?php
/**
 * Template Name: Areas covered
 * Lists every town (Locations) and the services offered in each service area.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    cf_part('page-hero', cf_hero_args(['show_cta' => true]));
    if (trim(get_the_content())) : ?>
        <section class="pad"><div class="wrap narrow"><div class="prose"><?php the_content(); ?></div></div></section>
    <?php endif;

    $locs = get_posts(['post_type' => 'locations', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    if ($locs) : ?>
        <section class="pad alt" aria-labelledby="towns-h">
            <div class="wrap">
                <h2 id="towns-h">Towns we work in</h2>
                <ul class="towns">
                    <?php foreach ($locs as $l) : ?><li><a href="<?php echo esc_url(get_permalink($l)); ?>"><?php echo esc_html(cf_meta($l->ID, 'town', preg_replace('/^Electrician\s+/i', '', $l->post_title))); ?></a></li><?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif;

    // Service areas: every page that has children and area-type pages beneath it.
    $hubs = get_posts(['post_type' => 'page', 'numberposts' => -1, 'post_parent' => 0, 'orderby' => 'title', 'order' => 'ASC']);
    $groups = [];
    foreach ($hubs as $h) {
        $kids = array_filter(cf_children($h->ID), function ($k) { return cf_meta($k->ID, 'town') !== ''; });
        if ($kids) { $groups[] = [$h, $kids]; }
    }
    if ($groups) : ?>
        <section class="pad" aria-labelledby="svc-areas-h">
            <div class="wrap">
                <h2 id="svc-areas-h">Services by area</h2>
                <div class="area-groups">
                    <?php foreach ($groups as $g) : ?>
                        <div class="area-group reveal">
                            <h3><a href="<?php echo esc_url(get_permalink($g[0])); ?>"><?php echo esc_html(get_the_title($g[0])); ?></a></h3>
                            <ul class="chips chips-sm">
                                <?php foreach ($g[1] as $k) : ?><li><a href="<?php echo esc_url(get_permalink($k)); ?>"><?php echo esc_html(cf_meta($k->ID, 'town')); ?></a></li><?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif;
endwhile;
cf_part('sections', ['section' => 'quote', 'title' => 'Not sure we cover you?', 'intro' => 'Give the team a call or send a message and we will confirm.']);
get_footer();
