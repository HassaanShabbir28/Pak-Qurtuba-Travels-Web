<?php
/**
 * Section template. Used by: blog:featured_guide.
 * Markup is identical to the approved static design. Content comes from ACF fields
 * named {prefix}_{field}; $a holds the section's id attributes.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
$prefix = $args['prefix'];
$p = $prefix . '_';
$a = $args['a'] ?? [];
if (!pq_section_on($prefix)) return;
?>
<section class="<?php echo esc_attr($a['a0']); ?>" aria-labelledby="<?php echo esc_attr($a['a1']); ?>">
  <div class="container">
    <h2 id="<?php echo esc_attr($a['a2']); ?>" class="visually-hidden"><?php pq_h(pq_f($p, 'title')); ?></h2>
    <article class="post-feature" data-reveal>
      <div class="post-feature__media"><?php pq_picture(pq_f($p, 'image'), ['sizes' => '(min-width: 1024px) 55vw, 100vw']); ?></div>
      <div class="post-feature__body">
        <p class="post-meta"><?php pq_h(pq_f($p, 'text')); ?></p>
        <h3 class="post-feature__title"><a<?php pq_link_attrs(pq_f($p, 'feature_title')); ?>><?php pq_link_title(pq_f($p, 'feature_title')); ?></a></h3>
        <p><?php pq_h(pq_f($p, 'text_2')); ?></p>
        <a class="arrow-link" aria-hidden="true" tabindex="-1"<?php pq_link_attrs(pq_f($p, 'link')); ?>><?php pq_link_title(pq_f($p, 'link')); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
      </div>
    </article>
  </div>
</section>
