<?php
if (!defined('ABSPATH')) {
    exit;
}

class BHW_Properties_Grid {

    private static $instance = null;

    const NONCE_ACTION = 'bhw_pg_load_more';
    const GROUP_TAXONOMY = 'property_group';
    const OVERRIDE_LABEL_TAXONOMY = 'property_tile_label';
    const GROUP_LABEL_META_KEY = 'bhw_group_tile_label';
    const OVERRIDE_LABEL_PRIORITY_META_KEY = 'bhw_tile_label_priority';

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'register_cpt'));
        add_action('init', array($this, 'register_taxonomy'));
        add_action('init', array($this, 'register_override_label_taxonomy'));

        add_shortcode('properties_grid', array($this, 'shortcode_properties_grid'));
        add_shortcode('properties', array($this, 'shortcode_properties'));
        add_shortcode('property', array($this, 'shortcode_property'));

        add_action('wp_enqueue_scripts', array($this, 'register_assets'));

        add_action('wp_ajax_load_more_properties', array($this, 'ajax_load_more'));
        add_action('wp_ajax_nopriv_load_more_properties', array($this, 'ajax_load_more'));
        add_filter('posts_clauses', array($this, 'filter_manual_priority_order_clauses'), 10, 2);

        if (is_admin()) {
            add_action('add_meta_boxes', array($this, 'register_meta_boxes'));
            add_action('save_post_property', array($this, 'save_property_settings'), 10, 2);

            add_filter('manage_property_posts_columns', array($this, 'filter_property_columns'));
            add_action('manage_property_posts_custom_column', array($this, 'render_property_columns'), 10, 2);
            add_filter('manage_edit-property_sortable_columns', array($this, 'register_sortable_property_columns'));
            add_action('pre_get_posts', array($this, 'handle_property_order_sorting'));

            add_filter('manage_edit-' . self::GROUP_TAXONOMY . '_columns', array($this, 'filter_group_columns'));
            add_filter('manage_' . self::GROUP_TAXONOMY . '_custom_column', array($this, 'render_group_columns'), 10, 3);

            add_action(self::GROUP_TAXONOMY . '_add_form_fields', array($this, 'render_group_label_add_field'));
            add_action(self::GROUP_TAXONOMY . '_edit_form_fields', array($this, 'render_group_label_edit_field'));
            add_action('created_' . self::GROUP_TAXONOMY, array($this, 'save_group_label_meta'));
            add_action('edited_' . self::GROUP_TAXONOMY, array($this, 'save_group_label_meta'));

            add_action(self::OVERRIDE_LABEL_TAXONOMY . '_add_form_fields', array($this, 'render_override_label_priority_add_field'));
            add_action(self::OVERRIDE_LABEL_TAXONOMY . '_edit_form_fields', array($this, 'render_override_label_priority_edit_field'));
            add_action('created_' . self::OVERRIDE_LABEL_TAXONOMY, array($this, 'save_override_label_priority_meta'));
            add_action('edited_' . self::OVERRIDE_LABEL_TAXONOMY, array($this, 'save_override_label_priority_meta'));
            add_filter('manage_edit-' . self::OVERRIDE_LABEL_TAXONOMY . '_columns', array($this, 'filter_override_label_columns'));
            add_filter('manage_' . self::OVERRIDE_LABEL_TAXONOMY . '_custom_column', array($this, 'render_override_label_columns'), 10, 3);
        }
    }

    public static function activate() {
        $self = self::instance();
        $self->register_cpt();
        $self->register_taxonomy();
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
            'supports'     => array('title', 'editor', 'thumbnail', 'page-attributes'),
            'menu_icon'    => 'dashicons-building',
            'show_in_rest' => true,
        );

        register_post_type('property', $args);
    }

    public function register_taxonomy() {
        $labels = array(
            'name'              => 'Property Groups',
            'singular_name'     => 'Property Group',
            'search_items'      => 'Search Property Groups',
            'all_items'         => 'All Property Groups',
            'parent_item'       => 'Parent Property Group',
            'parent_item_colon' => 'Parent Property Group:',
            'edit_item'         => 'Edit Property Group',
            'update_item'       => 'Update Property Group',
            'add_new_item'      => 'Add New Property Group',
            'new_item_name'     => 'New Property Group Name',
            'menu_name'         => 'Property Groups',
        );

        $args = array(
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'rewrite'           => array('slug' => 'property-group'),
            'meta_box_cb'       => false,
        );

        register_taxonomy(self::GROUP_TAXONOMY, array('property'), $args);
    }

    public function register_override_label_taxonomy() {
        $labels = array(
            'name'              => 'Property Tile Labels',
            'singular_name'     => 'Property Tile Label',
            'search_items'      => 'Search Tile Labels',
            'all_items'         => 'All Tile Labels',
            'edit_item'         => 'Edit Tile Label',
            'update_item'       => 'Update Tile Label',
            'add_new_item'      => 'Add New Tile Label',
            'new_item_name'     => 'New Tile Label Name',
            'menu_name'         => 'Property Tile Labels',
        );

        $args = array(
            'hierarchical'      => false,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'rewrite'           => array('slug' => 'property-tile-label'),
            'meta_box_cb'       => false,
        );

        register_taxonomy(self::OVERRIDE_LABEL_TAXONOMY, array('property'), $args);
    }

    public function register_assets() {
        $style_path = BHW_PG_PLUGIN_DIR . 'assets/css/properties-grid.css';
        $script_path = BHW_PG_PLUGIN_DIR . 'assets/js/properties-grid.js';
        $style_version = file_exists($style_path) ? (string) filemtime($style_path) : BHW_PG_VERSION;
        $script_version = file_exists($script_path) ? (string) filemtime($script_path) : BHW_PG_VERSION;

        wp_register_style(
            'bhw-properties-grid',
            BHW_PG_PLUGIN_URL . 'assets/css/properties-grid.css',
            array(),
            $style_version
        );

        wp_register_script(
            'bhw-properties-grid',
            BHW_PG_PLUGIN_URL . 'assets/js/properties-grid.js',
            array('jquery'),
            $script_version,
            true
        );
    }

    private function enqueue_grid_assets($needs_script) {
        wp_enqueue_style('bhw-properties-grid');

        if ($needs_script) {
            wp_enqueue_script('bhw-properties-grid');
            wp_localize_script('bhw-properties-grid', 'propertyAjax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce(self::NONCE_ACTION),
            ));
        }
    }

    private function sanitize_orderby($orderby) {
        if ($orderby === 'alpha') {
            return 'alpha';
        }
        if ($orderby === 'manual') {
            return 'manual';
        }
        return 'auto';
    }

    private function resolve_posts_per_view_config($atts) {
        $desktop = max(1, intval($atts['posts_per_view']));
        $mobile_raw = isset($atts['posts_per_view_mobile']) ? intval($atts['posts_per_view_mobile']) : 0;
        $mobile = $mobile_raw > 0 ? max(1, $mobile_raw) : $desktop;

        $breakpoint_raw = isset($atts['mobile_breakpoint']) ? intval($atts['mobile_breakpoint']) : 768;
        $mobile_breakpoint = max(320, $breakpoint_raw);

        // Server-side initial render picks mobile count for mobile requests.
        $current = wp_is_mobile() ? $mobile : $desktop;

        return array(
            'current'           => $current,
            'desktop'           => $desktop,
            'mobile'            => $mobile,
            'mobile_breakpoint' => $mobile_breakpoint,
        );
    }

    private function build_properties_query_args($posts_per_page, $paged, $group_slug, $orderby_mode) {
        $args = array(
            'post_type'           => 'property',
            'post_status'         => 'publish',
            'posts_per_page'      => $posts_per_page,
            'paged'               => $paged,
            'ignore_sticky_posts' => true,
        );

        if (!empty($group_slug)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => self::GROUP_TAXONOMY,
                    'field'    => 'slug',
                    'terms'    => $group_slug,
                ),
            );
        }

        if ($orderby_mode === 'manual' || $orderby_mode === 'auto') {
            $args['bhw_manual_priority_order'] = true;
            $args['orderby'] = 'title';
            $args['order'] = 'ASC';
        } else {
            $args['orderby'] = 'title';
            $args['order'] = 'ASC';
        }

        return $args;
    }

    public function filter_manual_priority_order_clauses($clauses, $query) {
        if (!$query->get('bhw_manual_priority_order')) {
            return $clauses;
        }

        $post_type = $query->get('post_type');
        if ($post_type !== 'property' && (!is_array($post_type) || !in_array('property', $post_type, true))) {
            return $clauses;
        }

        global $wpdb;
        $taxonomy = esc_sql(self::OVERRIDE_LABEL_TAXONOMY);
        $meta_key = esc_sql(self::OVERRIDE_LABEL_PRIORITY_META_KEY);

        $clauses['join'] .= "
            LEFT JOIN (
                SELECT
                    tr.object_id AS object_id,
                    MAX(CASE WHEN tm.meta_value REGEXP '^-?[0-9]+$' THEN 1 ELSE 0 END) AS has_explicit_priority,
                    MIN(CASE WHEN tm.meta_value REGEXP '^-?[0-9]+$' THEN CAST(tm.meta_value AS SIGNED) END) AS min_priority
                FROM {$wpdb->term_relationships} tr
                INNER JOIN {$wpdb->term_taxonomy} tt
                    ON tt.term_taxonomy_id = tr.term_taxonomy_id
                    AND tt.taxonomy = '{$taxonomy}'
                LEFT JOIN {$wpdb->termmeta} tm
                    ON tm.term_id = tt.term_id
                    AND tm.meta_key = '{$meta_key}'
                GROUP BY tr.object_id
            ) bhw_tile_label_sort
                ON bhw_tile_label_sort.object_id = {$wpdb->posts}.ID
        ";

        // Sorting for smart modes:
        // 1) labeled with explicit priority, 2) labeled without priority, 3) no override label.
        // Then apply existing manual order behavior, then title A-Z.
        $clauses['orderby'] = "
            CASE
                WHEN bhw_tile_label_sort.object_id IS NULL THEN 2
                WHEN bhw_tile_label_sort.has_explicit_priority = 1 THEN 0
                ELSE 1
            END ASC,
            bhw_tile_label_sort.min_priority ASC,
            CASE WHEN {$wpdb->posts}.menu_order > 0 THEN 0 ELSE 1 END ASC,
            CASE WHEN {$wpdb->posts}.menu_order > 0 THEN {$wpdb->posts}.menu_order END ASC,
            {$wpdb->posts}.post_title ASC
        ";

        return $clauses;
    }

    private function render_tile($post_id) {
        $placeholder = apply_filters(
            'bhw_pg_placeholder_image',
            BHW_PG_PLUGIN_URL . 'assets/img/placeholder.png'
        );

        $title = get_the_title($post_id);
        $img = get_the_post_thumbnail_url($post_id, 'medium');
        if (!$img) {
            $img = $placeholder;
        }

        $tile_label = $this->get_tile_label_for_property($post_id);

        ob_start();
        ?>
        <div class="property-tile">
            <div class="image-wrapper">
                <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy" decoding="async">
            </div>
            <div class="cross-street-wrapper">
                <span class="cross-text"><?php echo esc_html($tile_label); ?>:</span>
                <span class="cross-street"><?php echo esc_html($title); ?></span>
            </div>
            <span class="units-buildings"><?php echo esc_html($this->get_units_and_buildings($post_id)); ?></span>
        </div>
        <?php
        return ob_get_clean();
    }

    private function normalize_tile_label($label) {
        $clean = trim(wp_strip_all_tags((string) $label));
        $clean = rtrim($clean, ':');
        return $clean !== '' ? $clean : 'Neighborhood';
    }

    private function get_tile_label_for_property($post_id) {
        $override_label = $this->get_override_label_for_property($post_id);
        if ($override_label !== '') {
            return $this->normalize_tile_label($override_label);
        }

        $terms = wp_get_post_terms($post_id, self::GROUP_TAXONOMY);
        if (!is_wp_error($terms) && !empty($terms)) {
            $term = $terms[0];
            $label = get_term_meta($term->term_id, self::GROUP_LABEL_META_KEY, true);
            return $this->normalize_tile_label($label);
        }

        return 'Neighborhood';
    }

    private function parse_priority($value) {
        if ($value === '' || $value === null) {
            return null;
        }

        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);
        if ($value === '' || !preg_match('/^-?\d+$/', $value)) {
            return null;
        }

        return intval($value);
    }

    private function get_override_label_term_for_property($post_id) {
        $terms = wp_get_post_terms($post_id, self::OVERRIDE_LABEL_TAXONOMY);
        if (is_wp_error($terms) || empty($terms)) {
            return null;
        }

        $best = null;
        $best_bucket = PHP_INT_MAX;
        $best_priority = PHP_INT_MAX;
        $best_name = '';

        foreach ($terms as $term) {
            $priority_raw = get_term_meta($term->term_id, self::OVERRIDE_LABEL_PRIORITY_META_KEY, true);
            $priority = $this->parse_priority($priority_raw);
            $bucket = $priority === null ? 1 : 0;
            $name = (string) $term->name;

            if ($best === null) {
                $best = $term;
                $best_bucket = $bucket;
                $best_priority = $priority === null ? PHP_INT_MAX : $priority;
                $best_name = $name;
                continue;
            }

            $candidate_priority = $priority === null ? PHP_INT_MAX : $priority;
            if ($bucket < $best_bucket || ($bucket === $best_bucket && ($candidate_priority < $best_priority || ($candidate_priority === $best_priority && strcasecmp($name, $best_name) < 0)))) {
                $best = $term;
                $best_bucket = $bucket;
                $best_priority = $candidate_priority;
                $best_name = $name;
            }
        }

        return $best;
    }

    private function get_override_label_for_property($post_id) {
        $term = $this->get_override_label_term_for_property($post_id);
        if (!$term) {
            return '';
        }

        return (string) $term->name;
    }

    private function render_properties_grid($atts) {
        $atts = shortcode_atts(
            array(
                'group'          => '',
                'orderby'        => 'auto',
                'posts_per_view' => 6,
                'posts_per_view_mobile' => '',
                'mobile_breakpoint' => 768,
            ),
            $atts,
            'properties'
        );

        $group_slug = sanitize_title($atts['group']);
        $orderby_mode = $this->sanitize_orderby(sanitize_key($atts['orderby']));
        $view_config = $this->resolve_posts_per_view_config($atts);
        $posts_per_view = $view_config['current'];

        $query = new WP_Query($this->build_properties_query_args($posts_per_view, 1, $group_slug, $orderby_mode));
        $has_more = ((int) $query->max_num_pages) > 1;

        $this->enqueue_grid_assets($has_more);

        $wrapper_attrs = sprintf(
            'class="bhw-properties-wrapper" data-posts-per-view="%1$d" data-posts-per-view-desktop="%2$d" data-posts-per-view-mobile="%3$d" data-mobile-breakpoint="%4$d" data-group="%5$s" data-orderby="%6$s"',
            esc_attr($posts_per_view),
            esc_attr($view_config['desktop']),
            esc_attr($view_config['mobile']),
            esc_attr($view_config['mobile_breakpoint']),
            esc_attr($group_slug),
            esc_attr($orderby_mode)
        );

        ob_start();
        ?>
        <div <?php echo $wrapper_attrs; ?>>
            <div class="properties-grid">
                <?php if ($query->have_posts()) : ?>
                    <?php while ($query->have_posts()) : $query->the_post(); ?>
                        <?php echo $this->render_tile(get_the_ID()); ?>
                    <?php endwhile; ?>
                <?php else : ?>
                    <p>No properties found.</p>
                <?php endif; ?>
            </div>

            <?php if ($has_more) : ?>
                <div class="load-more-container">
                    <button class="load-more-btn" type="button">Show More Properties</button>
                </div>
            <?php endif; ?>
        </div>
        <?php
        wp_reset_postdata();

        return ob_get_clean();
    }

    public function shortcode_properties($atts) {
        return $this->render_properties_grid($atts);
    }

    public function shortcode_properties_grid($atts) {
        return $this->render_properties_grid($atts);
    }

    public function shortcode_property($atts) {
        $atts = shortcode_atts(
            array(
                'id' => 0,
            ),
            $atts,
            'property'
        );

        $post_id = absint($atts['id']);
        if ($post_id <= 0) {
            return '';
        }

        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'property' || $post->post_status !== 'publish') {
            return '';
        }

        wp_enqueue_style('bhw-properties-grid');
        return $this->render_tile($post_id);
    }

    private function get_units_and_buildings($post_id) {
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
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(array('message' => 'Invalid nonce.'));
        }

        $page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
        $posts_per_load = isset($_POST['posts_per_load']) ? max(1, intval($_POST['posts_per_load'])) : 6;
        $group_slug = isset($_POST['group']) ? sanitize_title(wp_unslash($_POST['group'])) : '';
        $orderby_mode = isset($_POST['orderby']) ? $this->sanitize_orderby(sanitize_key(wp_unslash($_POST['orderby']))) : 'auto';

        $query = new WP_Query($this->build_properties_query_args($posts_per_load, $page, $group_slug, $orderby_mode));

        $html = '';
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $html .= $this->render_tile(get_the_ID());
            }
        }

        $has_more = $page < (int) $query->max_num_pages;
        wp_reset_postdata();

        wp_send_json_success(array(
            'html'     => $html,
            'has_more' => $has_more,
        ));
    }

    public function register_meta_boxes() {
        add_meta_box(
            'bhw-property-group',
            'Property Group',
            array($this, 'render_group_meta_box'),
            'property',
            'side',
            'default'
        );

        add_meta_box(
            'bhw-property-order',
            'Property Order',
            array($this, 'render_order_meta_box'),
            'property',
            'side',
            'default'
        );

        add_meta_box(
            'bhw-property-override-label',
            'Tile Label Override',
            array($this, 'render_override_label_meta_box'),
            'property',
            'side',
            'default'
        );
    }

    public function render_group_meta_box($post) {
        wp_nonce_field('bhw_save_property_group', 'bhw_property_group_nonce');

        $terms = get_terms(array(
            'taxonomy'   => self::GROUP_TAXONOMY,
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ));

        if (is_wp_error($terms) || empty($terms)) {
            echo '<p>No groups found. Create one in Property Groups first.</p>';
            return;
        }

        $selected_terms = wp_get_post_terms($post->ID, self::GROUP_TAXONOMY, array('fields' => 'ids'));
        $selected = !empty($selected_terms) ? (int) $selected_terms[0] : 0;

        echo '<p>Select one group, or leave ungrouped:</p>';
        printf(
            '<p><label><input type="radio" name="bhw_property_group" value="0" %1$s> %2$s</label></p>',
            checked($selected, 0, false),
            esc_html__('No group', 'bhw-properties-grid')
        );

        foreach ($terms as $term) {
            printf(
                '<p><label><input type="radio" name="bhw_property_group" value="%1$d" %2$s> %3$s</label></p>',
                absint($term->term_id),
                checked($selected, (int) $term->term_id, false),
                esc_html($term->name)
            );
        }
    }

    public function render_order_meta_box($post) {
        wp_nonce_field('bhw_save_property_order', 'bhw_property_order_nonce');
        $order = (int) get_post_field('menu_order', $post->ID);
        ?>
        <p>
            <label for="bhw_property_order">Manual sort order (lower first)</label>
            <input type="number" id="bhw_property_order" name="bhw_property_order" value="<?php echo esc_attr($order); ?>" step="1" min="0" style="width:100%;">
        </p>
        <?php
    }

    public function render_override_label_meta_box($post) {
        wp_nonce_field('bhw_save_property_override_label', 'bhw_property_override_label_nonce');

        $terms = get_terms(array(
            'taxonomy'   => self::OVERRIDE_LABEL_TAXONOMY,
            'hide_empty' => false,
        ));

        if (is_wp_error($terms) || empty($terms)) {
            echo '<p>No override labels found. Create one in Property Tile Labels first.</p>';
            return;
        }

        usort($terms, array($this, 'compare_override_label_terms'));

        $selected_terms = wp_get_post_terms($post->ID, self::OVERRIDE_LABEL_TAXONOMY, array('fields' => 'ids'));
        $selected = !empty($selected_terms) ? (int) $selected_terms[0] : 0;

        echo '<p>Select one override label, or leave default group label:</p>';
        printf(
            '<p><label><input type="radio" name="bhw_property_override_label" value="0" %1$s> %2$s</label></p>',
            checked($selected, 0, false),
            esc_html__('Use group label', 'bhw-properties-grid')
        );

        foreach ($terms as $term) {
            $priority_raw = get_term_meta($term->term_id, self::OVERRIDE_LABEL_PRIORITY_META_KEY, true);
            $priority = $this->parse_priority($priority_raw);
            $suffix = $priority === null ? ' (no priority)' : ' (priority ' . $priority . ')';

            printf(
                '<p><label><input type="radio" name="bhw_property_override_label" value="%1$d" %2$s> %3$s</label></p>',
                absint($term->term_id),
                checked($selected, (int) $term->term_id, false),
                esc_html($term->name . $suffix)
            );
        }
    }

    public function save_property_settings($post_id, $post) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if ($post->post_type !== 'property') {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $this->save_property_group($post_id);
        $this->save_property_order($post_id);
        $this->save_property_override_label($post_id);
    }

    private function save_property_group($post_id) {
        $has_group_nonce = isset($_POST['bhw_property_group_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bhw_property_group_nonce'])), 'bhw_save_property_group');

        if ($has_group_nonce) {
            $selected_term = isset($_POST['bhw_property_group']) ? absint($_POST['bhw_property_group']) : 0;
            if ($selected_term > 0) {
                wp_set_object_terms($post_id, array($selected_term), self::GROUP_TAXONOMY, false);
                return;
            }

            // Allow explicitly ungrouped properties.
            wp_set_object_terms($post_id, array(), self::GROUP_TAXONOMY, false);
            return;
        }

        $existing_terms = wp_get_post_terms($post_id, self::GROUP_TAXONOMY, array('fields' => 'ids'));

        if (count($existing_terms) > 1) {
            wp_set_object_terms($post_id, array((int) $existing_terms[0]), self::GROUP_TAXONOMY, false);
        }
    }

    private function save_property_order($post_id) {
        $has_order_nonce = isset($_POST['bhw_property_order_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bhw_property_order_nonce'])), 'bhw_save_property_order');
        if (!$has_order_nonce) {
            return;
        }

        $new_order = isset($_POST['bhw_property_order']) ? max(0, intval($_POST['bhw_property_order'])) : 0;
        $current_order = (int) get_post_field('menu_order', $post_id);

        if ($new_order === $current_order) {
            return;
        }

        remove_action('save_post_property', array($this, 'save_property_settings'), 10);
        wp_update_post(array(
            'ID'         => $post_id,
            'menu_order' => $new_order,
        ));
        add_action('save_post_property', array($this, 'save_property_settings'), 10, 2);
    }

    private function save_property_override_label($post_id) {
        $has_label_nonce = isset($_POST['bhw_property_override_label_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bhw_property_override_label_nonce'])), 'bhw_save_property_override_label');

        if ($has_label_nonce) {
            $selected_term = isset($_POST['bhw_property_override_label']) ? absint($_POST['bhw_property_override_label']) : 0;
            if ($selected_term > 0) {
                wp_set_object_terms($post_id, array($selected_term), self::OVERRIDE_LABEL_TAXONOMY, false);
                return;
            }

            wp_set_object_terms($post_id, array(), self::OVERRIDE_LABEL_TAXONOMY, false);
            return;
        }

        $existing_terms = wp_get_post_terms($post_id, self::OVERRIDE_LABEL_TAXONOMY, array('fields' => 'ids'));

        if (count($existing_terms) > 1) {
            wp_set_object_terms($post_id, array((int) $existing_terms[0]), self::OVERRIDE_LABEL_TAXONOMY, false);
        }
    }

    public function filter_property_columns($columns) {
        $new_columns = array();

        foreach ($columns as $key => $label) {
            $new_columns[$key] = $label;
            if ($key === 'title') {
                $new_columns['bhw_property_shortcode'] = 'Shortcode';
                $new_columns['bhw_property_order'] = 'Order';
            }
        }

        return $new_columns;
    }

    public function render_property_columns($column, $post_id) {
        if ($column === 'bhw_property_shortcode') {
            $shortcode = sprintf('[property id="%d"]', (int) $post_id);
            printf(
                '<input type="text" readonly value="%1$s" onclick="this.select();" style="width:100%%;">',
                esc_attr($shortcode)
            );
        }

        if ($column === 'bhw_property_order') {
            echo esc_html((string) ((int) get_post_field('menu_order', $post_id)));
        }
    }

    public function register_sortable_property_columns($columns) {
        $columns['bhw_property_order'] = 'bhw_property_order';
        return $columns;
    }

    public function handle_property_order_sorting($query) {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }

        if ($query->get('post_type') !== 'property') {
            return;
        }

        if ($query->get('orderby') !== 'bhw_property_order') {
            return;
        }

        $order = strtoupper((string) $query->get('order')) === 'DESC' ? 'DESC' : 'ASC';
        $query->set('orderby', array(
            'menu_order' => $order,
            'title'      => 'ASC',
        ));
    }

    public function filter_group_columns($columns) {
        $columns['bhw_group_shortcode'] = 'Shortcode';
        return $columns;
    }

    public function render_group_columns($content, $column_name, $term_id) {
        if ($column_name !== 'bhw_group_shortcode') {
            return $content;
        }

        $term = get_term($term_id, self::GROUP_TAXONOMY);
        if (!$term || is_wp_error($term)) {
            return '';
        }

        $shortcode = sprintf('[properties group="%s"]', $term->slug);
        return sprintf(
            '<input type="text" readonly value="%1$s" onclick="this.select();" style="width:100%%;">',
            esc_attr($shortcode)
        );
    }

    private function compare_override_label_terms($a, $b) {
        $a_priority = $this->parse_priority(get_term_meta($a->term_id, self::OVERRIDE_LABEL_PRIORITY_META_KEY, true));
        $b_priority = $this->parse_priority(get_term_meta($b->term_id, self::OVERRIDE_LABEL_PRIORITY_META_KEY, true));

        $a_bucket = $a_priority === null ? 1 : 0;
        $b_bucket = $b_priority === null ? 1 : 0;

        if ($a_bucket !== $b_bucket) {
            return $a_bucket <=> $b_bucket;
        }

        if ($a_bucket === 0 && $a_priority !== $b_priority) {
            return $a_priority <=> $b_priority;
        }

        return strcasecmp((string) $a->name, (string) $b->name);
    }

    public function filter_override_label_columns($columns) {
        $columns['bhw_override_priority'] = 'Priority';
        return $columns;
    }

    public function render_override_label_columns($content, $column_name, $term_id) {
        if ($column_name !== 'bhw_override_priority') {
            return $content;
        }

        $priority = $this->parse_priority(get_term_meta($term_id, self::OVERRIDE_LABEL_PRIORITY_META_KEY, true));
        if ($priority === null) {
            return 'None';
        }

        return (string) $priority;
    }

    public function render_group_label_add_field() {
        ?>
        <div class="form-field term-tile-label-wrap">
            <label for="bhw_group_tile_label">Tile Label</label>
            <input type="text" name="bhw_group_tile_label" id="bhw_group_tile_label" value="">
            <p>Label shown on property tiles for this group (example: Neighborhood, Under Construction).</p>
        </div>
        <?php
    }

    public function render_group_label_edit_field($term) {
        $current = get_term_meta($term->term_id, self::GROUP_LABEL_META_KEY, true);
        ?>
        <tr class="form-field term-tile-label-wrap">
            <th scope="row"><label for="bhw_group_tile_label">Tile Label</label></th>
            <td>
                <input type="text" name="bhw_group_tile_label" id="bhw_group_tile_label" value="<?php echo esc_attr($this->normalize_tile_label($current)); ?>">
                <p class="description">Label shown on property tiles for this group (example: Neighborhood, Under Construction).</p>
            </td>
        </tr>
        <?php
    }

    public function render_override_label_priority_add_field() {
        ?>
        <div class="form-field term-priority-wrap">
            <label for="bhw_tile_label_priority">Sort Priority</label>
            <input type="number" name="bhw_tile_label_priority" id="bhw_tile_label_priority" value="" step="1">
            <p>Optional. Lower numbers are shown first in smart sorting modes.</p>
        </div>
        <?php
    }

    public function render_override_label_priority_edit_field($term) {
        $current_raw = get_term_meta($term->term_id, self::OVERRIDE_LABEL_PRIORITY_META_KEY, true);
        $current = $this->parse_priority($current_raw);
        ?>
        <tr class="form-field term-priority-wrap">
            <th scope="row"><label for="bhw_tile_label_priority">Sort Priority</label></th>
            <td>
                <input type="number" name="bhw_tile_label_priority" id="bhw_tile_label_priority" value="<?php echo esc_attr($current === null ? '' : (string) $current); ?>" step="1">
                <p class="description">Optional. Lower numbers are shown first in smart sorting modes.</p>
            </td>
        </tr>
        <?php
    }

    public function save_group_label_meta($term_id) {
        $taxonomy = get_taxonomy(self::GROUP_TAXONOMY);
        if (!$taxonomy || !current_user_can($taxonomy->cap->manage_terms)) {
            return;
        }

        $value = isset($_POST['bhw_group_tile_label']) ? sanitize_text_field(wp_unslash($_POST['bhw_group_tile_label'])) : '';
        $normalized = $this->normalize_tile_label($value);
        update_term_meta($term_id, self::GROUP_LABEL_META_KEY, $normalized);
    }

    public function save_override_label_priority_meta($term_id) {
        $taxonomy = get_taxonomy(self::OVERRIDE_LABEL_TAXONOMY);
        if (!$taxonomy || !current_user_can($taxonomy->cap->manage_terms)) {
            return;
        }

        $value = isset($_POST['bhw_tile_label_priority']) ? sanitize_text_field(wp_unslash($_POST['bhw_tile_label_priority'])) : '';
        $priority = $this->parse_priority($value);

        if ($priority === null) {
            delete_term_meta($term_id, self::OVERRIDE_LABEL_PRIORITY_META_KEY);
            return;
        }

        update_term_meta($term_id, self::OVERRIDE_LABEL_PRIORITY_META_KEY, $priority);
    }
}

