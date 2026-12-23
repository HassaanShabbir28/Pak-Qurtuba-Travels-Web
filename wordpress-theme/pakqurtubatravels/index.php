<?php
/**
 * Fallback template (archives and search). Lists posts as guide cards.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
?>
<section class="page-hero">
  <div class="container page-hero__inner">
    <?php pq_breadcrumbs(); ?>
    <h1><?php echo esc_html(is_search() ? sprintf('Search results for "%s"', get_search_query()) : wp_strip_all_tags(get_the_archive_title() ?: get_bloginfo('name'))); ?></h1>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if (have_posts()) : ?>
      <div class="card-grid">
        <?php while (have_posts()) : the_post(); ?>
          <article class="card" data-reveal>
            <?php if (has_post_thumbnail()) : ?><div class="card__media"><?php pq_picture(get_post_thumbnail_id(), ['sizes' => '(min-width: 1024px) 33vw, 100vw']); ?></div><?php endif; ?>
            <div class="card__body">
              <p class="card__kicker"><?php echo esc_html(get_the_date()); ?></p>
              <h2 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
              <p><?php echo esc_html(get_the_excerpt()); ?></p>
            </div>
          </article>
        <?php endwhile; ?>
      </div>
      <?php the_posts_pagination(); ?>
    <?php else : ?>
      <p class="lead">Nothing found. Try the menu above or contact our team on WhatsApp.</p>
    <?php endif; ?>
  </div>
</section>
<?php
get_footer();
