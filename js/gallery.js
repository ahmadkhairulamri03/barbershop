// js/gallery.js
export function initGallery() {
    const galleryItems = document.querySelectorAll('.gallery__item');
    
    galleryItems.forEach(item => {
        item.addEventListener('click', () => {
            // Placeholder for lightbox functionality
            console.log('Gallery item clicked');
        });
    });
}
