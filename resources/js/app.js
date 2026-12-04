

import Alpine from 'alpinejs';
import Swal from 'sweetalert2';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';
import { animate, hover, inView } from 'motion';

window.Alpine = Alpine;
window.Swal = Swal;

// Global Toast helper
window.Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    }
});

// Global helper for delete / action confirmation
window.confirmDelete = function(event, message = 'Data yang dihapus tidak dapat dikembalikan!') {
    event.preventDefault();
    const form = event.target.closest('form');
    if (!form) return;

    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Ya, Lanjutkan!',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true
    }).then((result) => {
        if (result.isConfirmed) {
            HTMLFormElement.prototype.submit.call(form);
        }
    });
};

// Global listener for forms with data-confirm attribute
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form && form.dataset && form.dataset.confirm) {
        e.preventDefault();
        const message = form.dataset.confirm;
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'Ya, Lanjutkan!',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true
        }).then((result) => {
            if (result.isConfirmed) {
                delete form.dataset.confirm;
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    }
});

Alpine.start();

// Initialize Lenis smooth scrolling & Motion card animations
document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!prefersReducedMotion) {
        const lenis = new Lenis({
            autoRaf: true,
            duration: 1.05,
            smoothWheel: true,
            prevent: (node) => Boolean(node.closest('.fixed, .overflow-y-auto, [data-lenis-prevent]')),
        });
        window.lenis = lenis;
    }

    const animatedCards = new WeakSet();

    const setupCardAnimations = (root = document) => {
        const cards = root.querySelectorAll('.card');
        let initialBatchIndex = 0;

        cards.forEach((card) => {
            if (animatedCards.has(card)) return;
            animatedCards.add(card);

            if (prefersReducedMotion) return;

            const rect = card.getBoundingClientRect();
            const isInitiallyVisible = rect.top < window.innerHeight && rect.bottom > 0;

            if (isInitiallyVisible) {
                const delay = Math.min(initialBatchIndex * 0.045, 0.35);
                initialBatchIndex += 1;

                animate(
                    card,
                    { opacity: [0, 1], y: [14, 0] },
                    { duration: 0.42, delay, ease: [0.22, 1, 0.36, 1] }
                );
            } else {
                card.style.opacity = '0';
                inView(
                    card,
                    () => {
                        animate(
                            card,
                            { opacity: [0, 1], y: [14, 0] },
                            { duration: 0.42, ease: [0.22, 1, 0.36, 1] }
                        );
                    },
                    { amount: 0.08 }
                );
            }

            hover(card, (element) => {
                animate(
                    element,
                    {
                        y: -3,
                        boxShadow: '0 12px 24px -8px rgba(15, 23, 42, 0.1), 0 4px 10px -4px rgba(15, 23, 42, 0.05)',
                    },
                    { duration: 0.22, ease: [0.22, 1, 0.36, 1] }
                );

                return () => {
                    animate(
                        element,
                        {
                            y: 0,
                            boxShadow: '0 1px 2px 0 rgba(0, 0, 0, 0.05)',
                        },
                        { duration: 0.22, ease: [0.22, 1, 0.36, 1] }
                    );
                };
            });
        });
    };

    setupCardAnimations(document);

    // Re-apply to dynamically loaded cards (e.g. AJAX pagination & calendar updates)
    const observer = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            for (const node of mutation.addedNodes) {
                if (node instanceof HTMLElement) {
                    if (node.classList.contains('card')) {
                        setupCardAnimations(node.parentElement || document);
                    } else if (node.querySelector('.card')) {
                        setupCardAnimations(node);
                    }
                }
            }
        }
    });

    observer.observe(document.body, { childList: true, subtree: true });
});
