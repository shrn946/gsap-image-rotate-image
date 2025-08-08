/**
 * Class representing an image that has the repetitive hover effect 
 */
class ImageHover {
    // DOM elements
    DOM = {
        // main element (.image)
        el: null,
        // .image__element
        innerElems: null,
    }
    // Main element background image path
    bgImage;
    // Options that can be passed in data attributes. These are the defaults:
    duration = 0.5; // Duration
    ease = 'power2.inOut'; // Easing function
    stagger = 0; // Stagger value between inner image elements
    scaleInterval = 0.1; // Scale interval between inner image elements
    rotationInterval = 0; // Rotation interval between inner image elements
    innerTotal = 4; // Total number of inner image elements
    transformOrigin = '50% 50%'; // Transform origin
    hoverTimeline;

    /**
     * Constructor.
     * @param {Element} DOM_el - the .image element
     */
    constructor(DOM_el) {
        // Main element
        this.DOM = { el: DOM_el };

        // Options from data attributes
        this.duration = parseFloat(this.DOM.el.dataset.repetitionDuration) || this.duration;
        this.ease = this.DOM.el.dataset.repetitionEase || this.ease;
        this.stagger = parseFloat(this.DOM.el.dataset.repetitionStagger) || this.stagger;
        this.scaleInterval = parseFloat(this.DOM.el.dataset.repetitionScaleInterval) || this.scaleInterval;
        this.rotationInterval = parseFloat(this.DOM.el.dataset.repetitionRotationInterval) || this.rotationInterval;
        this.innerTotal = parseInt(this.DOM.el.dataset.repetitionCount) || this.innerTotal;
        this.transformOrigin = this.DOM.el.dataset.repetitionOrigin || this.transformOrigin;

        // Get the background image URL
        const match = /(?:\(['"]?)(.*?)(?:['"]?\))/.exec(this.DOM.el.style.backgroundImage);
        this.bgImage = match ? match[1] : '';

        // Remove the background image from main element
        gsap.set(this.DOM.el, { backgroundImage: 'none' });

        // Ensure minimum 2 inner elements
        this.innerTotal = this.innerTotal <= 1 ? 2 : this.innerTotal;

        // Create inner elements
        let innerHTML = '';
        for (let i = 0; i < this.innerTotal; ++i) {
            innerHTML += `<div class="image__element" style="background-image:url(${this.bgImage})"></div>`;
        }

        // Insert inner elements
        this.DOM.el.innerHTML = innerHTML;

        // Get inner .image__element
        this.DOM.innerElems = this.DOM.el.querySelectorAll('.image__element');

        // Set transform origin
        gsap.set(this.DOM.el, { transformOrigin: this.transformOrigin });

        // Create animation
        this.createHoverTimeline();

        // Bind events
        this.initEvents();
    }

    /**
     * Create the gsap timeline for the hover in/out animation
     */
    createHoverTimeline() {
        const getScaleValue = i => {
            let scaleValue = 1 - this.scaleInterval * i;
            return scaleValue >= 0 ? scaleValue : 0;
        };

        const getRotationValue = i => i ? i * this.rotationInterval : 0;

        this.hoverTimeline = gsap.timeline({ paused: true }).to(this.DOM.innerElems, {
            scale: i => getScaleValue(i),
            rotation: i => getRotationValue(i),
            duration: this.duration,
            ease: this.ease,
            stagger: this.stagger
        });
    }

    /**
     * Initializes mouse events
     */
    initEvents() {
        this.onMouseEnterFn = () => this.mouseEnter();
        this.onMouseLeaveFn = () => this.mouseLeave();
        this.DOM.el.addEventListener('mouseenter', this.onMouseEnterFn);
        this.DOM.el.addEventListener('mouseleave', this.onMouseLeaveFn);
    }

    /**
     * Mouse enter event
     */
    mouseEnter() {
        this.hoverTimeline.play();
    }

    /**
     * Mouse leave event
     */
    mouseLeave() {
        this.hoverTimeline.reverse();
    }
}

// Initialize all elements with class `.image`
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.image').forEach((el) => {
        new ImageHover(el);
    });
});
