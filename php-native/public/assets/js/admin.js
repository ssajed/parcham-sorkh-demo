'use strict';

(() => {
    const body = document.body;
    const openButton = document.querySelector('[data-sidebar-open]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');

    if (!openButton) return;

    const setSidebar = (isOpen) => {
        body.classList.toggle('sidebar-is-open', isOpen);
        openButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    };

    openButton.addEventListener('click', () => setSidebar(true));
    closeButtons.forEach((button) => {
        button.addEventListener('click', () => setSidebar(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setSidebar(false);
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 760) setSidebar(false);
    });
})();
