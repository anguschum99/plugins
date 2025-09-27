<?php
/**
 * Plugin Name: Asymmetric Gallery Slider
 * Description: A unique, responsive gallery slider with asymmetric view and thumbnail navigation, implemented with pure CSS and clean JavaScript.
 * Version: 2.0.2
 * Author: Gemini
 * License: GPL2
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ----------------------------------------------------
// 1. ASSET ENQUEUEING
// ----------------------------------------------------

function asym_slider_enqueue_assets() {
    // FIX: Use plugins_url() for reliable path resolution in WordPress.
    $base_url = plugin_dir_url( __FILE__ ); 
    
    // Enqueue CSS
    wp_enqueue_style( 
        'asym-slider-style', 
        $base_url . 'assets/css/slider.css', 
        array(), 
        '2.0.2'
    );

    // Enqueue JS
    wp_enqueue_script(
        'asym-slider-script',
        $base_url . 'assets/js/slider.js',
        array('jquery'), // Dependency on jQuery
        '2.0.2',
        true // Load in footer
    );
}
add_action( 'wp_enqueue_scripts', 'asym_slider_enqueue_assets' );

// ----------------------------------------------------
// 2. ADMIN SETTINGS PAGE
// ----------------------------------------------------

/**
 * Enqueue the necessary WordPress media scripts on the settings page.
 */
function asym_slider_enqueue_media_scripts( $hook ) {
    if ( 'settings_page_asym-slider-settings' != $hook ) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script( 'jquery' );
}
add_action( 'admin_enqueue_scripts', 'asym_slider_enqueue_media_scripts' );

/**
 * Register the settings field and section. (Standard WordPress Settings API implementation)
 */
function asym_slider_register_settings() {
    // Existing setting for slide data
    register_setting( 'asym_slider_settings_group', 'asym_slider_data', array(
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '[]'
    ) );
    
    // NEW: Register setting for gallery description
    register_setting( 'asym_slider_settings_group', 'asym_slider_description', array(
        'type' => 'string',
        // Allow basic HTML (like p, strong, em) for description formatting
        'sanitize_callback' => 'wp_kses_post', 
        'default' => "Enjoy seamless shopping with valet parking, free Wi-Fi, concierge assistance, kids' play areas, and top-notch security for a hassle-free experience!"
    ) );

    add_settings_section(
        'asym_slider_main_section', 
        'Slide Data Configuration', 
        function() { 
            echo '<p>Use the interface below to set the gallery description and manage your slides using the WordPress Media Library.</p>';
        }, 
        'asym-slider-settings' 
    );
    
    // NEW: Add field for description
    add_settings_field(
        'asym_slider_description_field',
        'Gallery Description',
        'asym_slider_description_callback', 
        'asym-slider-settings',
        'asym_slider_main_section'
    );
    
    // Existing field for image data
    add_settings_field(
        'asym_slider_data_ui_field',
        'Slider Images',
        'asym_slider_data_callback', 
        'asym-slider-settings',
        'asym_slider_main_section'
    );
}
add_action( 'admin_init', 'asym_slider_register_settings' );

/**
 * NEW: Callback function to display the description settings field.
 */
function asym_slider_description_callback() {
    $description = get_option( 'asym_slider_description', "Enjoy seamless shopping with valet parking, free Wi-Fi, concierge assistance, kids' play areas, and top-notch security for a hassle-free experience!" );
    echo '<textarea name="asym_slider_description" id="asym_slider_description" class="large-text" rows="3" placeholder="Enter the gallery description here.">' . esc_textarea( $description ) . '</textarea>';
    echo '<p class="description">This text will appear next to the title on the front end.</p>';
}

/**
 * Callback function to display the slide data settings field and JavaScript UI logic.
 */
