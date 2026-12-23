<?php
/**
 * Section template. Used by: faq:browse_by_topic.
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
  <div class="container faq-page">
    <nav class="faq-jump" aria-labelledby="<?php echo esc_attr($a['a2']); ?>">
      <h2 id="<?php echo esc_attr($a['a3']); ?>" class="faq-jump__title"><?php pq_h(pq_f($p, 'jump_title')); ?></h2>
      <ul role="list">
        <?php foreach (pq_rows(pq_f($p, 'items')) as $i => $row) : ?>
        <li><a<?php pq_link_attrs($row['item']); ?>><?php pq_link_title($row['item']); ?></a></li><?php endforeach; ?>
      </ul>
    </nav>

    <div class="faq-groups">
      <section class="faq-group" id="<?php echo esc_attr($a['a4']); ?>" aria-labelledby="<?php echo esc_attr($a['a5']); ?>" data-reveal>
        <h2 id="<?php echo esc_attr($a['a6']); ?>"><?php pq_h(pq_f($p, 'title')); ?></h2>
        <div class="accordion">
          <?php foreach (pq_rows(pq_f($p, 'items_2')) as $i => $row) : ?>
          <details class="accordion__item" name="faq-booking"><summary><?php pq_h($row['question']); ?></summary><div class="accordion__body"><p><?php pq_h($row['accordion_body']); ?></p></div></details><?php endforeach; ?>
        </div>
      </section>

      <section class="faq-group" id="<?php echo esc_attr($a['a7']); ?>" aria-labelledby="<?php echo esc_attr($a['a8']); ?>" data-reveal>
        <h2 id="<?php echo esc_attr($a['a9']); ?>"><?php pq_h(pq_f($p, 'title_2')); ?></h2>
        <div class="accordion">
          <?php foreach (pq_rows(pq_f($p, 'items_3')) as $i => $row) : ?>
          <details class="accordion__item" name="faq-umrah"><summary><?php pq_h($row['question']); ?></summary><div class="accordion__body"><p><?php pq_h($row['accordion_body']); ?></p></div></details><?php endforeach; ?>
        </div>
      </section>

      <section class="faq-group" id="<?php echo esc_attr($a['a10']); ?>" aria-labelledby="<?php echo esc_attr($a['a11']); ?>" data-reveal>
        <h2 id="<?php echo esc_attr($a['a12']); ?>"><?php pq_h(pq_f($p, 'title_3')); ?></h2>
        <div class="accordion">
          <?php foreach (pq_rows(pq_f($p, 'items_4')) as $i => $row) : ?>
          <details class="accordion__item" name="faq-hajj"><summary><?php pq_h($row['question']); ?></summary><div class="accordion__body"><p><?php pq_h($row['accordion_body']); ?></p></div></details><?php endforeach; ?>
        </div>
      </section>

      <section class="faq-group" id="<?php echo esc_attr($a['a13']); ?>" aria-labelledby="<?php echo esc_attr($a['a14']); ?>" data-reveal>
        <h2 id="<?php echo esc_attr($a['a15']); ?>"><?php pq_h(pq_f($p, 'title_4')); ?></h2>
        <div class="accordion">
          <?php foreach (pq_rows(pq_f($p, 'items_5')) as $i => $row) : ?>
          <details class="accordion__item" name="faq-flights"><summary><?php pq_h($row['question']); ?></summary><div class="accordion__body"><p><?php pq_h($row['accordion_body']); ?></p></div></details><?php endforeach; ?>
        </div>
      </section>

      <section class="faq-group" id="<?php echo esc_attr($a['a16']); ?>" aria-labelledby="<?php echo esc_attr($a['a17']); ?>" data-reveal>
        <h2 id="<?php echo esc_attr($a['a18']); ?>"><?php pq_h(pq_f($p, 'title_5')); ?></h2>
        <div class="accordion">
          <?php foreach (pq_rows(pq_f($p, 'items_6')) as $i => $row) : ?>
          <details class="accordion__item" name="faq-visas"><summary><?php pq_h($row['question']); ?></summary><div class="accordion__body"><p><?php pq_h($row['accordion_body']); ?></p></div></details><?php endforeach; ?>
        </div>
      </section>

      <section class="faq-group" id="<?php echo esc_attr($a['a19']); ?>" aria-labelledby="<?php echo esc_attr($a['a20']); ?>" data-reveal>
        <h2 id="<?php echo esc_attr($a['a21']); ?>"><?php pq_h(pq_f($p, 'title_6')); ?></h2>
        <div class="accordion">
          <?php foreach (pq_rows(pq_f($p, 'items_7')) as $i => $row) : ?>
          <details class="accordion__item" name="faq-hotels"><summary><?php pq_h($row['question']); ?></summary><div class="accordion__body"><p><?php pq_h($row['accordion_body']); ?></p></div></details><?php endforeach; ?>
        </div>
      </section>

      <section class="faq-group" id="<?php echo esc_attr($a['a22']); ?>" aria-labelledby="<?php echo esc_attr($a['a23']); ?>" data-reveal>
        <h2 id="<?php echo esc_attr($a['a24']); ?>"><?php pq_h(pq_f($p, 'title_7')); ?></h2>
        <div class="accordion">
          <?php foreach (pq_rows(pq_f($p, 'items_8')) as $i => $row) : ?>
          <details class="accordion__item" name="faq-changes"><summary><?php pq_h($row['question']); ?></summary><div class="accordion__body"><p><?php pq_h($row['accordion_body']); ?></p></div></details><?php endforeach; ?>
        </div>
      </section>
    </div>
  </div>
</section>
