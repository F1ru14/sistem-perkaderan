import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import Snap from 'lenis/snap';

if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
    gsap.registerPlugin(ScrollTrigger);
}

let lenis: Lenis | null = null;

export function prefersReducedMotion(): boolean {
    return (
        typeof window === 'undefined' ||
        typeof window.matchMedia !== 'function' ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

// Smooth scroll for wheel and anchor jumps; Lenis disables itself under reduced motion.
export function initSmoothScroll(): () => void {
    if (lenis || typeof window === 'undefined' || typeof window.matchMedia !== 'function') return () => {};

    const instance = new Lenis({
        autoRaf: false,
        lerp: 0.1,
        smoothWheel: true,
        allowNestedScroll: true,
        stopInertiaOnNavigate: true,
    });
    lenis = instance;

    const update = () => ScrollTrigger.update();
    instance.on('scroll', update);

    const raf = (time: number) => instance.raf(time * 1000);
    gsap.ticker.add(raf);
    gsap.ticker.lagSmoothing(0);

    const onClick = (event: MouseEvent) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const anchor = (event.target as Element | null)?.closest?.('a[href^="#"]');
        if (!anchor || anchor.classList.contains('sr-only')) return;
        const href = anchor.getAttribute('href');
        if (!href || href === '#') return;
        const target = document.getElementById(decodeURIComponent(href.slice(1)));
        if (!target) return;
        event.preventDefault();
        instance.scrollTo(target);
        window.history.pushState(null, '', href);
    };
    document.addEventListener('click', onClick);

    return () => {
        document.removeEventListener('click', onClick);
        gsap.ticker.remove(raf);
        instance.off('scroll', update);
        instance.destroy();
        if (lenis === instance) lenis = null;
    };
}

export function attachSectionSnap(root: HTMLElement): () => void {
    if (!lenis || typeof window.matchMedia !== 'function') return () => {};

    const desktop = window.matchMedia('(min-width: 1024px) and (min-height: 700px)');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const alur = root.querySelector<HTMLElement>('#alur');
    const sections = Array.from(root.querySelectorAll<HTMLElement>('.snap-section-hero, .snap-section'))
        .filter((section) => section !== alur);
    let snap: Snap | null = null;
    let frame = 0;
    let alurTerlihat = false;

    const diAlur = () => {
        if (!alur) return false;
        const rect = alur.getBoundingClientRect();

        return rect.top < window.innerHeight && rect.bottom > 0;
    };

    const bangun = () => {
        snap?.destroy();
        snap = null;
        if (reduced.matches || alurTerlihat || sections.length === 0) return;
        snap = new Snap(lenis!, { type: desktop.matches ? 'mandatory' : 'proximity' });
        snap.addElements(sections, { align: 'start' });
    };

    const jadwalkan = () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(bangun);
    };

    let observer: IntersectionObserver | null = null;
    if (alur && typeof IntersectionObserver !== 'undefined') {
        alurTerlihat = diAlur();
        observer = new IntersectionObserver((entries) => {
            const terlihat = entries.some((entry) => entry.isIntersecting);
            if (terlihat === alurTerlihat) return;
            alurTerlihat = terlihat;
            jadwalkan();
        });
        observer.observe(alur);
    }

    const saatResize = () => {
        alurTerlihat = diAlur();
        jadwalkan();
    };

    jadwalkan();
    desktop.addEventListener('change', jadwalkan);
    reduced.addEventListener('change', jadwalkan);
    window.addEventListener('resize', saatResize);

    return () => {
        cancelAnimationFrame(frame);
        observer?.disconnect();
        desktop.removeEventListener('change', jadwalkan);
        reduced.removeEventListener('change', jadwalkan);
        window.removeEventListener('resize', saatResize);
        snap?.destroy();
    };
}

export function refreshScrollTriggers() {
    if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') ScrollTrigger.refresh();
}

export function animateAuthEntrance(root: HTMLElement): () => void {
    if (prefersReducedMotion()) return () => {};
    const ctx = gsap.context(() => {
        gsap.fromTo(
            '[data-auth-hero]',
            { autoAlpha: 0, y: 16 },
            { autoAlpha: 1, y: 0, duration: 0.6, stagger: 0.08, ease: 'power2.out', clearProps: 'transform' },
        );
        gsap.fromTo(
            '[data-auth-card]',
            { autoAlpha: 0, y: 20 },
            { autoAlpha: 1, y: 0, duration: 0.65, delay: 0.1, ease: 'power2.out', clearProps: 'transform' },
        );
    }, root);
    refreshScrollTriggers();
    return () => ctx.revert();
}

export function scrollToTop() {
    if (typeof window === 'undefined') return;
    if (lenis) lenis.scrollTo(0, { immediate: true });
    else window.scrollTo(0, 0);
}

export { gsap };
