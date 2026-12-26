<?php
/**
 * Generic card for a post/page. Vars: $card_post (WP_Post), $kicker (string, optional), $cta (string)
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
$pid = $card_post->ID;
$img = get_post_thumbnail_id($pid);
?>
<article class="card reveal">
    <?php if ($img) : ?>
        <a class="card-img" href="<?php echo esc_url(get_permalink($pid)); ?>" tabindex="-1" aria-hidden="true"><?php echo cf_img($img, 'cf-card', ['alt' => '']); ?></a>
    <?php endif; ?>
    <div class="card-body">
        <?php if (!empty($kicker)) : ?><p class="kicker"><?php echo esc_html($kicker); ?></p><?php endif; ?>
        <h3><a href="<?php echo esc_url(get_permalink($pid)); ?>"><?php echo esc_html(get_the_title($pid)); ?></a></h3>
        <p><?php echo esc_html(wp_strip_all_tags(cf_summary($pid, 24))); ?></p>
        <a class="more" href="<?php echo esc_url(get_permalink($pid)); ?>"><?php echo esc_html($cta ?? 'Read more'); ?> <?php echo cf_icon('arrow'); ?><span class="sr"> about <?php echo esc_html(get_the_title($pid)); ?></span></a>
    </div>
</article>
