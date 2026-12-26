<?php
/**
 * Fallback template and blog index (Advice).
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
$blog_id = (int) get_option('page_for_posts');
cf_part('page-hero', [
    'eyebrow' => 'Advice',
    'title'   => $blog_id ? cf_meta($blog_id, 'h1', get_the_title($blog_id)) : 'Advice and news',
    'lead'    => $blog_id ? cf_meta($blog_id, 'lead') : '',
]);
?>
<section class="pad">
    <div class="wrap">
        <?php if (have_posts()) : ?>
            <div class="cards">
                <?php while (have_posts()) : the_post();
                    cf_part('card', ['card_post' => get_post(), 'kicker' => get_the_date(), 'cta' => 'Read the article']);
                endwhile; ?>
            </div>
            <?php the_posts_pagination(['mid_size' => 1, 'prev_text' => 'Newer', 'next_text' => 'Older']); ?>
        <?php else : ?>
            <p>Nothing here yet.</p>
        <?php endif; ?>
    </div>
</section>
<?php
cf_part('sections', ['section' => 'cta']);
get_footer();
