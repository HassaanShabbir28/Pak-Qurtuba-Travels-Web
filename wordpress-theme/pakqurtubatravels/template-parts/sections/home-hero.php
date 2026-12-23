<?php
/**
 * Section template. Used by: home:hero.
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
<section class="<?php echo esc_attr($a['a0']); ?>" aria-labelledby="<?php echo esc_attr($a['a1']); ?>" data-module="hero">
  <div class="hero__media" aria-hidden="true">
    <?php foreach (pq_rows(pq_f($p, 'slides')) as $i => $row) : ?>
    <div<?php if (isset($row['slide_class']) && $row['slide_class'] !== '') echo ' class="' . esc_attr($row['slide_class']) . '"'; ?><?php if (isset($row['slide_caption']) && $row['slide_caption'] !== '') echo ' data-caption="' . esc_attr($row['slide_caption']) . '"'; ?>>
      <?php pq_picture($row['image'], ['alt' => '', 'sizes' => '100vw', 'loading' => $row['image_loading'], 'fetchpriority' => $row['image_fetchpriority']]); ?>
    </div><?php endforeach; ?>
  </div>
  <div class="hero__shade" aria-hidden="true"></div>

  <div class="container container--wide hero__inner">
    <div class="hero__copy">
      <p class="eyebrow eyebrow--light"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
      <h1 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h1>
      <p class="hero__lead"><?php pq_h(pq_f($p, 'lead')); ?></p>
      <div class="hero__actions">
        <a class="btn btn--gold btn--lg"<?php pq_link_attrs(pq_f($p, 'button')); ?>><?php pq_link_title(pq_f($p, 'button')); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        <a class="btn btn--ghost-light btn--lg"<?php pq_link_attrs(pq_f($p, 'button_2')); ?>><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg><?php pq_link_title(pq_f($p, 'button_2')); ?></a>
      </div>
      <ul class="hero__points" role="list">
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg><?php pq_h($row['item']); ?></li><?php endforeach; ?>
      </ul>
    </div>

    <div class="quote-card" id="<?php echo esc_attr($a['a3']); ?>" data-float-clear>
      <div class="quote-card__head">
        <h2 class="quote-card__title"><?php pq_h(pq_f($p, 'title_2')); ?></h2>
      </div>
      <?php pq_form(pq_f($p, 'form')); ?>
      <datalist id="<?php echo esc_attr($a['a4']); ?>">
      <?php foreach (pq_rows(pq_f($p, 'items_2')) as $i => $row) : ?>
      <option<?php if (isset($row['option_value']) && $row['option_value'] !== '') echo ' value="' . esc_attr($row['option_value']) . '"'; ?>></option><?php endforeach; ?>
      </datalist>
      <datalist id="<?php echo esc_attr($a['a5']); ?>">
      <?php foreach (pq_rows(pq_f($p, 'items_3')) as $i => $row) : ?>
      <option<?php if (isset($row['option_value']) && $row['option_value'] !== '') echo ' value="' . esc_attr($row['option_value']) . '"'; ?>></option><?php endforeach; ?>
      </datalist>
    </div>
  </div>

  <div class="hero__caption container container--wide" aria-hidden="true">
    <span class="hero__caption-text"><?php pq_h(pq_f($p, 'caption_text')); ?></span>
    <span class="hero__progress"><i></i><i></i><i></i></span>
  </div>
</section>
