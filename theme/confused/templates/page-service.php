<?php
/**
 * Template Name: Service page
 * Service page with a sticky quote form. If the page has child pages (areas), they are listed automatically.
 * Furqan Raza
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    cf_part('page-hero', cf_hero_args(['show_cta' => true]));
    ?>
    <section class="pad">
        <div class="wrap two-col">
            <div class="prose"><?php the_content(); ?></div>
            <div class="side"><?php cf_part('side-quote', ['preset' => cf_preset_for(get_post())]); ?></div>
        </div>
    </section>
    <?php
    cf_part('faq', ['alt' => true, 'title' => 'Questions about ' . cf_meta($id, 'service', get_the_title($id))]);
    $kids = cf_children($id);
    if ($kids) : ?>
        <section class="pad alt" aria-labelledby="areas-h">
            <div class="wrap">
                <h2 id="areas-h">Where we provide <?php echo esc_html(cf_meta($id, 'service', get_the_title())); ?></h2>
                <ul class="chips">
                    <?php foreach ($kids as $k) : ?>
                        <li><a href="<?php echo esc_url(get_permalink($k)); ?>"><?php echo esc_html(cf_meta($k->ID, 'town', get_the_title($k))); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif;

    $parent = wp_get_post_parent_id($id);
    if ($parent) {
        // Rotate siblings starting after this page so every sibling receives
        // related-card links across the section, not only the first three.
        $all = cf_children($parent);
        $idx = 0;
        foreach ($all as $i => $p) { if ($p->ID === $id) { $idx = $i; break; } }
        $sibs = array_values(array_filter(
            array_merge(array_slice($all, $idx + 1), array_slice($all, 0, $idx)),
            function ($p) use ($id) { return $p->ID !== $id; }
        ));
        if ($sibs) : ?>
            <section class="pad" aria-labelledby="more-h">
                <div class="wrap">
                    <h2 id="more-h">More from <?php echo esc_html(get_the_title($parent)); ?></h2>
                    <div class="cards">
                        <?php foreach (array_slice($sibs, 0, 3) as $s) { cf_part('card', ['card_post' => $s, 'cta' => 'Find out more']); } ?>
                    </div>
                </div>
            </section>
        <?php endif;
    }

    // Related services: gives top-level service parents (and former orphan
    // pages) inbound/outbound internal links across their cluster.
    $related = cf_related_services(get_post());
    if ($related) : ?>
        <section class="pad alt" aria-labelledby="related-h">
            <div class="wrap">
                <h2 id="related-h">Related services</h2>
                <ul class="chips">
                    <?php foreach ($related as $r) : ?>
                        <li><a href="<?php echo esc_url(get_permalink($r)); ?>"><?php echo esc_html(get_the_title($r)); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif;
endwhile;
cf_part('sections', ['section' => 'reviews']);
cf_part('sections', ['section' => 'cta']);
get_footer();
