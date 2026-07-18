// js/main.js
import { initNavbar } from './navbar.js';
import { initMobileMenu } from './mobile-menu.js';
import { initSmoothScroll } from './scroll.js';
import { initGallery } from './gallery.js';
import { initWhatsApp } from './whatsapp.js';
import { initScrollReveal } from './animation.js';

document.addEventListener('DOMContentLoaded', () => {
    initNavbar();
    initMobileMenu();
    initSmoothScroll();
    initGallery();
    initWhatsApp();
    initScrollReveal();
});
