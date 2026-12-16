/**
 * Public Portfolio & Shared Interactions — 100% Vanilla ES6 JavaScript
 * True delta-time (dt) normalized slow, velvety damped springs so every motion
 * feels identical and silky on 60Hz, 120Hz, 144Hz, and 240Hz displays.
 */
(function () {
  'use strict';

  const supportsHover = window.matchMedia('(hover: hover)').matches;

  /**
   * True delta-time second-order spring step (Hooke's law, frame-rate independent).
   * Low stiffness + near-critical damping = slow, velvety, zero-snap glide.
   */
  function springStep(val, vel, target, stiffness, damping, dt) {
    const force = (target - val) * stiffness;
    const accel = force - vel * damping;
    const nextVel = vel + accel * dt;
    const nextVal = val + nextVel * dt;
    return [nextVal, nextVel];
  }

  /* ---- 1. Admin Theme Toggle (used inside /admin/ pages) ---- */
  const root = document.documentElement;
  const themeBtn = document.getElementById('themeToggle');
  if (themeBtn) {
    const applyTheme = (theme) => {
      root.setAttribute('data-theme', theme);
      const sun = themeBtn.querySelector('[data-icon="sun"]');
      const moon = themeBtn.querySelector('[data-icon="moon"]');
      if (sun && moon) {
        sun.style.display = theme === 'dark' ? 'inline-flex' : 'none';
        moon.style.display = theme === 'dark' ? 'none' : 'inline-flex';
      }
    };
    applyTheme(localStorage.getItem('admin_theme') || root.getAttribute('data-theme') || 'light');
    themeBtn.addEventListener('click', () => {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      localStorage.setItem('admin_theme', next);
      applyTheme(next);
    });
  }

  /* ---- 2. Live Location Clock (Asia/Manila) ---- */
  const clockEl = document.getElementById('liveClock');
  if (clockEl) {
    const tz = clockEl.getAttribute('data-tz') || 'Asia/Manila';
    const updateClock = () => {
      try {
        const formatted = new Intl.DateTimeFormat('en-US', {
          timeZone: tz,
          hour: 'numeric',
          minute: '2-digit',
          hour12: true,
        }).format(new Date());
        clockEl.textContent = formatted + ' PHT';
      } catch (_) {
        const d = new Date();
        clockEl.textContent = d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
      }
    };
    updateClock();
    setInterval(updateClock, 15000);
  }

  /* ---- 3. Slow, Velvety dt-Normalized Portrait Fan-Out (Zero Overlap, Zero Layout Reflow) ---- */
  const portraitStage = document.querySelector('.portrait-stage');
  const portraitCore = portraitStage ? portraitStage.querySelector('.portrait-core') : null;
  const fanPills = portraitStage ? Array.from(portraitStage.querySelectorAll('.fan-pill')) : [];

  if (portraitStage && portraitCore && fanPills.length > 0 && supportsHover) {
    const fanTargets = [
      { x: -256, y: 12, rot: -8.5, delay: 110 }, // outer-left (GitHub)
      { x: -136, y: -4, rot: -3.5, delay: 0 },   // inner-left (Facebook)
      { x: 136,  y: -4, rot: 3.5,  delay: 45 },  // inner-right (Email)
      { x: 256,  y: 12, rot: 8.5,  delay: 155 }, // outer-right (Message)
    ];

    const coreSpring = { s: 1, vs: 0, targetS: 1 };
    const pillStates = fanPills.map((el, i) => ({
      el,
      cfg: fanTargets[i] || { x: 0, y: 0, rot: 0, delay: 0 },
      x: 0, y: 0, rot: 0, s: 0.72, op: 0,
      vx: 0, vy: 0, vrot: 0, vs: 0,
      tx: 0, ty: 0, trot: 0, ts: 0.72, top: 0,
      hovered: false,
      timer: null,
    }));

    let fanRaf = null;
    let fanLastTime = 0;
    let isFanned = false;

    function stepFanPhysics(now) {
      const dt = fanLastTime ? Math.min(0.032, (now - fanLastTime) / 1000) : 0.016;
      fanLastTime = now;

      let moving = false;

      // Calm, velvety spring (~0.9s settle, gentle critically-damped glide)
      const kCore = isFanned ? 52 : 64;
      const dCore = isFanned ? 13.5 : 15.5;
      [coreSpring.s, coreSpring.vs] = springStep(coreSpring.s, coreSpring.vs, coreSpring.targetS, kCore, dCore, dt);

      if (Math.abs(coreSpring.targetS - coreSpring.s) > 0.0006 || Math.abs(coreSpring.vs) > 0.003) {
        moving = true;
      } else {
        coreSpring.s = coreSpring.targetS;
        coreSpring.vs = 0;
      }
      portraitCore.style.transform = 'scale(' + coreSpring.s.toFixed(4) + ')';

      const kPill = isFanned ? 48 : 62;
      const dPill = isFanned ? 12.6 : 15.2;
      const opEase = 1 - Math.exp(-(isFanned ? 6.5 : 7.5) * dt);

      pillStates.forEach((p) => {
        const liftY = p.hovered && isFanned ? -8 : 0;
        const hoverScale = p.hovered && isFanned ? 1.05 : p.ts;

        [p.x, p.vx] = springStep(p.x, p.vx, p.tx, kPill, dPill, dt);
        [p.y, p.vy] = springStep(p.y, p.vy, p.ty + liftY, kPill, dPill, dt);
        [p.rot, p.vrot] = springStep(p.rot, p.vrot, p.trot, kPill, dPill, dt);
        [p.s, p.vs] = springStep(p.s, p.vs, hoverScale, kPill, dPill, dt);
        p.op += (p.top - p.op) * opEase;

        if (
          Math.abs(p.tx - p.x) > 0.15 ||
          Math.abs((p.ty + liftY) - p.y) > 0.15 ||
          Math.abs(p.vx) > 0.4 ||
          Math.abs(p.vy) > 0.4 ||
          Math.abs(hoverScale - p.s) > 0.0015 ||
          Math.abs(p.top - p.op) > 0.008
        ) {
          moving = true;
        } else {
          p.x = p.tx;
          p.y = p.ty + liftY;
          p.rot = p.trot;
          p.s = hoverScale;
          p.op = p.top;
          p.vx = p.vy = p.vrot = p.vs = 0;
        }

        p.el.style.opacity = p.op.toFixed(3);
        p.el.style.transform =
          'translate3d(' + p.x.toFixed(2) + 'px,' + p.y.toFixed(2) + 'px,0) scale(' + p.s.toFixed(4) + ') rotate(' + p.rot.toFixed(2) + 'deg)';
      });

      if (moving) {
        fanRaf = requestAnimationFrame(stepFanPhysics);
      } else {
        fanRaf = null;
        fanLastTime = 0;
      }
    }

    function wakeFan() {
      if (!fanRaf) {
        fanLastTime = 0;
        fanRaf = requestAnimationFrame(stepFanPhysics);
      }
    }

    function openFan() {
      if (window.innerWidth <= 860) return;
      isFanned = true;
      portraitStage.classList.add('is-fanned');
      coreSpring.targetS = 0.78;
      pillStates.forEach((p) => {
        clearTimeout(p.timer);
        p.timer = setTimeout(() => {
          if (!isFanned) return;
          p.tx = p.cfg.x;
          p.ty = p.cfg.y;
          p.trot = p.cfg.rot;
          p.ts = 1;
          p.top = 1;
          wakeFan();
        }, p.cfg.delay);
      });
      wakeFan();
    }

    function closeFan() {
      isFanned = false;
      portraitStage.classList.remove('is-fanned');
      coreSpring.targetS = 1;
      pillStates.forEach((p) => {
        clearTimeout(p.timer);
        p.hovered = false;
        p.tx = 0;
        p.ty = 0;
        p.trot = 0;
        p.ts = 0.72;
        p.top = 0;
      });
      wakeFan();
    }

    portraitStage.addEventListener('pointerenter', openFan);
    portraitStage.addEventListener('pointerleave', closeFan);

    pillStates.forEach((p) => {
      p.el.addEventListener('pointerenter', () => {
        p.hovered = true;
        wakeFan();
      });
      p.el.addEventListener('pointerleave', () => {
        p.hovered = false;
        wakeFan();
      });
    });
  }

  /* ---- 4. Morphing Scroll Nav, Dark-Band Inversion & Silky dt-Normalized Parallax ---- */
  const darkBands = Array.from(document.querySelectorAll('[data-dark-band]'));
  const parallaxItems = Array.from(document.querySelectorAll('[data-parallax-speed]'))
    .map((el) => ({
      el,
      speed: parseFloat(el.getAttribute('data-parallax-speed') || '0'),
      current: 0,
      target: 0,
    }))
    .filter((item) => item.speed !== 0);

  let parallaxRaf = null;
  let parallaxLastTime = 0;
  function stepParallax(now) {
    const dt = parallaxLastTime ? Math.min(0.032, (now - parallaxLastTime) / 1000) : 0.016;
    parallaxLastTime = now;
    const ease = 1 - Math.exp(-4.2 * dt);

    let active = false;
    parallaxItems.forEach((item) => {
      const diff = item.target - item.current;
      if (Math.abs(diff) > 0.06) {
        item.current += diff * ease;
        item.el.style.transform = 'translate3d(0, ' + item.current.toFixed(2) + 'px, 0)';
        active = true;
      }
    });
    if (active) {
      parallaxRaf = requestAnimationFrame(stepParallax);
    } else {
      parallaxRaf = null;
      parallaxLastTime = 0;
    }
  }

  function updateScrollTargets() {
    const y = window.scrollY || window.pageYOffset;
    document.body.classList.toggle('is-scrolled', y > 230);

    let overDark = false;
    for (const band of darkBands) {
      const rect = band.getBoundingClientRect();
      if (rect.top <= 72 && rect.bottom >= 24) {
        overDark = true;
        break;
      }
    }
    document.body.classList.toggle('in-dark-band', overDark);

    if (window.innerWidth > 860 && parallaxItems.length > 0) {
      const vh = window.innerHeight;
      parallaxItems.forEach((item) => {
        const rect = item.el.getBoundingClientRect();
        const delta = (rect.top - vh * 0.5) * (item.speed * 1.5);
        item.target = Math.max(-42, Math.min(42, delta));
      });
      if (!parallaxRaf) {
        parallaxLastTime = 0;
        parallaxRaf = requestAnimationFrame(stepParallax);
      }
    } else {
      parallaxItems.forEach((item) => {
        item.target = 0;
        item.current = 0;
        item.el.style.transform = '';
      });
    }
  }

  if (document.body.classList.contains('public-site')) {
    window.addEventListener('scroll', updateScrollTargets, { passive: true });
    window.addEventListener('resize', updateScrollTargets, { passive: true });
    updateScrollTargets();
  }

  /* ---- 5. Mobile Navigation Drawer ---- */
  const mobileBtn = document.getElementById('mobileMenuToggle');
  const mobileDrawer = document.getElementById('mobileNavDrawer');
  if (mobileBtn && mobileDrawer) {
    const iconOpen = mobileBtn.querySelector('[data-drawer-icon="open"]');
    const iconClose = mobileBtn.querySelector('[data-drawer-icon="close"]');
    const setDrawer = (open) => {
      mobileDrawer.classList.toggle('open', open);
      mobileDrawer.setAttribute('aria-hidden', String(!open));
      mobileBtn.setAttribute('aria-expanded', String(open));
      mobileBtn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      if (iconOpen && iconClose) {
        iconOpen.style.display = open ? 'none' : 'inline-flex';
        iconClose.style.display = open ? 'inline-flex' : 'none';
      }
      document.body.style.overflow = open ? 'hidden' : '';
    };
    mobileBtn.addEventListener('click', () => {
      setDrawer(!mobileDrawer.classList.contains('open'));
    });
    mobileDrawer.querySelectorAll('[data-close-drawer]').forEach((el) => {
      el.addEventListener('click', () => setDrawer(false));
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && mobileDrawer.classList.contains('open')) {
        setDrawer(false);
      }
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 860 && mobileDrawer.classList.contains('open')) {
        setDrawer(false);
      }
    });
  }

  /* ---- 6. Draggable 3D Curved Work Carousel (dt-Normalized Calm Drift & Silky Inertia) ---- */
  const carousel = document.getElementById('ringCarousel');
  const track = document.getElementById('ringTrack');
  if (carousel && track) {
    const cards = Array.from(track.querySelectorAll('.ring-card'));
    const count = cards.length;
    if (count > 0) {
      const stepDeg = 360 / count;
      let rotation = 0;
      let velocityDegPerSec = 0;
      let tiltX = 0;
      let isDragging = false;
      let draggedDist = 0;
      let lastX = 0;
      let lastPointerTime = 0;
      let lastFrameTime = 0;

      const layoutRing = () => {
        const vw = window.innerWidth;
        const cardWidth = vw <= 420 ? 206 : vw <= 860 ? 240 : 328;
        const minR = vw <= 420 ? 280 : vw <= 860 ? 340 : 430;
        const padR = vw <= 420 ? 48 : vw <= 860 ? 60 : 76;
        const radius = Math.max(minR, Math.round((cardWidth / 2) / Math.tan(Math.PI / Math.max(count, 6))) + padR);
        cards.forEach((card, i) => {
          card.style.transform = 'rotateY(' + (i * stepDeg) + 'deg) translateZ(' + radius + 'px)';
        });
        track.dataset.radius = String(radius);
      };

      layoutRing();
      window.addEventListener('resize', layoutRing);

      const render = (now) => {
        const dt = lastFrameTime ? Math.min(0.032, (now - lastFrameTime) / 1000) : 0.016;
        lastFrameTime = now;

        if (!isDragging) {
          rotation += velocityDegPerSec * dt;
          // Smooth exponential decay (frame-rate independent)
          velocityDegPerSec *= Math.exp(-2.6 * dt);
          if (Math.abs(velocityDegPerSec) < 0.8) {
            rotation -= 2.8 * dt; // calm, hypnotic 2.8 deg/sec drift at any refresh rate
          }
        }
        const targetTilt = Math.max(-2.5, Math.min(2.5, velocityDegPerSec * 0.015));
        tiltX += (targetTilt - tiltX) * (1 - Math.exp(-6 * dt));

        const radius = Number(track.dataset.radius || 520);
        track.style.transform =
          'translateZ(-' + radius + 'px) rotateX(' + (-Math.abs(tiltX) * 0.5).toFixed(2) + 'deg) rotateY(' + rotation.toFixed(2) + 'deg)';
        requestAnimationFrame(render);
      };
      requestAnimationFrame(render);

      carousel.addEventListener('pointerdown', (e) => {
        isDragging = true;
        draggedDist = 0;
        lastX = e.clientX;
        lastPointerTime = performance.now();
        velocityDegPerSec = 0;
        carousel.setPointerCapture(e.pointerId);
      });

      carousel.addEventListener('pointermove', (e) => {
        if (!isDragging) return;
        const now = performance.now();
        const dt = Math.max(0.004, (now - lastPointerTime) / 1000);
        const dx = e.clientX - lastX;
        lastX = e.clientX;
        lastPointerTime = now;
        draggedDist += Math.abs(dx);
        const deltaDeg = dx * 0.2;
        rotation += deltaDeg;
        const instVel = Math.max(-220, Math.min(220, deltaDeg / dt));
        velocityDegPerSec = velocityDegPerSec * 0.55 + instVel * 0.45;
      });

      const endDrag = () => {
        isDragging = false;
      };
      carousel.addEventListener('pointerup', endDrag);
      carousel.addEventListener('pointercancel', endDrag);

      carousel.addEventListener(
        'wheel',
        (e) => {
          if (Math.abs(e.deltaX) > Math.abs(e.deltaY) && Math.abs(e.deltaX) > 2) {
            e.preventDefault();
            velocityDegPerSec -= e.deltaX * 0.45;
          }
        },
        { passive: false }
      );

      cards.forEach((card) => {
        card.addEventListener('click', (e) => {
          if (draggedDist > 10) e.preventDefault();
        });
      });
    }
  }

  /* ---- 7. Ultra-Fluid Slow dt-Normalized Spring Scatter-Char Headings ---- */
  if (supportsHover) {
    function splitTextNodesToScatter(node, collected) {
      if (node.nodeType === Node.TEXT_NODE) {
        const text = node.nodeValue || '';
        if (!text.trim()) return;
        const frag = document.createDocumentFragment();
        text.split(/(\s+)/).forEach((tok) => {
          if (/^\s+$/.test(tok)) {
            frag.appendChild(document.createTextNode(tok));
          } else if (tok.length > 0) {
            const wordSpan = document.createElement('span');
            wordSpan.className = 'scatter-word';
            for (const ch of tok) {
              const charSpan = document.createElement('span');
              charSpan.className = 'scatter-char';
              charSpan.textContent = ch;
              wordSpan.appendChild(charSpan);
              collected.push({
                el: charSpan,
                x: 0, y: 0, rot: 0,
                vx: 0, vy: 0, vrot: 0,
                tx: 0, ty: 0, trot: 0,
              });
            }
            frag.appendChild(wordSpan);
          }
        });
        node.parentNode.replaceChild(frag, node);
      } else if (node.nodeType === Node.ELEMENT_NODE) {
        Array.from(node.childNodes).forEach((child) => splitTextNodesToScatter(child, collected));
      }
    }

    document.querySelectorAll('[data-scatter]').forEach((el) => {
      const chars = [];
      splitTextNodesToScatter(el, chars);
      if (chars.length === 0) return;

      let rafId = null;
      let lastTime = 0;

      function stepChars(now) {
        const dt = lastTime ? Math.min(0.032, (now - lastTime) / 1000) : 0.016;
        lastTime = now;

        let active = false;
        // Soft, fluid water-like spring (low stiffness, gentle damping)
        const k = 36;
        const d = 10.2;

        chars.forEach((c) => {
          [c.x, c.vx] = springStep(c.x, c.vx, c.tx, k, d, dt);
          [c.y, c.vy] = springStep(c.y, c.vy, c.ty, k, d, dt);
          [c.rot, c.vrot] = springStep(c.rot, c.vrot, c.trot, k, d, dt);

          if (
            Math.abs(c.tx - c.x) > 0.08 ||
            Math.abs(c.ty - c.y) > 0.08 ||
            Math.abs(c.vx) > 0.3 ||
            Math.abs(c.vy) > 0.3 ||
            Math.abs(c.rot) > 0.08
          ) {
            active = true;
            c.el.style.transform =
              'translate3d(' + c.x.toFixed(2) + 'px,' + c.y.toFixed(2) + 'px,0) rotate(' + c.rot.toFixed(2) + 'deg)';
          } else if (c.x !== 0 || c.y !== 0 || c.rot !== 0) {
            c.x = c.y = c.rot = c.vx = c.vy = c.vrot = 0;
            c.el.style.transform = '';
          }
        });

        if (active) {
          rafId = requestAnimationFrame(stepChars);
        } else {
          rafId = null;
          lastTime = 0;
        }
      }

      function wake() {
        if (!rafId) {
          lastTime = 0;
          rafId = requestAnimationFrame(stepChars);
        }
      }

      el.addEventListener('pointermove', (e) => {
        const radius = 145;
        const maxPush = 28;
        const maxRot = 18;
        chars.forEach((c) => {
          const r = c.el.getBoundingClientRect();
          const cx = (r.left + r.width / 2) - c.x;
          const cy = (r.top + r.height / 2) - c.y;
          const dx = cx - e.clientX;
          const dy = cy - e.clientY;
          const dist = Math.hypot(dx, dy);
          if (dist < radius && dist > 0.1) {
            const norm = 1 - dist / radius;
            const smooth = norm * norm * (3 - 2 * norm); // smoothstep falloff
            c.tx = (dx / dist) * maxPush * smooth;
            c.ty = (dy / dist) * maxPush * smooth;
            c.trot = (dx > 0 ? 1 : -1) * maxRot * smooth;
          } else {
            c.tx = 0;
            c.ty = 0;
            c.trot = 0;
          }
        });
        wake();
      });

      el.addEventListener('pointerleave', () => {
        chars.forEach((c) => {
          c.tx = 0;
          c.ty = 0;
          c.trot = 0;
        });
        wake();
      });
    });

    /* Slow, Silky dt-Normalized Magnetic Pull on Footer Outline Pills & Modal Submit */
    document.querySelectorAll('.footer-outline-pill, .cm-submit').forEach((btn) => {
      const st = { x: 0, y: 0, vx: 0, vy: 0, tx: 0, ty: 0, raf: null, last: 0 };
      const step = (now) => {
        const dt = st.last ? Math.min(0.032, (now - st.last) / 1000) : 0.016;
        st.last = now;
        [st.x, st.vx] = springStep(st.x, st.vx, st.tx, 54, 13.5, dt);
        [st.y, st.vy] = springStep(st.y, st.vy, st.ty, 54, 13.5, dt);
        if (Math.abs(st.tx - st.x) > 0.08 || Math.abs(st.vx) > 0.3 || Math.abs(st.ty - st.y) > 0.08 || Math.abs(st.vy) > 0.3) {
          btn.style.transform = 'translate3d(' + st.x.toFixed(2) + 'px,' + st.y.toFixed(2) + 'px,0)';
          st.raf = requestAnimationFrame(step);
        } else {
          st.x = st.y = st.vx = st.vy = 0;
          btn.style.transform = '';
          st.raf = null;
          st.last = 0;
        }
      };
      btn.addEventListener('pointermove', (e) => {
        const r = btn.getBoundingClientRect();
        st.tx = (e.clientX - (r.left + r.width / 2)) * 0.16;
        st.ty = (e.clientY - (r.top + r.height / 2)) * 0.2;
        if (!st.raf) {
          st.last = 0;
          st.raf = requestAnimationFrame(step);
        }
      });
      btn.addEventListener('pointerleave', () => {
        st.tx = 0;
        st.ty = 0;
        if (!st.raf) {
          st.last = 0;
          st.raf = requestAnimationFrame(step);
        }
      });
    });
  }

  /* ---- 8. Project Category Filter ---- */
  const filterBtns = document.querySelectorAll('[data-project-filter]');
  const projectCards = document.querySelectorAll('[data-project-category]');
  if (filterBtns.length > 0 && projectCards.length > 0) {
    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const selected = btn.getAttribute('data-project-filter');
        filterBtns.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        projectCards.forEach((card) => {
          const cat = card.getAttribute('data-project-category');
          card.classList.toggle('hidden', selected !== 'all' && cat !== selected);
        });
      });
    });
  }

  /* ---- 9. Scroll Reveal Animations ---- */
  const revealEls = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && revealEls.length > 0) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.08 }
    );
    revealEls.forEach((el) => observer.observe(el));
  } else {
    revealEls.forEach((el) => el.classList.add('is-visible'));
  }

  /* ---- 10. Full-Screen Contact Overlay Modal + AJAX Submit to /api/contact.php ---- */
  const contactModal = document.getElementById('contactModal');
  const closeModalBtn = document.getElementById('closeContactModal');
  const subjectInput = document.getElementById('subject');

  function setContactModal(open) {
    if (!contactModal) return;
    contactModal.classList.toggle('open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) {
      const nameInput = document.getElementById('first_name');
      if (nameInput) setTimeout(() => nameInput.focus(), 140);
    }
  }

  document.querySelectorAll('[data-open-contact]').forEach((trigger) => {
    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      setContactModal(true);
    });
  });

  if (closeModalBtn) {
    closeModalBtn.addEventListener('click', () => setContactModal(false));
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && contactModal && contactModal.classList.contains('open')) {
      setContactModal(false);
    }
  });

  document.querySelectorAll('[data-topic-pill]').forEach((pill) => {
    pill.addEventListener('click', () => {
      document.querySelectorAll('[data-topic-pill]').forEach((p) => p.classList.remove('active'));
      pill.classList.add('active');
      if (subjectInput) {
        subjectInput.value = pill.getAttribute('data-topic-pill') || '';
      }
    });
  });

  const contactForm = document.getElementById('contactForm');
  const contactStatus = document.getElementById('contactStatus');
  if (contactForm && contactStatus) {
    contactForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const submitBtn = contactForm.querySelector('button[type="submit"]');
      const origHtml = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Sending...';
      }
      contactStatus.innerHTML = '';

      try {
        const res = await fetch(contactForm.action, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: new FormData(contactForm),
        });
        const data = await res.json();
        const box = document.createElement('div');
        box.className = 'alert ' + (data.ok ? 'alert-success' : 'alert-error');
        box.textContent = data.message || (data.ok ? 'Message sent!' : 'Could not send message.');
        contactStatus.appendChild(box);
        if (data.ok) {
          contactForm.reset();
        }
      } catch (_) {
        const box = document.createElement('div');
        box.className = 'alert alert-error';
        box.textContent = 'Network error while sending message. Please try again.';
        contactStatus.appendChild(box);
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = origHtml;
        }
      }
    });
  }

  /* ---- 13. Secret Admin Entry ("CS" in Hero Kicker) ---- */
  document.querySelectorAll('[data-secret-admin]').forEach((el) => {
    el.addEventListener('click', () => {
      const target = el.getAttribute('data-secret-admin');
      if (target) {
        window.location.href = target;
      }
    });
  });
})();
