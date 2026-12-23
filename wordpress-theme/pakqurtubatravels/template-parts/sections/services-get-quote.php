<?php
/**
 * Section template. Used by: services:get_quote.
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
<section class="<?php echo esc_attr($a['a0']); ?>" id="<?php echo esc_attr($a['a1']); ?>" aria-labelledby="<?php echo esc_attr($a['a2']); ?>">
  <div class="container about-enquiry">
    <div class="about-enquiry__copy">
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a3']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
      <ul class="contact-lines" role="list">
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <li><a<?php pq_link_attrs($row['item']); ?>><svg<?php if (isset($row['svg_class']) && $row['svg_class'] !== '') echo ' class="' . esc_attr($row['svg_class']) . '"'; ?> aria-hidden="true"><use href="#i-<?php echo esc_attr($row['icon']); ?>"/></svg><?php pq_link_title($row['item']); ?></a></li><?php endforeach; ?>
      </ul>
    </div>
    <?php pq_form(pq_f($p, 'form'), ['p' => $a['a4'], 'subject' => pq_f($p, 'form_subject')]); ?>
  </div>
</section>
