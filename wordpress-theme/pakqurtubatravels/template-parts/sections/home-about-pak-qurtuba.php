<?php
/**
 * Section template. Used by: home:about_pak_qurtuba.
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
  <div class="container story__inner">
    <div class="story__year" aria-hidden="true"><?php pq_h(pq_f($p, 'year')); ?></div>
    <div class="story__copy">
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
      <a class="arrow-link"<?php pq_link_attrs(pq_f($p, 'link')); ?>><?php pq_link_title(pq_f($p, 'link')); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
    </div>
    <ul class="story__values" role="list">
      <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
      <li data-reveal<?php if (isset($row['item_style']) && $row['item_style'] !== '') echo ' style="' . esc_attr($row['item_style']) . '"'; ?>>
        <svg class="icon" aria-hidden="true"><use href="#i-<?php echo esc_attr($row['icon']); ?>"/></svg>
        <h3><?php pq_h($row['heading']); ?></h3>
        <p><?php pq_h($row['text']); ?></p>
      </li><?php endforeach; ?>
    </ul>
  </div>
</section>
