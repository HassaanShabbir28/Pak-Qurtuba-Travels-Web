<?php
/**
 * Section template. Used by: faq:read_more.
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
    <div class="section-head section-head--center" data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
    </div>
    <ul class="faq-links" role="list" data-reveal>
      <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
      <li><a class="arrow-link"<?php pq_link_attrs($row['link']); ?>><?php pq_link_title($row['link']); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a></li><?php endforeach; ?>
    </ul>
  </div>
</section>
