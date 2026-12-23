<?php
/**
 * Section template. Used by: contact:hero.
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
<section class="<?php echo esc_attr($a['a0']); ?>">
  <div class="page-hero__media"><?php pq_picture(pq_f($p, 'image'), ['sizes' => '100vw', 'loading' => 'eager', 'fetchpriority' => 'high']); ?></div>
  <div class="container page-hero__inner">
    <?php pq_breadcrumbs(); ?>
    <h1><?php pq_h(pq_f($p, 'title')); ?></h1>
    <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    <div class="page-hero__actions">
      <?php foreach (pq_rows(pq_f($p, 'btns')) as $i => $row) : ?>
      <a<?php if (isset($row['button_class']) && $row['button_class'] !== '') echo ' class="' . esc_attr($row['button_class']) . '"'; ?><?php pq_link_attrs($row['button']); ?>><svg<?php if (isset($row['svg_class']) && $row['svg_class'] !== '') echo ' class="' . esc_attr($row['svg_class']) . '"'; ?> aria-hidden="true"><use href="#i-<?php echo esc_attr($row['icon']); ?>"/></svg> <?php pq_link_title($row['button']); ?></a><?php endforeach; ?>
    </div>
  </div>
</section>
