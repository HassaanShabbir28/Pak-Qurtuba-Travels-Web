<?php
/**
 * Section template. Used by: family-umrah:documents, premium-hajj:documents, premium-umrah:documents, standard-hajj:documents, umrah-essentials:documents.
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
  <div class="container pk-two">
    <div data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <ul class="ticks" role="list"><?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?><li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg><?php pq_h($row['item']); ?></li><?php endforeach; ?></ul>
      <a class="arrow-link"<?php pq_link_attrs(pq_f($p, 'link')); ?>><?php pq_link_title(pq_f($p, 'link')); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
    </div>
    <div class="pk-price" data-reveal>
      <p class="pk-price__label"><?php pq_h(pq_f($p, 'price_label')); ?></p>
      <p class="pk-price__value"><?php pq_h(pq_f($p, 'price_value')); ?></p>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
      <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
      <ul class="ticks" role="list"><?php foreach (pq_rows(pq_f($p, 'items_2')) as $i => $row) : ?><li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg><?php pq_h($row['item']); ?></li><?php endforeach; ?></ul>
      <a class="btn btn--gold btn--block"<?php pq_link_attrs(pq_f($p, 'button')); ?>><?php pq_link_title(pq_f($p, 'button')); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
    </div>
  </div>
</section>
