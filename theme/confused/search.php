<?php
/**
 * Search results.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
get_header();
cf_part('page-hero', ['eyebrow' => 'Search', 'title' => 'Results for "' . get_search_query() . '"']);
?>
<section class="pad">
    <div class="wrap narrow">
        <?php get_search_form(); ?>
        <?php if (have_posts()) : ?>
            <ul class="results">
                <?php while (have_posts()) : the_post(); ?>
                    <li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><p><?php echo esc_html(wp_strip_all_tags(cf_summary(get_the_ID(), 24))); ?></p></li>
                <?php endwhile; ?>
            </ul>
            <?php the_posts_pagination(); ?>
        <?php else : ?>
            <p class="mt">No results. Try a different word, or <a href="<?php echo esc_url(home_url('/contact/')); ?>">contact us</a>.</p>
        <?php endif; ?>
    </div>
</section>
<?php get_footer();
