<?php
/**
 * Section template. Used by: visa-services:note.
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
    <div class="note" data-reveal>
      <svg class="icon" aria-hidden="true"><use href="#i-info"/></svg>
      <p><?php pq_h(pq_f($p, 'text')); ?></p>
    </div>
  </div>
</section>
