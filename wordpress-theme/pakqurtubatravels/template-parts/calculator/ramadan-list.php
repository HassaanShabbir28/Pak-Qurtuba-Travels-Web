<?php
/**
 * Umrah packages page: Ramadan 2027 package cards, comparison table and calculator link.
 */
defined('ABSPATH') || exit;
if (!pq_calc_on('calc_list_show')) return;
$pkgs = pq_calc_packages(true);
if (!$pkgs) return;
$first = reset($pkgs);
?>
<section class="section pqc-list" id="ramadan-2027" aria-labelledby="ramadan-title">
  <div class="container">
    <div class="section-head section-head--split">
      <div>
        <p class="eyebrow"><?php echo esc_html(pq_calc('calc_list_eyebrow', 'Ramadan 2027')); ?></p>
        <h2 id="ramadan-title"><?php echo esc_html(pq_calc('calc_list_title', 'Ramadan Umrah packages 2027')); ?></h2>
      </div>
      <p class="lead"><?php echo esc_html(pq_calc('calc_list_text')); ?><?php if ($first['airline'] && $first['out']['date']) : ?> <?php echo esc_html($first['airline'] . ': ' . $first['out']['route'] . ' ' . $first['out']['date'] . ', ' . $first['ret']['route'] . ' ' . $first['ret']['date'] . '.'); ?><?php endif; ?></p>
    </div>
    <div class="pqc-cards">
      <?php foreach ($pkgs as $p) : ?>
      <article class="pqc-card" data-reveal>
        <p class="pqc-card__season"><?php echo esc_html($p['season']); ?></p>
        <h3 class="pqc-card__title"><?php if ($p['url']) : ?><a href="<?php echo esc_url($p['url']); ?>"><?php echo esc_html($p['title']); ?></a><?php else : echo esc_html($p['title']); endif; ?></h3>
        <?php if ($p['from'] !== null) : ?><p class="pqc-card__from"><small>from</small> <?php echo esc_html(pq_calc_money($p['from'])); ?> <small>per person</small></p><?php endif; ?>
        <ul class="pqc-card__hotels" role="list">
          <li><svg class="icon" aria-hidden="true"><use href="#i-kaaba"/></svg><span><strong>Makkah:</strong> <?php echo esc_html($p['makkah']['hotel']); ?><?php echo $p['makkah']['distance'] ? ' · ' . esc_html($p['makkah']['distance']) : ''; ?><?php echo $p['makkah']['shuttle'] ? ' · Shuttle' : ''; ?></span></li>
          <li><svg class="icon" aria-hidden="true"><use href="#i-mosque"/></svg><span><strong>Madinah:</strong> <?php echo esc_html($p['madinah']['hotel']); ?><?php echo $p['madinah']['distance'] ? ' · ' . esc_html($p['madinah']['distance']) : ''; ?><?php echo $p['madinah']['shuttle'] ? ' · Shuttle' : ''; ?></span></li>
        </ul>
        <div class="pqc-card__actions">
          <?php if ($p['url']) : ?><a class="btn btn--sm btn--ghost" href="<?php echo esc_url($p['url']); ?>">View details<span class="visually-hidden"> of <?php echo esc_html($p['title']); ?></span></a><?php endif; ?>
          <a class="btn btn--sm btn--gold" href="<?php echo esc_url(pq_calc_url($p['code'])); ?>">Calculate estimate<span class="visually-hidden"> for <?php echo esc_html($p['title']); ?></span></a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <h3 class="pqc-subhead" id="ramadan-compare">Compare the Ramadan packages</h3>
    <?php get_template_part('template-parts/calculator/compare'); ?>
    <p class="pqc-note"><?php echo esc_html(pq_calc('calc_terms_pricing')); ?></p>
    <p class="pqc-list__cta"><a class="btn btn--gold" href="<?php echo esc_url(pq_calc_url()); ?>"><?php echo esc_html(pq_calc('calc_home_button', 'Calculate My Package')); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a></p>
  </div>
</section>
