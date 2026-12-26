import gsap from 'gsap';
import { MotionPathPlugin } from 'gsap/MotionPathPlugin';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(MotionPathPlugin, ScrollTrigger);

// Everything stays visible and still for visitors who ask for reduced motion.
gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    // The products drift slightly slower than the page, which gives the hero some depth.
    gsap.to('.hero__range', {
        yPercent: 9,
        ease: 'none',
        scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true },
    });

    const reveal = (trigger, targets, from) => gsap.from(targets, {
        autoAlpha: 0,
        duration: 0.8,
        ease: 'power3.out',
        stagger: 0.12,
        ...from,
        scrollTrigger: { trigger, start: 'top 80%', once: true },
    });

    reveal('.story', '.story__year', { x: -60 });
    reveal('.story__copy', '.story__copy > *', { y: 28 });
    reveal('.event', '.event__title, .event__details > div', { y: 32 });
    reveal('.event__photos', '.event__photos img', { y: 40, scale: 0.96 });
    reveal('.signup', '.signup__copy > *', { y: 28 });

    if (document.querySelector('.stores')) {
        reveal('.stores', '.stores__copy > *', { y: 28 });

        // An arrow jumps from store to store, leaves a dotted trail, and each pin drops when it lands.
        const pins = gsap.utils.toArray('.stores__pin');
        const names = gsap.utils.toArray('.stores__name');
        const arrows = gsap.utils.toArray('.stores__arrow');
        const trails = gsap.utils.toArray('.stores__trail');
        const tour = gsap.timeline({
            scrollTrigger: { trigger: '.stores', start: 'top 45%', toggleActions: 'play none none reset' },
        });
        const land = (index, position) => tour
            .from(pins[index], { y: -46, autoAlpha: 0, duration: 0.55, ease: 'bounce.out' }, position)
            .from(names[index], { autoAlpha: 0, duration: 0.3 }, '<0.2');

        // Arrows are drawn around their own origin, so that they stay centred on the trail while turning.
        arrows.forEach((arrow) => arrow.removeAttribute('transform'));
        gsap.set(arrows, { svgOrigin: '0 0', autoAlpha: 0 });

        land(0);
        arrows.forEach((arrow, index) => {
            const path = trails[index].getAttribute('d');
            const hop = `hop${index}`;

            tour.addLabel(hop, '+=0.1')
                .set(arrow, { autoAlpha: 1 }, hop)
                .fromTo(arrow, { motionPath: { path, autoRotate: true, start: 0, end: 0 } }, {
                    motionPath: { path, autoRotate: true, start: 0, end: 1 },
                    duration: 1.1,
                    ease: 'power1.inOut',
                }, hop)
                .fromTo(arrow, { scale: 0.7 }, { scale: 1.7, duration: 0.55, ease: 'sine.out', yoyo: true, repeat: 1 }, hop)
                .from(trails[index], { strokeDashoffset: 1, duration: 1.1, ease: 'power1.inOut' }, hop)
                .set(arrow, { autoAlpha: 0 });
            land(index + 1, '<');
        });

        // The arrows then settle halfway along each trail, to keep showing the direction.
        arrows.forEach((arrow, index) => {
            const path = trails[index].getAttribute('d');

            tour.set(arrow, { motionPath: { path, autoRotate: true, start: 0.5, end: 0.5 }, scale: 1 }, 'end')
                .to(arrow, { autoAlpha: 1, duration: 0.4 }, 'end');
        });
    }

    document.fonts.ready.then(() => ScrollTrigger.refresh());
});
