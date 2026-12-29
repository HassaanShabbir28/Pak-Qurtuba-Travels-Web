<?php
/**
 * Homepage campaign popup (Theme Options > Ramadan Promotional Popup). Opened by assets/wp/popup.js.
 */
defined('ABSPATH') || exit;
$imgs = array_map('intval', (array) get_field('popup_images', 'option'));
$b1 = get_field('popup_button', 'option') ?: ['url' => '/umrah-packages/#ramadan-2027', 'title' => 'View Ramadan Packages', 'target' => ''];
$b2 = get_field('popup_button_2', 'option') ?: ['url' => pq_calc_url(), 'title' => 'Calculate Package Estimate', 'target' => ''];
$cfg = ['delay' => (int) pq_opt('popup_delay', 3), 'freq' => (string) pq_opt('popup_frequency', 'session'), 'key' => 'pq_popup_' . substr(md5(implode(',', $imgs) . get_field('popup_start', 'option')), 0, 8)];
?>
<dialog class="pqc-popup" id="pqc-popup" tabindex="-1" autofocus aria-labelledby="pqc-popup-title" data-config="<?php echo esc_attr(wp_json_encode($cfg)); ?>">
  <div class="pqc-popup__box">
    <h2 class="visually-hidden" id="pqc-popup-title"><?php echo esc_html(pq_opt('popup_title', 'Ramadan Umrah Packages 2027')); ?></h2>
    <button class="pqc-popup__close" type="button" data-popup-close aria-label="Close"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button>
    <div class="pqc-popup__slides"<?php echo count($imgs) > 1 ? ' data-slides' : ''; ?>>
      <?php foreach ($imgs as $i => $id) : $m = wp_get_attachment_metadata($id); if (!$m) continue; ?>
        <img class="pqc-popup__img<?php echo $i ? '' : ' is-on'; ?>" data-src="<?php echo esc_url(wp_get_attachment_image_url($id, 'full')); ?>" data-srcset="<?php echo esc_attr((string) wp_get_attachment_image_srcset($id, 'full')); ?>" sizes="(min-width: 900px) 640px, 92vw" width="<?php echo (int) $m['width']; ?>" height="<?php echo (int) $m['height']; ?>" alt="<?php echo esc_attr(get_post_meta($id, '_wp_attachment_image_alt', true)); ?>" decoding="async">
      <?php endforeach; ?>
    </div>
    <?php if (count($imgs) > 1) : ?>
    <div class="pqc-popup__nav"><button type="button" data-slide="-1" aria-label="Previous image"><svg class="icon" aria-hidden="true"><use href="#i-chevron-left"/></svg></button><button type="button" data-slide="1" aria-label="Next image"><svg class="icon" aria-hidden="true"><use href="#i-chevron-right"/></svg></button></div>
    <?php endif; ?>
    <div class="pqc-popup__actions">
      <a class="btn btn--light"<?php pq_link_attrs($b1); ?>><?php pq_link_title($b1); ?></a>
      <a class="btn btn--gold"<?php pq_link_attrs($b2); ?>><?php pq_link_title($b2); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
    </div>
  </div>
</dialog>
