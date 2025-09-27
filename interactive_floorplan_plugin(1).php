<?php
/**
 * Plugin Name: Interactive Floor Plan
 * Description: Create interactive floor plans with clickable hotspots that display location information
 * Version: 1.0
 * Author: Your Name
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class InteractiveFloorPlan {
    
    public function __construct() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_save_floor_plan', array($this, 'save_floor_plan'));
        add_action('wp_ajax_nopriv_save_floor_plan', array($this, 'save_floor_plan'));
        add_action('wp_ajax_get_floor_plan', array($this, 'get_floor_plan'));
        add_action('wp_ajax_nopriv_get_floor_plan', array($this, 'get_floor_plan'));
        add_action('wp_ajax_upload_floor_plan_image', array($this, 'handle_image_upload'));
        add_shortcode('interactive_floor_plan', array($this, 'render_floor_plan'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
    }
    
    public function activate() {
        $this->create_tables();
        $this->create_assets_directory();
    }
    
    public function init() {
        // Plugin initialization
    }
    
    public function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'floor_plans';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            image_url varchar(500) NOT NULL,
            hotspots longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    public function create_assets_directory() {
        $upload_dir = wp_upload_dir();
        $plugin_upload_dir = $upload_dir['basedir'] . '/interactive-floor-plans/';
        
        if (!file_exists($plugin_upload_dir)) {
            wp_mkdir_p($plugin_upload_dir);
        }
        
        // Create CSS file
        $css_content = '
.interactive-floor-plan {
    max-width: 100%;
    margin: 20px 0;
}

.floor-plan-container {
    display: flex;
    gap: 20px;
    align-items: flex-start;
}

/* ADD or MODIFY the wrapper to ensure it has a basis for scaling */
.floor-plan-image-wrapper {
    position: relative;
    flex-grow: 1;
    max-width: 70%;
    height: 0; /* Important for the hack */
    transition: none !important; 
}
.floor-plan-image {
    position: absolute; /* Important */
    top: 0;
    left: 0;
    width: 100%;
    height: 100%; /* Important */
    display: block;
    border: 2px solid #ddd;
    border-radius: 8px;
    z-index: 1;
}

.floor-plan-hotspots {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 2;
}

.floor-plan-hotspot {
    position: absolute;
    width: 16px;
    height: 16px;
    background: #ff4444;
    border: 3px solid white;
    border-radius: 50%;
    cursor: pointer;
    transform: translate(-50%, -50%);
    transition: all 0.2s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
}

.floor-plan-hotspot:hover {
    background: #cc0000;
    width: 20px;
    height: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.4);
}

.floor-plan-sidebar {
    width: 300px;
    background: #f9f9f9;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
    min-height: 400px;
}

.floor-plan-info h3 {
    margin-top: 0;
    color: #333;
}

.floor-plan-info img {
    width: 100%;
    height: auto;
    margin: 10px 0;
    border-radius: 4px;
}

.floor-plan-info .address {
    background: #e7f3ff;
    padding: 10px;
    margin: 10px 0;
    border-radius: 4px;
    border-left: 4px solid #2196f3;
}

.floor-plan-info .description {
    margin: 15px 0;
    line-height: 1.6;
}

@media (max-width: 768px) {
    .floor-plan-container {
        flex-direction: column;
    }
    
    .floor-plan-image-wrapper {
        max-width: 100%;
    }
    
    .floor-plan-sidebar {
        width: 100%;
    }
}
';
        
        file_put_contents($plugin_upload_dir . 'floor-plan.css', $css_content);
        
        // Create JavaScript file
        $js_content = '
jQuery(document).ready(function($) {
    $(".floor-plan-hotspot").on("click", function() {
        const hotspotData = $(this).data("hotspot");
        const sidebar = $(this).closest(".interactive-floor-plan").find(".floor-plan-info");
        
        let html = `<h3>${hotspotData.name}</h3>`;
        
        if (hotspotData.image) {
            html += `<img src="${hotspotData.image}" alt="${hotspotData.name}" />`;
        }
        
        if (hotspotData.description) {
            html += `<div class="description">${hotspotData.description}</div>`;
        }
        
        if (hotspotData.address) {
            html += `<div class="address"><strong>Address/Unit:</strong><br>${hotspotData.address}</div>`;
        }
        
        sidebar.html(html);
    });
    
    // Add pulse animation to hotspots
    setInterval(function() {
        $(".floor-plan-hotspot").each(function(index) {
            setTimeout(() => {
                $(this).css({
                    "animation": "pulse 1s ease-in-out"
                });
                
                setTimeout(() => {
                    $(this).css("animation", "");
                }, 1000);
            }, index * 200);
        });
    }, 5000);
});

