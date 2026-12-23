/** Services list: hovering or focusing a service swaps the large preview image. */
(function (PQ) {
  'use strict';

  PQ.components['services-index'] = function initServicesIndex(root) {
    const items = [...root.querySelectorAll('.sx__item')];
    const images = [...root.querySelectorAll('.sx__img')];
    const desktop = window.matchMedia('(min-width: 1024px)');

    const activate = (item) => {
      items.forEach((i) => i.classList.toggle('is-active', i === item));
      images.forEach((img) => img.classList.toggle('is-active', img.id === item.dataset.image));
    };

    for (const item of items) {
      const link = item.querySelector('.sx__link');
      item.addEventListener('mouseenter', () => desktop.matches && activate(item));
      link.addEventListener('focus', () => activate(item));
    }

    // Warm up the other images once the section is in view, so swaps are instant.
    images.slice(1).forEach((img) => img.querySelector('img')?.setAttribute('loading', 'eager'));
  }
})(window.PQ);
