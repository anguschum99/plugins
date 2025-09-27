jQuery(document).ready(function($) {

    // Ensure imfpData (localized data from PHP) is available
    if (typeof imfpData === 'undefined') {
        console.error('Interactive Map: imfpData is not available. Check PHP localization.');
        return;
    }

    const $appContainer = $('#imfp-app-container');
    const locations = JSON.parse(imfpData.locationsData || '[]');

    // --- 1. CSS Injection (Front-end Styles) ---
    // Inject the necessary CSS for the frontend layout and markers.
    // We are using a fluid, responsive layout here.
    const frontendStyles = `
        /* Main Container for the entire application */
        #imfp-app-container {
            font-family: Arial, sans-serif;
            max-width: 1200px; /* Maximum overall width for large screens */
            margin: 0 auto;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease-in-out;
            background-color: #F9FAFB;
            display: flex; /* Initial flex layout */
            flex-direction: column;
        }

        /* Wrapper for Map and Sidebar (uses flex when sidebar is active) */
        #imfp-map-wrapper {
            position: relative;
            width: 100%;
            height: auto;
            display: flex; /* Primary layout controller */
            flex-direction: column; /* Default stack on mobile/inactive */
            transition: flex-direction 0.3s ease;
        }

        /* Map Container */
        #imfp-map-container {
            position: relative;
            flex-grow: 1;
            width: 100%; /* Full width when inactive or on mobile */
            transition: width 0.3s ease, flex-basis 0.3s ease;
            cursor: pointer;
            overflow: hidden;
            border-radius: 8px 8px 0 0;
        }
        
        /* Map Image */
        #imfp-map-image {
            display: block;
            width: 100%;
            height: auto;
        }
        
        /* Hotspot Markers */
        .imfp-hotspot {
            position: absolute;
            width: 24px;
            height: 24px;
            background-color: #EF4444; /* Red */
            border: 4px solid #FBBF24; /* Yellow Border */
            border-radius: 50%;
            transform: translate(-50%, -50%);
            cursor: pointer;
            z-index: 10;
            transition: all 0.2s ease-in-out;
        }
        .imfp-hotspot:hover {
            transform: translate(-50%, -50%) scale(1.3);
            background-color: #10B981; /* Green on hover */
        }
        .imfp-hotspot.active {
            background-color: #3B82F6; /* Blue when active */
            border-color: #1D4ED8;
            transform: translate(-50%, -50%) scale(1.5);
            box-shadow: 0 0 10px rgba(59, 130, 246, 0.8);
        }

        /* Sidebar Details Panel */
        #imfp-details-sidebar {
            background: white;
            padding: 20px;
            box-sizing: border-box;
            width: 100%; /* Default mobile width */
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            transition: all 0.3s ease-in-out;
            border-top: 1px solid #E5E7EB;
        }

        /* === ACTIVE STATE: MAP LARGER FIX === */
        
        /* Apply flex layout on desktop when active */
        #imfp-app-container.active #imfp-map-wrapper {
            flex-direction: row; /* Layout side-by-side on desktop */
            min-height: 500px; /* Ensure a decent height for the split view */
        }
        
        /* Map is 70% of the container width when active */
        #imfp-app-container.active #imfp-map-container {
            width: 70%; 
            flex-basis: 70%;
            border-radius: 8px 0 0 8px;
        }

        /* Sidebar is 30% of the container width when active */
        #imfp-app-container.active #imfp-details-sidebar {
            max-height: 1000px; /* Arbitrarily large value to ensure content fits */
            opacity: 1;
            width: 30%;
            flex-basis: 30%;
            border-top: none;
            border-left: 1px solid #E5E7EB;
            border-radius: 0 8px 8px 0;
        }

        /* Sidebar content styling */
        #imfp-details-sidebar h2 {
            margin-top: 0;
            color: #1F2937;
            border-bottom: 2px solid #E5E7EB;
            padding-bottom: 10px;
        }
        #imfp-details-sidebar p {
            color: #4B5563;
            line-height: 1.6;
        }
        #imfp-details-sidebar img {
            max-width: 100%;
            height: auto;
            border-radius: 4px;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        /* Close Button Styling */
        #imfp-close-button {
            float: right;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #9CA3AF;
            padding: 0;
            line-height: 1;
        }
        #imfp-close-button:hover {
            color: #EF4444;
        }
        
        /* --- Mobile Responsiveness (Screen size < 768px) --- */
        @media (max-width: 768px) {
            #imfp-app-container {
                border-radius: 0; /* Full screen look on mobile */
            }
            /* Stack Map and Sidebar vertically on mobile */
            #imfp-app-container.active #imfp-map-wrapper {
                flex-direction: column;
                min-height: auto;
            }
            #imfp-app-container.active #imfp-map-container {
                width: 100%; 
                flex-basis: 100%;
                border-radius: 8px 8px 0 0;
            }
            #imfp-app-container.active #imfp-details-sidebar {
                width: 100%;
                flex-basis: 100%;
                border-left: none;
                border-top: 1px solid #E5E7EB;
                border-radius: 0 0 8px 8px;
            }
        }
    `;
    
    // Append the styles to the document head
    $('head').append('<style>' + frontendStyles + '</style>');


    // --- 2. HTML Rendering ---
    
    // Construct the main application HTML structure
    const appHtml = `
        <div id="imfp-map-wrapper">
            <div id="imfp-map-container">
                <img id="imfp-map-image" src="${imfpData.mapImageUrl}" alt="Interactive Map" onerror="this.onerror=null;this.src='https://placehold.co/1000x600/1E40AF/FFFFFF?text=Map+Image+Not+Found';">
            </div>
            <div id="imfp-details-sidebar">
                <button id="imfp-close-button" title="Close Details">&times;</button>
                <div id="imfp-sidebar-content">
                    <!-- Content will be injected here -->
                </div>
            </div>
        </div>
    `;

    $appContainer.html(appHtml);
    const $mapContainer = $('#imfp-map-container');
    const $sidebar = $('#imfp-details-sidebar');
    const $sidebarContent = $('#imfp-sidebar-content');


    // --- 3. Hotspot Rendering ---

    /**
     * Renders all hotspots based on the localized data.
     */
    function renderHotspots() {
        locations.forEach(location => {
            const { id, coords, name } = location;
            
            // Only render if coordinates exist
            if (coords && coords.top && coords.left) {
                const $hotspot = $('<div></div>')
                    .addClass('imfp-hotspot')
                    .attr('data-id', id)
                    .attr('title', name)
                    .css({
                        top: coords.top,
                        left: coords.left
                    });
                
                $mapContainer.append($hotspot);
            }
        });
    }

    // --- 4. Event Handlers ---

    /**
     * Opens the sidebar and displays details for the selected location.
     * @param {object} location - The data object for the location.
     */
    function showDetails(location) {
        // Build the content for the sidebar
        let contentHtml = `
            <h2>${location.name}</h2>
            ${location.unit ? `<p><strong>Unit/Address:</strong> ${location.unit}</p>` : ''}
        `;
        
        // Add image if available
        if (location.imageUrl) {
            contentHtml += `<img src="${location.imageUrl}" alt="Image of ${location.name}" onerror="this.onerror=null;this.src='https://placehold.co/300x200/94A3B8/FFFFFF?text=Image+Unavailable';" />`;
        }
        
        // Add description if available
        if (location.description) {
            contentHtml += `<p>${location.description.replace(/\n/g, '<br>')}</p>`;
        } else {
            contentHtml += `<p>No description available for this location.</p>`;
        }
        
        // Inject content
        $sidebarContent.html(contentHtml);
        
        // Add active classes to container and marker
        $appContainer.addClass('active');
        $('.imfp-hotspot.active').removeClass('active');
        $mapContainer.find(`.imfp-hotspot[data-id="${location.id}"]`).addClass('active');
    }

    /**
     * Closes the sidebar and resets the view.
     */
    function hideDetails() {
        $appContainer.removeClass('active');
        $('.imfp-hotspot.active').removeClass('active');
    }

    // Hotspot Click Handler
    $mapContainer.on('click', '.imfp-hotspot', function(e) {
        e.stopPropagation(); // Prevent the map container click from propagating
        const hotspotId = $(this).attr('data-id');
        const selectedLocation = locations.find(loc => loc.id === hotspotId);
        
        if (selectedLocation) {
            showDetails(selectedLocation);
        }
    });

    // Close Button Handler
    $sidebar.on('click', '#imfp-close-button', function() {
        hideDetails();
    });

    // Map Click Handler (Clicking empty map space closes sidebar)
    $mapContainer.on('click', function() {
        hideDetails();
    });


    // --- 5. Initialization ---
    renderHotspots();

    // Check if there are any locations to display a default message
    if (locations.length === 0) {
        $mapContainer.append('<p style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: #6B7280; font-size: 1.2em; text-align: center;">Map is ready, but no locations have been configured yet!</p>');
    }
});