// Add CSS animation
const style = document.createElement("style");
style.textContent = `
@keyframes pulse {
    0% { transform: translate(-50%, -50%) scale(1); }
    50% { transform: translate(-50%, -50%) scale(1.3); }
    100% { transform: translate(-50%, -50%) scale(1); }
}
`;
document.head.appendChild(style);
';
        
        file_put_contents($plugin_upload_dir . 'floor-plan.js', $js_content);
    }
    
    public function enqueue_scripts() {
        $upload_dir = wp_upload_dir();
        $plugin_upload_url = $upload_dir['baseurl'] . '/interactive-floor-plans/';
        
        wp_enqueue_script('jquery');
        wp_enqueue_script('interactive-floor-plan', $plugin_upload_url . 'floor-plan.js', array('jquery'), '1.0', true);
        wp_enqueue_style('interactive-floor-plan', $plugin_upload_url . 'floor-plan.css', array(), '1.0');
        
        wp_localize_script('interactive-floor-plan', 'floor_plan_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('floor_plan_nonce')
        ));
    }
    
    public function enqueue_admin_scripts() {
        wp_enqueue_media();
        wp_enqueue_script('jquery');
    }
    
    public function handle_image_upload() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'floor_plan_nonce')) {
            wp_send_json_error('Invalid nonce');
        }
        
        if (!function_exists('wp_handle_upload')) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
        }
        
        $uploadedfile = $_FILES['file'];
        $upload_overrides = array('test_form' => false);
        
        $movefile = wp_handle_upload($uploadedfile, $upload_overrides);
        
        if ($movefile && !isset($movefile['error'])) {
            wp_send_json_success(array('url' => $movefile['url']));
        } else {
            wp_send_json_error(isset($movefile['error']) ? $movefile['error'] : 'Upload failed');
        }
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Interactive Floor Plans',
            'Floor Plans',
            'manage_options',
            'interactive-floor-plans',
            array($this, 'admin_page'),
            'dashicons-layout',
            30
        );
    }
    
    public function admin_page() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'floor_plans';
        
        if (isset($_POST['submit'])) {
            $name = sanitize_text_field($_POST['plan_name']);
            $image_url = esc_url_raw($_POST['image_url']);
            
            if (!empty($name) && !empty($image_url)) {
                $wpdb->insert(
                    $table_name,
                    array(
                        'name' => $name,
                        'image_url' => $image_url,
                        'hotspots' => '[]'
                    )
                );
                
                echo '<div class="notice notice-success"><p>Floor plan created successfully!</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>Please fill in all required fields.</p></div>';
            }
        }
        
        // Handle delete
        if (isset($_GET['delete'])) {
            $plan_id = intval($_GET['delete']);
            $wpdb->delete($table_name, array('id' => $plan_id));
            echo '<div class="notice notice-success"><p>Floor plan deleted successfully!</p></div>';
        }
        
        $floor_plans = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC");
        ?>
        
        <div class="wrap">
            <h1>Interactive Floor Plans</h1>
            
            <h2>Create New Floor Plan</h2>
            <form method="post" enctype="multipart/form-data">
                <table class="form-table">
                    <tr>
                        <th scope="row">Plan Name *</th>
                        <td><input type="text" name="plan_name" required /></td>
                    </tr>
                    <tr>
                        <th scope="row">Floor Plan Image *</th>
                        <td>
                            <div class="image-upload-container">
                                <input type="file" id="floor-plan-upload" name="floor_plan_image" accept="image/*" style="display: none;" />
                                <input type="url" name="image_url" id="image_url_input" placeholder="Enter image URL or use upload buttons below" style="width: 400px; margin-bottom: 10px;" required />
                                <br>
                                <button type="button" id="upload-floor-plan-btn" class="button">Upload Image</button>
                                <button type="button" id="select-from-media-btn" class="button">Select from Media Library</button>
                                <div id="image-preview" style="margin-top: 15px;"></div>
                            </div>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Create Floor Plan'); ?>
            </form>
            
            <h2>Existing Floor Plans</h2>
            <?php if (!empty($floor_plans)): ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Image</th>
                        <th>Shortcode</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($floor_plans as $plan): ?>
                    <tr>
                        <td><?php echo esc_html($plan->id); ?></td>
                        <td><?php echo esc_html($plan->name); ?></td>
                        <td><img src="<?php echo esc_url($plan->image_url); ?>" style="max-width: 100px; height: auto;" onerror="this.style.display='none'" /></td>
                        <td><code>[interactive_floor_plan id="<?php echo esc_attr($plan->id); ?>"]</code></td>
                        <td>
                            <a href="?page=interactive-floor-plans&edit=<?php echo esc_attr($plan->id); ?>" class="button">Edit Hotspots</a>
                            <a href="?page=interactive-floor-plans&delete=<?php echo esc_attr($plan->id); ?>" class="button button-secondary" onclick="return confirm('Are you sure you want to delete this floor plan?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No floor plans created yet. Create your first one above!</p>
            <?php endif; ?>
            
            <?php
            // Handle edit
            if (isset($_GET['edit'])): 
                $plan_id = intval($_GET['edit']);
                $plan = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $plan_id));
                if ($plan):
            ?>
            
            <h2>Edit Hotspots for: <?php echo esc_html($plan->name); ?></h2>
            <div id="floor-plan-editor">
                <div class="editor-container">
                    <div class="image-container">
                        <img id="floor-plan-image" src="<?php echo esc_url($plan->image_url); ?>" alt="Floor Plan" />
                        <div id="hotspots-overlay"></div>
                    </div>
                    <div class="sidebar">
                        <h3>Add/Edit Hotspot</h3>
                        <p><em>Click on the floor plan image to set a location</em></p>
                        <div id="hotspot-form">
                            <label>Location Name:</label>
                            <input type="text" id="location-name" />
                            
                            <label>Description:</label>
                            <textarea id="location-description"></textarea>
                            
                            <label>Address/Unit Number:</label>
                            <input type="text" id="location-address" />
                            
                            <label>Location Image:</label>
                            <div class="image-upload-container">
                                <input type="file" id="hotspot-image-upload" accept="image/*" style="display: none;" />
                                <input type="url" id="location-image" placeholder="Enter image URL" />
                                <br>
                                <button type="button" id="upload-hotspot-image-btn" class="button" style="margin-top: 5px;">Upload Image</button>
                                <button type="button" id="select-hotspot-from-media-btn" class="button" style="margin-top: 5px;">Select from Media</button>
                                <div id="hotspot-image-preview" style="margin-top: 10px;"></div>
                            </div>
                            
                            <button id="save-hotspot" class="button button-primary">Add Hotspot</button>
                            <button id="cancel-hotspot" class="button" style="display: none;">Cancel</button>
                        </div>
                        
                        <h3>Existing Hotspots</h3>
                        <div id="hotspots-list"></div>
                        
                        <button id="save-all-hotspots" class="button button-primary" data-plan-id="<?php echo esc_attr($plan->id); ?>">Save All Changes</button>
                    </div>
                </div>
            </div>
            
            <?php endif; endif; ?>
        </div>
        
        <style>
        #floor-plan-editor .editor-container {
            display: flex;
            gap: 20px;
            margin-top: 20px;
        }
        
        #floor-plan-editor .image-container {
            position: relative;
            flex: 1;
            margin: 0;
            padding: 0;
            border: none;
        }
        
        #floor-plan-image {
            max-width: 100%;
            height: auto;
            border: 2px solid #ddd;
            cursor: crosshair;
            display: block;
            margin: 0;
            padding: 0;
        }
        
        #hotspots-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 10;
        }
        
        .hotspot-marker {
            position: absolute;
            width: 20px;
            height: 20px;
            background: #ff4444;
            border: 2px solid white;
            border-radius: 50%;
            cursor: pointer;
            pointer-events: all;
            transform: translate(-50%, -50%);
            z-index: 1001;
            box-shadow: 0 2px 8px rgba(0,0,0,0.4);
        }
        
        .hotspot-marker.preview {
            background: #44ff44;
            animation: pulse 1s infinite;
            z-index: 1002;
            box-shadow: 0 0 0 4px rgba(68, 255, 68, 0.3), 0 2px 8px rgba(0,0,0,0.4);
            width: 24px;
            height: 24px;
        }
        
        @keyframes pulse {
            0% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
            50% { transform: translate(-50%, -50%) scale(1.2); opacity: 0.7; }
            100% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
        }
        
        #floor-plan-editor .sidebar {
            width: 300px;
            background: #f9f9f9;
            padding: 20px;
            border: 1px solid #ddd;
            max-height: 600px;
            overflow-y: auto;
        }
        
        #floor-plan-editor .sidebar label {
            display: block;
            margin-top: 10px;
            font-weight: bold;
        }
        
        #floor-plan-editor .sidebar input,
        #floor-plan-editor .sidebar textarea {
            width: 100%;
            margin-top: 5px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        #floor-plan-editor .sidebar textarea {
            height: 60px;
            resize: vertical;
        }
        
        .hotspot-item {
            background: white;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .hotspot-item h4 {
            margin: 0 0 5px 0;
        }
        
        .hotspot-item button {
            margin-top: 5px;
            margin-right: 5px;
        }
        
        .image-upload-container img {
            max-width: 200px;
            height: auto;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-top: 10px;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            let hotspots = [];
            let editingHotspot = null;
            let previewMarker = null;
            
            // Media Library functionality for floor plan
            $('#select-from-media-btn').on('click', function(e) {
                e.preventDefault();
                
                if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
                    alert('Media library not available. Please use the URL field or upload directly.');
                    return;
                }
                
                var mediaUploader = wp.media({
                    title: 'Select Floor Plan Image',
                    button: {
                        text: 'Use This Image'
                    },
                    multiple: false
                });
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    $('#image_url_input').val(attachment.url);
                    updateImagePreview(attachment.url, '#image-preview');
                });
                
                mediaUploader.open();
            });
            
            // Upload functionality for floor plan
            $('#upload-floor-plan-btn').on('click', function() {
                $('#floor-plan-upload').click();
            });
            
            $('#floor-plan-upload').on('change', function() {
                var file = this.files[0];
                if (file) {
                    var formData = new FormData();
                    formData.append('file', file);
                    formData.append('action', 'upload_floor_plan_image');
                    formData.append('nonce', '<?php echo wp_create_nonce('floor_plan_nonce'); ?>');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if (response.success) {
                                $('#image_url_input').val(response.data.url);
                                updateImagePreview(response.data.url, '#image-preview');
                            } else {
                                alert('Upload failed: ' + (response.data || 'Unknown error'));
                            }
                        },
                        error: function() {
                            alert('Upload failed: Network error');
                        }
                    });
                }
            });
            
            // Media Library functionality for hotspot images
            $('#select-hotspot-from-media-btn').on('click', function(e) {
                e.preventDefault();
                
                if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
                    alert('Media library not available. Please use the URL field or upload directly.');
                    return;
                }
                
                var mediaUploader = wp.media({
                    title: 'Select Hotspot Image',
                    button: {
                        text: 'Use This Image'
                    },
                    multiple: false
                });
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    $('#location-image').val(attachment.url);
                    updateImagePreview(attachment.url, '#hotspot-image-preview');
                });
                
                mediaUploader.open();
            });
            
            // Upload functionality for hotspot images
            $('#upload-hotspot-image-btn').on('click', function() {
                $('#hotspot-image-upload').click();
            });
            
            $('#hotspot-image-upload').on('change', function() {
                var file = this.files[0];
                if (file) {
                    var formData = new FormData();
                    formData.append('file', file);
                    formData.append('action', 'upload_floor_plan_image');
                    formData.append('nonce', '<?php echo wp_create_nonce('floor_plan_nonce'); ?>');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if (response.success) {
                                $('#location-image').val(response.data.url);
                                updateImagePreview(response.data.url, '#hotspot-image-preview');
                            } else {
                                alert('Upload failed: ' + (response.data || 'Unknown error'));
                            }
                        },
                        error: function() {
                            alert('Upload failed: Network error');
                        }
                    });
                }
            });
            
            // Image preview updates
            $('#image_url_input').on('input', function() {
                var url = $(this).val();
                if (url) {
                    updateImagePreview(url, '#image-preview');
                }
            });
            
            $('#location-image').on('input', function() {
                var url = $(this).val();
                if (url) {
                    updateImagePreview(url, '#hotspot-image-preview');
                }
            });
            
            function updateImagePreview(url, container) {
                $(container).html('<img src="' + url + '" alt="Preview" />');
            }
            
            // Load existing hotspots
            loadHotspots();
            
            function loadHotspots() {
                const planId = $('#save-all-hotspots').data('plan-id');
                if (!planId) return;
                
                console.log('Loading hotspots for plan:', planId); // Debug log
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'get_floor_plan',
                        plan_id: planId,
                        nonce: '<?php echo wp_create_nonce('floor_plan_nonce'); ?>'
                    },
                    success: function(response) {
                        console.log('Load response:', response); // Debug log
                        if (response.success) {
                            try {
                                hotspots = JSON.parse(response.data.hotspots || '[]');
                                console.log('Loaded hotspots:', hotspots); // Debug log
                            } catch (e) {
                                console.log('JSON parse error:', e); // Debug log
                                hotspots = [];
                            }
                            renderHotspots();
                            renderHotspotsList();
                        } else {
                            console.log('Load failed:', response.data); // Debug log
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('Load AJAX Error:', xhr, status, error); // Debug log
                    }
                });
            }
            
            // Click on image to add hotspot - improved positioning
            $('#floor-plan-image').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Get the actual image element
                const img = this;
                
                // Wait for image to be fully loaded
                if (!img.complete) {
                    img.onload = function() {
                        handleImageClick(e, img);
                    };
                    return;
                }
                
                handleImageClick(e, img);
            });
            
