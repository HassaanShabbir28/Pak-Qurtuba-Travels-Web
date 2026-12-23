/** Hero background crossfade with caption and progress indicator. */
(function (PQ) {
  'use strict';

  const { prefersReducedMotion } = PQ.dom;

  const SLIDE_MS = 7000;

  PQ.components['hero'] = function initHero(hero) {
    const slides = [...hero.querySelectorAll('.hero__slide')];
    const caption = hero.querySelector('.hero__caption-text');
    const bars = [...hero.querySelectorAll('.hero__progress i')];
    if (slides.length < 2) return;
    hero.style.setProperty('--slide-ms', `${SLIDE_MS}ms`);

    let index = 0;
    let timer;

    const show = (i) => {
      index = i;
      slides.forEach((s, n) => s.classList.toggle('is-active', n === i));
      bars.forEach((b, n) => {
        b.classList.toggle('is-done', n < i);
        b.classList.remove('is-active');
        if (n === i) {
          void b.offsetWidth;
          b.classList.add('is-active');
        }
      });
      if (caption) caption.textContent = slides[i].dataset.caption || '';
    };

    const next = () => show((index + 1) % slides.length);
    const start = () => {
      stop();
      timer = setInterval(next, SLIDE_MS);
    };
    const stop = () => clearInterval(timer);

    show(0);
    if (prefersReducedMotion()) return;

    // Start rotating only after the first image has loaded, so the later
    // (lazy) slides never compete with the main image for bandwidth.
    const firstImg = slides[0].querySelector('img');
    const begin = () => {
      slides.slice(1).forEach((s) => s.querySelector('img')?.setAttribute('loading', 'eager'));
      start();
    };
    if (firstImg?.complete) begin();
    else firstImg?.addEventListener('load', begin, { once: true });

    // Pause when off-screen or tab hidden.
    const io = new IntersectionObserver(([entry]) => (entry.isIntersecting ? start() : stop()));
    io.observe(hero);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
  }
})(window.PQ);
