<?php
/**
 * Homepage: "Estimate Your Umrah Package Cost" with the live packages and their starting prices.
 */
defined('ABSPATH') || exit;
if (!pq_calc_on('calc_enabled') || !pq_calc_on('calc_home_show')) return;
$pkgs = pq_calc_packages(true);
if (!$pkgs) return;
?>
<section class="section pqc-home" aria-labelledby="calc-home-title">
  <div class="container pqc-home__inner">
    <div class="pqc-home__text" data-reveal>
      <p class="eyebrow"><?php echo esc_html(pq_calc('calc_home_eyebrow', 'Package calculator')); ?></p>
      <h2 id="calc-home-title"><?php echo esc_html(pq_calc('calc_home_title', 'Estimate Your Umrah Package Cost')); ?></h2>
      <p class="lead"><?php echo esc_html(pq_calc('calc_home_text')); ?></p>
      <ul class="pqc-ticks" role="list">
        <li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg> No phone number or sign up</li>
        <li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg> Mix room types for your family</li>
        <li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg> Print it or send it on WhatsApp</li>
      </ul>
      <a class="btn btn--gold btn--lg" href="<?php echo esc_url(pq_calc_url()); ?>"><?php echo esc_html(pq_calc('calc_home_button', 'Calculate My Package')); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
    </div>
    <ul class="pqc-home__list" role="list" data-reveal>
      <?php foreach ($pkgs as $p) : if ($p['from'] === null) continue; ?>
      <li>
        <a href="<?php echo esc_url(pq_calc_url($p['code'])); ?>">
          <span class="pqc-home__name"><?php echo esc_html($p['title']); ?><small><?php echo esc_html($p['makkah']['hotel'] . ' · ' . $p['madinah']['hotel']); ?></small></span>
          <span class="pqc-home__price"><small>from</small><?php echo esc_html(pq_calc_money($p['from'])); ?></span>
          <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"/></svg>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
