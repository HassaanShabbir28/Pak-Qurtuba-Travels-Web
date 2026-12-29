<?php
/**
 * Package page for a package managed in Theme Options > Package Calculator (for example Ramadan 2027).
 * All prices and details come from pq_calc_packages(), so they always match the calculator.
 *
 * @var array $args ['pkg' => package]
 */
defined('ABSPATH') || exit;
$p = $args['pkg'];
$rooms = pq_calc_rooms();
$c = pq_contact();
$hero = (int) get_post_thumbnail_id();
$faq = (array) pq_calc('calc_faq', []);
$live = $p['active']; // false once the last date has passed (valid to) or the package is switched off
$place = fn($h) => array_filter([$h['distance'] ? $h['distance'] . ' from the Haram' : '', $h['shuttle'] ? 'Shuttle service' : '']);
?>
<section class="page-hero">
  <div class="page-hero__media"><?php pq_picture($hero, ['sizes' => '100vw', 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '']); ?></div>
  <div class="container">
    <div class="page-hero__inner">
      <?php pq_breadcrumbs(); ?>
      <h1><?php the_title(); ?></h1>
      <p class="lead"><?php echo esc_html($p['summary']); ?></p>
      <?php if (!$live) : ?>
      <p class="pqc-expired" role="status"><svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg> <?php echo esc_html(pq_calc('calc_expired_text', 'The departure dates for this package have passed, so it can no longer be booked. Please see our current Umrah packages or message us for the next dates.')); ?></p>
      <?php endif; ?>
      <div class="page-hero__actions">
        <?php if (!$live) : ?>
        <a class="btn btn--gold btn--lg" href="<?php echo esc_url(home_url('/umrah-packages/')); ?>"><?php echo esc_html(pq_calc('calc_expired_button', 'See current Umrah packages')); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        <?php else : ?>
        <a class="btn btn--gold btn--lg" href="<?php echo esc_url(pq_calc_url($p['code'])); ?>"><?php echo esc_html(pq_calc('calc_pkg_button', 'Calculate estimate')); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        <?php endif; ?>
        <a class="btn btn--whatsapp btn--lg" href="<?php echo esc_url($c['whatsapp_href']); ?>" target="_blank" rel="noopener"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg> Ask on WhatsApp</a>
      </div>
      <ul class="page-hero__facts" role="list">
        <?php if ($live && $p['from'] !== null) : ?><li><svg class="icon" aria-hidden="true"><use href="#i-ticket"/></svg>From <?php echo esc_html(pq_calc_money($p['from'])); ?> per person</li><?php endif; ?>
        <?php if ($p['out']['date']) : ?><li><svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg><?php echo esc_html($p['out']['date'] . ' to ' . $p['ret']['date']); ?></li><?php endif; ?>
        <?php if ($p['airline']) : ?><li><svg class="icon" aria-hidden="true"><use href="#i-plane"/></svg><?php echo esc_html($p['airline']); ?> flights</li><?php endif; ?>
      </ul>
    </div>
  </div>
</section>

