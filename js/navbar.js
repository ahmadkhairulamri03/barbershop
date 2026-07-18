// js/navbar.js
export function initNavbar() {
    const nav = document.querySelector('.navbar');
    
    if (!nav) return;

    window.addEventListener('scroll', () => {
        if (window.scrollY > 100) {
            nav.classList.add('navbar--scrolled');
        } else {
            nav.classList.remove('navbar--scrolled');
        }
    });
}
