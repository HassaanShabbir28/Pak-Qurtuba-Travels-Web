<?php
/**
 * Calculator call to action band. $args: code (package to preselect), title, text, button.
 */
defined('ABSPATH') || exit;
if (!pq_calc_on('calc_enabled')) return;
$id = 'calc-cta-' . wp_unique_id();
?>
<section class="section" aria-labelledby="<?php echo esc_attr($id); ?>">
  <div class="container">
    <div class="cta-band pqc-cta" data-reveal>
      <div>
        <h2 id="<?php echo esc_attr($id); ?>"><?php echo esc_html($args['title']); ?></h2>
        <p><?php echo esc_html($args['text']); ?></p>
      </div>
      <div class="cta-band__actions">
        <a class="btn btn--gold" href="<?php echo esc_url(pq_calc_url($args['code'] ?? '')); ?>"><?php echo esc_html($args['button']); ?> <svg class="icon icon--arrow" aria-hidden="true"><use href="#i-arrow-right"/></svg></a>
        <a class="btn btn--ghost-light" href="<?php echo esc_url(pq_contact()['whatsapp_href']); ?>" target="_blank" rel="noopener"><svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg> Ask on WhatsApp</a>
      </div>
    </div>
  </div>
</section>
