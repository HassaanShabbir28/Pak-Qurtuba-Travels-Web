<?php
/**
 * Section template. Used by: home:get_quote.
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
  <div class="container enquire__inner">
    <div class="enquire__copy on-dark">
      <div class="pattern-star" aria-hidden="true"></div>
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a3']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
      <ul class="enquire__channels" role="list">
        <li>
          <a<?php pq_link_attrs(pq_f($p, 'item')); ?>><?php pq_link_title(pq_f($p, 'item')); ?></a>
        </li>
        <li>
          <a<?php pq_link_attrs(pq_f($p, 'item_2')); ?>><?php pq_link_title(pq_f($p, 'item_2')); ?></a>
        </li>
        <li>
          <a<?php pq_link_attrs(pq_f($p, 'item_3')); ?>><?php pq_link_title(pq_f($p, 'item_3')); ?></a>
        </li>
        <li>
          <span class="enquire__static"><span class="enquire__icon"><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg></span><span><?php pq_h(pq_f($p, 'text')); ?></span></span>
        </li>
      </ul>
    </div>

    <?php pq_form(pq_f($p, 'form'), ['p' => $a['a4']]); ?>
  </div>
</section>
