<?php
/*
Plugin Name: Repeat Image Hover Effect
Description: Displays a GSAP-powered image repetition hover effect using a shortcode.
Version: 1.1
Author: WP Design Lab
*/

if (!defined('ABSPATH')) exit;

// ==========================
// Enqueue JS & CSS
// ==========================
function rep_hover_enqueue_assets() {
    $plugin_url = plugin_dir_url(__FILE__);

    wp_enqueue_style('rotate-hover-style', $plugin_url . 'css/rotate.css');
    wp_enqueue_script('gsap', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.9.1/gsap.min.js', [], null, true);
    wp_enqueue_script('main-hover-script', $plugin_url . 'js/main.js', ['gsap'], null, true);
}
add_action('wp_enqueue_scripts', 'rep_hover_enqueue_assets');

// ==========================
// Admin Menu
// ==========================
function rep_hover_admin_menu() {
    add_menu_page('Hover Effect Images', 'Hover Effect Images', 'manage_options', 'rep-hover-settings', 'rep_hover_settings_page');
}
add_action('admin_menu', 'rep_hover_admin_menu');

// ==========================
// Settings Page
// ==========================
function rep_hover_settings_page() {
    if (!current_user_can('manage_options')) return;

    if (isset($_POST['rep_hover_save'])) {
        $image_urls = array_filter(array_map('esc_url_raw', $_POST['rep_hover_images'] ?? []));
        update_option('rep_hover_images', $image_urls);
        echo '<div class="updated"><p>Images saved!</p></div>';
    }

    $images = get_option('rep_hover_images', []);
    ?>
    <div class="wrap">
        <h1>Upload Rotate Hover Images</h1>
        <form method="post">
            <div id="rep-hover-images-wrapper">
                <?php foreach ($images as $index => $url): ?>
                    <div class="rep-hover-image-block" data-index="<?php echo $index; ?>">
                        <div class="rep-hover-image-preview">
                            <?php if (!empty($url)): ?>
                                <img src="<?php echo esc_url($url); ?>" alt="Preview" />
                                <span class="rep-hover-remove">&times;</span>
                            <?php endif; ?>
                        </div>
                        <input type="hidden" name="rep_hover_images[]" value="<?php echo esc_url($url); ?>" />
                        <button class="button rep-hover-replace-btn">Replace</button>
                        <p>Shortcode: <code>[rotate_hover_effect id="<?php echo $index; ?>"]</code></p>
                    </div>
                <?php endforeach; ?>

                <!-- Add new image block (empty) -->
                <div class="rep-hover-image-block new-block">
                    <div class="rep-hover-image-preview"></div>
                    <input type="hidden" name="rep_hover_images[]" value="" />
                    <button class="button rep-hover-replace-btn">Upload</button>
                </div>
            </div>

            <br>
            <button type="submit" name="rep_hover_save" class="button button-primary">Save Images</button>
        </form>
    </div>

    <script>
        jQuery(document).ready(function ($) {
            function openMediaUploader(imageBlock) {
                const input = imageBlock.find('input[type=hidden]');
                let preview = imageBlock.find('.rep-hover-image-preview');

                const mediaUploader = wp.media({
                    title: 'Select or Upload Image',
                    button: { text: 'Use this image' },
                    multiple: false
                });

                mediaUploader.on('select', function () {
                    const attachment = mediaUploader.state().get('selection').first().toJSON();
                    const url = attachment.url;
                    input.val(url);

                    if (!preview.length) {
                        preview = $('<div class="rep-hover-image-preview"></div>').prependTo(imageBlock);
                    }

                    preview.html(`
                        <img src="${url}" alt="Preview" />
                        <span class="rep-hover-remove">&times;</span>
                    `);

                    imageBlock.removeClass('new-block');

                    // Add another new-block if necessary
                    if ($('#rep-hover-images-wrapper .new-block').length === 0) {
                        const newBlock = imageBlock.clone(true);
                        newBlock.find('input').val('');
                        newBlock.find('.rep-hover-image-preview').empty();
                        newBlock.addClass('new-block');
                        $('#rep-hover-images-wrapper').append(newBlock);
                    }
                });

                mediaUploader.open();
            }

            $('#rep-hover-images-wrapper').on('click', '.rep-hover-replace-btn', function (e) {
                e.preventDefault();
                openMediaUploader($(this).closest('.rep-hover-image-block'));
            });

            $('#rep-hover-images-wrapper').on('click', '.rep-hover-remove', function (e) {
                e.preventDefault();
                $(this).closest('.rep-hover-image-block').remove();
            });
        });
    </script>

    <style>
        .rep-hover-image-block {
            margin-bottom: 20px;
            border: 1px solid #ddd;
            padding: 10px;
            width: 300px;
            position: relative;
        }

        .rep-hover-image-preview {
            position: relative;
            width: 100%;
            margin-bottom: 10px;
        }

        .rep-hover-image-preview img {
            max-width: 100%;
            height: auto;
            display: block;
            border: 1px solid #ccc;
        }

        .rep-hover-remove {
            position: absolute;
            top: 2px;
            right: 2px;
            background: red;
            color: white;
            padding: 2px 6px;
            font-size: 14px;
            border-radius: 50%;
            cursor: pointer;
            display: inline-block;
        }

        .new-block .rep-hover-remove {
            display: none;
        }

        #rep-hover-images-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
    </style>
    <?php
}



// ==========================
// Shortcode
// ==========================
function rep_hover_shortcode($atts) {
    $atts = shortcode_atts(['id' => 0], $atts);
    $images = get_option('rep_hover_images', []);
    $id = intval($atts['id']);

    if (!isset($images[$id]) || empty($images[$id])) {
        return '<p>Image not found.</p>';
    }
  if (is_admin()) {
        return ''; // or return '<p>Preview disabled in admin.</p>';
    }
    ob_start(); ?>
    <section class="content-rt">
        <div class="image"
            data-repetition
            data-repetition-count="10"
            data-repetition-duration="0.5"
            data-repetition-ease="power2.inOut"
            data-repetition-stagger="0"
            data-repetition-scale-interval="0.05"
            data-repetition-rotation-interval="4"
            data-repetition-origin="50% 50%"
            style="background-image:url('<?php echo esc_url($images[$id]); ?>');">
        </div>
    </section>
    <?php
    return ob_get_clean();
}
add_shortcode('rotate_hover_effect', 'rep_hover_shortcode');
