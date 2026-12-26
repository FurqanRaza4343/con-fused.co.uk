<?php
/**
 * Small reusable sections, selected with $section. Usage: cf_part('sections', ['section' => 'landlord']);
 * Furqan Raza
 */
if (!defined('ABSPATH')) { exit; }

switch ($section ?? '') {

    case 'landlord':
        $link = cf_opt('landlord_link');
        $href = (strpos($link, 'http') === 0) ? $link : home_url($link);
        ?>
        <section class="landlord" id="landlords" aria-labelledby="landlord-h">
            <div class="wrap">
                <div class="five" aria-hidden="true">5</div>
                <div class="reveal">
                    <h2 id="landlord-h"><?php echo esc_html(cf_opt('landlord_title')); ?></h2>
                    <p><?php echo esc_html(cf_opt('landlord_text')); ?></p>
                    <a class="btn dark" href="<?php echo esc_url($href); ?>"><?php echo esc_html(cf_opt('landlord_cta')); ?> <?php echo cf_icon('arrow'); ?></a>
                </div>
            </div>
        </section>
        <?php
        break;

    case 'steps':
        $steps = array_map(function ($l) { return array_pad(array_map('trim', explode('|', $l, 2)), 2, ''); }, cf_lines(cf_opt('steps')));
        ?>
        <section class="pad" aria-labelledby="steps-h">
            <div class="wrap">
                <h2 id="steps-h"><?php echo esc_html(cf_opt('steps_title')); ?></h2>
                <p class="intro"><?php echo esc_html(cf_opt('steps_intro')); ?></p>
                <ol class="steps" data-steps>
                    <?php foreach ($steps as $s) : ?>
                        <li class="reveal"><h3><?php echo esc_html($s[0]); ?></h3><p><?php echo esc_html($s[1]); ?></p></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>
        <?php
        break;

    case 'projects':
        $q = new WP_Query(['post_type' => 'case_study', 'posts_per_page' => 3, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true]);
        if (!$q->have_posts()) { break; }
        $hub = get_page_by_path('commercial-work');
        ?>
        <section class="projects pad" id="projects" aria-labelledby="projects-h">
            <div class="wrap">
                <div class="sec-head">
                    <h2 id="projects-h"><?php echo esc_html(cf_opt('projects_title')); ?></h2>
                    <?php if ($hub) : ?><a class="more on-dark" href="<?php echo esc_url(get_permalink($hub)); ?>">All commercial work <?php echo cf_icon('arrow'); ?></a><?php endif; ?>
                </div>
                <div class="proj-list">
                    <?php while ($q->have_posts()) : $q->the_post(); ?>
                        <article class="proj reveal">
                            <a class="proj-img" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
                                <?php echo cf_img(get_post_thumbnail_id(), 'cf-card', ['alt' => '']); ?>
                            </a>
                            <div>
                                <p class="kicker"><?php echo esc_html(cf_meta(get_the_ID(), 'place')); ?></p>
                                <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                                <p><?php echo esc_html(wp_strip_all_tags(cf_summary(get_the_ID(), 28))); ?></p>
                            </div>
                        </article>
                    <?php endwhile; wp_reset_postdata(); ?>
                </div>
            </div>
        </section>
        <?php
        break;

    case 'areas':
        $locs = get_posts(['post_type' => 'locations', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
        if (!$locs) { break; }
        $hub = get_page_by_path('areas-covered');
        ?>
        <section class="pad" id="areas" aria-labelledby="areas-h">
            <div class="wrap">
                <h2 id="areas-h"><?php echo esc_html(cf_opt('areas_title')); ?></h2>
                <p class="intro"><?php echo esc_html(cf_opt('areas_intro')); ?></p>
                <ul class="towns reveal">
                    <?php foreach ($locs as $l) : ?>
                        <li><a href="<?php echo esc_url(get_permalink($l)); ?>"><?php echo esc_html(cf_meta($l->ID, 'town', preg_replace('/^Electrician\s+/i', '', $l->post_title))); ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($hub) : ?><p class="after"><a class="more" href="<?php echo esc_url(get_permalink($hub)); ?>">See every area and service <?php echo cf_icon('arrow'); ?></a></p><?php endif; ?>
            </div>
        </section>
        <?php
        break;

    case 'quote':
        ?>
        <section class="quote pad" id="quote" aria-labelledby="quote-h">
            <div class="wrap">
                <div class="reveal">
                    <h2 id="quote-h"><?php echo esc_html($title ?? cf_opt('quote_title')); ?></h2>
                    <p><?php echo esc_html($intro ?? cf_opt('quote_intro')); ?></p>
                    <a class="big" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> <?php echo esc_html(cf_phone()); ?></a>
                    <p><a href="mailto:<?php echo esc_attr(cf_email()); ?>"><?php echo esc_html(cf_email()); ?></a></p>
                    <p class="muted"><?php echo esc_html(cf_opt('hours')); ?>.</p>
                </div>
                <div class="reveal" id="enquiry"><?php cf_render_form(['id' => 'enquiry-form', 'preset' => $preset ?? '']); ?></div>
            </div>
        </section>
        <?php
        break;

    case 'trust':
        $facts = cf_lines(cf_opt('home_facts'));
        $icons = ['clock', 'badge', 'shield', 'check', 'users', 'wrench'];
        if (!$facts) { break; }
        ?>
        <ul class="trust" aria-label="Why choose us">
            <?php foreach ($facts as $i => $f) : ?>
                <li><?php echo cf_icon($icons[$i % count($icons)]); ?><span><?php echo esc_html($f); ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php
        break;

    case 'accred':
        $pts = array_map(function ($l) { return trim(explode('|', $l, 2)[0]); }, cf_lines(cf_opt('why_points')));
        $pts = array_slice(array_values(array_filter($pts, function ($t) { return stripos($t, 'niceic') === false && stripos($t, 'quote') === false; })), 0, 4);
        $num = trim((string) cf_opt('niceic_number'));
        ?>
        <div class="accred" aria-label="Accreditation and cover">
            <div class="wrap accred-in">
                <div class="accred-badge">
                    <span class="niceic-chip"><?php echo cf_niceic_logo(); ?></span>
                    <span><strong>NICEIC approved</strong> contractor<?php if ($num !== '') : ?><small>Enrolment no. <?php echo esc_html($num); ?></small><?php endif; ?></span>
                </div>
                <ul class="accred-list">
                    <?php foreach ($pts as $t) : ?><li><?php echo cf_icon('check'); ?><?php echo esc_html($t); ?></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php
        break;

    case 'why':
        $pts = array_map(function ($l) { return array_pad(array_map('trim', explode('|', $l, 2)), 2, ''); }, cf_lines(cf_opt('why_points')));
        $icons = ['clock', 'users', 'badge', 'shield', 'check', 'phone'];
        $num = trim((string) cf_opt('niceic_number'));
        ?>
        <section class="why pad" id="why" aria-labelledby="why-h">
            <div class="wrap why-grid">
                <div class="why-intro reveal">
                    <p class="kicker">Why Con-Fused</p>
                    <h2 id="why-h"><?php echo esc_html(cf_opt('why_title')); ?></h2>
                    <p class="intro"><?php echo esc_html(cf_opt('why_text')); ?></p>
                    <div class="why-badge">
                        <span class="niceic-chip"><?php echo cf_niceic_logo(); ?></span>
                        <span><strong>NICEIC approved contractor</strong><?php if ($num !== '') : ?><small>Enrolment no. <?php echo esc_html($num); ?></small><?php endif; ?></span>
                    </div>
                    <div class="actions">
                        <a class="btn dark" href="<?php echo esc_url(home_url('/contact/#enquiry')); ?>">Get a free quote</a>
                        <a class="btn ghost-dark" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> <?php echo esc_html(cf_phone()); ?></a>
                    </div>
                </div>
                <ul class="why-list">
                    <?php foreach ($pts as $i => $p) : ?>
                        <li class="reveal"><span class="why-ic"><?php echo cf_icon($icons[$i % count($icons)]); ?></span><h3><?php echo esc_html($p[0]); ?></h3><p><?php echo esc_html($p[1]); ?></p></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
        <?php
        break;

    case 'onsite':
        // Skip the photo already used as this page's hero image.
        $ids = array_values(array_diff(cf_onsite_ids(), [(int) get_post_thumbnail_id(get_queried_object_id())]));
        if (!$ids) { break; }
        $gal = get_page_by_path('gallery');
        ?>
        <section class="onsite pad" id="on-site" aria-labelledby="onsite-h">
            <div class="wrap">
                <div class="sec-head">
                    <div>
                        <p class="kicker">On site</p>
                        <h2 id="onsite-h"><?php echo esc_html(cf_opt('onsite_title')); ?></h2>
                        <p class="intro"><?php echo esc_html(cf_opt('onsite_text')); ?></p>
                    </div>
                    <?php if ($gal) : ?><a class="more on-dark" href="<?php echo esc_url(get_permalink($gal)); ?>">See the gallery <?php echo cf_icon('arrow'); ?></a><?php endif; ?>
                </div>
                <ul class="onsite-strip" aria-label="Photos from recent jobs">
                    <?php foreach ($ids as $i => $aid) : ?>
                        <li class="reveal"><figure class="skel"><?php echo cf_img($aid, 'medium_large', ['sizes' => '(min-width: 900px) 220px, 72vw']); ?></figure></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
        <?php
        break;

    case 'reviews':
        $src = trim((string) cf_opt('reviews_iframe'));
        $js  = trim((string) cf_opt('reviews_script'));
        $tp  = trim((string) cf_opt('trustpilot_url'));
        if ($src === '' && $tp === '') { break; }
        ?>
        <section class="reviews pad alt" id="reviews" aria-labelledby="reviews-h">
            <div class="wrap">
                <div class="sec-head">
                    <div>
                        <p class="kicker">Customer reviews</p>
                        <h2 id="reviews-h"><?php echo esc_html(cf_opt('reviews_title')); ?></h2>
                        <p class="intro"><?php echo esc_html(cf_opt('reviews_intro')); ?></p>
                    </div>
                    <?php if ($tp !== '') : ?>
                        <a class="btn dark btn-sm" href="<?php echo esc_url($tp); ?>" target="_blank" rel="noopener"><?php echo cf_icon('star'); ?> Read our reviews on Trustpilot <?php echo cf_icon('external'); ?><span class="sr"> (opens in a new tab)</span></a>
                    <?php endif; ?>
                </div>
                <?php if ($src !== '') : ?>
                    <div class="reviews-slider"><button type="button" class="rv-nav rv-prev" data-rv-prev aria-label="Previous reviews">&#8249;</button><div class="reviews-frame" data-reviews data-src="<?php echo esc_url($src); ?>" data-script="<?php echo esc_url($js); ?>">
                        <div class="reviews-skel" aria-hidden="true">
                            <?php for ($i = 0; $i < 3; $i++) : ?><div class="rv-card"><i class="sk sk-line w40"></i><i class="sk sk-line"></i><i class="sk sk-line"></i><i class="sk sk-line w70"></i><span class="rv-who"><i class="sk sk-dot"></i><i class="sk sk-line w40"></i></span></div><?php endfor; ?>
                        </div>
                        <noscript><p class="muted"><a href="<?php echo esc_url($src); ?>" rel="noopener">Open our customer reviews</a> (they are shown by a third-party service).</p></noscript>
                    </div><button type="button" class="rv-nav rv-next" data-rv-next aria-label="Next reviews">&#8250;</button></div>
                <?php endif; ?>
            </div>
        </section>
        <?php
        break;

    case 'news':
        $q = new WP_Query(['post_type' => 'post', 'posts_per_page' => 3, 'no_found_rows' => true, 'ignore_sticky_posts' => true]);
        if (!$q->have_posts()) { break; }
        $blog = (int) get_option('page_for_posts');
        ?>
        <section class="pad news" aria-labelledby="news-h">
            <div class="wrap">
                <div class="sec-head">
                    <h2 id="news-h"><?php echo esc_html(cf_opt('news_title')); ?></h2>
                    <?php if ($blog) : ?><a class="more" href="<?php echo esc_url(get_permalink($blog)); ?>">All advice <?php echo cf_icon('arrow'); ?></a><?php endif; ?>
                </div>
                <div class="cards">
                    <?php foreach ($q->posts as $p) { cf_part('card', ['card_post' => $p, 'cta' => 'Read the advice']); } ?>
                </div>
            </div>
        </section>
        <?php
        break;

    case 'cta':
        ?>
        <section class="cta-band" aria-label="Get in touch">
            <div class="wrap">
                <div>
                    <h2><?php echo esc_html($title ?? 'Need an electrician?'); ?></h2>
                    <p><?php echo esc_html($text ?? 'Free, no-obligation quotes. Call at any hour for an emergency.'); ?></p>
                </div>
                <div class="cta-actions">
                    <a class="btn alarm" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> <?php echo esc_html(cf_phone()); ?></a>
                    <a class="btn volt" href="<?php echo esc_url(home_url('/contact/#enquiry')); ?>">Get a free quote</a>
                </div>
            </div>
        </section>
        <?php
        break;
}
