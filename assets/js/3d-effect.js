/**
 * 3D Interaction Effects for SmartHostel
 * Provides mouse-based tilt effects and enhanced 3D interactions
 */

class Effect3D {
    constructor() {
        this.init();
        this.checkReducedMotion();
        this.bindEvents();
    }

    init() {
        // Add tilt class to elements that should have mouse-based tilt
        this.addTiltEffects();
        this.initializeFloatingElements();
        this.setupIntersectionObserver();
    }

    checkReducedMotion() {
        // Check if user prefers reduced motion
        this.prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        
        if (this.prefersReducedMotion) {
            document.body.classList.add('reduced-motion');
        }
    }

    addTiltEffects() {
        // Add tilt effect to cards, stat cards, and other interactive elements
        const tiltSelectors = [
            '.ui-3d.card',
            '.ui-3d.stat-card',
            '.ui-3d.modal-content'
        ];

        tiltSelectors.forEach(selector => {
            document.querySelectorAll(selector).forEach(element => {
                element.classList.add('ui-3d-tilt');
                this.setupTiltEffect(element);
            });
        });
    }

    setupTiltEffect(element) {
        if (this.prefersReducedMotion) return;

        let isMouseOver = false;
        let currentX = 0;
        let currentY = 0;
        let targetX = 0;
        let targetY = 0;

        const handleMouseMove = (e) => {
            if (!isMouseOver) return;

            const rect = element.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;

            const mouseX = e.clientX - centerX;
            const mouseY = e.clientY - centerY;

            const rotateX = (mouseY / (rect.height / 2)) * -10;
            const rotateY = (mouseX / (rect.width / 2)) * 10;

            targetX = rotateX;
            targetY = rotateY;
        };

        const handleMouseEnter = () => {
            isMouseOver = true;
            element.style.transition = 'transform 0.1s ease-out';
        };

        const handleMouseLeave = () => {
            isMouseOver = false;
            targetX = 0;
            targetY = 0;
            element.style.transition = 'transform 0.3s ease-out';
        };

        const animate = () => {
            if (isMouseOver) {
                currentX += (targetX - currentX) * 0.1;
                currentY += (targetY - currentY) * 0.1;

                element.style.transform = `
                    perspective(1000px)
                    translateZ(20px)
                    rotateX(${currentX}deg)
                    rotateY(${currentY}deg)
                `;
            } else {
                currentX += (targetX - currentX) * 0.1;
                currentY += (targetY - currentY) * 0.1;

                element.style.transform = `
                    perspective(1000px)
                    translateZ(0px)
                    rotateX(${currentX}deg)
                    rotateY(${currentY}deg)
                `;
            }

            requestAnimationFrame(animate);
        };

        // Start animation loop
        animate();

        // Event listeners
        element.addEventListener('mousemove', handleMouseMove);
        element.addEventListener('mouseenter', handleMouseEnter);
        element.addEventListener('mouseleave', handleMouseLeave);

        // Touch support for mobile
        element.addEventListener('touchmove', (e) => {
            const touch = e.touches[0];
            const mouseEvent = new MouseEvent('mousemove', {
                clientX: touch.clientX,
                clientY: touch.clientY
            });
            handleMouseMove(mouseEvent);
        });

        element.addEventListener('touchstart', handleMouseEnter);
        element.addEventListener('touchend', handleMouseLeave);
    }

    initializeFloatingElements() {
        // Add floating effect to specific elements
        const floatingSelectors = [
            '.navbar-brand',
            '.ui-3d-float'
        ];

        floatingSelectors.forEach(selector => {
            document.querySelectorAll(selector).forEach(element => {
                if (!element.classList.contains('ui-3d-float')) {
                    element.classList.add('ui-3d-float');
                }
            });
        });
    }

