document.addEventListener('DOMContentLoaded', () => {
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach((item) => {
        item.addEventListener('click', () => {
            navItems.forEach((link) => link.classList.remove('active'));
            item.classList.add('active');
        });
    });

    const userTrigger = document.querySelector('.user-trigger');
    const userMenu = document.querySelector('.user-menu-panel');

    if (userTrigger && userMenu) {
        userTrigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = userMenu.hasAttribute('hidden');
            userMenu.toggleAttribute('hidden', !isHidden);
            userTrigger.setAttribute('aria-expanded', String(isHidden));
        });

        document.addEventListener('click', (event) => {
            if (!userMenu.contains(event.target) && !userTrigger.contains(event.target)) {
                userMenu.setAttribute('hidden', 'hidden');
                userTrigger.setAttribute('aria-expanded', 'false');
            }
        });
    }
});
