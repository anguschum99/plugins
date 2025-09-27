/**
 * Asymmetric Slider Logic
 * Handles initialization and interaction for all slider instances on the page.
 */

window.onload = function() {
    // Select all slider containers on the page
    const sliders = document.querySelectorAll('.asym-slider-container');

    // Iterate over each slider instance and initialize it
    sliders.forEach(sliderContainer => {
        try {
            initializeSlider(sliderContainer);
        } catch (e) {
            console.error("Failed to initialize slider instance:", sliderContainer.dataset.instanceId, e);
        }
    });
};

/**
 * Initializes the slider logic for a single instance.
 * @param {HTMLElement} sliderContainer - The main wrapper div for the slider instance.
 */
function initializeSlider(sliderContainer) {
    const slideDataRaw = sliderContainer.dataset.slideData;
    let slideData;
    
    try {
        slideData = JSON.parse(slideDataRaw);
    } catch (e) {
        console.error("JSON parsing error for slide data:", e);
        return;
    }

    if (!slideData || slideData.length === 0) {
        console.warn("Slider initialization aborted: No slide data found.");
        return;
    }

    // --- Element Selection ---
    const instanceId = sliderContainer.dataset.instanceId;
    const thumbnailRow = sliderContainer.querySelector('.asym-thumbnail-row');
    const prevBtn = sliderContainer.querySelector('.asym-prev-btn');
    const nextBtn = sliderContainer.querySelector('.asym-next-btn');
    const mainSlideContainer = sliderContainer.querySelector('.slide-container');
    const slideItemElements = mainSlideContainer.querySelectorAll('.slide-item');

    let currentIndex = 0; // The index of the current main slide (0-based)

    // --- State Management Helpers ---

    /**
     * Safely gets the slide data for a relative index, handling wrap-around.
     */
    const getSlideData = (baseIndex, offset) => {
        const total = slideData.length;
        let index = baseIndex + offset;

        // Handle wrapping (infinite loop)
        if (index >= total) {
            index %= total;
        } else if (index < 0) {
            index = total - (Math.abs(index) % total);
        }
        return slideData[index];
    };

    /**
     * Updates the content and position of the three main display slides.
     */
    const updateSlider = (newIndex) => {
        currentIndex = newIndex;

        // Reset classes on all three slide items before updating
        slideItemElements.forEach(item => {
            item.classList.remove('active-01', 'active-02', 'active-03');
        });

        // 1. Update the content (image source and number)
        for (let i = 0; i < slideItemElements.length; i++) {
            const data = getSlideData(currentIndex, i);
            const element = slideItemElements[i];
            
            element.querySelector('.slide-img').src = data.mainUrl;
            element.querySelector('.slide-number').textContent = data.num;

            // Apply the new position/style class
            element.classList.add(`active-0${i + 1}`);

            // Re-attach click handler for preview slides
            element.onclick = () => {
                // If clicking on slide 02 or 03, advance the slider
                if (i > 0) {
                    updateSlider(getSlideData(currentIndex, i).id - 1); 
                }
            };
        }

        updateThumbnails();
    };

    /**
     * Initializes the thumbnail row HTML structure and click handlers.
     */
    const initializeThumbnails = () => {
        thumbnailRow.innerHTML = ''; // Clear previous thumbnails

        slideData.forEach((slide, index) => {
            const thumbImg = document.createElement('img');
            thumbImg.src = slide.mainUrl;
            thumbImg.alt = `Thumbnail ${slide.num}`;
            thumbImg.dataset.slideIndex = index; // Store 0-based index
            
            thumbImg.className = 'thumbnail-item';

            // Click handler to jump to the selected slide
            thumbImg.onclick = () => {
                updateSlider(index); // Jump to the 0-based index
            };

            thumbnailRow.appendChild(thumbImg);
        });
    };
    
    /**
     * Updates the active thumbnail visual state.
     */
    const updateThumbnails = () => {
        const thumbnails = thumbnailRow.querySelectorAll('.thumbnail-item');
        
        // Remove active class from all
        thumbnails.forEach(thumb => thumb.classList.remove('thumbnail-active'));

        // Highlight the thumbnail corresponding to the current main slide
        const activeThumbnail = thumbnailRow.querySelector(`[data-slide-index="${currentIndex}"]`);
        if (activeThumbnail) {
            activeThumbnail.classList.add('thumbnail-active');
        }
    };


    // --- Event Listeners ---
    prevBtn.addEventListener('click', () => {
        const total = slideData.length;
        let newIndex = (currentIndex - 1 + total) % total;
        updateSlider(newIndex);
    });

    nextBtn.addEventListener('click', () => {
        const total = slideData.length;
        let newIndex = (currentIndex + 1) % total;
        updateSlider(newIndex);
    });

    // --- Initialization ---
    initializeThumbnails();
    updateSlider(0); // Start at the first slide
}
