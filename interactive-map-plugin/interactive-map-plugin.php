<?php
/*
Plugin Name: Interactive Floor Plan Map
Description: Creates an interactive map (like a floor plan) with clickable hotspots that display location details in a sidebar.
Version: 1.6.8
Author: Gemini
*/

// Define a constant for the plugin path (used in the JS file)
define( 'IMFP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// --- 1. ADMIN PANEL SETUP ---

/**
 * Register the Admin Menu
 */
function imfp_add_admin_menu() {
    add_menu_page(
        'Interactive Map Settings',
        'Interactive Map',
        'manage_options',
        'interactive-map-settings',
        'imfp_settings_page',
        'dashicons-location-alt',
        85 // Menu position
    );
}
add_action( 'admin_menu', 'imfp_add_admin_menu' );

/**
 * Register settings and fields
 */
function imfp_settings_init() {
    // Setting for the Map Image URL
    register_setting( 'imfp_settings_group', 'imfp_map_image_url' );

    // Setting for the Hotspot/Location Data (JSON string)
    register_setting( 'imfp_settings_group', 'imfp_locations_data', 'imfp_sanitize_locations' );

    add_settings_section(
        'imfp_section_general',
        'Map Configuration',
        'imfp_section_general_callback',
        'interactive-map-settings'
    );

    add_settings_field(
        'imfp_map_image_url',
        'Upload Floor Plan Image',
        'imfp_map_image_url_render',
        'interactive-map-settings',
        'imfp_section_general'
    );

    add_settings_field(
        'imfp_locations_data',
        'Interactive Locations/Hotspots',
        'imfp_locations_data_render',
        'interactive-map-settings',
        'imfp_section_general'
    );
}
add_action( 'admin_init', 'imfp_settings_init' );

/**
 * Sanitize the incoming location data JSON string
 */
function imfp_sanitize_locations( $input ) {
    $decoded = json_decode( stripslashes( $input ), true );
    if ( is_array( $decoded ) ) {
        // We re-encode it to ensure it is stored cleanly as JSON string
        return wp_json_encode( $decoded );
    }
    return '[]'; // Return empty array JSON string on failure
}

// Section callback
function imfp_section_general_callback() {
    echo '<p>Configure the main map image and the specific locations below. The plugin supports **unlimited hotspots**.</p>';
}

/**
 * Render function for the Map Image URL and media uploader integration HTML
 */
function imfp_map_image_url_render() {
    $url = get_option( 'imfp_map_image_url' );
    // Default placeholder URL if no image is set
    $default_placeholder = 'https://placehold.co/300x200/D1D5DB/4B5563?text=No+Image+Set';
    $image_src = $url ? $url : $default_placeholder;

    // Output the HTML fields
    echo '<input type="text" id="imfp_map_image_url" name="imfp_map_image_url" value="' . esc_attr($url) . '" class="regular-text" style="width: 70%;">';
    echo '<input type="button" id="imfp_upload_button" class="button button-secondary" value="Select/Upload Image">';
    echo '<p class="description">Upload the main floor plan or map image. Click "Save Map Image" after uploading.</p>';
    echo '<div id="imfp-image-preview-wrapper" style="margin-top: 15px;">';
    echo '<img id="imfp-image-preview" src="' . esc_url($image_src) . '" style="max-width: 300px; height: auto; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"> (Current Map Image)';
    echo '</div>';
}

/**
 * Helper function to render a single location field set
 */
function imfp_render_location_fields( $index, $location ) {
    // Defensive initialization of coordinate keys
    $coords = isset($location['coords']) && is_array($location['coords']) ? $location['coords'] : [];

    $is_template = $index === '{{INDEX}}';
    
    // Default to closed for better management, but open the first item on load if not a template
    $is_open = !$is_template && $index === 0;

    // Placeholder for the template ID, replaced by unique JS ID when a new item is added.
    if ($is_template) {
        $id = 'NEW_ID_PLACEHOLDER';
    } else {
        $id = isset($location['id']) ? esc_attr($location['id']) : uniqid('unit_');
    }

    $name = isset($location['name']) ? esc_attr($location['name']) : '';
    $unit = isset($location['unit']) ? esc_attr($location['unit']) : '';
    $desc = isset($location['description']) ? esc_textarea($location['description']) : '';
    $img = isset($location['imageUrl']) ? esc_attr($location['imageUrl']) : '';
    $top = isset($coords['top']) ? esc_attr($coords['top']) : '';
    $left = isset($coords['left']) ? esc_attr($coords['left']) : '';

    $display_style = $is_template ? 'display: none;' : '';
    $content_display_style = $is_open ? '' : 'display: none;';
    $icon_class = $is_open ? 'dashicons-arrow-down-alt2' : 'dashicons-arrow-right-alt2';


    echo '<div class="imfp-location-item postbox ' . ( $is_open ? 'active-open' : '' ) . '" data-id="' . $id . '" style="padding: 0; margin-bottom: 10px; border-left: 5px solid #ccc; ' . $display_style . '">';
    
    // Header section (Clickable to toggle content)
    echo '<div class="imfp-location-header" style="cursor: pointer; padding: 15px; background: #fff; border-bottom: 1px solid #eee;">';
    echo '<span class="imfp-collapse-icon dashicons ' . $icon_class . '" style="margin-right: 5px; color: #666; vertical-align: middle;"></span>';
    echo '<h3 style="display: inline-block; margin: 0; font-size: 1em; font-weight: 600;">Location: <span class="imfp-location-name-preview">' . ( $name ? $name : 'New Hotspot' ) . '</span></h3>';
    echo '<button type="button" class="imfp-remove-location button button-secondary" style="float: right; margin-top: -3px;">Remove</button>';
    echo '</div>';
    
    // Content section (Collapsible)
    echo '<div class="imfp-location-content" style="' . $content_display_style . ' padding: 10px 15px 15px 15px; background: #f9f9f9;">';

    // Hidden ID field (needed for frontend identification)
    echo '<input type="hidden" class="imfp-field imfp-id" value="' . $id . '">';

    echo '<table class="form-table">';
    echo '<tr><th>Name (Title)</th><td><input type="text" class="imfp-field imfp-name regular-text" value="' . $name . '" data-index="' . $index . '" required></td></tr>';
    echo '<tr><th>Unit/Address</th><td><input type="text" class="imfp-field imfp-unit regular-text" value="' . $unit . '" data-index="' . $index . '"></td></tr>';
    echo '<tr><th>Description</th><td><textarea class="imfp-field imfp-description large-text" rows="3" cols="50" data-index="' . $index . '">' . $desc . '</textarea></td></tr>';
    echo '<tr><th>Image URL (for Sidebar)</th><td><input type="text" class="imfp-field imfp-image-url regular-text" value="' . $img . '" data-index="' . $index . '" style="width: 80%;">';
    echo '<button type="button" class="imfp-media-upload button button-secondary">Upload</button></td></tr>';
    // Coordinate fields are now readonly/hidden from typing
    echo '<tr><th>Coordinates (Top %)</th><td><input type="text" class="imfp-field imfp-top regular-text" value="' . $top . '" data-index="' . $index . '" placeholder="Click map to set" readonly></td></tr>';
    echo '<tr><th>Coordinates (Left %)</th><td><input type="text" class="imfp-field imfp-left regular-text" value="' . $left . '" data-index="' . $index . '" placeholder="Click map to set" readonly></td></tr>';
    echo '</table>';
    
    echo '</div>'; // end imfp-location-content
    echo '</div>'; // end imfp-location-item
}

/**
 * Render function for Location Data Repeater Fields (Refactored for Map Editor View)
 */
function imfp_locations_data_render() {
    $locations_json = get_option( 'imfp_locations_data', '[]' );
    $locations = json_decode( $locations_json, true );
    if ( ! is_array( $locations ) ) {
        $locations = [];
    }
    
    $map_image_url = get_option( 'imfp_map_image_url' );

    // Main Flex Container for Map (Left) and Repeater (Right)
    echo '<div style="display: flex; gap: 20px; flex-wrap: wrap; margin-top: 20px;">';
    
    // --- LEFT COLUMN: Interactive Map Preview ---
    echo '<div id="imfp-admin-map-preview-container" style="flex: 2; min-width: 300px; max-width: 70%; position: relative;">';
    echo '<h4>Map Editor: Click on the image below to set marker position.</h4>';
    
    // Map Wrapper: This is where we capture clicks
    echo '<div id="imfp-admin-map-wrapper" style="position: relative; width: 100%; border: 1px solid #ccc; background: #eee; border-radius: 6px; overflow: hidden; cursor: crosshair;">';
    echo '<img id="imfp-admin-map-image" src="' . esc_url($map_image_url) . '" style="width: 100%; height: auto; display: block;" />';
    // This overlay holds the visible markers
    echo '<div id="imfp-admin-markers-overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"></div>';
    echo '</div>'; // end imfp-admin-map-wrapper
    
    echo '<p class="description imfp-map-instruction">**To add a NEW hotspot:** Click an empty space on the map. **To move an existing hotspot:** Click the location on the right, then click the new map position.</p>';
    echo '</div>'; // end imfp-admin-map-preview-container

    // --- RIGHT COLUMN: Location Repeater Fields ---
    echo '<div style="flex: 1; min-width: 350px;">';
    
    // ADDED NEW HOTSPOT BUTTON
    echo '<button type="button" id="imfp-add-new-hotspot-btn" class="button button-primary" style="width: 100%; margin-bottom: 15px;">Add New Hotspot</button>';
    
    // Custom message container for non-blocking alerts/confirmation
    echo '<div id="imfp-admin-message" style="margin-bottom: 15px; padding: 10px; border-radius: 4px; display: none; font-weight: 500;"></div>';

    // Hidden input to store the serialized JSON data
    echo '<input type="hidden" id="imfp_locations_data" name="imfp_locations_data" value="' . esc_attr( $locations_json ) . '">';
    
    // START: Scrollable Container for Hotspot List
    // Max-height and overflow-y for a cleaner, scrollable menu
    echo '<div id="imfp-locations-container" style="margin-top: 0; max-height: 500px; overflow-y: auto; padding-right: 15px;">'; 
    
    // Output existing locations
    if ( ! empty( $locations ) ) {
        foreach ( $locations as $index => $location ) {
            imfp_render_location_fields( $index, $location );
        }
    }
    
    echo '</div>'; // end imfp-locations-container
    // END: Scrollable Container
    
    echo '</div>'; // end right column
    
    echo '</div>'; // end flex container

    // Template for new locations (used by jQuery)
    echo '<script type="text/template" id="imfp-location-template">';
    imfp_render_location_fields( '{{INDEX}}', [] );
    echo '</script>';
}


/**
 * Admin Settings Page Markup
 */
function imfp_settings_page() {
    // Check user capabilities
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <form action="options.php" method="post" id="imfp-settings-form">
            <?php
            settings_fields( 'imfp_settings_group' );
            do_settings_sections( 'interactive-map-settings' );
            submit_button( 'Save Map Image and Locations' );
            ?>
        </form>
        
        <hr style="margin-top: 30px;">
        <h2>Shortcode Usage</h2>
        <p>To display the interactive map on any WordPress page or post, use the following shortcode:</p>
        <code style="display: block; padding: 10px; background: #f0f0f0; border: 1px solid #ddd; font-size: 1.1em;">[interactive_map]</code>
        <p>Ensure you have configured your map image and locations above before using the shortcode.</p>
    </div>
    <?php
}

/**
 * Enqueue WordPress media scripts and custom admin JS for the uploader and repeater logic
 */
function imfp_admin_scripts($hook) {
    // Only load on our settings page
    if ( 'toplevel_page_interactive-map-settings' !== $hook ) {
        return;
    }
    
    // 1. Load the WordPress Media Uploader dependencies
    wp_enqueue_media();
    // Load dashicons for the collapse icons
    wp_enqueue_style( 'dashicons' );
    
    // 2. Define the inline script logic (using wp_add_inline_script is safer)
    $script = "
        jQuery(document).ready(function($){
            
            // --- MODAL HTML INJECTION ---
            // Inject the modal structure into the body for immediate, centralized pop-up.
            $('body').append(
                '<div id=\"imfp-modal-overlay\" style=\"display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.7); z-index: 99999;\"></div>' +
                '<div id=\"imfp-add-modal\" class=\"postbox\" style=\"display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 500px; max-width: 90%; z-index: 100000; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.2);\">' +
                '   <h2 style=\"margin-top: 0;\">Add New Hotspot Location</h2>' +
                '   <input type=\"hidden\" id=\"imfp-modal-top-coord\" value=\"\">' +
                '   <input type=\"hidden\" id=\"imfp-modal-left-coord\" value=\"\">' +
                '   <p>Coordinates Captured: <strong id=\"imfp-modal-coords-preview\"></strong></p>' +
                '   <div class=\"form-field\"><label for=\"imfp-modal-name\">Name (Title)</label><input type=\"text\" id=\"imfp-modal-name\" class=\"regular-text\" required></div>' +
                '   <div class=\"form-field\"><label for=\"imfp-modal-unit\">Unit/Address</label><input type=\"text\" id=\"imfp-modal-unit\" class=\"regular-text\"></div>' +
                '   <div class=\"form-field\"><label for=\"imfp-modal-description\">Description</label><textarea id=\"imfp-modal-description\" rows=\"3\" class=\"large-text\" style=\"width:100%;\"></textarea></div>' +
                '   <div class=\"form-field\"><label for=\"imfp-modal-image-url\">Image URL (for Sidebar)</label>' +
                '       <input type=\"text\" id=\"imfp-modal-image-url\" class=\"regular-text\" style=\"width: 70%;\">' +
                '       <button type=\"button\" id=\"imfp-modal-media-upload\" class=\"button button-secondary\">Upload</button>' +
                '   </div>' +
                '   <div style=\"margin-top: 20px; text-align: right;\">' +
                '       <button type=\"button\" id=\"imfp-modal-cancel\" class=\"button button-secondary\">Cancel</button>' +
                '       <button type=\"button\" id=\"imfp-modal-save\" class=\"button button-primary\">Save Hotspot</button>' +
                '   </div>' +
                '</div>'
            );


            // --- Admin Marker/Item CSS ---
            $('head').append('<style>' +
                '.imfp-admin-marker { position: absolute; width: 16px; height: 16px; background-color: #3B82F6; border: 3px solid #FFF; border-radius: 50%; cursor: pointer; transform: translate(-50%, -50%); z-index: 100; box-shadow: 0 0 5px rgba(0,0,0,0.5); } ' +
                '.imfp-admin-marker.active { background-color: #EF4444; border-color: #FBBF24; transform: translate(-50%, -50%) scale(1.3); } ' +
                '.imfp-location-item.active { border-left-color: #3B82F6; }' + // Blue border for selected
                '.imfp-location-item.active-open { border-left-color: #22A044; }' + // Green border for open/editing
                '.imfp-location-header:hover { background: #f0f0f0 !important; }' +
                '</style>');

            // --- State Variables ---
            var mediaUploader;
            var mapImage = $('#imfp-admin-map-image');
            var markerOverlay = $('#imfp-admin-markers-overlay');
            var locationsContainer = $('#imfp-locations-container');
            var messageContainer = $('#imfp-admin-message'); 
            var locationIndex = locationsContainer.children('.imfp-location-item').length;
            var activeLocationItem = null; // Stores the currently selected .imfp-location-item jQuery object

            // --- Utility Functions ---

            // Function to display messages (replaces alert and similar notifications)
            function showMessage(msg, type = 'warning') {
                messageContainer.html(msg).show();
                if (type === 'warning') {
                    messageContainer.css({'background': '#FFF7D4', 'border-color': '#FFE082', 'color': '#7D4F00', 'border': '1px solid'});
                } else if (type === 'error') {
                    messageContainer.css({'background': '#FEE2E2', 'border-color': '#FCA5A5', 'color': '#991B1B', 'border': '1px solid'});
                } else if (type === 'success') {
                    messageContainer.css({'background': '#D1FAE5', 'border-color': '#6EE7B7', 'color': '#065F46', 'border': '1px solid'});
                }
                // Auto-hide after 7 seconds
                setTimeout(function(){ messageContainer.fadeOut(500); }, 7000);
            }

            // Function to clear active state
            function clearActiveItem() {
                // Clear selection class, but keep expanded items expanded
                locationsContainer.children('.imfp-location-item').removeClass('active');
                activeLocationItem = null;
                serializeLocations(); // Redraw markers to clear active state highlight
            }
            
            // Function to toggle collapse state
            function toggleCollapse(item, forceExpand = false) {
                var content = item.find('.imfp-location-content');
                var icon = item.find('.imfp-collapse-icon');

                if (forceExpand && content.is(':hidden')) {
                    content.slideDown(200);
                    icon.removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
                    item.addClass('active-open');
                } else if (!forceExpand) {
                    content.slideToggle(200, function() {
                        if (content.is(':visible')) {
                            icon.removeClass('dashicons-arrow-right-alt2').addClass('dashicons-arrow-down-alt2');
                            item.addClass('active-open');
                        } else {
                            icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-right-alt2');
                            item.removeClass('active-open');
                        }
                    });
                }
            }


            // Function to serialize all location fields into the hidden JSON input
            function serializeLocations() {
                var locations = [];
                // Iterate over all location items
                locationsContainer.children('.imfp-location-item').each(function() {
                    var item = $(this);
                    
                    // Use item.find() to strictly scope the search to the current hotspot's fields
                    var locationData = {
                        id: item.find('.imfp-id').val(),
                        name: item.find('.imfp-name').val(),
                        unit: item.find('.imfp-unit').val(),
                        description: item.find('.imfp-description').val(),
                        imageUrl: item.find('.imfp-image-url').val(),
                        coords: {
                            top: item.find('.imfp-top').val(),
                            left: item.find('.imfp-left').val()
                        }
                    };
                    locations.push(locationData);
                });

                // Redraw markers after data changes
                renderMarkers(locations);

                // Update the hidden JSON field
                $('#imfp_locations_data').val(JSON.stringify(locations));
            }
            
            // Function to render markers on the admin map
            function renderMarkers(locations) {
                // Clear existing markers
                markerOverlay.empty(); 

                locations.forEach(function(location) {
                    if (location.coords.top && location.coords.left) {
                        // Create the marker element
                        var marker = $('<div></div>')
                            .addClass('imfp-admin-marker')
                            .attr('data-id', location.id)
                            .css({
                                top: location.coords.top,
                                left: location.coords.left
                            });
                        
                        // Highlight the marker corresponding to the active repeater item
                        if (activeLocationItem && activeLocationItem.attr('data-id') === location.id) {
                            marker.addClass('active');
                        }
                        
                        markerOverlay.append(marker);
                    }
                });
            }
            
            // Function to set an item as active (selected for map positioning)
            function setActiveItem(item) {
                // Remove active class from all other items
                locationsContainer.children('.imfp-location-item').removeClass('active');
                item.addClass('active');
                activeLocationItem = item;

                // Ensure the selected item is expanded
                toggleCollapse(item, true); 
                
                // Scroll the selected item into view if necessary (inside the scroll container)
                var container = $('#imfp-locations-container');
                var position = item.position().top + container.scrollTop();
                var containerHeight = container.height();
                var itemHeight = item.outerHeight(true);

                if (position < container.scrollTop() || position + itemHeight > container.scrollTop() + containerHeight) {
                    container.animate({
                        scrollTop: position - (containerHeight / 2) + (itemHeight / 2)
                    }, 300);
                }

                // Rerender markers to highlight the active one
                serializeLocations();
            }

            // --- Modal Functions (for adding a new spot) ---

            function openAddLocationModal(top, left) {
                // Set coordinates
                $('#imfp-modal-top-coord').val(top);
                $('#imfp-modal-left-coord').val(left);
                $('#imfp-modal-coords-preview').text('Top: ' + top + ', Left: ' + left);

                // Clear fields
                $('#imfp-modal-name').val('');
                $('#imfp-modal-unit').val('');
                $('#imfp-modal-description').val('');
                $('#imfp-modal-image-url').val('');

                // Show modal
                $('#imfp-modal-overlay, #imfp-add-modal').fadeIn(200);
            }

            function closeAddLocationModal() {
                $('#imfp-modal-overlay, #imfp-add-modal').fadeOut(200);
            }

            // --- Modal Event Handlers ---
            $('#imfp-modal-cancel, #imfp-modal-overlay').on('click', closeAddLocationModal);

            $('#imfp-add-modal').on('click', '#imfp-modal-media-upload', function(e) {
                e.preventDefault();
                openMediaUploader($('#imfp-modal-image-url'), null); 
            });

            $('#imfp-modal-save').on('click', function() {
                var name = $('#imfp-modal-name').val().trim();
                var top = $('#imfp-modal-top-coord').val();
                var left = $('#imfp-modal-left-coord').val();

                if (name === '') {
                    showMessage('The Name (Title) field is required.', 'error');
                    $('#imfp-modal-name').focus();
                    return;
                }

                // 1. Get template and replace placeholders
                var template = $('#imfp-location-template').html();
                var newUniqueId = 'unit_' + Date.now(); 
                var newFields = template.replace(/NEW_ID_PLACEHOLDER/g, newUniqueId);
                newFields = newFields.replace(/{{INDEX}}/g, locationIndex);
                
                var newItem = $(newFields);
                newItem.removeClass('active-open'); // Remove default open state on template clone
                newItem.find('.imfp-location-content').hide(); // Ensure content is hidden
                newItem.find('.imfp-collapse-icon').removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-right-alt2'); // Reset icon

                // 2. Populate fields from modal
                newItem.find('.imfp-name').val(name).trigger('keyup'); // Update preview name too
                newItem.find('.imfp-unit').val($('#imfp-modal-unit').val());
                newItem.find('.imfp-description').val($('#imfp-modal-description').val());
                newItem.find('.imfp-image-url').val($('#imfp-modal-image-url').val());
                newItem.find('.imfp-top').val(top);
                newItem.find('.imfp-left').val(left);

                // 3. Append, index, set active, and serialize
                locationsContainer.append(newItem);
                locationIndex++;
                setActiveItem(newItem);
                closeAddLocationModal();
                
                showMessage('Hotspot **' + name + '** created and set as active. Remember to save!', 'success');
            });


            // --- Add New Hotspot Button Handler ---
            $('#imfp-add-new-hotspot-btn').on('click', function() {
                clearActiveItem();
                showMessage('**Ready to add new spot.** Click on the map image where you want to place the marker. This will open the configuration form.', 'success');
            });


            // --- Map Interaction Logic ---

            // Map Click Handler: Calculate coordinates and update fields
            $('#imfp-admin-map-wrapper').on('click', function(e) {
                var map = $(this);
                var offset = map.offset();
                var clickX = e.pageX - offset.left;
                var clickY = e.pageY - offset.top;
                
                var mapWidth = map.width();
                var mapHeight = map.height();
                
                // Calculate percentage (1 decimal point for precision)
                var leftPercent = (clickX / mapWidth * 100).toFixed(1) + '%';
                var topPercent = (clickY / mapHeight * 100).toFixed(1) + '%';

                if (activeLocationItem) {
                    // Scenario 1: Location is already selected -> Move existing marker
                    activeLocationItem.find('.imfp-top').val(topPercent);
                    activeLocationItem.find('.imfp-left').val(leftPercent);
                    
                    showMessage('Coordinates updated for **' + activeLocationItem.find('.imfp-location-name-preview').text() + '** at Top: ' + topPercent + ', Left: ' + leftPercent + '.', 'success');

                    // Trigger serialization to save coordinates and redraw marker
                    serializeLocations();
                } else {
                    // Scenario 2: No location selected -> Open modal to create new one
                    openAddLocationModal(topPercent, leftPercent);
                }
            });
            
            // Repeater Header Click Handler: Toggle collapse/Set Active
            locationsContainer.on('click', '.imfp-location-header', function(e) {
                var item = $(this).closest('.imfp-location-item');
                var target = $(e.target);

                // If the click target is the Remove button, let the remove handler run
                if (target.is('.imfp-remove-location')) {
                    return;
                }

                // If the item is already active, just toggle collapse
                if (item.is(activeLocationItem)) {
                    toggleCollapse(item);
                } else {
                    // If a new item is clicked, set it active and ensure it is expanded
                    setActiveItem(item);
                    showMessage('Location selected. Click the map to **move** its marker.', 'warning');
                }
            });
            
            // Marker Click Handler: Select location
            markerOverlay.on('click', '.imfp-admin-marker', function(e) {
                e.stopPropagation(); // Prevent the map click handler from running
                var targetId = $(this).attr('data-id');
                var targetItem = locationsContainer.children('.imfp-location-item[data-id=\"' + targetId + '\"]');
                setActiveItem(targetItem);
                showMessage('Marker clicked. Location selected and expanded in the list.', 'warning');
            });


            // --- General Media Uploader Setup ---
            
            // Reusable function to open the media uploader
            function openMediaUploader(targetInput, targetPreview) {
                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }

                mediaUploader = wp.media.frames.file_frame = wp.media({
                    title: 'Choose Image',
                    button: { text: 'Use this image' },
                    multiple: false
                });

                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    var url = attachment.url;
                    targetInput.val(url);
                    
                    if (targetPreview) {
                        // This handles the main map image upload
                        targetPreview.attr('src', url);
                        if (targetPreview.attr('id') === 'imfp-image-preview') {
                            mapImage.attr('src', url);
                        }
                    }
                    // Trigger serialization if a location image changes (but not in the modal, modal handles saving)
                    if (targetInput.attr('id') !== 'imfp-modal-image-url') {
                        serializeLocations();
                    }
                });

                mediaUploader.open();
            }

            // Map Image Upload Handler
            $('#imfp_upload_button').on('click', function(e) {
                e.preventDefault();
                openMediaUploader($('#imfp_map_image_url'), $('#imfp-image-preview'));
            });

            // Location Image Upload Handler (Delegate from container)
            locationsContainer.on('click', '.imfp-media-upload', function(e) {
                e.preventDefault();
                var targetInput = $(this).siblings('.imfp-image-url');
                openMediaUploader(targetInput, null); 
            });


            // --- Location Repeater Management ---
            
            // Remove location
            locationsContainer.on('click', '.imfp-remove-location', function(e) {
                e.stopPropagation(); // Stop click event from selecting the parent item
                
                var itemToRemove = $(this).closest('.imfp-location-item');
                
                // If the item being removed is active, clear active state
                if (itemToRemove.is(activeLocationItem)) {
                    activeLocationItem = null;
                }

                itemToRemove.remove();
                serializeLocations(); // Reserialize and redraw
                showMessage('Location removed. Click **Save Map Image and Locations** to finalize deletion.', 'error');
            });

            // Update preview name when title changes
            locationsContainer.on('keyup', '.imfp-name', function() {
                var newName = $(this).val() || 'New Hotspot';
                $(this).closest('.imfp-location-item').find('.imfp-location-name-preview').text(newName);
                serializeLocations(); // Reserialize to update name in data
            });

            // Serialize data on any input change (unit, description, image URL)
            locationsContainer.on('change', '.imfp-field:not(.imfp-top, .imfp-left, .imfp-name)', serializeLocations);
            
            // Initial render of markers on page load
            serializeLocations();
            
            // Auto-expand the first item for easy initial editing
            var firstItem = locationsContainer.children('.imfp-location-item').first();
            if (firstItem.length > 0) {
                setActiveItem(firstItem);
            }
        });
    ";
    
    // 3. Register a handle for the inline script and enqueue it
    wp_register_script('imfp-admin-js', '', array('jquery'), '1.6.8', true);
    wp_enqueue_script('imfp-admin-js');
    wp_add_inline_script('imfp-admin-js', $script, 'after');
}
add_action('admin_enqueue_scripts', 'imfp_admin_scripts');