    setupIntersectionObserver() {
        // Add 3D effects when elements come into viewport
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '50px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('ui-3d-visible');
                    
                    // Add entrance animation
                    if (entry.target.classList.contains('ui-3d')) {
                        this.addEntranceAnimation(entry.target);
                    }
                }
            });
        }, observerOptions);

        // Observe all 3D elements
        document.querySelectorAll('.ui-3d').forEach(element => {
            observer.observe(element);
        });
    }

    addEntranceAnimation(element) {
        if (this.prefersReducedMotion) return;

        element.style.opacity = '0';
        element.style.transform = 'translateY(30px) translateZ(-50px)';
        element.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';

        setTimeout(() => {
            element.style.opacity = '1';
            element.style.transform = 'translateY(0) translateZ(0)';
        }, 100);
    }

    bindEvents() {
        // Add ripple effect to buttons
        this.addRippleEffect();

        // Enhanced click feedback
        this.addClickFeedback();

        // Parallax scrolling effect
        this.addParallaxEffect();

        // Dynamic shadow based on mouse position
        this.addDynamicShadows();
    }

    addRippleEffect() {
        document.querySelectorAll('.ui-3d.btn').forEach(button => {
            button.addEventListener('click', (e) => {
                if (this.prefersReducedMotion) return;

                const ripple = document.createElement('span');
                const rect = button.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;

                ripple.style.cssText = `
                    position: absolute;
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                    background: rgba(255, 255, 255, 0.5);
                    border-radius: 50%;
                    transform: scale(0);
                    animation: ripple 0.6s ease-out;
                    pointer-events: none;
                `;

                button.appendChild(ripple);

                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });

        // Add ripple animation styles
        if (!document.getElementById('ripple-styles')) {
            const style = document.createElement('style');
            style.id = 'ripple-styles';
            style.textContent = `
                @keyframes ripple {
                    to {
                        transform: scale(4);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        }
    }

    addClickFeedback() {
        document.querySelectorAll('.ui-3d').forEach(element => {
            element.addEventListener('mousedown', () => {
                if (this.prefersReducedMotion) return;
                element.style.transform += ' scale(0.98)';
            });

            element.addEventListener('mouseup', () => {
                if (this.prefersReducedMotion) return;
                setTimeout(() => {
                    element.style.transform = element.style.transform.replace(' scale(0.98)', '');
                }, 100);
            });
        });
    }

    addParallaxEffect() {
        if (this.prefersReducedMotion) return;

        let ticking = false;

        const updateParallax = () => {
            const scrolled = window.pageYOffset;
            const parallaxElements = document.querySelectorAll('.ui-3d-parallax');

            parallaxElements.forEach(element => {
                const speed = element.dataset.speed || 0.5;
                const yPos = -(scrolled * speed);
                element.style.transform = `translateY(${yPos}px) translateZ(0)`;
            });

            ticking = false;
        };

        const requestTick = () => {
            if (!ticking) {
                window.requestAnimationFrame(updateParallax);
                ticking = true;
            }
        };

        window.addEventListener('scroll', requestTick);
    }

    addDynamicShadows() {
        if (this.prefersReducedMotion) return;

        document.addEventListener('mousemove', (e) => {
            const cards = document.querySelectorAll('.ui-3d.card, .ui-3d.stat-card');
            
            cards.forEach(card => {
                const rect = card.getBoundingClientRect();
                const centerX = rect.left + rect.width / 2;
                const centerY = rect.top + rect.height / 2;
                
                const distance = Math.sqrt(
                    Math.pow(e.clientX - centerX, 2) + 
                    Math.pow(e.clientY - centerY, 2)
                );
                
                const maxDistance = 300;
                const intensity = Math.max(0, 1 - distance / maxDistance);
                
                if (intensity > 0) {
                    const shadowX = (e.clientX - centerX) * 0.1 * intensity;
                    const shadowY = (e.clientY - centerY) * 0.1 * intensity;
                    
                    card.style.boxShadow = `
                        ${shadowX}px ${shadowY}px 20px rgba(99, 102, 241, ${0.3 * intensity}),
                        0 10px 15px rgba(0, 0, 0, 0.2)
                    `;
                }
            });
        });
    }

    // Public method to add 3D effects to new elements
    addEffect(element, type = 'tilt') {
        if (typeof element === 'string') {
            element = document.querySelector(element);
        }

        if (!element) return;

        element.classList.add('ui-3d');

        switch (type) {
            case 'tilt':
                element.classList.add('ui-3d-tilt');
                this.setupTiltEffect(element);
                break;
            case 'float':
                element.classList.add('ui-3d-float');
                break;
            case 'parallax':
                element.classList.add('ui-3d-parallax');
                element.dataset.speed = element.dataset.speed || '0.5';
                break;
        }
    }

    // Remove 3D effects
    removeEffect(element) {
        if (typeof element === 'string') {
            element = document.querySelector(element);
        }

        if (!element) return;

        element.classList.remove(
            'ui-3d',
            'ui-3d-tilt',
            'ui-3d-float',
            'ui-3d-parallax',
            'ui-3d-visible'
        );
        
        element.style.transform = '';
        element.style.transition = '';
    }
}

// Initialize 3D effects when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.effect3D = new Effect3D();
});

// Make it available globally
window.Effect3D = Effect3D;
