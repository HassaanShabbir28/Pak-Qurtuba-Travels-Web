/**
 * Loads component modules on demand.
 * <div data-module="name"> imports /assets/js/components/name.js when the element
 * comes near the viewport and calls its default export with the element.
 */
const loaded = new WeakSet();

function load(el) {
  if (loaded.has(el)) return;
  loaded.add(el);
  const names = el.dataset.module.split(/\s+/).filter(Boolean);
  for (const name of names) {
    import(`../components/${name}.js`)
      .then((mod) => mod.default?.(el))
      .catch((err) => console.error(`[module:${name}]`, err));
  }
}

export function initModules(root = document) {
  const els = [...root.querySelectorAll('[data-module]')];
  if (!('IntersectionObserver' in window)) {
    els.forEach(load);
    return;
  }
  const io = new IntersectionObserver((entries) => {
    for (const entry of entries) {
      if (entry.isIntersecting) {
        io.unobserve(entry.target);
        load(entry.target);
      }
    }
  }, { rootMargin: '400px 0px' });
  els.forEach((el) => io.observe(el));
}

export { load as loadModule };
