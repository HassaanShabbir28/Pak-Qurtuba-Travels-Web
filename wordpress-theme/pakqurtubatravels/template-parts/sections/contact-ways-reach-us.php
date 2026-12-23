<?php
/**
 * Section template. Used by: contact:ways_reach_us.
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
    <div class="section-head" data-reveal>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
    </div>
    <ul class="contact-options" role="list">
      <li class="contact-option" data-reveal>
        <span class="contact-option__icon"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg></span>
        <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text')); ?></p>
        <a class="contact-option__value"<?php pq_link_attrs(pq_f($p, 'option_value')); ?>><?php pq_link_title(pq_f($p, 'option_value')); ?></a>
      </li>
      <li class="contact-option" data-reveal style="--reveal-delay:60ms">
        <span class="contact-option__icon"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg></span>
        <h3><?php pq_h(pq_f($p, 'heading_2')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text_2')); ?></p>
        <a class="contact-option__value"<?php pq_link_attrs(pq_f($p, 'option_value_2')); ?>><?php pq_link_title(pq_f($p, 'option_value_2')); ?></a>
      </li>
      <li class="contact-option" data-reveal style="--reveal-delay:120ms">
        <span class="contact-option__icon"><svg class="icon" aria-hidden="true"><use href="#i-mail"/></svg></span>
        <h3><?php pq_h(pq_f($p, 'heading_3')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text_3')); ?></p>
        <a class="contact-option__value"<?php pq_link_attrs(pq_f($p, 'option_value_3')); ?>><?php pq_link_title(pq_f($p, 'option_value_3')); ?></a>
      </li>
      <li class="contact-option" data-reveal style="--reveal-delay:180ms">
        <span class="contact-option__icon"><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg></span>
        <h3><?php pq_h(pq_f($p, 'heading_4')); ?></h3>
        <p><?php pq_h(pq_f($p, 'text_4')); ?></p>
        <span class="contact-option__value"><?php pq_h(pq_f($p, 'option_value_4')); ?></span>
      </li>
    </ul>
  </div>
</section>
