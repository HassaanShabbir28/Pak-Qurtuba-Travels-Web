/**
 * Animated route map (canvas). Dot-matrix land, curved routes with moving
 * "aircraft" trails, and a highlighted route that follows the list beside it.
 * Pauses when off-screen; draws a static frame for reduced-motion users.
 */
(function (PQ) {
  'use strict';

  const { WORLD, ROWS, AIRPORTS, ROUTES } = PQ.data;
  const { prefersReducedMotion } = PQ.dom;

  const COLORS = {
    land: 'rgba(122, 162, 220, 0.30)',
    landActive: 'rgba(160, 196, 245, 0.55)',
    route: 'rgba(54, 168, 239, 0.28)',
    routeActive: '#f3cd7c',
    trail: '#36a8ef',
    city: '#ffffff',
    hub: '#e29d11',
    label: 'rgba(255, 255, 255, 0.72)',
  };

  // Decode the hex bitmap rows into a list of [lon, lat] dot centres.
  function decodeDots() {
    const dots = [];
    ROWS.forEach((hex, r) => {
      const bits = [...hex].map((h) => parseInt(h, 16).toString(2).padStart(4, '0')).join('');
      for (let c = 0; c < WORLD.cols; c++) {
        if (bits[c] === '1') dots.push([WORLD.lon0 + (c + 0.5) * WORLD.step, WORLD.lat1 - (r + 0.5) * WORLD.step]);
      }
    });
    return dots;
  }

  PQ.components['route-map'] = function initRouteMap(root) {
    const canvas = root.querySelector('canvas');
    const ctx = canvas.getContext('2d');
    const section = root.closest('section');
    const buttons = [...section.querySelectorAll('[data-route]')];
    const reduced = prefersReducedMotion();
    const dots = decodeDots();

    let W = 0;
    let H = 0;
    let dpr = 1;
    let active = 0;
    let userHold = false;
    let running = false;
    let raf = 0;
    let lastSwitch = 0;
    let landLayer = null;

    const project = ([lon, lat]) => [
      ((lon - WORLD.lon0) / (WORLD.lon1 - WORLD.lon0)) * W,
      ((WORLD.lat1 - lat) / (WORLD.lat1 - WORLD.lat0)) * H,
    ];

    const routes = ROUTES.map((id, i) => {
      const [a, b] = id.split('-');
      return { id, a: AIRPORTS[a], b: AIRPORTS[b], offset: i / ROUTES.length };
    });

    // Quadratic curve control point, lifted "north" proportionally to distance.
    const curve = (r) => {
      const p0 = project(r.a.at);
      const p2 = project(r.b.at);
      const mx = (p0[0] + p2[0]) / 2;
      const my = (p0[1] + p2[1]) / 2;
      const dist = Math.hypot(p2[0] - p0[0], p2[1] - p0[1]);
      return { p0, p1: [mx, my - dist * 0.28], p2 };
    };
    const pointAt = ({ p0, p1, p2 }, t) => {
      const u = 1 - t;
      return [u * u * p0[0] + 2 * u * t * p1[0] + t * t * p2[0], u * u * p0[1] + 2 * u * t * p1[1] + t * t * p2[1]];
    };

    const resize = () => {
      const rect = canvas.getBoundingClientRect();
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      W = rect.width;
      H = rect.height;
      canvas.width = Math.round(W * dpr);
      canvas.height = Math.round(H * dpr);
      renderLand();
      if (!running) frame(performance.now());
    };

    // Land dots rarely change, so render them once to an offscreen canvas.
    const renderLand = () => {
      landLayer = document.createElement('canvas');
      landLayer.width = canvas.width;
      landLayer.height = canvas.height;
      const l = landLayer.getContext('2d');
      l.scale(dpr, dpr);
      const cell = (W / WORLD.cols);
      const r = Math.max(0.8, cell * 0.24);
      l.fillStyle = COLORS.land;
      for (const d of dots) {
        const [x, y] = project(d);
        l.beginPath();
        l.arc(x, y, r, 0, Math.PI * 2);
        l.fill();
      }
    };

    const drawCity = (code, ap, t, highlighted) => {
      const [x, y] = project(ap.at);
      const small = W < 560;
      if (ap.hub && !reduced) {
        const pulse = (t / 2200 + (ap.at[0] % 1)) % 1;
        ctx.beginPath();
        ctx.strokeStyle = `rgba(226, 157, 17, ${0.6 * (1 - pulse)})`;
        ctx.lineWidth = 1.2;
        ctx.arc(x, y, 4 + pulse * 14, 0, Math.PI * 2);
        ctx.stroke();
      }
      ctx.beginPath();
      ctx.fillStyle = ap.hub ? COLORS.hub : COLORS.city;
      ctx.arc(x, y, ap.hub ? 3.6 : 2.6, 0, Math.PI * 2);
      ctx.fill();
      if (small && !ap.hub && !highlighted) return;
      ctx.font = `${highlighted ? 700 : 600} ${small ? 10 : 11.5}px "Plus Jakarta Sans", system-ui, sans-serif`;
      ctx.fillStyle = highlighted ? COLORS.routeActive : COLORS.label;
      ctx.textBaseline = 'middle';
      const left = ap.label === 'left';
      ctx.textAlign = left ? 'right' : 'left';
      ctx.fillText(code, x + (left ? -8 : 8), y + (ap.label === 'below' ? 12 : 0));
    };

    const frame = (t) => {
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, W, H);
      if (landLayer) ctx.drawImage(landLayer, 0, 0, W, H);

      if (!reduced && !userHold && t - lastSwitch > 3600) {
        setActive((active + 1) % routes.length, false);
        lastSwitch = t;
      }

      routes.forEach((r, i) => {
        const c = curve(r);
        const isActive = i === active;
        ctx.beginPath();
        ctx.moveTo(...c.p0);
        ctx.quadraticCurveTo(...c.p1, ...c.p2);
        ctx.strokeStyle = isActive ? COLORS.routeActive : COLORS.route;
        ctx.lineWidth = isActive ? 2 : 1.1;
        ctx.setLineDash(isActive ? [] : [3, 5]);
        ctx.stroke();
        ctx.setLineDash([]);

        if (reduced) return;
        // Moving trail along each route.
        const speed = isActive ? 2600 : 5200;
        const head = ((t / speed) + r.offset) % 1;
        const len = 0.16;
        for (let k = 0; k < 14; k++) {
          const tt = head - (k / 14) * len;
          if (tt < 0) break;
          const [x, y] = pointAt(c, tt);
          ctx.beginPath();
          ctx.fillStyle = isActive ? `rgba(243, 205, 124, ${1 - k / 14})` : `rgba(54, 168, 239, ${0.85 * (1 - k / 14)})`;
          ctx.arc(x, y, (isActive ? 2.6 : 1.8) * (1 - k / 20), 0, Math.PI * 2);
          ctx.fill();
        }
      });

      const act = routes[active];
      for (const [code, ap] of Object.entries(AIRPORTS)) {
        drawCity(code, ap, t, ap === act.a || ap === act.b);
      }

      if (running) raf = requestAnimationFrame(frame);
    };

    function setActive(i, fromUser) {
      active = i;
      buttons.forEach((b) => b.classList.toggle('is-active', b.dataset.route === routes[i].id));
      if (fromUser && !running) frame(performance.now());
    }

    buttons.forEach((b) => {
      const idx = routes.findIndex((r) => r.id === b.dataset.route);
      const pick = () => {
        userHold = true;
        setActive(idx, true);
      };
      b.addEventListener('mouseenter', pick);
      b.addEventListener('focus', pick);
      b.addEventListener('click', pick);
    });
    section.querySelector('[data-route-list]')?.addEventListener('mouseleave', () => {
      userHold = false;
      lastSwitch = performance.now();
    });

    const start = () => {
      if (running || reduced) return;
      running = true;
      raf = requestAnimationFrame(frame);
    };
    const stop = () => {
      running = false;
      cancelAnimationFrame(raf);
    };

    new ResizeObserver(resize).observe(canvas);
    new IntersectionObserver(([e]) => (e.isIntersecting ? start() : stop()), { threshold: 0.05 }).observe(root);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : root.getBoundingClientRect().top < innerHeight && start()));
    setActive(0, false);
    // Redraw once fonts are ready so labels use the brand font.
    document.fonts?.ready.then(() => !running && frame(performance.now()));
  }
})(window.PQ);
