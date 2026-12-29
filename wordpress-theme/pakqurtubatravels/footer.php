<?php
/**
 * Footer, floating buttons, travel assistant and the bookings popup.
 * Texts: Theme Options > Footer, Floating Buttons and Chat, Bookings Popup. Links: Appearance > Menus.
 * Column titles are not headings (SEO rule: no H1 to H3 in the footer).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
$c = pq_contact();
$name = get_bloginfo('name');
$badge = pq_opt('footer_logo');
$markets = array_filter(array_map('trim', explode(',', (string) pq_opt('footer_countries', 'Pakistan, United Kingdom, United States, UAE, Turkey'))));
$social = [
	'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok',
];
$watermark = pq_opt('footer_watermark_text', $name);
$bk_form = pq_opt('bookings_form');
?>
  </main>

  <footer class="site-footer on-dark">
  <div class="container footer-top">
    <div class="footer-brand">
      <?php if ($badge) : ?>
        <?php echo wp_get_attachment_image($badge, 'full', false, ['class' => 'footer-brand__badge', 'loading' => 'lazy', 'alt' => $name . ' logo', 'width' => 160, 'height' => 160]); ?>
      <?php else : ?>
        <img class="footer-brand__badge" src="<?php echo esc_url(PQ_URI . '/assets/img/brand/badge-160.webp'); ?>" srcset="<?php echo esc_url(PQ_URI . '/assets/img/brand/badge-320.webp'); ?> 2x" width="160" height="160" alt="<?php echo esc_attr($name); ?> logo" loading="lazy">
      <?php endif; ?>
      <p><?php pq_h(pq_opt('footer_about_text', 'Hajj, Umrah, flights, visas, hotels and holidays, arranged by our team since ' . $c['founded'] . '.')); ?></p>
      <div class="social">
        <?php foreach ($social as $key => $label) : $url = $c[$key]; ?>
        <a href="<?php echo esc_url($url); ?>"<?php echo ($url && $url !== '#') ? ' target="_blank" rel="noopener"' : ''; ?> aria-label="<?php echo esc_attr($name . ' on ' . $label); ?>"><svg class="icon" aria-hidden="true"><use href="#i-<?php echo esc_attr($key); ?>"/></svg></a>
        <?php endforeach; ?>
      </div>
    </div>

    <nav class="footer-col" aria-labelledby="f-packages">
      <p class="footer-col__title" id="f-packages"><?php pq_t(pq_opt('footer_packages_title', 'Packages')); ?></p>
      <ul role="list">
        <?php pq_menu_list('footer_packages'); ?>
      </ul>
    </nav>

    <nav class="footer-col" aria-labelledby="f-services">
      <p class="footer-col__title" id="f-services"><?php pq_t(pq_opt('footer_services_title', 'Services')); ?></p>
      <ul role="list">
        <?php pq_menu_list('footer_services'); ?>
      </ul>
    </nav>

    <nav class="footer-col" aria-labelledby="f-company">
      <p class="footer-col__title" id="f-company"><?php pq_t(pq_opt('footer_company_title', 'Company')); ?></p>
      <ul role="list">
        <?php pq_menu_list('footer_company'); ?>
      </ul>
    </nav>

    <div class="footer-col footer-contact">
      <p class="footer-col__title"><?php pq_t(pq_opt('footer_contact_title', 'Get in touch')); ?></p>
      <div class="footer-contact__item">
        <svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg>
        <div><a href="<?php echo esc_url($c['phone_href']); ?>"><?php pq_t($c['phone_display']); ?></a><br><span><?php pq_t($c['hours']); ?></span></div>
      </div>
      <div class="footer-contact__item">
        <svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg>
        <div><a href="<?php echo esc_url($c['whatsapp_href']); ?>" target="_blank" rel="noopener">WhatsApp <?php pq_t($c['whatsapp_display']); ?></a></div>
      </div>
      <div class="footer-contact__item">
        <svg class="icon" aria-hidden="true"><use href="#i-mail"/></svg>
        <div><a href="<?php echo esc_url($c['email_href']); ?>"><?php pq_t($c['email']); ?></a></div>
      </div>
      <div class="footer-contact__item">
        <svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg>
        <div><?php if ($c['maps_url']) : ?><a href="<?php echo esc_url($c['maps_url']); ?>" target="_blank" rel="noopener" title="<?php echo esc_attr($c['maps_label']); ?>"><?php pq_t(trim($c['address'] . ', ' . $c['city'], ', ')); ?></a><?php else : pq_t(trim($c['address'] . ', ' . $c['city'], ', ')); endif; ?></div>
      </div>
      <div class="footer-markets" aria-label="Countries we serve">
        <?php foreach ($markets as $m) : ?><span><?php pq_t($m); ?></span><?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="footer-bottom">
    <div class="container footer-bottom__inner">
      <p>&copy; <?php echo esc_html(wp_date('Y')); ?> <?php pq_t($name); ?>. <?php pq_t(pq_opt('footer_copyright_text', 'All rights reserved.')); ?></p>
      <nav aria-label="Legal">
        <ul role="list">
          <?php pq_menu_list('footer_legal'); ?>
        </ul>
      </nav>
    </div>
  </div>
  <div class="footer-watermark" aria-hidden="true"><div class="footer-watermark__track"><?php for ($i = 0; $i < 4; $i++) : ?><span><?php pq_t($watermark); ?></span><?php endfor; ?></div></div>
</footer>

<section class="chat" id="assistant" aria-label="Travel assistant" data-phone="<?php echo esc_attr($c['phone_href']); ?>" data-phone-display="<?php echo esc_attr($c['phone_display']); ?>" data-whatsapp="<?php echo esc_attr($c['whatsapp_href']); ?>" hidden>
  <div class="chat__head">
    <span class="chat__avatar"><img src="<?php echo esc_url(PQ_URI . '/assets/img/brand/mark-96.webp'); ?>" width="96" height="55" alt="" loading="lazy"></span>
    <div>
      <p class="chat__title"><?php pq_t(pq_opt('chat_title', 'Qurtuba travel assistant')); ?></p>
      <p class="chat__subtitle"><?php pq_t(pq_opt('chat_subtitle', 'Usually connects you to our team')); ?></p>
    </div>
    <button class="icon-btn" type="button" data-chat-close>
      <svg class="icon" aria-hidden="true"><use href="#i-close"/></svg><span class="visually-hidden">Close assistant</span>
    </button>
  </div>
  <p class="chat__notice"><?php pq_h(pq_opt('chat_notice', 'Quick answers to common questions. For a quote, our team replies on WhatsApp.')); ?></p>
  <div class="chat__log" role="log" aria-live="polite" aria-relevant="additions"></div>
  <form class="chat__form" autocomplete="off">
    <label class="visually-hidden" for="chat-input">Type your question</label>
    <input id="chat-input" name="message" type="text" placeholder="<?php echo esc_attr(pq_opt('chat_placeholder', 'Ask about Umrah, visas, flights…')); ?>" maxlength="300">
    <button class="chat__send" type="submit"><svg class="icon" aria-hidden="true"><use href="#i-send"/></svg><span class="visually-hidden">Send</span></button>
  </form>
</section>

<div class="float-stack">
  <a class="float-btn float-btn--whatsapp" href="<?php echo esc_url($c['whatsapp_href']); ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
    <svg class="icon icon--fill" aria-hidden="true"><use href="#i-whatsapp"/></svg>
  </a>
  <button class="float-btn float-btn--chat" type="button" aria-expanded="false" aria-controls="assistant" data-chat-toggle>
    <svg class="icon float-btn__open" aria-hidden="true"><use href="#i-chat"/></svg>
    <svg class="icon float-btn__close" aria-hidden="true"><use href="#i-close"/></svg>
    <span class="visually-hidden">Open travel assistant</span>
    <span class="float-hint" aria-hidden="true"><?php pq_t(pq_opt('chat_button_hint', 'Questions? Ask our assistant')); ?></span>
  </button>
</div>

<dialog class="modal" id="account-modal" aria-labelledby="account-title">
  <div class="modal__head">
    <p class="modal__title" id="account-title"><?php pq_t(pq_opt('bookings_title', 'Your bookings')); ?></p>
    <p><?php pq_h(pq_opt('bookings_text', 'Our team keeps every booking on file. Send your name and travel date and we will share your booking status, tickets and invoices.')); ?></p>
    <button class="icon-btn modal__close" type="button" data-modal-close>
      <svg class="icon" aria-hidden="true"><use href="#i-close"/></svg><span class="visually-hidden">Close</span>
    </button>
  </div>
  <div class="modal__body">
    <?php pq_form($bk_form); ?>
    <p class="modal__note"><?php pq_h(pq_opt('bookings_note', 'Prefer to talk? Call ' . $c['phone_display'] . ', ' . $c['hours'] . '.')); ?></p>
  </div>
</dialog>
<?php wp_footer(); ?>
</body>
</html>