function asym_slider_data_callback() {
    $raw_data = get_option( 'asym_slider_data', '[]' );
    $slide_data = json_decode( $raw_data, true );
    if ( ! is_array( $slide_data ) ) {
        $slide_data = [];
    }
    
    // Hidden field to store the JSON data for saving
    echo '<textarea name="asym_slider_data" id="asym_slider_data_hidden" style="display:none;">' . esc_textarea( $raw_data ) . '</textarea>';
    ?>

<div id="asym-slider-repeater-container">
    <?php 
    if ( ! empty( $slide_data ) ) {
        foreach ( $slide_data as $slide ) {
            // Render existing slides
            $url = isset($slide['mainUrl']) ? esc_url($slide['mainUrl']) : '';
            $num = isset($slide['num']) ? esc_attr($slide['num']) : '';
            $img_tag = $url ? '<img src="' . $url . '" style="max-width: 150px; height: auto; border-radius: 4px; margin-top: 5px;">' : '';
            echo '<div class="asym-slide-item" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 4px; background: #f9f9f9;">';
            echo '<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">';
            echo '<label style="font-weight: bold; min-width: 50px;">URL:</label>';
            echo '<input type="text" class="asym-slide-url regular-text" value="' . $url . '" readonly style="flex-grow: 1; background: #fff; cursor: not-allowed;">';
            echo '<button type="button" class="asym-media-button button">Choose Image</button>';
            echo '</div>';
            echo '<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">';
            echo '<label style="font-weight: bold; min-width: 50px;">Number:</label>';
            echo '<input type="text" class="asym-slide-num small-text" value="' . $num . '" placeholder="e.g. 01, 02">';
            echo '</div>';
            echo $img_tag;
            echo '<button type="button" class="asym-remove-slide button button-secondary" style="margin-top: 10px;">Remove Slide</button>';
            echo '</div>';
        }
    }
    ?>
</div>

<button type="button" id="asym-slider-add-slide" class="button button-primary">Add New Slide</button>

<script type="text/javascript">
    // Admin repeater logic (uses jQuery, which is enqueued)
    jQuery(document).ready(function($) {
        let mediaUploader;
        let $currentInput;
        let $currentImagePreviewContainer;

        const $repeaterContainer = $('#asym-slider-repeater-container');
        const $hiddenField = $('#asym_slider_data_hidden');
        const $settingsForm = $hiddenField.closest('form');

        // Function to render a single slide item HTML
        const renderSlideItem = (url = '', num = '') => {
            return `
                <div class="asym-slide-item" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 4px; background: #f9f9f9;">
                    <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                        <label style="font-weight: bold; min-width: 50px;">URL:</label>
                        <input type="text" class="asym-slide-url regular-text" value="${url}" readonly style="flex-grow: 1; background: #fff; cursor: not-allowed;">
                        <button type="button" class="asym-media-button button">Choose Image</button>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                        <label style="font-weight: bold; min-width: 50px;">Number:</label>
                        <input type="text" class="asym-slide-num small-text" value="${num}" placeholder="e.g. 01, 02">
                    </div>
                    ${url ? `<img src="${url}" style="max-width: 150px; height: auto; border-radius: 4px; margin-top: 5px;">` : ''}
                    <button type="button" class="asym-remove-slide button button-secondary" style="margin-top: 10px;">Remove Slide</button>
                </div>
            `;
        };

        // Media uploader handler
        $repeaterContainer.on('click', '.asym-media-button', function(e) {
            e.preventDefault();
            const $item = $(this).closest('.asym-slide-item');
            $currentInput = $item.find('.asym-slide-url');
            $currentImagePreviewContainer = $item;

            if (mediaUploader) { mediaUploader.open(); return; }

            mediaUploader = wp.media.frames.file_frame = wp.media({
                title: 'Choose Slide Image',
                button: { text: 'Use this image' },
                multiple: false 
            });

            mediaUploader.on('select', function() {
                const attachment = mediaUploader.state().get('selection').first().toJSON();
                $currentInput.val(attachment.url);
                
                let $img = $currentImagePreviewContainer.find('img');
                if ($img.length) {
                    $img.attr('src', attachment.url);
                } else {
                    $currentImagePreviewContainer.find('.asym-remove-slide').before(`<img src="${attachment.url}" style="max-width: 150px; height: auto; border-radius: 4px; margin-top: 5px;">`);
                }
            });
            mediaUploader.open();
        });

        // Add/Remove logic
        $('#asym-slider-add-slide').on('click', function() { $repeaterContainer.append(renderSlideItem()); });
        $repeaterContainer.on('click', '.asym-remove-slide', function() { $(this).closest('.asym-slide-item').remove(); });

        // Data serialization on save
        $settingsForm.on('submit', function() {
            const data = [];
            $repeaterContainer.find('.asym-slide-item').each(function() {
                const url = $(this).find('.asym-slide-url').val();
                const num = $(this).find('.asym-slide-num').val();
                if (url) { 
                    data.push({ mainUrl: url, num: num });
                }
            });
            // Note: The description textarea is handled automatically by WordPress's settings API
            $hiddenField.val(JSON.stringify(data));
        });
    });
</script>
<style>
    .asym-slide-item img { display: block; }
</style>
    <?php
}


