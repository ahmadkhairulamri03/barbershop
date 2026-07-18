/**
 * WhatsApp module: Appends customized, pre-filled query text template parameters dynamically
 */
export function initWhatsApp() {
    const phoneNumber = '628123456789';

    // 1. Update Hero Actions
    const heroBtn = document.querySelector('.hero__button--primary');
    if (heroBtn) {
        const text = encodeURIComponent('Halo Kallolo Barbershop, saya tertarik untuk booking layanan grooming premium.');
        heroBtn.setAttribute('href', `https://wa.me/${phoneNumber}?text=${text}`);
    }

    // 2. Update Service Cards
    const serviceCards = document.querySelectorAll('.service-card');
    serviceCards.forEach(card => {
        const titleEl = card.querySelector('.service-card__title');
        const waBtn = card.querySelector('.service-card__button');
        if (titleEl && waBtn) {
            const serviceName = titleEl.textContent.trim();
            const text = encodeURIComponent(`Halo Kallolo Barbershop, saya ingin bertanya dan booking layanan: ${serviceName}.`);
            waBtn.setAttribute('href', `https://wa.me/${phoneNumber}?text=${text}`);
            waBtn.setAttribute('target', '_blank');
        }
    });

    // 3. Update Contact CTA
    const contactBtn = document.querySelector('.contact__button');
    if (contactBtn) {
        const text = encodeURIComponent('Halo Kallolo Barbershop, saya ingin menanyakan lokasi atau jadwal operasional.');
        contactBtn.setAttribute('href', `https://wa.me/${phoneNumber}?text=${text}`);
        contactBtn.setAttribute('target', '_blank');
    }

    // 4. Update Floating Button
    const floatBtn = document.querySelector('.whatsapp-float__button');
    if (floatBtn) {
        const text = encodeURIComponent('Halo Kallolo Barbershop, saya ingin melakukan reservasi grooming.');
        floatBtn.setAttribute('href', `https://wa.me/${phoneNumber}?text=${text}`);
    }
}
