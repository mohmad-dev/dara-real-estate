const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function initScrollReveals() {
    const targets = document.querySelectorAll('[data-reveal]');
    if (targets.length === 0) {
        return;
    }

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-revealed'));

        return;
    }

    const observer = new IntersectionObserver(
        (entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    obs.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12 },
    );

    targets.forEach((el) => {
        if (!el.classList.contains('is-revealed')) {
            observer.observe(el);
        }
    });
}

let taglineRafId = null;

function updateTaglineWords() {
    taglineRafId = null;
    const sections = document.querySelectorAll('[data-tagline-section]');
    if (sections.length === 0) {
        return;
    }

    const viewportH = window.innerHeight || 800;

    sections.forEach((section) => {
        const words = section.querySelectorAll('[data-tagline-word]');
        if (words.length === 0) {
            return;
        }

        if (prefersReducedMotion()) {
            words.forEach((w) => w.classList.add('is-active'));

            return;
        }

        const rect = section.getBoundingClientRect();
        const startY = viewportH * 0.85;
        const endY = viewportH * 0.28;
        const rawProgress = (startY - rect.top) / Math.max(1, startY - endY + rect.height * 0.35);
        const progress = Math.max(0, Math.min(1, rawProgress));
        const activeCount = Math.ceil(progress * words.length);

        words.forEach((word, index) => {
            if (index < activeCount) {
                word.classList.add('is-active');
            } else {
                word.classList.remove('is-active');
            }
        });
    });
}

function scheduleTaglineUpdate() {
    if (taglineRafId !== null) {
        return;
    }
    taglineRafId = window.requestAnimationFrame(updateTaglineWords);
}

function initTaglineReveal() {
    const sections = document.querySelectorAll('[data-tagline-section]');
    if (sections.length === 0) {
        return;
    }

    updateTaglineWords();

    if (!window.__brokerageTaglineBound) {
        window.__brokerageTaglineBound = true;
        window.addEventListener('scroll', scheduleTaglineUpdate, { passive: true });
        window.addEventListener('resize', scheduleTaglineUpdate, { passive: true });
    }
}

function bootPublicMotion() {
    initScrollReveals();
    initTaglineReveal();
}

document.addEventListener('DOMContentLoaded', bootPublicMotion);
document.addEventListener('livewire:navigated', bootPublicMotion);
