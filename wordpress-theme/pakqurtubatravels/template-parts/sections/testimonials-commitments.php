<?php
/**
 * Section template. Used by: testimonials:commitments.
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
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    </div>
    <div class="features features--3" data-reveal>
      <div class="feature"><span class="feature__icon"><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg></span><h3><?php pq_h(pq_f($p, 'heading')); ?></h3><p><?php pq_h(pq_f($p, 'text')); ?></p></div>
      <div class="feature"><span class="feature__icon"><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg></span><h3><?php pq_h(pq_f($p, 'heading_2')); ?></h3><p><?php pq_h(pq_f($p, 'text_2')); ?></p></div>
      <div class="feature"><span class="feature__icon"><svg class="icon" aria-hidden="true"><use href="#i-chat"/></svg></span><h3><?php pq_h(pq_f($p, 'heading_3')); ?></h3><p><?php pq_h(pq_f($p, 'text_3')); ?></p></div>
      <div class="feature"><span class="feature__icon"><svg class="icon" aria-hidden="true"><use href="#i-info"/></svg></span><h3><?php pq_h(pq_f($p, 'heading_4')); ?></h3><p><?php pq_h(pq_f($p, 'text_4')); ?></p></div>
      <div class="feature"><span class="feature__icon"><svg class="icon" aria-hidden="true"><use href="#i-users"/></svg></span><h3><?php pq_h(pq_f($p, 'heading_5')); ?></h3><p><?php pq_h(pq_f($p, 'text_5')); ?></p></div>
      <div class="feature"><span class="feature__icon"><svg class="icon" aria-hidden="true"><use href="#i-shield"/></svg></span><h3><?php pq_h(pq_f($p, 'heading_6')); ?></h3><p><?php pq_h(pq_f($p, 'text_6')); ?></p></div>
    </div>
  </div>
</section>
