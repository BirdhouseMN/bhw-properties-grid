<?php
if (!defined('ABSPATH')) {
    exit;
}

class BHW_Properties_Grid {

    private static $instance = null;

    const NONCE_ACTION = 'bhw_pg_load_more';

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'register_cpt'));
        add_shortcode('properties_grid', array($this, 'shortcode'));
        add_action('wp_enqueue_scripts', array($this, 'register_assets'));

        add_action('wp_ajax_load_more_properties', array($this, 'ajax_load_more'));
        add_action('wp_ajax_nopriv_load_more_properties', array($this, 'ajax_load_more'));
    }

    public static function activate() {
        // Ensure CPT exists before flushing rules.
        $self = self::instance();
        $self->register_cpt();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }

    public function register_cpt() {
        $labels = array(
            'name'               => 'Properties',
            'singular_name'      => 'Property',
            'menu_name'          => 'Properties',
            'name_admin_bar'     => 'Property',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add New Property',
            'edit_item'          => 'Edit Property',
            'new_item'           => 'New Property',
            'view_item'          => 'View Property',
            'search_items'       => 'Search Properties',
            'not_found'          => 'No properties found',
            'not_found_in_trash' => 'No properties found in Trash',
        );

        $args = array(
            'labels'       => $labels,
            'public'       => true,
            'has_archive'  => true,
            'rewrite'      => array('slug' => 'properties'),
            'supports'     => array('title', 'editor', 'thumbnail'),
            'menu_icon'    => 'dashicons-building',
            'show_in_rest' => true,
        );

        register_post_type('property', $args);
    }

    public function register_assets() {
        wp_register_style(
            'bhw-properties-grid',
            BHW_PG_PLUGIN_URL . 'assets/css/properties-grid.css',
            array(),
            BHW_PG_VERSION
        );

        wp_register_script(
            'bhw-properties-grid',
            BHW_PG_PLUGIN_URL . 'assets/js/properties-grid.js',
            array('jquery'),
            BHW_PG_VERSION,
            true
        );
    }

    public function shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'posts_per_view' => 6,
            ),
            $atts,
            'properties_grid'
        );

        $posts_per_view = max(1, intval($atts['posts_per_view']));

        $args = array(
            'post_type'      => 'property',
            'posts_per_page' => $posts_per_view,
            'paged'          => 1,
        );

        $properties = new WP_Query($args);

        // Enqueue only when shortcode is used.
        wp_enqueue_style('bhw-properties-grid');
        wp_enqueue_script('bhw-properties-grid');

        wp_localize_script('bhw-properties-grid', 'propertyAjax', array(
            'ajax_url'        => admin_url('admin-ajax.php'),
            'nonce'           => wp_create_nonce(self::NONCE_ACTION),
            'posts_per_load'  => $posts_per_view,
        ));

        $placeholder = apply_filters(
            'bhw_pg_placeholder_image',
            BHW_PG_PLUGIN_URL . 'assets/img/placeholder.png'
        );

        ob_start();
        ?>
        <div id="properties-grid" class="properties-grid" data-posts-per-view="<?php echo esc_attr($posts_per_view); ?>">
            <?php if ($properties->have_posts()) : ?>
                <?php while ($properties->have_posts()) : $properties->the_post(); ?>
                    <div class="property-tile">
                        <div class="image-wrapper">
                            <?php if (has_post_thumbnail()) : ?>
                                <img src="<?php echo esc_url(get_the_post_thumbnail_url(get_the_ID(), 'medium')); ?>" alt="<?php echo esc_attr(get_the_title()); ?>">
                            <?php else : ?>
                                <img src="<?php echo esc_url($placeholder); ?>" alt="Placeholder Image">
                            <?php endif; ?>
                        </div>
                        <div class="cross-street-wrapper">
                            <span class="cross-text">Cross Streets:</span>
                            <span class="cross-street"><?php the_title(); ?></span>
                        </div>
                        <span class="units-buildings"><?php echo esc_html($this->get_units_and_buildings(get_the_ID())); ?></span>
                    </div>
                <?php endwhile; ?>
            <?php else : ?>
                <p>No properties found.</p>
            <?php endif; ?>
        </div>

        <div id="properties-load-more" class="load-more-container">
            <button id="load-more-btn" class="load-more-btn" type="button">Show More Properties</button>
        </div>
        <?php
        wp_reset_postdata();
        return ob_get_clean();
    }

    private function get_units_and_buildings($post_id) {
        // Supports ACF if present, otherwise falls back to post meta.
        if (function_exists('get_field')) {
            $val = get_field('units_and_buildings', $post_id);
            if (is_string($val) || is_numeric($val)) {
                return (string) $val;
            }
        }
        $meta = get_post_meta($post_id, 'units_and_buildings', true);
        return is_string($meta) || is_numeric($meta) ? (string) $meta : '';
    }

    public function ajax_load_more() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), self::NONCE_ACTION)) {
            wp_send_json_error(array('message' => 'Invalid nonce.'));
        }

        $page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
        $posts_per_load = isset($_POST['posts_per_load']) ? max(1, intval($_POST['posts_per_load'])) : 6;

        $args = array(
            'post_type'      => 'property',
            'posts_per_page' => $posts_per_load,
            'paged'          => $page,
        );

        $query = new WP_Query($args);

        if ($query->have_posts()) {
            $properties = array();

            $placeholder = apply_filters(
                'bhw_pg_placeholder_image',
                BHW_PG_PLUGIN_URL . 'assets/img/placeholder.png'
            );

            while ($query->have_posts()) {
                $query->the_post();

                $img = get_the_post_thumbnail_url(get_the_ID(), 'medium');
                if (!$img) {
                    $img = $placeholder;
                }

                $properties[] = array(
                    'image'           => esc_url_raw($img),
                    'cross_streets'   => get_the_title(),
                    'units_buildings' => $this->get_units_and_buildings(get_the_ID()),
                );
            }

            wp_reset_postdata();
            wp_send_json_success($properties);
        }

        wp_reset_postdata();
        wp_send_json_error(array('message' => 'No more properties.'));
    }
}
