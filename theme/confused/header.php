<?php
/**
 * Site header.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
?><!doctype html>
<!-- abdullah fayyaz -->
<html <?php language_attributes(); ?> class="no-js">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to main content</a>
<div class="progress" id="progress" aria-hidden="true"><i></i></div>

<header class="site-header" id="site-header">
    <div class="wrap bar">
        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(cf_opt('trading_name')); ?> home">
            <?php echo cf_logo('brand-img'); ?>
        </a>

        <nav class="primary" id="primary-nav" aria-label="Main">
            <?php
            wp_nav_menu([
                'theme_location' => 'primary', 'container' => false, 'menu_class' => 'menu', 'items_wrap' => '<ul class="%2$s">%3$s</ul>',
                'walker' => new CF_Walker_Nav(), 'fallback_cb' => false, 'depth' => 2,
            ]);
            ?>
            <div class="nav-actions">
                <a class="btn alarm" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>"><?php echo cf_icon('phone'); ?> <span>Call <?php echo esc_html(cf_phone()); ?></span></a>
                <a class="btn volt" href="<?php echo esc_url(home_url('/contact/#enquiry')); ?>">Free quote</a>
            </div>
        </nav>

        <div class="head-cta">
            <a class="head-phone" href="<?php echo esc_attr('tel:' . cf_phone_href()); ?>" aria-label="Call <?php echo esc_attr(cf_phone()); ?>">
                <?php echo cf_icon('phone'); ?><span><?php echo esc_html(cf_phone()); ?></span>
            </a>
            <a class="btn volt btn-sm" href="<?php echo esc_url(home_url('/contact/#enquiry')); ?>">Free quote</a>
        </div>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav">
            <span class="ic-open"><?php echo cf_icon('menu'); ?></span>
            <span class="ic-close"><?php echo cf_icon('close'); ?></span>
            <span class="sr">Menu</span>
        </button>
    </div>
</header>

<main id="main" tabindex="-1">
