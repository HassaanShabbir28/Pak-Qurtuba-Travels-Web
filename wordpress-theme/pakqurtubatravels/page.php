<?php
/**
 * Default page template, for new simple pages added in the dashboard.
 * The site's designed pages use the templates in /templates.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
	?>
<section class="page-hero">
  <?php if (has_post_thumbnail()) : ?><div class="page-hero__media"><?php pq_picture(get_post_thumbnail_id(), ['sizes' => '100vw', 'loading' => 'eager', 'fetchpriority' => 'high']); ?></div><?php endif; ?>
  <div class="container page-hero__inner">
    <?php pq_breadcrumbs(); ?>
    <h1><?php the_title(); ?></h1>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="prose"><?php the_content(); ?></div>
  </div>
</section>
	<?php
endwhile;
get_footer();
