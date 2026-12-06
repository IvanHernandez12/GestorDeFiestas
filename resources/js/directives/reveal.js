/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Revela elementos al entrar en pantalla.
 */

let observer = null;

function getDelay(binding) {
    if (typeof binding.value === 'number') {
        return binding.value;
    }

    return Number(binding.value?.delay ?? 0);
}

function getObserver() {
    if (observer) {
        return observer;
    }

    observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.add('reveal-visible');
            observer.unobserve(entry.target);
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -8% 0px',
    });

    return observer;
}

export default {
    mounted(element, binding) {
        const delay = getDelay(binding);

        element.classList.add('reveal');

        if (delay > 0) {
            element.style.transitionDelay = `${delay}ms`;
        }

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            element.classList.add('reveal-visible');

            return;
        }

        getObserver().observe(element);
    },
    unmounted(element) {
        if (observer) {
            observer.unobserve(element);
        }
    },
};