<?php if ($live) : ?>
<section class="section" aria-labelledby="price-title">
  <div class="container pqc-detail">
    <div class="pqc-detail__main">
      <p class="eyebrow">Prices per person</p>
      <h2 id="price-title">Choose your room type</h2>
      <p class="lead">Every price below is for one person, in <?php echo esc_html(pq_calc('calc_currency', 'PKR')); ?>. A family of four in Quad pays four times the Quad price.</p>
      <ul class="pqc-prices" role="list">
        <?php foreach ($p['rooms'] as $code => $r) : ?>
        <li class="pqc-price<?php echo $r['available'] ? '' : ' is-off'; ?>">
          <span class="pqc-price__name"><?php echo esc_html($rooms[$code]['label']); ?></span>
          <span class="pqc-price__amount"><?php echo $r['available'] ? esc_html(pq_calc_money($r['price'])) : 'Not available'; ?></span>
          <span class="pqc-price__note"><?php echo esc_html($rooms[$code]['explain']); ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
      <h3>Hotels</h3>
      <div class="pqc-hotels">
        <?php foreach (['makkah' => ['Makkah', 'kaaba'], 'madinah' => ['Madinah', 'mosque']] as $k => [$city, $icon]) : ?>
        <div class="pqc-hotel">
          <svg class="icon" aria-hidden="true"><use href="#i-<?php echo esc_attr($icon); ?>"/></svg>
          <p class="pqc-hotel__city"><?php echo esc_html($city); ?></p>
          <p class="pqc-hotel__name"><?php echo esc_html($p[$k]['hotel']); ?></p>
          <p class="pqc-muted"><?php echo esc_html(implode(' · ', $place($p[$k])) ?: 'Distance confirmed at booking'); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if ($p['airline']) : ?>
      <h3>Flights</h3>
      <dl class="pqc-flights">
        <div><dt>Airline</dt><dd><?php echo esc_html($p['airline']); ?></dd></div>
        <div><dt>Departure</dt><dd><?php echo esc_html($p['out']['route']); ?><small><?php echo esc_html($p['out']['date']); ?></small></dd></div>
        <div><dt>Return</dt><dd><?php echo esc_html($p['ret']['route']); ?><small><?php echo esc_html($p['ret']['date']); ?></small></dd></div>
      </dl>
      <p class="pqc-muted">Flight times can change. The airline schedule is confirmed with your tickets.</p>
      <?php endif; ?>
    </div>
    <?php if ($p['poster']) : ?>
    <figure class="pqc-detail__poster">
      <?php pq_picture($p['poster'], ['sizes' => '(min-width: 1024px) 420px, 92vw']); ?>
      <figcaption>Official <?php echo esc_html($p['title']); ?> poster</figcaption>
    </figure>
    <?php endif; ?>
  </div>
</section>

<section class="section section--alt" aria-labelledby="inc-title">
  <div class="container">
    <div class="section-head"><p class="eyebrow">What you get</p><h2 id="inc-title">Included in this package</h2></div>
    <div class="pqc-inc">
      <div>
        <h3>Included</h3>
        <ul class="pqc-ticks" role="list"><?php foreach ($p['inclusions'] as $i) : ?><li><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg> <?php echo esc_html($i); ?></li><?php endforeach; ?></ul>
      </div>
      <div>
        <h3>Not included</h3>
        <?php if ($p['exclusions']) : ?><ul class="pqc-crosses" role="list"><?php foreach ($p['exclusions'] as $i) : ?><li><?php echo esc_html($i); ?></li><?php endforeach; ?></ul>
        <?php else : ?><p class="pqc-muted">Anything not listed as included, such as meals, personal shopping and extra ziyarat, is not part of the package. Ask our team if you are unsure.</p><?php endif; ?>
      </div>
      <?php if ($p['terms']) : ?>
      <div class="pqc-inc__terms">
        <h3>Package terms</h3>
        <ul class="pqc-terms" role="list"><?php foreach ($p['terms'] as $i) : ?><li><?php echo esc_html($i); ?></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php
if (pq_calc_on('calc_pkg_show')) get_template_part('template-parts/calculator/cta', null, ['code' => $p['code'], 'title' => pq_calc('calc_pkg_title', 'What will it cost for your family?'), 'text' => pq_calc('calc_pkg_text'), 'button' => pq_calc('calc_pkg_button', 'Calculate estimate')]);
?>

<section class="section section--alt" aria-labelledby="cmp-title">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Compare</p><h2 id="cmp-title">Compare with the other <?php echo esc_html($p['season'] ?: ''); ?> packages</h2></div>
    <?php get_template_part('template-parts/calculator/compare', null, ['current' => $p['code'], 'packages' => array_filter(pq_calc_packages(true), fn($x) => $x['season'] === $p['season'])]); ?>
  </div>
</section>

<?php endif; // $live ?>

<?php if ($faq) : ?>
<section class="section faq-home" aria-labelledby="pfaq-title">
  <div class="container faq-home__inner">
    <div class="faq-home__aside">
      <p class="eyebrow">Questions</p>
      <h2 id="pfaq-title"><?php echo esc_html(pq_calc('calc_faq_title', 'Questions about prices')); ?></h2>
      <p class="lead">Still unsure? Our team answers on WhatsApp.</p>
      <div class="faq-home__contact"><a class="btn btn--whatsapp" href="<?php echo esc_url($c['whatsapp_href']); ?>" target="_blank" rel="noopener"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg>WhatsApp us</a></div>
    </div>
    <div class="accordion">
      <?php foreach ($faq as $q) : ?><details class="accordion__item" name="faq-pkg"><summary><?php echo esc_html($q['question']); ?></summary><div class="accordion__body"><p><?php echo esc_html($q['answer']); ?></p></div></details><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