// Replacement for original handleImageClick function
function handleImageClick(e, img) {
    // Get the container element (parent of image and overlay)
    const $container = $(img).parent('.image-container');
    const containerRect = $container[0].getBoundingClientRect();
    
    // Calculate click position relative to the container
    const clickX = e.clientX - containerRect.left;
    const clickY = e.clientY - containerRect.top;
    
    // Get the container's dimensions
    const containerWidth = $container.width();
    const containerHeight = $container.height();
    
    // Convert to percentages
    const x = Math.max(0, Math.min(100, (clickX / containerWidth) * 100));
    const y = Math.max(0, Math.min(100, (clickY / containerHeight) * 100));
    
    console.log('Simplified Positioning:', {
        'Container rect': containerRect,
        'Click relative': [clickX, clickY],
        'Container dimensions': [containerWidth, containerHeight],
        'Percentage': [x.toFixed(2) + '%', y.toFixed(2) + '%']
    });

    // Clear form
    $('#location-name').val('');
    $('#location-description').val('');
    $('#location-address').val('');
    $('#location-image').val('');
    $('#hotspot-image-preview').empty();
    
    // Show preview marker
    showPreviewMarker(x, y);
    
    editingHotspot = { x: x, y: y, isNew: true };
    $('#save-hotspot').text('Add Hotspot');
    $('#cancel-hotspot').show();
}
            
            function showPreviewMarker(x, y) {
                // Remove existing preview marker
                $('.hotspot-marker.preview').remove();
                
                // Create new preview marker
                previewMarker = $('<div class="hotspot-marker preview"></div>');
                previewMarker.css({
                    left: x + '%',
                    top: y + '%'
                });
                
                // Add a temporary visual indicator for debugging
                previewMarker.attr('title', 'Preview at ' + x.toFixed(1) + '%, ' + y.toFixed(1) + '%');
                
                console.log('Preview marker positioned at:', x.toFixed(2) + '%', y.toFixed(2) + '%');
                
                $('#hotspots-overlay').append(previewMarker);
                
                // Add a second debug marker that's slightly offset to show if positioning works
                // setTimeout(function() {
                //     const debugMarker = $('<div style="position: absolute; width: 4px; height: 4px; background: red; z-index: 1003; transform: translate(-50%, -50%);"></div>');
                //     debugMarker.css({
                //         left: x + '%',
                //         top: y + '%'
                //     });
                //     $('#hotspots-overlay').append(debugMarker);
                    
                //     // Remove debug marker after 3 seconds
                //     setTimeout(function() {
                //         debugMarker.remove();
                //     }, 3000);
                // }, 100);
            }
            
            // Cancel hotspot creation
            $('#cancel-hotspot').on('click', function() {
                $('.hotspot-marker.preview').remove();
                editingHotspot = null;
                $('#cancel-hotspot').hide();
                $('#save-hotspot').text('Add Hotspot');
                
                // Clear form
                $('#location-name').val('');
                $('#location-description').val('');
                $('#location-address').val('');
                $('#location-image').val('');
                $('#hotspot-image-preview').empty();
            });
            
            // Save hotspot
            $('#save-hotspot').on('click', function() {
                if (!editingHotspot) {
                    alert('Please click on the image to set a location first.');
                    return;
                }
                
                const hotspot = {
                    x: editingHotspot.x,
                    y: editingHotspot.y,
                    name: $('#location-name').val(),
                    description: $('#location-description').val(),
                    address: $('#location-address').val(),
                    image: $('#location-image').val(),
                    id: editingHotspot.isNew ? Date.now() : editingHotspot.id
                };
                
                if (!hotspot.name) {
                    alert('Please enter a location name.');
                    return;
                }
                
                if (editingHotspot.isNew) {
                    hotspots.push(hotspot);
                } else {
                    const index = hotspots.findIndex(h => h.id == editingHotspot.id);
                    if (index !== -1) {
                        hotspots[index] = hotspot;
                    }
                }
                
                // Remove preview marker
                $('.hotspot-marker.preview').remove();
                
                renderHotspots();
                renderHotspotsList();
                
                // Clear form
                $('#location-name').val('');
                $('#location-description').val('');
                $('#location-address').val('');
                $('#location-image').val('');
                $('#hotspot-image-preview').empty();
                $('#cancel-hotspot').hide();
                editingHotspot = null;
            });
            
            // Save all changes
            $('#save-all-hotspots').on('click', function() {
                const planId = $(this).data('plan-id');
                
                if (!planId) {
                    alert('No plan ID found');
                    return;
                }
                
                console.log('Saving hotspots:', hotspots); // Debug log
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'save_floor_plan',
                        plan_id: planId,
                        hotspots: JSON.stringify(hotspots),
                        nonce: '<?php echo wp_create_nonce('floor_plan_nonce'); ?>'
                    },
                    success: function(response) {
                        console.log('Response:', response); // Debug log
                        if (response.success) {
                            alert('Changes saved successfully!');
                        } else {
                            alert('Error saving changes: ' + (response.data || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('AJAX Error:', xhr, status, error); // Debug log
                        alert('Network error: ' + error);
                    }
                });
            });
            
            function renderHotspots() {
                $('.hotspot-marker:not(.preview)').remove();
                
                hotspots.forEach(function(hotspot, index) {
                    const marker = $('<div class="hotspot-marker"></div>');
                    marker.css({
                        left: hotspot.x + '%',
                        top: hotspot.y + '%',
                        position: 'absolute',
                        zIndex: '999'
                    });
                    
                    marker.attr('title', hotspot.name); // Add tooltip
                    
                    marker.on('click', function(e) {
                        e.stopPropagation();
                        e.preventDefault();
                        editHotspot(hotspot);
                    });
                    
                    $('#hotspots-overlay').append(marker);
                });
                
                console.log('Rendered', hotspots.length, 'hotspots');
            }
            
            function renderHotspotsList() {
                const list = $('#hotspots-list');
                list.empty();
                
                if (hotspots.length === 0) {
                    list.html('<p><em>No hotspots created yet.</em></p>');
                    return;
                }
                
                hotspots.forEach(function(hotspot, index) {
                    const item = $('<div class="hotspot-item"></div>');
                    item.html(`
                        <h4>${hotspot.name}</h4>
                        <p>${hotspot.description || 'No description'}</p>
                        <button class="button edit-hotspot" data-id="${hotspot.id}">Edit</button>
                        <button class="button delete-hotspot" data-id="${hotspot.id}">Delete</button>
                    `);
                    
                    list.append(item);
                });
                
                $('.edit-hotspot').on('click', function() {
                    const id = $(this).data('id');
                    const hotspot = hotspots.find(h => h.id == id);
                    if (hotspot) {
                        editHotspot(hotspot);
                    }
                });
                
                $('.delete-hotspot').on('click', function() {
                    if (confirm('Are you sure you want to delete this hotspot?')) {
                        const id = $(this).data('id');
                        hotspots = hotspots.filter(h => h.id != id);
                        renderHotspots();
                        renderHotspotsList();
                    }
                });
            }
            
            function editHotspot(hotspot) {
                $('#location-name').val(hotspot.name || '');
                $('#location-description').val(hotspot.description || '');
                $('#location-address').val(hotspot.address || '');
                $('#location-image').val(hotspot.image || '');
                
                if (hotspot.image) {
                    updateImagePreview(hotspot.image, '#hotspot-image-preview');
                } else {
                    $('#hotspot-image-preview').empty();
                }
                
                // Show preview marker at hotspot location
                showPreviewMarker(hotspot.x, hotspot.y);
                
                editingHotspot = {
                    x: hotspot.x,
                    y: hotspot.y,
                    id: hotspot.id,
                    isNew: false
                };
                
                $('#save-hotspot').text('Update Hotspot');
                $('#cancel-hotspot').show();
            }
        });
        </script>
        
        <?php
    }
    
    public function save_floor_plan() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'floor_plan_nonce')) {
            wp_send_json_error('Invalid nonce');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'floor_plans';
        
        $plan_id = intval($_POST['plan_id']);
        $hotspots = wp_unslash($_POST['hotspots']); // Don't sanitize JSON, just unslash
        
        // Validate JSON
        $decoded = json_decode($hotspots, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error('Invalid JSON data');
        }
        
        $result = $wpdb->update(
            $table_name,
            array('hotspots' => $hotspots),
            array('id' => $plan_id),
            array('%s'),
            array('%d')
        );
        
        if ($result !== false) {
            wp_send_json_success(array('message' => 'Hotspots saved successfully'));
        } else {
            wp_send_json_error('Database update failed');
        }
    }
    
    public function get_floor_plan() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'floor_plan_nonce')) {
            wp_send_json_error('Invalid nonce');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'floor_plans';
        
        $plan_id = intval($_POST['plan_id']);
        $plan = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $plan_id));
        
        if ($plan) {
            wp_send_json_success($plan);
        } else {
            wp_send_json_error('Floor plan not found');
        }
    }
    
