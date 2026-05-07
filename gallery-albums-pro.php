<?php
/**
 * Plugin Name: Gallery Albums Pro
 * Plugin URI: https://yoursite.com
 * Description: Create beautiful image albums with lightbox display. Use shortcode [gallery_albums] to display active albums.
 * Version: 1.0.1
 * Author: William Dor
 * License: GPL v2 or later
 * Text Domain: gallery-albums-pro
 */

if (!defined('ABSPATH')) exit;

class GalleryAlbumsPro {

    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_album_meta'));
        add_shortcode('gallery_albums', array($this, 'display_albums'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        register_activation_hook(__FILE__, array($this, 'create_default_files'));
    }

    public function register_post_type() {
        $labels = array(
            'name' => __('Gallery Albums', 'gallery-albums-pro'),
            'singular_name' => __('Gallery Album', 'gallery-albums-pro'),
            'menu_name' => __('Gallery Albums', 'gallery-albums-pro'),
            'name_admin_bar' => __('Gallery Album', 'gallery-albums-pro'),
            'add_new' => __('Add New', 'gallery-albums-pro'),
            'add_new_item' => __('Add Gallery Album', 'gallery-albums-pro'),
            'edit_item' => __('Edit Gallery Album', 'gallery-albums-pro'),
            'new_item' => __('New Gallery Album', 'gallery-albums-pro'),
            'view_item' => __('View Gallery Album', 'gallery-albums-pro'),
            'search_items' => __('Search Albums', 'gallery-albums-pro'),
            'not_found' => __('No albums found', 'gallery-albums-pro'),
            'not_found_in_trash' => __('No albums found in trash', 'gallery-albums-pro'),
        );

        $args = array(
            'labels' => $labels,
            'public' => true,
            'has_archive' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-format-gallery',
            'supports' => array('title'),
            'rewrite' => false
        );

        register_post_type('gallery_album', $args);
    }

    public function add_meta_boxes() {
        add_meta_box('album_settings', __('Album Settings', 'gallery-albums-pro'), array($this, 'album_settings_callback'), 'gallery_album', 'normal', 'high');
        add_meta_box('album_images', __('Album Images', 'gallery-albums-pro'), array($this, 'album_images_callback'), 'gallery_album', 'normal', 'high');
    }

    public function album_settings_callback($post) {
        wp_nonce_field('album_settings_nonce', 'album_settings_nonce_field');
        $is_active = get_post_meta($post->ID, '_album_active', true);
        $cover_image = get_post_meta($post->ID, '_album_cover', true);
        ?>
        <div style="margin: 15px 0;">
            <label style="display: inline-block; margin-bottom: 10px;">
                <input type="checkbox" name="album_active" value="1" <?php checked($is_active, '1'); ?>>
                <strong><?php _e('Active (Display this album)', 'gallery-albums-pro'); ?></strong>
            </label>
        </div>

        <div style="margin: 20px 0;">
            <label style="display: block; margin-bottom: 10px;"><strong><?php _e('Cover Image:', 'gallery-albums-pro'); ?></strong></label>
            <div id="album-cover-preview" style="margin-bottom: 10px;">
                <?php if ($cover_image): ?>
                    <img src="<?php echo esc_url($cover_image); ?>" style="max-width: 200px; height: auto; display: block; margin-bottom: 10px;">
                <?php endif; ?>
            </div>
            <input type="hidden" id="album_cover" name="album_cover" value="<?php echo esc_attr($cover_image); ?>">
            <button type="button" class="button" id="upload_cover_button"><?php echo $cover_image ? __('Change Cover Photo', 'gallery-albums-pro') : __('Upload Cover Photo', 'gallery-albums-pro'); ?></button>
            <?php if ($cover_image): ?>
                <button type="button" class="button" id="remove_cover_button"><?php _e('Remove Cover Photo', 'gallery-albums-pro'); ?></button>
            <?php endif; ?>
        </div>
        <?php
    }

    public function album_images_callback($post) {
        $images = get_post_meta($post->ID, '_album_images', true);
        if (!is_array($images)) $images = array();

        ?>
        <div id="album-images-container">
            <div id="album-images-list" style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 15px;">
                <?php foreach ($images as $image_url): ?>
                    <div class="album-image-item" style="position: relative; width: 150px;">
                        <img src="<?php echo esc_url($image_url); ?>" style="width: 100%; height: 150px; object-fit: cover; border: 2px solid #ddd;">
                        <button type="button" class="remove-image button" style="position: absolute; top: 5px; right: 5px;">×</button>
                        <input type="hidden" name="album_images[]" value="<?php echo esc_attr($image_url); ?>">
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button button-primary" id="add_album_images"><?php _e('Add Images', 'gallery-albums-pro'); ?></button>
        </div>
        <?php
    }

    public function save_album_meta($post_id) {
        if (!isset($_POST['album_settings_nonce_field']) ||
            !wp_verify_nonce($_POST['album_settings_nonce_field'], 'album_settings_nonce')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        $is_active = isset($_POST['album_active']) ? '1' : '0';
        update_post_meta($post_id, '_album_active', $is_active);

        if (isset($_POST['album_cover'])) {
            update_post_meta($post_id, '_album_cover', sanitize_text_field($_POST['album_cover']));
        }

        if (isset($_POST['album_images']) && is_array($_POST['album_images'])) {
            $images = array_map('sanitize_text_field', $_POST['album_images']);
            update_post_meta($post_id, '_album_images', $images);
        } else {
            delete_post_meta($post_id, '_album_images');
        }
    }

    public function admin_enqueue_scripts($hook) {
        // Only load on the gallery_album edit screens
        if (!in_array($hook, array('post.php', 'post-new.php'))) return;
        global $post;
        if (!$post || $post->post_type !== 'gallery_album') return;

        wp_enqueue_media();
        wp_enqueue_script('gallery-albums-admin', plugins_url('admin.js', __FILE__), array('jquery'), '1.0.1', true);
    }

    public function enqueue_scripts() {
        wp_enqueue_style('gallery-albums-style', plugins_url('style.css', __FILE__), array(), '1.0.1');
        wp_enqueue_script('gallery-albums-script', plugins_url('script.js', __FILE__), array('jquery'), '1.0.1', true);
    }

    public function display_albums($atts) {
        $args = array(
            'post_type' => 'gallery_album',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_album_active',
                    'value' => '1'
                )
            )
        );

        $albums = new WP_Query($args);

        if (!$albums->have_posts()) {
            return '<p>' . __('No albums available.', 'gallery-albums-pro') . '</p>';
        }

        ob_start();
        ?>
        <div class="gallery-albums-grid">
            <?php while ($albums->have_posts()): $albums->the_post();
                $cover = get_post_meta(get_the_ID(), '_album_cover', true);
                $images = get_post_meta(get_the_ID(), '_album_images', true);
                if (!is_array($images)) $images = array();
                $images_json = htmlspecialchars(json_encode($images), ENT_QUOTES, 'UTF-8');
            ?>
                <div class="album-item" data-images='<?php echo $images_json; ?>'>
                    <div class="album-cover" style="background-image: url('<?php echo esc_url($cover); ?>');">
                        <div class="album-overlay"></div>
                        <h3 class="album-title"><?php the_title(); ?></h3>
                    </div>
                </div>
            <?php endwhile; wp_reset_postdata(); ?>
        </div>

        <div id="lightbox" class="lightbox">
            <span class="lightbox-close">&times;</span>
            <span class="lightbox-prev">&#10094;</span>
            <span class="lightbox-next">&#10095;</span>
            <img class="lightbox-image" src="" alt="">
            <div class="lightbox-counter"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function create_default_files() {
        $plugin_dir = plugin_dir_path(__FILE__);
        if (!file_exists($plugin_dir . 'style.css')) {
            file_put_contents($plugin_dir . 'style.css', '');
        }
        if (!file_exists($plugin_dir . 'script.js')) {
            file_put_contents($plugin_dir . 'script.js', '');
        }
        if (!file_exists($plugin_dir . 'admin.js')) {
            file_put_contents($plugin_dir . 'admin.js', '');
        }
    }
}

new GalleryAlbumsPro();
?>
