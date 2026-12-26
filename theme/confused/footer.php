<?php
/**
 * Site footer, mobile call bar, cookie banner.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
$cf_menu = function ($loc, $label) {
    if (!has_nav_menu($loc)) { return; }
    echo '<nav class="foot-col" aria-label="' . esc_attr($label) . '"><h2 class="foot-h">' . esc_html($label) . '</h2>';
    wp_nav_menu(['theme_location' => $loc, 'container' => false, 'menu_class' => 'foot-list', 'depth' => 1, 'fallback_cb' => false]);
    echo '</nav>';
};
?>
</main>

<footer class="site-footer">
    <div class="wrap foot-grid">
        <div class="foot-brand">
            <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(cf_opt('trading_name')); ?> home"><?php echo cf_logo('foot-logo'); ?></a>
            <p class="foot-line"><?php echo esc_html(cf_opt('hours')); ?>.</p>
            <ul class="contact-list">
                <li><?php echo cf_icon('phone'); ?><a href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo esc_html(cf_phone()); ?></a></li>
                <li><?php echo cf_icon('mail'); ?><a href="mailto:<?php echo esc_attr(cf_email()); ?>"><?php echo esc_html(cf_email()); ?></a></li>
                <li><?php echo cf_icon('pin'); ?><span><?php echo esc_html(cf_opt('address')); ?></span></li>
            </ul>
            <?php
            $social = array_filter(['Facebook' => cf_opt('social_facebook'), 'Instagram' => cf_opt('social_instagram'), 'LinkedIn' => cf_opt('social_linkedin')]);
            if ($social) {
                echo '<ul class="social">';
                foreach ($social as $n => $u) { echo '<li><a href="' . esc_url($u) . '" rel="noopener" target="_blank">' . esc_html($n) . '<span class="sr"> (opens in a new tab)</span></a></li>'; }
                echo '</ul>';
            }
            ?>
        </div>
        <?php $cf_menu('footer_services', 'Services'); $cf_menu('footer_areas', 'Areas'); $cf_menu('footer_company', 'Company'); ?>
    </div>
    <?php $tp = trim((string) cf_opt('trustpilot_url')); $num = trim((string) cf_opt('niceic_number')); ?>
    <div class="wrap foot-accred">
        <div class="foot-badge">
            <span class="niceic-chip"><?php echo cf_niceic_logo(); ?></span>
            <span><strong>NICEIC approved contractor</strong><?php if ($num !== '') : ?><small>Enrolment no. <?php echo esc_html($num); ?></small><?php endif; ?></span>
        </div>
        <ul class="foot-trust">
            <li><?php echo cf_icon('shield'); ?> Fully insured</li>
            <li><?php echo cf_icon('clock'); ?> 24/7 call-outs</li>
            <li><?php echo cf_icon('check'); ?> 12-month warranty</li>
            <?php if ($tp !== '') : ?><li><a href="<?php echo esc_url($tp); ?>" target="_blank" rel="noopener"><?php echo cf_icon('star'); ?> Our reviews on Trustpilot<span class="sr"> (opens in a new tab)</span></a></li><?php endif; ?>
        </ul>
    </div>
    <div class="wrap foot-base">
        <p>&copy; <?php echo esc_html(gmdate('Y')); ?> <?php echo esc_html(cf_opt('company')); ?>. Company number <?php echo esc_html(cf_opt('reg_no')); ?>.</p>
        <p><button type="button" class="linklike" data-cookie-open>Cookie settings</button></p>
    </div>
</footer>

<div class="mobilebar" role="region" aria-label="Quick contact">
    <a class="btn alarm" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> Call now</a>
    <a class="btn volt" href="<?php echo esc_url(home_url('/contact/#enquiry')); ?>">Free quote</a>
</div>

<div class="cookie" id="cookie" role="dialog" aria-modal="false" aria-labelledby="cookie-h" hidden>
    <h2 id="cookie-h">Cookies</h2>
    <p>We use essential cookies to run the site. With your OK we also use analytics cookies to see which pages help people. <a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy policy</a></p>
    <div class="cookie-actions">
        <button type="button" class="btn volt btn-sm" data-cookie="all">Accept all</button>
        <button type="button" class="btn ghost-dark btn-sm" data-cookie="necessary">Essential only</button>
    </div>
</div>

<?php wp_footer(); ?>
</body>
</html>
