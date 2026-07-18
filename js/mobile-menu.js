/**
 * Mobile Menu module: Dynamically inserts and manages hamburger toggle for mobile devices
 */
export function initMobileMenu() {
    const container = document.querySelector('.navbar__container');
    const menu = document.querySelector('.navbar__menu');
    const links = document.querySelectorAll('.navbar__link');
    
    if (!container || !menu) return;

    // Create toggle button dynamically
    const toggleBtn = document.createElement('button');
    toggleBtn.className = 'navbar__toggle';
    toggleBtn.setAttribute('aria-label', 'Toggle Menu');
    toggleBtn.innerHTML = '<span class="material-symbols-outlined">menu</span>';
    
    // Style toggle button inside JS (relying on var variables)
    toggleBtn.style.cssText = `
        display: none;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        color: var(--accent);
        cursor: pointer;
        transition: color var(--transition-fast), transform var(--transition-fast);
        z-index: calc(var(--z-navbar) + 1);
        margin-left: auto;
        margin-right: var(--spacing-4);
    `;

    // Insert toggle button before the CTA button
    const cta = container.querySelector('.navbar__cta');
    if (cta) {
        container.insertBefore(toggleBtn, cta);
    } else {
        container.appendChild(toggleBtn);
    }

    // Toggle menu function
    const toggleMenu = () => {
        const isOpen = menu.classList.contains('navbar__menu--open');
        if (isOpen) {
            menu.classList.remove('navbar__menu--open');
            menu.classList.remove('active');
            toggleBtn.innerHTML = '<span class="material-symbols-outlined">menu</span>';
            toggleBtn.style.transform = 'rotate(0deg)';
        } else {
            menu.classList.add('navbar__menu--open');
            menu.classList.add('active');
            toggleBtn.innerHTML = '<span class="material-symbols-outlined">close</span>';
            toggleBtn.style.transform = 'rotate(90deg)';
        }
    };

    toggleBtn.addEventListener('click', toggleMenu);

    // Close menu when clicking nav link
    links.forEach(link => {
        link.addEventListener('click', () => {
            if (menu.classList.contains('navbar__menu--open')) {
                toggleMenu();
            }
        });
    });

    // Handle screen resize dynamically
    const handleResize = () => {
        if (window.innerWidth <= 768) {
            toggleBtn.style.display = 'inline-flex';
        } else {
            toggleBtn.style.display = 'none';
            menu.classList.remove('navbar__menu--open');
            menu.classList.remove('active');
            toggleBtn.innerHTML = '<span class="material-symbols-outlined">menu</span>';
            toggleBtn.style.transform = 'rotate(0deg)';
        }
    };

    window.addEventListener('resize', handleResize);
    handleResize(); // Initial check
}
