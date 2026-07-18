/**
 * Scroll module: Smooth scroll for internal links & Back to Top button
 */
export function initScroll() {
    // 1. Smooth scrolling for internal anchor links
    const links = document.querySelectorAll('a[href^="#"]');
    
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                e.preventDefault();
                
                const headerOffset = 80;
                const elementPosition = targetElement.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.scrollY - headerOffset;
                
                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });

    // 2. Dynamic Back to Top Button
    const backToTopBtn = document.createElement('button');
    backToTopBtn.className = 'back-to-top';
    backToTopBtn.setAttribute('aria-label', 'Back to top');
    backToTopBtn.innerHTML = '<span class="material-symbols-outlined">arrow_upward</span>';

    // Style the button dynamically in JS
    backToTopBtn.style.cssText = `
        position: fixed;
        bottom: var(--spacing-6);
        left: var(--spacing-6);
        width: 50px;
        height: 50px;
        background-color: var(--primary);
        color: var(--accent);
        border: none;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: var(--shadow-lg);
        cursor: pointer;
        opacity: 0;
        visibility: hidden;
        transition: opacity var(--transition-normal), visibility var(--transition-normal), transform var(--transition-fast), background-color var(--transition-fast);
        z-index: var(--z-floating);
    `;

    document.body.appendChild(backToTopBtn);

    // Hover effect
    backToTopBtn.addEventListener('mouseenter', () => {
        backToTopBtn.style.transform = 'scale(1.1) translateY(-3px)';
        backToTopBtn.style.backgroundColor = 'var(--primary-hover)';
        backToTopBtn.style.boxShadow = 'var(--shadow-glow)';
    });

    backToTopBtn.addEventListener('mouseleave', () => {
        backToTopBtn.style.transform = 'scale(1) translateY(0)';
        backToTopBtn.style.backgroundColor = 'var(--primary)';
        backToTopBtn.style.boxShadow = 'var(--shadow-lg)';
    });

    // Show/hide on scroll
    window.addEventListener('scroll', () => {
        if (window.scrollY > 400) {
            backToTopBtn.style.opacity = '1';
            backToTopBtn.style.visibility = 'visible';
        } else {
            backToTopBtn.style.opacity = '0';
            backToTopBtn.style.visibility = 'hidden';
        }
    });

    // Scroll to top action
    backToTopBtn.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
}
