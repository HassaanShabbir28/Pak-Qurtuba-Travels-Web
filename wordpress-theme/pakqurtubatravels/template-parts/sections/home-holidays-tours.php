<?php
/**
 * Section template. Used by: home:holidays_tours.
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
    <div class="section-head section-head--split">
      <div>
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      </div>
      <div>
        <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
        <a class="arrow-link"<?php pq_link_attrs(pq_f($p, 'link')); ?>><?php pq_link_title(pq_f($p, 'link')); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
      </div>
    </div>

    <div class="mosaic">
      <?php foreach (pq_rows(pq_f($p, 'tiles')) as $i => $row) : ?>
      <a<?php if (isset($row['link_class']) && $row['link_class'] !== '') echo ' class="' . esc_attr($row['link_class']) . '"'; ?> data-reveal<?php pq_link_attrs($row['link']); ?><?php if (isset($row['link_style']) && $row['link_style'] !== '') echo ' style="' . esc_attr($row['link_style']) . '"'; ?>>
        <?php pq_picture($row['image'], ['sizes' => $row['image_sizes']]); ?>
        <span class="tile__body"><span class="tile__country"><?php pq_h($row['country']); ?></span><span class="tile__name"><?php pq_h($row['name']); ?></span><span class="tile__meta"><?php pq_h($row['tile_meta']); ?></span></span>
      </a><?php endforeach; ?>
    </div>
  </div>
</section>
