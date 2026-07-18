// js/scroll.js
export function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            
            const target = document.querySelector(targetId);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth'
                });
                
                // Active link handling
                document.querySelectorAll('.navbar__link').forEach(link => {
                    link.classList.remove('navbar__link--active');
                });
                if (this.classList.contains('navbar__link')) {
                    this.classList.add('navbar__link--active');
                }
            }
        });
    });
}
