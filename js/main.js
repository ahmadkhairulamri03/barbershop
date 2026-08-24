/**
 * main.js - Entry point for Kallolo Barbershop JavaScript modules
 */
import { initNavbar } from './navbar.js';
import { initMobileMenu } from './mobile-menu.js';
import { initScroll } from './scroll.js';
import { initGallery } from './gallery.js';
import { initWhatsApp } from './whatsapp.js';
import { initAnimation } from './animation.js';
import { initBooking } from './booking.js';

document.addEventListener('DOMContentLoaded', () => {
    // Initialize navbar sticky and active states
    initNavbar();
    
    // Initialize dynamic mobile hamburger menu toggle
    initMobileMenu();
    
    // Initialize smooth scrolling and back to top controls
    initScroll();
    
    // Initialize gallery preview lightbox
    initGallery();
    
    // Initialize custom WhatsApp query configurations
    initWhatsApp();
    
    // Initialize Intersection Observer scroll reveal effects
    initAnimation();

    // Initialize Booking Modal
    initBooking();
});