/**
 * Add the settings page link to the WordPress Admin menu.
 */
function asym_slider_add_admin_menu() {
    add_options_page(
        'Asymmetric Slider Settings',
        'Asymmetric Slider',
        'manage_options',
        'asym-slider-settings',
        'asym_slider_settings_page'
    );
}
add_action( 'admin_menu', 'asym_slider_add_admin_menu' );

/**
 * Render the settings page content.
 */
function asym_slider_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <form action="options.php" method="post">
            <?php
            settings_fields( 'asym_slider_settings_group' );
            do_settings_sections( 'asym-slider-settings' );
            submit_button( 'Save Slide Data' );
            ?>
        </form>
    </div>
    <?php

}

// ----------------------------------------------------
// 3. SHORTCODE IMPLEMENTATION
// ----------------------------------------------------

/**
 * Shortcode function to render the container and pass data to the external JS.
 */
function asymmetric_slider_shortcode( $atts ) {
    $raw_data = get_option( 'asym_slider_data', '[]' );
    $slide_data_array = json_decode( $raw_data, true );

    // NEW: Fetch the saved description
    $default_description = "Enjoy seamless shopping with valet parking, free Wi-Fi, concierge assistance, kids' play areas, and top-notch security for a hassle-free experience!";
    $description = get_option( 'asym_slider_description', $default_description );
    $description_html = wp_kses_post( $description ); // Sanitize and allow basic HTML tags

    $instance_id = uniqid('asym_');

    if ( empty( $slide_data_array ) || ! is_array( $slide_data_array ) ) {
        return '<p style="color: red; font-weight: bold;">[Asymmetric Slider Error] No slide data found or JSON is invalid. Please check settings.</p>';
    }

    // Format data and ensure IDs/nums are set
    $formatted_data = [];
    foreach ($slide_data_array as $index => $slide) {
        $id = $index + 1;
        $formatted_data[] = [
            'id' => $id,
            'mainUrl' => esc_url($slide['mainUrl']),
            'num' => isset($slide['num']) ? sanitize_text_field($slide['num']) : str_pad($id, 2, '0', STR_PAD_LEFT)
        ];
    }
    
    // Pass the formatted data as a JSON string attribute on the main container
    $slide_data_json = esc_attr( json_encode( $formatted_data ) );

    ob_start();
    ?>

    <div class="asym-slider-container" 
         data-instance-id="<?php echo esc_attr( $instance_id ); ?>"
         data-slide-data="<?php echo $slide_data_json; ?>">

        <!-- Header Section -->
        <div class="asym-header">
            <div class="asym-title-wrapper">
                <h1 class="asym-title">Gallery</h1>
            </div>
            <div class="asym-info-controls">
                <p class="asym-description">
                    <?php echo $description_html; // OUTPUTS THE USER-EDITABLE DESCRIPTION ?>
                </p>
                <!-- Navigation Buttons -->
                <div class="asym-nav-container">
                    <button class="asym-prev-btn asym-nav-btn" aria-label="Previous Slide">
                        <!-- Left Arrow Icon -->
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </button>
                    <button class="asym-next-btn asym-nav-btn" aria-label="Next Slide">
                        <!-- Right Arrow Icon -->
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Main Slider Content Area -->
        <div class="slide-container">
            <!-- Placeholders for slides 1, 2, and 3. The JS will populate these. -->
            <div class="slide-item slide-01">
                <img class="slide-img" src="" alt="Gallery Image 1">
                <span class="slide-number"></span>
            </div>
            <div class="slide-item slide-02">
                <img class="slide-img" src="" alt="Gallery Image 2">
                <span class="slide-number"></span>
            </div>
            <div class="slide-item slide-03">
                <img class="slide-img" src="" alt="Gallery Image 3">
                <span class="slide-number"></span>
            </div>
        </div>
        
        <!-- Thumbnail Navigation -->
        <div class="asym-thumbnail-row">
            <!-- Thumbnails will be injected here by JavaScript -->
        </div>
    
    </div>

    <?php
    return ob_get_clean();
}
add_shortcode( 'asymmetric_slider', 'asymmetric_slider_shortcode' );
