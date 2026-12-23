/** Scroll-snap testimonial slider with dots and arrows. Arrows hide when all cards fit. */
(function (PQ) {
  'use strict';

  PQ.components['testimonials'] = function initTestimonials(root) {
    const track = root.querySelector('.t-slider__track');
    const cards = [...track.children];
    const dotsWrap = root.querySelector('.t-slider__dots');

    const dots = cards.map((_, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', `Show testimonial ${i + 1}`);
      b.addEventListener('click', () => go(i));
      dotsWrap.append(b);
      return b;
    });

    const go = (i) => {
      const card = cards[Math.max(0, Math.min(cards.length - 1, i))];
      track.scrollTo({ left: card.offsetLeft - track.offsetLeft, behavior: 'smooth' });
    };

    const current = () => {
      const x = track.scrollLeft;
      let best = 0;
      cards.forEach((c, i) => {
        if (Math.abs(c.offsetLeft - track.offsetLeft - x) < Math.abs(cards[best].offsetLeft - track.offsetLeft - x)) best = i;
      });
      return best;
    };

    const sync = () => {
      const i = current();
      dots.forEach((d, n) => d.setAttribute('aria-current', String(n === i)));
      root.classList.toggle('is-static', track.scrollWidth <= track.clientWidth + 4);
    };

    root.querySelectorAll('[data-dir]').forEach((btn) => {
      btn.addEventListener('click', () => go(current() + Number(btn.dataset.dir)));
    });
    track.addEventListener('scroll', () => requestAnimationFrame(sync), { passive: true });
    new ResizeObserver(sync).observe(track);
    sync();
  }
})(window.PQ);
