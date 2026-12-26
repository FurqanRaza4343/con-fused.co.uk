<?php
/**
 * Template Name: Service hub
 * Landing page that lists its child pages as cards (Electrical, Fire and Security, Commercial work).
 * Furqan Raza
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    cf_part('page-hero', cf_hero_args(['show_cta' => true]));
    $kids = cf_children($id);
    $cases = (get_post_field('post_name', $id) === 'commercial-work')
        ? get_posts(['post_type' => 'case_study', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC']) : [];
    ?>
    <?php if (trim(get_the_content())) : ?>
        <section class="pad">
            <div class="wrap narrow"><div class="prose"><?php the_content(); ?></div></div>
        </section>
    <?php endif; ?>

    <?php if ($kids) : ?>
        <section class="pad<?php echo trim(get_the_content()) ? ' alt' : ''; ?>" aria-labelledby="hub-h">
            <div class="wrap">
                <h2 id="hub-h">Our <?php echo esc_html(strtolower(get_the_title())); ?> services</h2>
                <div class="cards">
                    <?php foreach ($kids as $k) { cf_part('card', ['card_post' => $k, 'cta' => 'Find out more']); } ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($cases) : ?>
        <section class="pad alt" aria-labelledby="cases-h">
            <div class="wrap">
                <h2 id="cases-h">Recent projects</h2>
                <div class="cards">
                    <?php foreach ($cases as $c) { cf_part('card', ['card_post' => $c, 'kicker' => cf_meta($c->ID, 'place'), 'cta' => 'See the project']); } ?>
                </div>
            </div>
        </section>
    <?php endif;
    $related = cf_related_services(get_post());
    if ($related) : ?>
        <section class="pad" aria-labelledby="related-h">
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
cf_part('sections', ['section' => 'quote']);
get_footer();
