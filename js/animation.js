/**
 * Animation module: Scroll Reveal animations using Intersection Observer
 */
export function initAnimation() {
    const revealElements = document.querySelectorAll('.reveal');
    if (revealElements.length === 0) return;

    const observerOptions = {
        root: null,
        rootMargin: '0px 0px -10% 0px', // Trigger slightly before the element fully enters viewport
        threshold: 0.15 // Trigger when 15% of element is visible
    };

    const observerCallback = (entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                // Add active reveal classes
                entry.target.classList.add('reveal-visible');
                entry.target.classList.add('active');
                entry.target.classList.add('reveal--active');
                
                // Once revealed, we don't need to observe it anymore
                observer.unobserve(entry.target);
            }
        });
    };

    const observer = new IntersectionObserver(observerCallback, observerOptions);
    
    revealElements.forEach(element => {
        observer.observe(element);
    });
}
