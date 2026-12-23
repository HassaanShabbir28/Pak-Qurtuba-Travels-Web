<?php
/**
 * Section template. Used by: home:flights.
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
  <div class="container container--wide routes__inner">
    <div class="routes__copy">
      <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
      <ul class="route-list" role="list" data-route-list>
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <li><button type="button"<?php if (isset($row['label_route']) && $row['label_route'] !== '') echo ' data-route="' . esc_attr($row['label_route']) . '"'; ?>><span class="route-list__codes"><?php pq_h($row['codes']); ?></span><span class="route-list__name"><?php pq_h($row['name']); ?></span></button></li><?php endforeach; ?>
      </ul>
      <p class="routes__note"><svg class="icon" aria-hidden="true"><use href="#i-info"/></svg><?php pq_h(pq_f($p, 'routes_note')); ?></p>
      <div class="routes__actions">
        <?php foreach (pq_rows(pq_f($p, 'btns')) as $i => $row) : ?>
        <a<?php if (isset($row['button_class']) && $row['button_class'] !== '') echo ' class="' . esc_attr($row['button_class']) . '"'; ?><?php pq_link_attrs($row['button']); ?>><?php pq_link_title($row['button']); ?></a><?php endforeach; ?>
      </div>
    </div>
    <div class="routes__map" data-module="route-map">
      <canvas aria-label="Map of popular flight routes between Pakistan, Saudi Arabia, the Gulf, Turkey, the UK, the US and Malaysia" role="img"></canvas>
    </div>
  </div>
</section>
