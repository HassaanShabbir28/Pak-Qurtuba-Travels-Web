<?php
/**
 * Section template. Used by: home:arrange.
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

    <div class="sx" data-module="services-index">
      <ol class="sx__list" role="list">
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <li<?php if (isset($row['sx_item_class']) && $row['sx_item_class'] !== '') echo ' class="' . esc_attr($row['sx_item_class']) . '"'; ?><?php if (isset($row['sx_item_image']) && $row['sx_item_image'] !== '') echo ' data-image="' . esc_attr($row['sx_item_image']) . '"'; ?><?php if (isset($row['sx_item_id']) && $row['sx_item_id'] !== '') echo ' id="' . esc_attr($row['sx_item_id']) . '"'; ?>>
          <a class="sx__link"<?php pq_link_attrs($row['sx_link']); ?>>
            <?php pq_link_title($row['sx_link']); ?>
            <svg class="icon sx__arrow" aria-hidden="true"><use href="#i-arrow-up-right"/></svg>
          </a>
          <p class="sx__desc"><?php pq_h($row['sx_desc']); ?></p>
        </li><?php endforeach; ?>
      </ol>

      <div class="sx__media" aria-hidden="true">
        <div class="sx__img is-active" id="<?php echo esc_attr($a['a3']); ?>"><?php pq_picture(pq_f($p, 'image'), ['alt' => '', 'sizes' => '(min-width: 1024px) 520px, 100vw']); ?></div>
        <div class="sx__img" id="<?php echo esc_attr($a['a4']); ?>"><?php pq_picture(pq_f($p, 'image_2'), ['alt' => '', 'sizes' => '(min-width: 1024px) 520px, 100vw']); ?></div>
        <div class="sx__img" id="<?php echo esc_attr($a['a5']); ?>"><?php pq_picture(pq_f($p, 'image_3'), ['alt' => '', 'sizes' => '(min-width: 1024px) 520px, 100vw']); ?></div>
        <div class="sx__img" id="<?php echo esc_attr($a['a6']); ?>"><?php pq_picture(pq_f($p, 'image_4'), ['alt' => '', 'sizes' => '(min-width: 1024px) 520px, 100vw']); ?></div>
        <div class="sx__img" id="<?php echo esc_attr($a['a7']); ?>"><?php pq_picture(pq_f($p, 'image_5'), ['alt' => '', 'sizes' => '(min-width: 1024px) 520px, 100vw']); ?></div>
        <div class="sx__img" id="<?php echo esc_attr($a['a8']); ?>"><?php pq_picture(pq_f($p, 'image_6'), ['alt' => '', 'sizes' => '(min-width: 1024px) 520px, 100vw']); ?></div>
        <div class="sx__img" id="<?php echo esc_attr($a['a9']); ?>"><?php pq_picture(pq_f($p, 'image_7'), ['alt' => '', 'sizes' => '(min-width: 1024px) 520px, 100vw']); ?></div>
        <div class="sx__img" id="<?php echo esc_attr($a['a10']); ?>"><?php pq_picture(pq_f($p, 'image_8'), ['alt' => '', 'sizes' => '(min-width: 1024px) 520px, 100vw']); ?></div>
        <div class="sx__img" id="<?php echo esc_attr($a['a11']); ?>"><?php pq_picture(pq_f($p, 'image_9'), ['alt' => '', 'sizes' => '(min-width: 1024px) 520px, 100vw']); ?></div>
        <div class="sx__badge">
          <svg class="icon" aria-hidden="true"><use href="#i-headset"/></svg>
          <span><?php pq_h(pq_f($p, 'badge')); ?></span>
        </div>
      </div>
    </div>
  </div>
</section>
