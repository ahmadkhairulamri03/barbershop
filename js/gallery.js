/**
 * Gallery module: Lightbox overlay on item click
 */
export function initGallery() {
    const galleryItems = document.querySelectorAll('.gallery__item');
    if (galleryItems.length === 0) return;

    galleryItems.forEach(item => {
        item.addEventListener('click', () => {
            const imageEl = item.querySelector('.gallery__image');
            if (!imageEl) return;

            // Get background image URL
            const bgImageStyle = window.getComputedStyle(imageEl).backgroundImage;
            const imageUrl = bgImageStyle.replace(/^url\(["']?/, '').replace(/["']?\)$/, '');
            
            if (imageUrl && imageUrl !== 'none') {
                openLightbox(imageUrl);
            }
        });
    });
}

function openLightbox(src) {
    // Create lightbox wrapper
    const lightbox = document.createElement('div');
    lightbox.className = 'gallery-lightbox';
    
    // Style lightbox container
    lightbox.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background-color: rgba(5, 5, 5, 0.95);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        opacity: 0;
        transition: opacity var(--transition-normal);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    `;

    // Create content container
    const content = document.createElement('div');
    content.style.cssText = `
        position: relative;
        max-width: 90%;
        max-height: 85%;
        transform: scale(0.9);
        transition: transform var(--transition-normal);
        border-radius: var(--border-radius-lg);
        overflow: hidden;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-lg);
    `;

    // Create image element
    const img = document.createElement('img');
    img.src = src;
    img.alt = 'Gallery Preview';
    img.style.cssText = `
        display: block;
        max-width: 100%;
        max-height: 85vh;
        object-fit: contain;
    `;

    // Create close button
    const closeBtn = document.createElement('button');
    closeBtn.innerHTML = '<span class="material-symbols-outlined">close</span>';
    closeBtn.style.cssText = `
        position: absolute;
        top: var(--spacing-6);
        right: var(--spacing-6);
        color: var(--accent);
        background: rgba(251, 250, 249, 0.05);
        border: 1px solid var(--border-color);
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color var(--transition-fast), transform var(--transition-fast);
        z-index: 1001;
    `;

    closeBtn.addEventListener('mouseenter', () => {
        closeBtn.style.backgroundColor = 'var(--primary)';
        closeBtn.style.borderColor = 'var(--primary)';
        closeBtn.style.transform = 'scale(1.1)';
    });

    closeBtn.addEventListener('mouseleave', () => {
        closeBtn.style.backgroundColor = 'rgba(251, 250, 249, 0.05)';
        closeBtn.style.borderColor = 'var(--border-color)';
        closeBtn.style.transform = 'scale(1)';
    });

    // Assemble components
    content.appendChild(img);
    lightbox.appendChild(content);
    lightbox.appendChild(closeBtn);
    document.body.appendChild(lightbox);

    // Fade in animation
    requestAnimationFrame(() => {
        lightbox.style.opacity = '1';
        content.style.transform = 'scale(1)';
    });

    // Close function
    const closeLightbox = () => {
        lightbox.style.opacity = '0';
        content.style.transform = 'scale(0.9)';
        setTimeout(() => {
            lightbox.remove();
        }, 300); // matches --transition-normal (0.3s)
    };

    // Event listeners for close
    closeBtn.addEventListener('click', closeLightbox);
    lightbox.addEventListener('click', (e) => {
        if (e.target === lightbox) {
            closeLightbox();
        }
    });

    // Prevent body scroll when lightbox is open
    lightbox.addEventListener('wheel', (e) => e.preventDefault(), { passive: false });
    lightbox.addEventListener('touchmove', (e) => e.preventDefault(), { passive: false });
}
