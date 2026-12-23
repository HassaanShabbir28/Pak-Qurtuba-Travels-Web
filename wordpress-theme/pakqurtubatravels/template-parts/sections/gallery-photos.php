<?php
/**
 * Section template. Used by: gallery:photos.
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
    <div class="gal">
      <fieldset class="gal__filters">
        <legend class="visually-hidden"><?php pq_h(pq_f($p, 'legend')); ?></legend>
        <label><input type="radio" name="gal-filter" value="all" checked><span><?php pq_h(pq_f($p, 'text')); ?></span></label>
        <label><input type="radio" name="gal-filter" value="pilgrimage"><span><?php pq_h(pq_f($p, 'text_2')); ?></span></label>
        <label><input type="radio" name="gal-filter" value="holidays"><span><?php pq_h(pq_f($p, 'text_3')); ?></span></label>
        <label><input type="radio" name="gal-filter" value="pakistan"><span><?php pq_h(pq_f($p, 'text_4')); ?></span></label>
        <label><input type="radio" name="gal-filter" value="services"><span><?php pq_h(pq_f($p, 'text_5')); ?></span></label>
      </fieldset>
      <ul class="gal__grid" role="list">
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <li<?php if (isset($row['gal_item_class']) && $row['gal_item_class'] !== '') echo ' class="' . esc_attr($row['gal_item_class']) . '"'; ?><?php if (isset($row['gal_item_cat']) && $row['gal_item_cat'] !== '') echo ' data-cat="' . esc_attr($row['gal_item_cat']) . '"'; ?>><figure><?php pq_picture($row['image'], ['sizes' => $row['image_sizes']]); ?><figcaption><?php pq_h($row['caption']); ?></figcaption></figure></li><?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>
