import './bootstrap';
import Alpine from 'alpinejs';
import { animate, inView, stagger } from 'motion';

// Lets Blade use these files through Vite::asset().
import.meta.glob('../images/**');

window.Alpine = Alpine;
Alpine.start();

const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const belowTheFold = (el) => el.getBoundingClientRect().top > window.innerHeight;

/*
 * data-reveal        the element rises into place when it scrolls into view
 * data-reveal-group  its children do, one after the other
 *
 * Only elements that start below the fold are hidden, and only from here, so a page
 * without JavaScript shows everything.
 */
if (!calm) {
    const reveal = (trigger, targets) => {
        if (!targets.length || !belowTheFold(trigger)) return;

        targets.forEach((el) => (el.style.opacity = 0));

        const stop = inView(
            trigger,
            () => {
                animate(targets, { opacity: [0, 1], y: [18, 0] }, { duration: 0.55, delay: stagger(0.07), ease: [0.2, 0.7, 0.2, 1] }).then(() =>
                    targets.forEach((el) => {
                        el.style.opacity = '';
                        el.style.transform = '';
                    }),
                );
                stop();
            },
            { amount: 0.15 },
        );
    };

    document.querySelectorAll('[data-reveal]').forEach((el) => reveal(el, [el]));
    document.querySelectorAll('[data-reveal-group]').forEach((el) => reveal(el, [...el.children]));
}
