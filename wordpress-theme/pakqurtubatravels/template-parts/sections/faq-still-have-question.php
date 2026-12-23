<?php
/**
 * Section template. Used by: faq:still_have_question.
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
    <div class="cta-band" data-reveal>
      <div>
        <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
        <p><?php pq_h(pq_f($p, 'text')); ?></p>
      </div>
      <div class="cta-band__actions">
        <?php foreach (pq_rows(pq_f($p, 'btns')) as $i => $row) : ?>
        <a<?php if (isset($row['button_class']) && $row['button_class'] !== '') echo ' class="' . esc_attr($row['button_class']) . '"'; ?><?php pq_link_attrs($row['button']); ?>><svg<?php if (isset($row['svg_class']) && $row['svg_class'] !== '') echo ' class="' . esc_attr($row['svg_class']) . '"'; ?> aria-hidden="true"><use href="#i-<?php echo esc_attr($row['icon']); ?>"/></svg> <?php pq_link_title($row['button']); ?></a><?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
