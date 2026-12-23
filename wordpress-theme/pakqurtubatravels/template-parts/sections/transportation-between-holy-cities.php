<?php
/**
 * Section template. Used by: transportation:between_holy_cities.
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
    <div class="split" data-reveal>
      <div class="split__media">
        <?php pq_picture(pq_f($p, 'image'), ['sizes' => '(min-width: 1024px) 50vw, 100vw']); ?>
      </div>
      <div class="split__body">
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
        <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text')); ?></p>
        <h3><?php pq_h(pq_f($p, 'heading_2')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text_2')); ?></p>
        <h3><?php pq_h(pq_f($p, 'heading_3')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text_3')); ?></p>
      </div>
    </div>
  </div>
</section>
