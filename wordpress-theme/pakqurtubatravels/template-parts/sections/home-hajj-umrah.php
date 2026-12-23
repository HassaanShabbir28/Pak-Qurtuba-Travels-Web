<?php
/**
 * Section template. Used by: home:hajj_umrah.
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
  <div class="pattern-star" aria-hidden="true"></div>
  <div class="container">
    <div class="section-head section-head--split">
      <div>
        <p class="eyebrow"><?php pq_h(pq_f($p, 'eyebrow')); ?></p>
        <h2 id="<?php echo esc_attr($a['a2']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
      </div>
      <div class="packages__intro">
        <p class="lead"><?php pq_h(pq_f($p, 'intro')); ?></p>
      </div>
    </div>

    <div class="tabs tabs--pill packages__tabs" data-tabs data-module="tabs">
      <div class="tabs__list" role="tablist" aria-label="Package type">
        <?php foreach (pq_rows(pq_f($p, 'tabs')) as $i => $row) : ?>
        <button class="tab" type="button" role="tab"<?php if (isset($row['label_id']) && $row['label_id'] !== '') echo ' id="' . esc_attr($row['label_id']) . '"'; ?><?php if (isset($row['label_aria_controls']) && $row['label_aria_controls'] !== '') echo ' aria-controls="' . esc_attr($row['label_aria_controls']) . '"'; ?><?php if (isset($row['label_aria_selected']) && $row['label_aria_selected'] !== '') echo ' aria-selected="' . esc_attr($row['label_aria_selected']) . '"'; ?><?php if (isset($row['label_tabindex']) && $row['label_tabindex'] !== '') echo ' tabindex="' . esc_attr($row['label_tabindex']) . '"'; ?>><?php pq_h($row['label']); ?></button><?php endforeach; ?>
      </div>

      <div class="tab-panel" role="tabpanel" id="<?php echo esc_attr($a['a3']); ?>" aria-labelledby="<?php echo esc_attr($a['a4']); ?>">
        <div class="pkg-grid">

          <?php foreach (pq_rows(pq_f($p, 'pkgs')) as $i => $row) : ?>

          <article<?php if (isset($row['article_class']) && $row['article_class'] !== '') echo ' class="' . esc_attr($row['article_class']) . '"'; ?> data-reveal<?php if (isset($row['article_style']) && $row['article_style'] !== '') echo ' style="' . esc_attr($row['article_style']) . '"'; ?>>
            <div class="pkg__media">
              <?php pq_picture($row['image'], ['sizes' => '(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw']); ?>
            </div>
            <div class="pkg__body">
              <p class="pkg__kicker"><?php pq_h($row['kicker']); ?></p>
              <h3 class="pkg__title"><?php pq_h($row['pkg_title']); ?></h3>
              <div class="pkg__split"<?php if (isset($row['split_aria_label']) && $row['split_aria_label'] !== '') echo ' aria-label="' . esc_attr($row['split_aria_label']) . '"'; ?>>
              <?php foreach (pq_rows($row['items']) as $i2 => $row2) : ?>
              <span<?php if (isset($row2['text_style']) && $row2['text_style'] !== '') echo ' style="' . esc_attr($row2['text_style']) . '"'; ?>><?php pq_h($row2['text']); ?></span><?php endforeach; ?>
              </div>
              <ul class="pkg__list" role="list">
                <?php foreach (pq_rows($row['items_2']) as $i2 => $row2) : ?>
                <li><svg class="icon" aria-hidden="true"><use href="#i-<?php echo esc_attr($row2['icon']); ?>"/></svg><?php pq_h($row2['item']); ?></li><?php endforeach; ?>
              </ul>
              <div class="pkg__foot">
                <p class="pkg__price"><?php pq_h($row['price']); ?></p>
                <a<?php if (isset($row['button_class']) && $row['button_class'] !== '') echo ' class="' . esc_attr($row['button_class']) . '"'; ?><?php pq_link_attrs($row['button']); ?>><?php pq_link_title($row['button']); ?></a>
              </div>
            </div>
          </article><?php endforeach; ?>
        </div>
      </div>

      <div class="tab-panel" role="tabpanel" id="<?php echo esc_attr($a['a5']); ?>" aria-labelledby="<?php echo esc_attr($a['a6']); ?>" hidden>
        <div class="hajj-panel">
          <div class="hajj-panel__intro">
            <h3><?php pq_h(pq_f($p, 'heading')); ?></h3>
            <p><?php pq_h(pq_f($p, 'text')); ?></p>
            <ul class="check-list" role="list">
              <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
              <li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg><?php pq_h($row['item']); ?></li><?php endforeach; ?>
            </ul>
            <a class="btn btn--gold"<?php pq_link_attrs(pq_f($p, 'button')); ?>><?php pq_link_title(pq_f($p, 'button')); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
          </div>
          <div class="hajj-panel__cards">
            <?php foreach (pq_rows(pq_f($p, 'opts')) as $i => $row) : ?>
            <article class="hajj-opt">
              <h4><?php pq_h($row['subheading']); ?></h4>
              <p><?php pq_h($row['text']); ?></p>
              <a class="arrow-link"<?php pq_link_attrs($row['link']); ?>><?php pq_link_title($row['link']); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
            </article><?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="packages__foot">
      <p><?php pq_h(pq_f($p, 'text_2')); ?></p>
      <a class="arrow-link"<?php pq_link_attrs(pq_f($p, 'link')); ?>><?php pq_link_title(pq_f($p, 'link')); ?> <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
    </div>
  </div>
</section>