public function render_floor_plan($atts) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'floor_plans'; // CRITICAL CORRECTION: Must be 'floor_plans'

        $a = shortcode_atts(array(
            'id' => 0,
        ), $atts);

        $plan_id = intval($a['id']);

        if ($plan_id <= 0) {
            return '<p>Error: Floor plan ID not specified.</p>';
        }

        $plan = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $plan_id
        ));

        if (!$plan) {
            return '<p>Error: Floor plan not found. Please ensure the plan ID is correct.</p>';
        }

        $hotspots = json_decode($plan->hotspots, true);
        if (!$hotspots) $hotspots = array();

        ob_start();
        ?>
        
        <div class="interactive-floor-plan" data-plan-id="<?php echo esc_attr($plan->id); ?>">
            <div class="floor-plan-container">
                <div class="floor-plan-image-wrapper">
                    <img src="<?php echo esc_url($plan->image_url); ?>" alt="<?php echo esc_attr($plan->name); ?>" class="floor-plan-image" />
                    <div class="floor-plan-hotspots">
                        <?php foreach ($hotspots as $hotspot): ?>
                        <div class="floor-plan-hotspot" 
                             style="left: <?php echo floatval($hotspot['x']); ?>%; top: <?php echo floatval($hotspot['y']); ?>%;"
                             data-hotspot='<?php echo esc_attr(json_encode($hotspot)); ?>'>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="floor-plan-sidebar">
                    <div class="floor-plan-info">
                        <h3>Select a location</h3>
                        <p>Click on any red marker to view information about that location.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('.interactive-floor-plan').each(function() {
                const $img = $(this).find('.floor-plan-image');
                const $wrapper = $(this).find('.floor-plan-image-wrapper');
                
                function setAspectRatio() {
                    // Ensure image is loaded
                    if (!$img[0].complete || $img[0].naturalWidth === 0) {
                        $img.on('load', setAspectRatio);
                        return;
                    }
                    
                    const naturalWidth = $img[0].naturalWidth;
                    const naturalHeight = $img[0].naturalHeight;
                    
                    if (naturalWidth && naturalHeight) {
                        // Calculate Aspect Ratio as a percentage (Height / Width)
                        const aspectRatio = (naturalHeight / naturalWidth) * 100;
                        
                        // Apply padding-top hack to the wrapper
                        $wrapper.css({
                            'padding-top': aspectRatio + '%'
                        });
                    }
                }
                
                // Initial call to set aspect ratio
                setAspectRatio(); 
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }
}

// Initialize the plugin
new InteractiveFloorPlan();
?>