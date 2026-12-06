import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

window.gsap = gsap;
window.ScrollTrigger = ScrollTrigger;

/* ============================================================
   ARTIV — Beranda
   Diekstrak dari resources/views/customer/beranda.blade.php
   ============================================================ */

(() => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* --------------------------------------------------------
       Intro Overlay
       -------------------------------------------------------- */
    const initIntro = () => {
        const intro = document.getElementById('artiv-intro');
        if (!intro) return false;

        const removeOnOut = (e) => {
            if (e.target === intro) intro.remove();
        };

        try {
            if (sessionStorage.getItem('artiv-intro-seen') === '1' || reduceMotion) {
                intro.remove();
                return false;
            }
            sessionStorage.setItem('artiv-intro-seen', '1');
            intro.addEventListener('animationend', removeOnOut);
            return true;
        } catch (e) {
            intro.addEventListener('animationend', removeOnOut);
            return true;
        }
    };

    /* --------------------------------------------------------
       How Scroll (GSAP + ScrollTrigger)
       -------------------------------------------------------- */
    const buildHowScroll = () => {
        const section = document.getElementById('artiv-how-scroll');
        const stage   = document.getElementById('artiv-how-stage');
        const bg      = document.getElementById('artiv-how-bg');
        if (!section || !stage) return;

        const intro  = section.querySelector('.artiv-how-intro');
        const track  = document.getElementById('artiv-how-track');
        const rows   = gsap.utils.toArray('.artiv-row', section);
        const circle = section.querySelector('.artiv-scroll-circle');
        const dotsEl = section.querySelector('.artiv-how-dots');
        const dots   = gsap.utils.toArray('.artiv-dot', section);

        gsap.registerPlugin(ScrollTrigger);

        /* ---- Pen (hero → center) ---- */
        const pen      = document.getElementById('artiv-pen');
        const slot     = document.getElementById('artiv-pen-slot');
        const PEN_TILT = 20;

        if (pen && slot) {
            const r0 = slot.getBoundingClientRect();
            pen.style.transform = 'none';
            pen.classList.add('is-fixed');
            gsap.set(pen, {
                xPercent: -50,
                yPercent: -100,
                rotation: PEN_TILT,
                transformOrigin: '50% 100%',
                x: r0.left,
                y: r0.top,
            });

            const slotPoint = () => {
                const r = slot.getBoundingClientRect();
                return {
                    x: r.left + window.scrollX,
                    y: r.top + window.scrollY,
                };
            };

            gsap.fromTo(
                pen,
                {
                    x: () => slotPoint().x,
                    y: () => slotPoint().y,
                    rotation: PEN_TILT,
                },
                {
                    x: () => document.documentElement.clientWidth / 2,
                    y: () => stage.offsetHeight / 2,
                    rotation: 0,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: section,
                        start: 0,
                        end: 'top top',
                        scrub: 0.6,
                        invalidateOnRefresh: true,
                    },
                }
            );
        }

        /* ---- Timeline & pinning ---- */
        const DIM = { opacity: 0.35, scale: 0.96 };

        const pitch  = () =>
            rows.length > 1
                ? rows[1].offsetTop - rows[0].offsetTop
                : stage.offsetHeight;

        const enterY = () =>
            stage.offsetHeight / 2 + rows[0].offsetHeight / 2 + 24;

        gsap.set(bg,     { opacity: 0 });
        gsap.set(circle, { xPercent: -50, yPercent: -50, scale: 1, opacity: 1, transformOrigin: '50% 50%' });
        gsap.set(dotsEl, { opacity: 0 });
        gsap.set(intro,  { opacity: 0, y: 30 });
        gsap.set(track,  { autoAlpha: 1 });
        gsap.set(rows,   { ...DIM });

        const TOTAL    = 108;
        const activeAt = [40, 57, 75, 93];

        const setDots = (progress) => {
            const pos = progress * TOTAL;
            let active = -1;
            activeAt.forEach((t, i) => {
                if (pos >= t) active = i;
            });
            dots.forEach((d, i) => d.classList.toggle('is-active', i === active));
        };

        const tl = gsap.timeline({
            defaults: { ease: 'none' },
            scrollTrigger: {
                trigger: section,
                start: 'top top',
                end: () => '+=' + (window.innerHeight * 6),
                pin: stage,
                scrub: 1.2,
                anticipatePin: 1,
                invalidateOnRefresh: true,
                onUpdate: (self) => setDots(self.progress),
            },
        });

        tl.to(circle, {
            scale: () => (Math.hypot(window.innerWidth, window.innerHeight) / 50) * 1.1,
            duration: 32,
            ease: 'power2.inOut',
        }, 0);

        tl.to(bg, { opacity: 1, duration: 16 }, 24);
        tl.to(circle, { opacity: 0, duration: 10, ease: 'power2.out' }, 32);
        tl.to(dotsEl, { opacity: 1, duration: 6 }, 40);

        if (pen && slot) {
            tl.to(pen, { autoAlpha: 0, scale: 0.35, duration: 10, ease: 'power2.in' }, 2);
        }

        tl.to(intro, { opacity: 1, y: 0, duration: 8, ease: 'power2.out' }, 40);

        const LIFT = { duration: 14, ease: 'power1.inOut' };

        tl.to(intro, { y: () => -stage.offsetHeight * 0.6, opacity: 0, ...LIFT }, 50);
        tl.fromTo(track, { y: enterY }, { y: 0, ...LIFT }, 50);
        tl.to(rows[0], { opacity: 1, scale: 1, ...LIFT }, 50);

        [[1, 68], [2, 86]].forEach(([i, t]) => {
            tl.fromTo(
                track,
                { y: () => -pitch() * (i - 1) },
                { y: () => -pitch() * i, ...LIFT, immediateRender: false },
                t
            );
            tl.to(rows[i - 1], { ...DIM, ...LIFT }, t);
            tl.to(rows[i],     { opacity: 1, scale: 1, ...LIFT }, t);
        });

        tl.to({}, { duration: 8 }, 100);
    };

    /* --------------------------------------------------------
       Init How Scroll (langsung jalan — GSAP sudah pasti ada)
       -------------------------------------------------------- */
    const initHowScroll = () => {
        const section = document.getElementById('artiv-how-scroll');
        if (!section) return;

        const fallback = () => section.classList.add('artiv-how--static');

        if (reduceMotion) return fallback();

        try {
            buildHowScroll();
        } catch (err) {
            console.warn('GSAP init gagal, memakai tampilan statis.', err);
            fallback();
        }
    };

    /* --------------------------------------------------------
       Hero Parallax (mouse move)
       -------------------------------------------------------- */
    const initHeroParallax = () => {
        if (reduceMotion) return;
        if (!window.matchMedia('(hover:hover) and (pointer:fine)').matches) return;

        const hero   = document.querySelector('.artiv-homepage section');
        const visual = hero?.querySelector('.artiv-hero-card')?.parentElement;
        if (!hero || !visual) return;

        visual.querySelectorAll('.artiv-hero-card').forEach((el) => {
            const z = parseInt(getComputedStyle(el).zIndex, 10) || 0;
            el.style.setProperty('--depth', (3 + z * 0.45).toFixed(1));
        });

        let tx = 0, ty = 0, cx = 0, cy = 0, raf = null;

        const loop = () => {
            cx += (tx - cx) * 0.08;
            cy += (ty - cy) * 0.08;
            visual.style.setProperty('--mx', cx.toFixed(3));
            visual.style.setProperty('--my', cy.toFixed(3));
            raf = (Math.abs(tx - cx) > 0.001 || Math.abs(ty - cy) > 0.001)
                ? requestAnimationFrame(loop)
                : null;
        };

        const kick = () => {
            if (!raf) raf = requestAnimationFrame(loop);
        };

        hero.addEventListener('pointermove', (e) => {
            if (e.pointerType !== 'mouse') return;
            const r = hero.getBoundingClientRect();
            tx = ((e.clientX - r.left) / r.width - 0.5) * 2;
            ty = ((e.clientY - r.top) / r.height - 0.5) * 2;
            kick();
        }, { passive: true });

        hero.addEventListener('pointerleave', () => {
            tx = 0;
            ty = 0;
            kick();
        });
    };

    /* --------------------------------------------------------
       Boot
       -------------------------------------------------------- */
    const introShown = initIntro();
    document.documentElement.style.setProperty('--artiv-base', introShown ? '1.3s' : '0s');

    initHeroParallax();

    if (document.readyState === 'complete') {
        initHowScroll();
    } else {
        window.addEventListener('load', initHowScroll, { once: true });
    }
})();