// --- 2. FRONTEND ASSET ENQUEUE AND SHORTCODE ---

/**
 * Enqueue Frontend Assets (JS and the inline CSS within it)
 */
function imfp_enqueue_assets() {
    // Retrieve the stored map URL, falling back to a default placeholder if none is set
    $default_placeholder = 'https://placehold.co/1000x600/1E40AF/FFFFFF?text=Set+Map+Image+in+Admin';
    $map_image_url = get_option( 'imfp_map_image_url', $default_placeholder );
    
    // Retrieve the location data (JSON string)
    $locations_data = get_option( 'imfp_locations_data', '[]' );

    // Enqueue the main script, making it dependent on jQuery (common in WP)
    // NOTE: This file contains the logic for the frontend map display
    wp_enqueue_script( 'imfp-script', IMFP_PLUGIN_URL . 'interactive-map-logic.js', array('jquery'), '1.6.8', true );

    // Pass necessary data (including the dynamic image URL and locations) to the JS file
    wp_localize_script( 'imfp-script', 'imfpData', array(
        'pluginUrl' => IMFP_PLUGIN_URL,
        'mapImageUrl' => $map_image_url,
        'locationsData' => $locations_data,
    ) );
}
add_action( 'wp_enqueue_scripts', 'imfp_enqueue_assets' );

/**
 * Shortcode to display the map container
 */
function imfp_shortcode() {
    // This is the container where the JavaScript will render the map interface.
    // It's crucial for the JS to find this ID.
    return '<div id="imfp-app-container"></div>';
}
add_shortcode( 'interactive_map', 'imfp_shortcode' );
?>
