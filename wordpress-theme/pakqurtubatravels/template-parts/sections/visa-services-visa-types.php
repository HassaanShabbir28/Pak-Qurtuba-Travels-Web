<?php
/**
 * Section template. Used by: visa-services:visa_types.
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
  <div class="container">
    <div class="section-head section-head--split" data-reveal>
      <div>
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2><?php pq_h(pq_f($p, 'title')); ?></h2>
      </div>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
    </div>
    <div class="visa-grid" data-reveal>
      <article class="visa-type"><svg class="icon" aria-hidden="true"><use href="#i-kaaba"/></svg><h3><?php pq_h(pq_f($p, 'heading')); ?></h3><p><?php pq_h(pq_f($p, 'text')); ?></p></article>
      <article class="visa-type"><svg class="icon" aria-hidden="true"><use href="#i-passport"/></svg><h3><?php pq_h(pq_f($p, 'heading_2')); ?></h3><p><?php pq_h(pq_f($p, 'text_2')); ?></p></article>
      <article class="visa-type"><svg class="icon" aria-hidden="true"><use href="#i-passport"/></svg><h3><?php pq_h(pq_f($p, 'heading_3')); ?></h3><p><?php pq_h(pq_f($p, 'text_3')); ?></p></article>
      <article class="visa-type"><svg class="icon" aria-hidden="true"><use href="#i-passport"/></svg><h3><?php pq_h(pq_f($p, 'heading_4')); ?></h3><p><?php pq_h(pq_f($p, 'text_4')); ?></p></article>
      <article class="visa-type"><svg class="icon" aria-hidden="true"><use href="#i-passport"/></svg><h3><?php pq_h(pq_f($p, 'heading_5')); ?></h3><p><?php pq_h(pq_f($p, 'text_5')); ?></p></article>
      <article class="visa-type"><svg class="icon" aria-hidden="true"><use href="#i-passport"/></svg><h3><?php pq_h(pq_f($p, 'heading_6')); ?></h3><p><?php pq_h(pq_f($p, 'text_6')); ?></p></article>
      <article class="visa-type"><svg class="icon" aria-hidden="true"><use href="#i-passport"/></svg><h3><?php pq_h(pq_f($p, 'heading_7')); ?></h3><p><?php pq_h(pq_f($p, 'text_7')); ?></p></article>
      <article class="visa-type"><svg class="icon" aria-hidden="true"><use href="#i-passport"/></svg><h3><?php pq_h(pq_f($p, 'heading_8')); ?></h3><p><?php pq_h(pq_f($p, 'text_8')); ?></p></article>
      <article class="visa-type"><svg class="icon" aria-hidden="true"><use href="#i-globe"/></svg><h3><?php pq_h(pq_f($p, 'heading_9')); ?></h3><p><?php pq_h(pq_f($p, 'text_9')); ?></p></article>
    </div>
  </div>
</section>
