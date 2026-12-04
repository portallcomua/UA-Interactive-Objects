<?php
/**
 * Plugin Name: UA Interactive Objects
 * Plugin URI: https://uaserver.pp.ua/
 * Description: Create interactive property projects, buildings, floors and apartments on image plans, then publish them with a shortcode.
 * Version: 1.2.0
 * Author: UA Server
 * Text Domain: ua-interactive-objects
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;

define('UAIO_VERSION', '1.2.0');
define('UAIO_FILE', __FILE__);
define('UAIO_DIR', plugin_dir_path(__FILE__));
define('UAIO_URL', plugin_dir_url(__FILE__));

final class UA_Interactive_Objects {
    const CPT = 'uaio_object';
    const NONCE = 'uaio_save_object';

    public function __construct() {
        add_action('init', [$this, 'register_post_type']);
        add_action('plugins_loaded', [$this, 'load_textdomain'], 1);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post_' . self::CPT, [$this, 'save_object'], 10, 2);
        add_filter('wp_insert_post_data', [$this, 'enforce_project_limit_before_save'], 10, 4);
        add_action('admin_notices', [$this, 'limit_notice']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'front_assets']);
        add_shortcode('uaio_project', [$this, 'shortcode']);
        add_shortcode('uaio_object', [$this, 'shortcode']);
        add_filter('the_content', [$this, 'append_single_object']);
        add_action('admin_menu', [$this, 'settings_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('plugins_loaded', [$this, 'register_paybox_service'], 30);
        add_filter('pre_set_site_transient_update_plugins', [$this, 'github_update']);
        add_filter('plugins_api', [$this, 'plugin_info'], 20, 3);
    }

    public function activate() {
        $this->register_post_type();
        flush_rewrite_rules();
    }

    public function deactivate() {
        flush_rewrite_rules();
    }

    public function load_textdomain() {
        load_plugin_textdomain('ua-interactive-objects', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }

    public function register_post_type() {
        $labels = [
            'name' => __('Interactive Objects', 'ua-interactive-objects'),
            'singular_name' => __('Object', 'ua-interactive-objects'),
            'add_new_item' => __('Add object', 'ua-interactive-objects'),
            'edit_item' => __('Edit object', 'ua-interactive-objects'),
            'menu_name' => __('UA Interactive Objects', 'ua-interactive-objects'),
        ];
        register_post_type(self::CPT, [
            'labels' => $labels, 'public' => true, 'show_in_rest' => true,
            'has_archive' => false, 'hierarchical' => true,
            'menu_icon' => 'dashicons-admin-multisite',
            'supports' => ['title', 'editor', 'thumbnail', 'page-attributes', 'excerpt', 'revisions'],
            'rewrite' => ['slug' => 'interactive-object'],
        ]);
    }

    public function add_meta_boxes() {
        add_meta_box('uaio_details', __('Object settings', 'ua-interactive-objects'), [$this, 'details_box'], self::CPT, 'normal', 'high');
        add_meta_box('uaio_map', __('Interactive plan / image', 'ua-interactive-objects'), [$this, 'map_box'], self::CPT, 'normal', 'high');
        add_meta_box('uaio_embed', __('Publish this object', 'ua-interactive-objects'), [$this, 'embed_box'], self::CPT, 'side', 'default');
    }

    private function meta($post_id, $key, $default = '') {
        $v = get_post_meta($post_id, '_uaio_' . $key, true);
        return $v === '' ? $default : $v;
    }

    public function details_box($post) {
        wp_nonce_field(self::NONCE, self::NONCE);
        $type = $this->meta($post->ID, 'type', 'project');
        $status = $this->meta($post->ID, 'status', 'available');
        $price = $this->meta($post->ID, 'price');
        $area = $this->meta($post->ID, 'area');
        $rooms = $this->meta($post->ID, 'rooms');
        $number = $this->meta($post->ID, 'number');
        $note = $this->meta($post->ID, 'note');
        ?>
        <div class="uaio-fields">
          <label><strong><?php esc_html_e('Object type', 'ua-interactive-objects'); ?></strong>
            <select name="uaio[type]">
              <?php foreach (['project'=>'Project / Complex','building'=>'Building','section'=>'Section','floor'=>'Floor','unit'=>'Apartment / Unit','custom'=>'Other object'] as $k=>$v): ?>
                <option value="<?php echo esc_attr($k); ?>" <?php selected($type,$k); ?>><?php echo esc_html(__($v,'ua-interactive-objects')); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label><strong><?php esc_html_e('Availability', 'ua-interactive-objects'); ?></strong>
            <select name="uaio[status]">
              <?php foreach (['available'=>'Available','reserved'=>'Reserved','sold'=>'Sold','unavailable'=>'Unavailable'] as $k=>$v): ?>
                <option value="<?php echo esc_attr($k); ?>" <?php selected($status,$k); ?>><?php echo esc_html(__($v,'ua-interactive-objects')); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label><strong><?php esc_html_e('Number / code', 'ua-interactive-objects'); ?></strong><input name="uaio[number]" value="<?php echo esc_attr($number); ?>" placeholder="e.g. A-24"></label>
          <label><strong><?php esc_html_e('Price', 'ua-interactive-objects'); ?></strong><input name="uaio[price]" value="<?php echo esc_attr($price); ?>" placeholder="e.g. 85000 USD"></label>
          <label><strong><?php esc_html_e('Area (m²)', 'ua-interactive-objects'); ?></strong><input type="number" min="0" step="0.01" name="uaio[area]" value="<?php echo esc_attr($area); ?>"></label>
          <label><strong><?php esc_html_e('Rooms', 'ua-interactive-objects'); ?></strong><input type="number" min="0" step="1" name="uaio[rooms]" value="<?php echo esc_attr($rooms); ?>"></label>
          <label class="uaio-wide"><strong><?php esc_html_e('Short tooltip text', 'ua-interactive-objects'); ?></strong><input name="uaio[note]" value="<?php echo esc_attr($note); ?>" placeholder="<?php esc_attr_e('Shown when a visitor points to this area', 'ua-interactive-objects'); ?>"></label>
        </div>
        <p class="description"><?php esc_html_e('Use the Parent field in the WordPress editor to build the hierarchy: Project → Building → Section → Floor → Apartment. You can also use only the levels you need.', 'ua-interactive-objects'); ?></p>
        <?php
    }

    public function map_box($post) {
        $image_id = absint($this->meta($post->ID, 'image_id', 0));
        $image = $image_id ? wp_get_attachment_image_url($image_id, 'large') : '';
        $pdf_id = absint($this->meta($post->ID, 'pdf_id', 0));
        $pdf_url = $pdf_id ? wp_get_attachment_url($pdf_id) : '';
        $zones = $this->meta($post->ID, 'zones', '[]');
        $children = get_posts(['post_type'=>self::CPT,'post_status'=>['publish','draft','private'],'numberposts'=>-1,'post_parent'=>$post->ID,'orderby'=>'menu_order title','order'=>'ASC']);
        ?>
        <div class="uaio-map-editor" data-image="<?php echo esc_url($image); ?>">
          <input type="hidden" name="uaio[image_id]" id="uaio-image-id" value="<?php echo esc_attr($image_id); ?>">
          <input type="hidden" name="uaio[pdf_id]" id="uaio-pdf-id" value="<?php echo esc_attr($pdf_id); ?>">
          <div class="uaio-pdf-control"><button type="button" class="button" id="uaio-select-pdf"><?php esc_html_e('Attach PDF document','ua-interactive-objects'); ?></button><span id="uaio-pdf-name"><?php echo $pdf_url ? esc_html(basename($pdf_url)) : esc_html__('No PDF attached','ua-interactive-objects'); ?></span></div>
          <input type="hidden" name="uaio[zones]" id="uaio-zones" value="<?php echo esc_attr($zones); ?>">
          <div class="uaio-toolbar">
            <button type="button" class="button button-primary" id="uaio-select-image"><?php esc_html_e('Choose image / plan', 'ua-interactive-objects'); ?></button>
            <button type="button" class="button" data-tool="polygon"><?php esc_html_e('Draw polygon', 'ua-interactive-objects'); ?></button>
            <button type="button" class="button" data-tool="freehand"><?php esc_html_e('Freehand', 'ua-interactive-objects'); ?></button>
            <button type="button" class="button" id="uaio-undo"><?php esc_html_e('Undo', 'ua-interactive-objects'); ?></button>
            <button type="button" class="button" id="uaio-clear"><?php esc_html_e('Clear zones', 'ua-interactive-objects'); ?></button>
          </div>
          <p class="description"><?php esc_html_e('Select an image, choose a drawing tool and mark an area. Double-click to finish a polygon or release the mouse to finish freehand. Then select the child object for this area.', 'ua-interactive-objects'); ?></p>
          <div class="uaio-stage" id="uaio-stage">
            <?php if ($image): ?><img src="<?php echo esc_url($image); ?>" alt=""><?php else: ?><div class="uaio-empty"><?php esc_html_e('Choose an image to start drawing interactive areas.', 'ua-interactive-objects'); ?></div><?php endif; ?>
            <svg id="uaio-overlay" viewBox="0 0 1000 1000" preserveAspectRatio="none" aria-label="<?php esc_attr_e('Interactive areas editor','ua-interactive-objects'); ?>"></svg>
          </div>
          <div id="uaio-zone-list" class="uaio-zone-list"></div>
          <template id="uaio-child-options">
            <option value=""><?php esc_html_e('— Select linked child object —','ua-interactive-objects'); ?></option>
            <?php foreach ($children as $child): ?>
              <option value="<?php echo esc_attr($child->ID); ?>"><?php echo esc_html($child->post_title . ' (#' . $child->ID . ')'); ?></option>
            <?php endforeach; ?>
          </template>
        </div>
        <?php
    }

    public function embed_box($post) {
        echo '<p>' . esc_html__('Copy this shortcode into any page, post, Elementor HTML/shortcode widget or supported widget area:', 'ua-interactive-objects') . '</p>';
        echo '<input class="widefat" readonly onclick="this.select()" value="[uaio_project id=&quot;' . esc_attr($post->ID) . '&quot;]">';
        if ($post->ID && get_post_status($post->ID) === 'publish') {
            echo '<p><a class="button" target="_blank" href="' . esc_url(get_permalink($post->ID)) . '">' . esc_html__('View public page', 'ua-interactive-objects') . '</a></p>';
        }
    }

    public function enforce_project_limit_before_save($data, $postarr, $unsanitized_postarr, $update) {
        if (($data['post_type'] ?? '') !== self::CPT || $this->is_pro()) return $data;
        $parent_id = absint($data['post_parent'] ?? 0);
        if ($parent_id !== 0) return $data;

        $post_id = absint($postarr['ID'] ?? 0);
        $existing = $post_id ? get_post($post_id) : null;
        $is_existing_root = $existing
            && (int)$existing->post_parent === 0
            && $existing->post_status !== 'auto-draft'
            && $existing->post_status !== 'inherit';
        if ($is_existing_root) return $data;

        $projects = get_posts([
            'post_type' => self::CPT,
            'post_status' => ['publish','draft','private','pending','future'],
            'numberposts' => -1,
            'post_parent' => 0,
            'fields' => 'ids',
        ]);
        if (count($projects) >= 2) {
            $data['post_status'] = 'draft';
            set_transient('uaio_project_limit_' . get_current_user_id(), 1, 60);
        }
        return $data;
    }

    public function save_object($post_id, $post) {
        if (!isset($_POST[self::NONCE]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE])), self::NONCE)) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        $data = isset($_POST['uaio']) ? wp_unslash($_POST['uaio']) : [];
        $allowed = ['type'=>['project','building','section','floor','unit','custom'], 'status'=>['available','reserved','sold','unavailable']];
        foreach (['type','status'] as $key) {
            $value = isset($data[$key]) ? sanitize_key($data[$key]) : ($key === 'type' ? 'project' : 'available');
            if (!in_array($value, $allowed[$key], true)) continue;
            update_post_meta($post_id, '_uaio_' . $key, $value);
        }
        foreach (['price','number','note'] as $key) if (isset($data[$key])) update_post_meta($post_id, '_uaio_' . $key, sanitize_text_field($data[$key]));
        foreach (['area','rooms'] as $key) if (isset($data[$key])) update_post_meta($post_id, '_uaio_' . $key, max(0, (float)$data[$key]));
        if (isset($data['image_id'])) update_post_meta($post_id, '_uaio_image_id', absint($data['image_id']));
        if (isset($data['pdf_id'])) update_post_meta($post_id, '_uaio_pdf_id', absint($data['pdf_id']));
        if (isset($data['zones'])) {
            $decoded = json_decode($data['zones'], true);
            if (is_array($decoded)) {
                $clean = [];
                foreach ($decoded as $zone) {
                    if (empty($zone['points']) || !is_array($zone['points'])) continue;
                    $points = [];
                    foreach ($zone['points'] as $point) {
                        if (!isset($point['x'],$point['y'])) continue;
                        $points[] = ['x'=>max(0,min(1000,(float)$point['x'])), 'y'=>max(0,min(1000,(float)$point['y']))];
                    }
                    if (count($points) < 3) continue;
                    $clean[] = ['id'=>sanitize_text_field($zone['id'] ?? wp_generate_uuid4()), 'child'=>absint($zone['child'] ?? 0), 'points'=>$points];
                }
                update_post_meta($post_id, '_uaio_zones', wp_json_encode($clean));
            }
        }
    }

    public function admin_assets($hook) {
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== self::CPT) return;
        wp_enqueue_media();
        wp_enqueue_style('uaio-admin', UAIO_URL . 'assets/admin.css', [], UAIO_VERSION);
        wp_enqueue_script('uaio-admin', UAIO_URL . 'assets/admin.js', ['jquery'], UAIO_VERSION, true);
        wp_localize_script('uaio-admin', 'UAIOAdmin', ['strings'=>['confirmClear'=>__('Delete all drawn areas?','ua-interactive-objects'),'untitled'=>__('Unnamed area','ua-interactive-objects'),'noAreas'=>__('No areas drawn yet.','ua-interactive-objects'),'area'=>__('Area','ua-interactive-objects'),'delete'=>__('Delete','ua-interactive-objects'),'pdfTitle'=>__('Choose PDF document','ua-interactive-objects'),'attachPdf'=>__('Attach PDF','ua-interactive-objects'),'pdfAttached'=>__('PDF attached','ua-interactive-objects')]]);
    }

    public function front_assets() {
        wp_enqueue_style('uaio-front', UAIO_URL . 'assets/front.css', [], UAIO_VERSION);
        wp_enqueue_script('uaio-front', UAIO_URL . 'assets/front.js', [], UAIO_VERSION, true);
    }

    /**
     * UA Pay Box is the single source of truth for payments and PRO access.
     * Freemius credentials stay in UA Project Manager; this plugin stores no secrets.
     */
    private function paybox_service() {
        if (!class_exists('\\UAPM\\PayBox\\UPB_Services')) return null;
        $class = '\\UAPM\\PayBox\\UPB_Services';
        $service = $class::by_slug('ua-interactive-objects');
        if (!$service) {
            $id = $class::register('ua-interactive-objects', 'UA Interactive Objects', [
                'service_type' => 'license',
                'description' => 'UA Interactive Objects PRO — unlimited projects and advanced interactive object features.',
                'enabled' => 1,
            ]);
            if ($id) $service = $class::get($id);
        }
        return is_array($service) ? $service : null;
    }

    public function register_paybox_service() {
        $this->paybox_service();
    }

    private function is_pro() {
        $service = $this->paybox_service();
        if (!$service || empty($service['id'])) return false;
        $service_id = absint($service['id']);
        $emails = [];
        $admin_email = sanitize_email(get_option('admin_email'));
        if (is_email($admin_email)) $emails[] = $admin_email;
        $user = wp_get_current_user();
        if ($user && is_email($user->user_email)) $emails[] = sanitize_email($user->user_email);
        $emails = array_unique($emails);

        if (class_exists('\\UAPM\\PayBox\\UPB_Freemius')) {
            foreach ($emails as $email) {
                $license = \UAPM\PayBox\UPB_Freemius::get_email_license($service_id, $email);
                if ($license && isset($license->status) && $license->status === 'active'
                    && (empty($license->expires) || (int)$license->expires > time())) return true;
            }
        }
        if (is_user_logged_in() && class_exists('\\UAPM\\PayBox\\UPB_Premium')) {
            return (bool) \UAPM\PayBox\UPB_Premium::is_active(get_current_user_id(), $service_id);
        }
        return false;
    }

    private function paybox_price_display($service) {
        if (!$service || !class_exists('UAPM\\PayBox\\UPB_Freemius')) return '';
        $class = 'UAPM\\PayBox\\UPB_Freemius';
        $pricing = $class::service_pricing($service);
        $usd = isset($pricing['usd_price']) ? (float)$pricing['usd_price'] : 0;
        $uah = isset($pricing['uah_price']) ? (float)$pricing['uah_price'] : 0;
        if ($usd <= 0 && $uah <= 0) return '';
        $parts = [];
        if ($usd > 0) $parts[] = '$' . number_format($usd, 2) . ' USD';
        if ($uah > 0) $parts[] = number_format($uah, 0, '.', ' ') . ' грн';
        return implode(' · ', $parts);
    }

    private function paybox_checkout_url($service) {
        if (!$service || empty($service['enabled']) || empty($service['freemius_product_id']) || empty($service['freemius_plan_id']) || empty($service['freemius_secret_key'])) return '';
        if (!class_exists('UAPM\\PayBox\\UPB_Freemius')) return '';
        $class = 'UAPM\\PayBox\\UPB_Freemius';
        $url = $class::checkout_url($service);
        $email = sanitize_email(get_option('admin_email'));
        if ($url && is_email($email)) $url = add_query_arg(['user_email'=>$email,'readonly_user'=>'true'], $url);
        return $url;
    }

    public function limit_notice() {
        if (get_transient('uaio_project_limit_' . get_current_user_id())) {
            delete_transient('uaio_project_limit_' . get_current_user_id());
            echo '<div class="notice notice-warning"><p>' . esc_html__('Free version allows up to 2 projects. Upgrade to PRO for unlimited projects. The new project was saved as a draft.', 'ua-interactive-objects') . '</p></div>';
        }
    }

    private function type_label($type) {
        $labels = ['project'=>'Project / Complex','building'=>'Building','section'=>'Section','floor'=>'Floor','unit'=>'Apartment / Unit','custom'=>'Other object'];
        return isset($labels[$type]) ? __($labels[$type], 'ua-interactive-objects') : __('Other object', 'ua-interactive-objects');
    }

    private function status_label($status) {
        $labels = ['available'=>'Available','reserved'=>'Reserved','sold'=>'Sold','unavailable'=>'Unavailable'];
        return isset($labels[$status]) ? __($labels[$status], 'ua-interactive-objects') : __('Available', 'ua-interactive-objects');
    }

    private function object_card($id) {
        $p = get_post($id);
        if (!$p) return '';
        $type = $this->meta($id, 'type', 'custom');
        $status = $this->meta($id, 'status', 'available');
        $image_id = absint($this->meta($id, 'image_id', 0));
        $image = $image_id ? wp_get_attachment_image($image_id, 'medium', false, ['class'=>'uaio-card-image']) : get_the_post_thumbnail($id, 'medium', ['class'=>'uaio-card-image']);
        $price = $this->meta($id, 'price');
        $area = $this->meta($id, 'area');
        $rooms = $this->meta($id, 'rooms');
        ob_start(); ?>
        <a class="uaio-card uaio-status-<?php echo esc_attr($status); ?>" href="<?php echo esc_url(get_permalink($id)); ?>">
          <?php echo $image; ?>
          <span class="uaio-card-body"><strong><?php echo esc_html(get_the_title($id)); ?></strong>
          <small><?php echo esc_html($this->type_label($type)); ?> · <?php echo esc_html($this->status_label($status)); ?></small>
          <?php if ($area) : ?><small><?php echo esc_html($area); ?> m²</small><?php endif; ?>
          <?php if ($rooms) : ?><small><?php echo esc_html($rooms); ?> <?php esc_html_e('rooms','ua-interactive-objects'); ?></small><?php endif; ?>
          <?php if ($price) : ?><b><?php echo esc_html($price); ?></b><?php endif; ?></span>
        </a>
        <?php return ob_get_clean();
    }

    public function shortcode($atts) {
        $atts = shortcode_atts(['id'=>0], $atts, 'uaio_project');
        $id = absint($atts['id']);
        if (!$id || get_post_type($id) !== self::CPT) return '';
        return $this->render_object($id);
    }

    public function append_single_object($content) {
        if (!is_singular(self::CPT) || !in_the_loop() || !is_main_query()) return $content;
        if (has_shortcode($content, 'uaio_project') || has_shortcode($content, 'uaio_object')) return $content;
        return $content . $this->render_object(get_the_ID());
    }

    private function count_units($parent_id) {
        $counts = ['total'=>0,'available'=>0];
        $children = get_posts(['post_type'=>self::CPT,'post_status'=>'publish','post_parent'=>$parent_id,'numberposts'=>-1]);
        foreach ($children as $child) {
            $child_type = $this->meta($child->ID,'type','custom');
            if ($child_type === 'unit') {
                $counts['total']++;
                if ($this->meta($child->ID,'status','available') === 'available') $counts['available']++;
            } else {
                $nested = $this->count_units($child->ID);
                $counts['total'] += $nested['total'];
                $counts['available'] += $nested['available'];
            }
        }
        return $counts;
    }

    private function render_object($id) {
        $image_id = absint($this->meta($id, 'image_id', 0));
        $image = $image_id ? wp_get_attachment_image_url($image_id, 'full') : get_the_post_thumbnail_url($id, 'full');
        $zones = json_decode($this->meta($id, 'zones', '[]'), true);
        $children = get_posts(['post_type'=>self::CPT,'post_status'=>'publish','post_parent'=>$id,'numberposts'=>-1,'orderby'=>'menu_order title','order'=>'ASC']);
        $type = $this->meta($id, 'type', 'project');
        $unit_counts = $this->count_units($id);
        $available = $unit_counts['available']; $total = $unit_counts['total'];
        ob_start(); ?>
        <section class="uaio-object" data-uaio-object="<?php echo esc_attr($id); ?>">
          <header class="uaio-heading"><div><span class="uaio-eyebrow"><?php echo esc_html($this->type_label($type)); ?></span><h2><?php echo esc_html(get_the_title($id)); ?></h2></div>
          <?php if ($total): ?><div class="uaio-count"><strong><?php echo esc_html($available); ?></strong><span><?php esc_html_e('available of','ua-interactive-objects'); ?> <?php echo esc_html($total); ?></span></div><?php endif; ?></header>
          <?php if ($image): ?>
          <div class="uaio-map" data-uaio-map>
            <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr(get_the_title($id)); ?>" loading="lazy">
            <?php if (is_array($zones)): ?><svg viewBox="0 0 1000 1000" preserveAspectRatio="none" role="group" aria-label="<?php esc_attr_e('Interactive areas','ua-interactive-objects'); ?>">
              <?php foreach ($zones as $zone):
                $child_id = absint($zone['child'] ?? 0); if (!$child_id || get_post_status($child_id) !== 'publish' || (int)get_post_field('post_parent',$child_id) !== (int)$id) continue;
                $pts = array_map(function($p){ return ((float)$p['x']).','.((float)$p['y']); }, $zone['points'] ?? []);
                if (count($pts)<3) continue;
                $child_status = $this->meta($child_id,'status','available');
                $tip = $this->meta($child_id,'note');
                if (!$tip) {
                    $tip = get_the_title($child_id);
                    $child_counts = $this->count_units($child_id);
                    if ($child_counts['total'] > 0) $tip .= ' — ' . sprintf(__('%1$d of %2$d apartments available','ua-interactive-objects'), $child_counts['available'], $child_counts['total']);
                }
              ?>
              <a class="uaio-hotspot uaio-status-<?php echo esc_attr($child_status); ?>" data-tooltip="<?php echo esc_attr($tip); ?>" href="<?php echo esc_url(get_permalink($child_id)); ?>" aria-label="<?php echo esc_attr($tip); ?>">
                <polygon points="<?php echo esc_attr(implode(' ',$pts)); ?>"></polygon>
                <title><?php echo esc_html($tip); ?></title>
              </a>
              <?php endforeach; ?>
            </svg><div class="uaio-tooltip" role="status" aria-hidden="true"></div><?php endif; ?>
          </div>
          <?php endif; ?>
          <?php if (trim(get_post_field('post_content',$id))): ?><div class="uaio-description"><?php echo wp_kses_post(wpautop(do_shortcode(get_post_field('post_content',$id)))); ?></div><?php endif; ?>
          <?php $pdf_id = absint($this->meta($id,'pdf_id',0)); if ($pdf_id && wp_get_attachment_url($pdf_id)): ?><p class="uaio-pdf-link"><a href="<?php echo esc_url(wp_get_attachment_url($pdf_id)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Open attached PDF plan','ua-interactive-objects'); ?></a></p><?php endif; ?>
          <?php if ($children): ?><div class="uaio-children"><h3><?php esc_html_e('Explore objects','ua-interactive-objects'); ?></h3><div class="uaio-grid"><?php foreach ($children as $child) echo $this->object_card($child->ID); ?></div></div><?php endif; ?>
          <footer class="uaio-credit"><a href="https://uaserver.pp.ua/" target="_blank" rel="noopener">UA Interactive Objects</a> · <a href="https://uaserver.pp.ua/" target="_blank" rel="noopener">UA Server</a></footer>
        </section>
        <?php return ob_get_clean();
    }

    public function settings_menu() {
        add_submenu_page('edit.php?post_type=' . self::CPT, __('Plugin settings','ua-interactive-objects'), __('Settings','ua-interactive-objects'), 'manage_options', 'uaio-settings', [$this,'settings_page']);
    }
    public function register_settings() {
        register_setting('uaio_settings','uaio_github_owner',['sanitize_callback'=>'sanitize_text_field']);
        register_setting('uaio_settings','uaio_github_repo',['sanitize_callback'=>'sanitize_text_field']);
    }
    public function settings_page() { ?>
      <div class="wrap"><h1>UA Interactive Objects</h1><form method="post" action="options.php"><?php settings_fields('uaio_settings'); ?>
        <h2><?php esc_html_e('Automatic updates','ua-interactive-objects'); ?></h2>
        <table class="form-table"><tr><th><?php esc_html_e('GitHub owner','ua-interactive-objects'); ?></th><td><input name="uaio_github_owner" value="<?php echo esc_attr(get_option('uaio_github_owner','portallcomua')); ?>"></td></tr>
        <tr><th><?php esc_html_e('Repository','ua-interactive-objects'); ?></th><td><input name="uaio_github_repo" value="<?php echo esc_attr(get_option('uaio_github_repo','UA-Interactive-Objects')); ?>"></td></tr>
        </table>
        <?php submit_button(); ?></form>
        <hr><h2><?php esc_html_e('PRO subscription','ua-interactive-objects'); ?></h2>
        <?php $service = $this->paybox_service(); $is_pro = $this->is_pro(); ?>
        <?php if ($is_pro): ?>
          <p><strong><?php esc_html_e('PRO is active on this site. Unlimited projects are enabled.','ua-interactive-objects'); ?></strong></p>
        <?php elseif (!$service): ?>
          <p><?php esc_html_e('UA Project Manager with UA Pay Box is required for PRO activation. The Free edition remains available.','ua-interactive-objects'); ?></p>
        <?php else: ?>
          <p><?php esc_html_e('Free edition: up to 2 projects. PRO: unlimited projects and all premium features.','ua-interactive-objects'); ?></p>
          <?php $checkout = $this->paybox_checkout_url($service); $price_display = $this->paybox_price_display($service); ?>
          <?php if ($price_display): ?><p><strong><?php echo esc_html($price_display); ?></strong></p><?php endif; ?>
          <?php if ($checkout): ?><p><a class="button button-primary" href="<?php echo esc_url($checkout); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Upgrade to PRO','ua-interactive-objects'); ?></a></p><?php else: ?><p><?php esc_html_e('The product is registered in UA Pay Box. Configure its Freemius Product ID, Plan ID and Product Secret Key in UA Project Manager → UA Pay Box → Services.','ua-interactive-objects'); ?></p><?php endif; ?>
          <p><a href="<?php echo esc_url(admin_url('admin.php?page=uapm-paybox-services&action=edit&id=' . absint($service['id']))); ?>"><?php esc_html_e('Open UA Pay Box settings','ua-interactive-objects'); ?></a></p>
        <?php endif; ?>
        <p><?php esc_html_e('Payments and license verification are handled centrally by UA Project Manager / UA Pay Box. No Freemius SDK or secret keys are stored in this plugin.','ua-interactive-objects'); ?></p>
        </div>
    <?php }
    private function get_update_metadata() {
        $cache = get_transient('uaio_update_metadata');
        if (false !== $cache) return $cache;
        $owner = sanitize_key(get_option('uaio_github_owner','portallcomua'));
        $repo = sanitize_text_field(get_option('uaio_github_repo','UA-Interactive-Objects'));
        $url = 'https://raw.githubusercontent.com/' . rawurlencode($owner) . '/' . rawurlencode($repo) . '/main/update.json';
        $response = wp_remote_get($url, ['timeout'=>8,'headers'=>['User-Agent'=>'UA-Interactive-Objects']]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) return false;
        $metadata = json_decode(wp_remote_retrieve_body($response));
        if (!$metadata || empty($metadata->version) || empty($metadata->package_url)) return false;
        set_transient('uaio_update_metadata',$metadata,6*HOUR_IN_SECONDS);
        return $metadata;
    }

    public function github_update($transient) {
        if (empty($transient->checked)) return $transient;
        $metadata = $this->get_update_metadata();
        if (!$metadata) return $transient;
        $version = sanitize_text_field($metadata->version);
        if (version_compare($version, UAIO_VERSION, '>')) {
            $plugin = plugin_basename(UAIO_FILE);
            $transient->response[$plugin] = (object)[
                'slug'=>'ua-interactive-objects',
                'plugin'=>$plugin,
                'new_version'=>$version,
                'url'=>esc_url_raw($metadata->details_url ?? 'https://github.com/portallcomua/UA-Interactive-Objects'),
                'package'=>esc_url_raw($metadata->package_url)
            ];
        }
        return $transient;
    }

    public function plugin_info($result,$action,$args) {
        if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== 'ua-interactive-objects') return $result;
        $metadata = $this->get_update_metadata();
        if (!$metadata) return $result;
        return (object)[
            'name'=>'UA Interactive Objects',
            'slug'=>'ua-interactive-objects',
            'version'=>sanitize_text_field($metadata->version),
            'author'=>'UA Server',
            'homepage'=>'https://uaserver.pp.ua/',
            'download_link'=>esc_url_raw($metadata->package_url),
            'sections'=>[
                'description'=>esc_html($metadata->description ?? 'Interactive real-estate plans for WordPress.'),
                'changelog'=>wp_kses_post($metadata->changelog ?? '')
            ]
        ];
    }
}
$uaio_plugin = new UA_Interactive_Objects();

register_activation_hook(__FILE__, [$uaio_plugin, 'activate']);
register_deactivation_hook(__FILE__, [$uaio_plugin, 'deactivate']);
 . number_format($usd, 2) . ' USD';
        if ($uah > 0) $parts[] = number_format($uah, 0, '.', ' ') . ' грн';
        return implode(' · ', $parts);
    }

    private function paybox_checkout_url($service) {
        if (!$service || empty($service['enabled']) || empty($service['freemius_product_id']) || empty($service['freemius_plan_id']) || empty($service['freemius_secret_key'])) return '';
        if (!class_exists('\\UAPM\\PayBox\\UPB_Freemius')) return '';
        $url = \UAPM\PayBox\UPB_Freemius::checkout_url($service);
        $email = sanitize_email(get_option('admin_email'));
        if ($url && is_email($email)) $url = add_query_arg(['user_email'=>$email,'readonly_user'=>'true'], $url);
        return $url;
    }

    public function limit_notice() {
        if (get_transient('uaio_project_limit_' . get_current_user_id())) {
            delete_transient('uaio_project_limit_' . get_current_user_id());
            echo '<div class="notice notice-warning"><p>' . esc_html__('Free version allows up to 2 projects. Upgrade to PRO for unlimited projects. The new project was saved as a draft.', 'ua-interactive-objects') . '</p></div>';
        }
    }

    private function type_label($type) {
        $labels = ['project'=>'Project / Complex','building'=>'Building','section'=>'Section','floor'=>'Floor','unit'=>'Apartment / Unit','custom'=>'Other object'];
        return isset($labels[$type]) ? __($labels[$type], 'ua-interactive-objects') : __('Other object', 'ua-interactive-objects');
    }

    private function status_label($status) {
        $labels = ['available'=>'Available','reserved'=>'Reserved','sold'=>'Sold','unavailable'=>'Unavailable'];
        return isset($labels[$status]) ? __($labels[$status], 'ua-interactive-objects') : __('Available', 'ua-interactive-objects');
    }

    private function object_card($id) {
        $p = get_post($id);
        if (!$p) return '';
        $type = $this->meta($id, 'type', 'custom');
        $status = $this->meta($id, 'status', 'available');
        $image_id = absint($this->meta($id, 'image_id', 0));
        $image = $image_id ? wp_get_attachment_image($image_id, 'medium', false, ['class'=>'uaio-card-image']) : get_the_post_thumbnail($id, 'medium', ['class'=>'uaio-card-image']);
        $price = $this->meta($id, 'price');
        $area = $this->meta($id, 'area');
        $rooms = $this->meta($id, 'rooms');
        ob_start(); ?>
        <a class="uaio-card uaio-status-<?php echo esc_attr($status); ?>" href="<?php echo esc_url(get_permalink($id)); ?>">
          <?php echo $image; ?>
          <span class="uaio-card-body"><strong><?php echo esc_html(get_the_title($id)); ?></strong>
          <small><?php echo esc_html($this->type_label($type)); ?> · <?php echo esc_html($this->status_label($status)); ?></small>
          <?php if ($area) : ?><small><?php echo esc_html($area); ?> m²</small><?php endif; ?>
          <?php if ($rooms) : ?><small><?php echo esc_html($rooms); ?> <?php esc_html_e('rooms','ua-interactive-objects'); ?></small><?php endif; ?>
          <?php if ($price) : ?><b><?php echo esc_html($price); ?></b><?php endif; ?></span>
        </a>
        <?php return ob_get_clean();
    }

    public function shortcode($atts) {
        $atts = shortcode_atts(['id'=>0], $atts, 'uaio_project');
        $id = absint($atts['id']);
        if (!$id || get_post_type($id) !== self::CPT) return '';
        return $this->render_object($id);
    }

    public function append_single_object($content) {
        if (!is_singular(self::CPT) || !in_the_loop() || !is_main_query()) return $content;
        if (has_shortcode($content, 'uaio_project') || has_shortcode($content, 'uaio_object')) return $content;
        return $content . $this->render_object(get_the_ID());
    }

    private function count_units($parent_id) {
        $counts = ['total'=>0,'available'=>0];
        $children = get_posts(['post_type'=>self::CPT,'post_status'=>'publish','post_parent'=>$parent_id,'numberposts'=>-1]);
        foreach ($children as $child) {
            $child_type = $this->meta($child->ID,'type','custom');
            if ($child_type === 'unit') {
                $counts['total']++;
                if ($this->meta($child->ID,'status','available') === 'available') $counts['available']++;
            } else {
                $nested = $this->count_units($child->ID);
                $counts['total'] += $nested['total'];
                $counts['available'] += $nested['available'];
            }
        }
        return $counts;
    }

    private function render_object($id) {
        $image_id = absint($this->meta($id, 'image_id', 0));
        $image = $image_id ? wp_get_attachment_image_url($image_id, 'full') : get_the_post_thumbnail_url($id, 'full');
        $zones = json_decode($this->meta($id, 'zones', '[]'), true);
        $children = get_posts(['post_type'=>self::CPT,'post_status'=>'publish','post_parent'=>$id,'numberposts'=>-1,'orderby'=>'menu_order title','order'=>'ASC']);
        $type = $this->meta($id, 'type', 'project');
        $unit_counts = $this->count_units($id);
        $available = $unit_counts['available']; $total = $unit_counts['total'];
        ob_start(); ?>
        <section class="uaio-object" data-uaio-object="<?php echo esc_attr($id); ?>">
          <header class="uaio-heading"><div><span class="uaio-eyebrow"><?php echo esc_html($this->type_label($type)); ?></span><h2><?php echo esc_html(get_the_title($id)); ?></h2></div>
          <?php if ($total): ?><div class="uaio-count"><strong><?php echo esc_html($available); ?></strong><span><?php esc_html_e('available of','ua-interactive-objects'); ?> <?php echo esc_html($total); ?></span></div><?php endif; ?></header>
          <?php if ($image): ?>
          <div class="uaio-map" data-uaio-map>
            <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr(get_the_title($id)); ?>" loading="lazy">
            <?php if (is_array($zones)): ?><svg viewBox="0 0 1000 1000" preserveAspectRatio="none" role="group" aria-label="<?php esc_attr_e('Interactive areas','ua-interactive-objects'); ?>">
              <?php foreach ($zones as $zone):
                $child_id = absint($zone['child'] ?? 0); if (!$child_id || get_post_status($child_id) !== 'publish' || (int)get_post_field('post_parent',$child_id) !== (int)$id) continue;
                $pts = array_map(function($p){ return ((float)$p['x']).','.((float)$p['y']); }, $zone['points'] ?? []);
                if (count($pts)<3) continue;
                $child_status = $this->meta($child_id,'status','available');
                $tip = $this->meta($child_id,'note');
                if (!$tip) {
                    $tip = get_the_title($child_id);
                    $child_counts = $this->count_units($child_id);
                    if ($child_counts['total'] > 0) $tip .= ' — ' . sprintf(__('%1$d of %2$d apartments available','ua-interactive-objects'), $child_counts['available'], $child_counts['total']);
                }
              ?>
              <a class="uaio-hotspot uaio-status-<?php echo esc_attr($child_status); ?>" data-tooltip="<?php echo esc_attr($tip); ?>" href="<?php echo esc_url(get_permalink($child_id)); ?>" aria-label="<?php echo esc_attr($tip); ?>">
                <polygon points="<?php echo esc_attr(implode(' ',$pts)); ?>"></polygon>
                <title><?php echo esc_html($tip); ?></title>
              </a>
              <?php endforeach; ?>
            </svg><div class="uaio-tooltip" role="status" aria-hidden="true"></div><?php endif; ?>
          </div>
          <?php endif; ?>
          <?php if (trim(get_post_field('post_content',$id))): ?><div class="uaio-description"><?php echo wp_kses_post(wpautop(do_shortcode(get_post_field('post_content',$id)))); ?></div><?php endif; ?>
          <?php $pdf_id = absint($this->meta($id,'pdf_id',0)); if ($pdf_id && wp_get_attachment_url($pdf_id)): ?><p class="uaio-pdf-link"><a href="<?php echo esc_url(wp_get_attachment_url($pdf_id)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Open attached PDF plan','ua-interactive-objects'); ?></a></p><?php endif; ?>
          <?php if ($children): ?><div class="uaio-children"><h3><?php esc_html_e('Explore objects','ua-interactive-objects'); ?></h3><div class="uaio-grid"><?php foreach ($children as $child) echo $this->object_card($child->ID); ?></div></div><?php endif; ?>
          <footer class="uaio-credit"><a href="https://uaserver.pp.ua/" target="_blank" rel="noopener">UA Interactive Objects</a> · <a href="https://uaserver.pp.ua/" target="_blank" rel="noopener">UA Server</a></footer>
        </section>
        <?php return ob_get_clean();
    }

    public function settings_menu() {
        add_submenu_page('edit.php?post_type=' . self::CPT, __('Plugin settings','ua-interactive-objects'), __('Settings','ua-interactive-objects'), 'manage_options', 'uaio-settings', [$this,'settings_page']);
    }
    public function register_settings() {
        register_setting('uaio_settings','uaio_github_owner',['sanitize_callback'=>'sanitize_text_field']);
        register_setting('uaio_settings','uaio_github_repo',['sanitize_callback'=>'sanitize_text_field']);
    }
    public function settings_page() { ?>
      <div class="wrap"><h1>UA Interactive Objects</h1><form method="post" action="options.php"><?php settings_fields('uaio_settings'); ?>
        <h2><?php esc_html_e('Automatic updates','ua-interactive-objects'); ?></h2>
        <table class="form-table"><tr><th><?php esc_html_e('GitHub owner','ua-interactive-objects'); ?></th><td><input name="uaio_github_owner" value="<?php echo esc_attr(get_option('uaio_github_owner','portallcomua')); ?>"></td></tr>
        <tr><th><?php esc_html_e('Repository','ua-interactive-objects'); ?></th><td><input name="uaio_github_repo" value="<?php echo esc_attr(get_option('uaio_github_repo','UA-Interactive-Objects')); ?>"></td></tr>
        </table>
        <?php submit_button(); ?></form>
        <hr><h2><?php esc_html_e('PRO subscription','ua-interactive-objects'); ?></h2>
        <?php $service = $this->paybox_service(); $is_pro = $this->is_pro(); ?>
        <?php if ($is_pro): ?>
          <p><strong><?php esc_html_e('PRO is active on this site. Unlimited projects are enabled.','ua-interactive-objects'); ?></strong></p>
        <?php elseif (!$service): ?>
          <p><?php esc_html_e('UA Project Manager with UA Pay Box is required for PRO activation. The Free edition remains available.','ua-interactive-objects'); ?></p>
        <?php else: ?>
          <p><?php esc_html_e('Free edition: up to 2 projects. PRO: unlimited projects and all premium features.','ua-interactive-objects'); ?></p>
          <?php $checkout = $this->paybox_checkout_url($service); $price_display = $this->paybox_price_display($service); ?>
          <?php if ($price_display): ?><p><strong><?php echo esc_html($price_display); ?></strong></p><?php endif; ?>
          <?php if ($checkout): ?><p><a class="button button-primary" href="<?php echo esc_url($checkout); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Upgrade to PRO','ua-interactive-objects'); ?></a></p><?php else: ?><p><?php esc_html_e('The product is registered in UA Pay Box. Configure its Freemius Product ID, Plan ID and Product Secret Key in UA Project Manager → UA Pay Box → Services.','ua-interactive-objects'); ?></p><?php endif; ?>
          <p><a href="<?php echo esc_url(admin_url('admin.php?page=uapm-paybox-services&action=edit&id=' . absint($service['id']))); ?>"><?php esc_html_e('Open UA Pay Box settings','ua-interactive-objects'); ?></a></p>
        <?php endif; ?>
        <p><?php esc_html_e('Payments and license verification are handled centrally by UA Project Manager / UA Pay Box. No Freemius SDK or secret keys are stored in this plugin.','ua-interactive-objects'); ?></p>
        </div>
    <?php }
    private function get_update_metadata() {
        $cache = get_transient('uaio_update_metadata');
        if (false !== $cache) return $cache;
        $owner = sanitize_key(get_option('uaio_github_owner','portallcomua'));
        $repo = sanitize_text_field(get_option('uaio_github_repo','UA-Interactive-Objects'));
        $url = 'https://raw.githubusercontent.com/' . rawurlencode($owner) . '/' . rawurlencode($repo) . '/main/update.json';
        $response = wp_remote_get($url, ['timeout'=>8,'headers'=>['User-Agent'=>'UA-Interactive-Objects']]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) return false;
        $metadata = json_decode(wp_remote_retrieve_body($response));
        if (!$metadata || empty($metadata->version) || empty($metadata->package_url)) return false;
        set_transient('uaio_update_metadata',$metadata,6*HOUR_IN_SECONDS);
        return $metadata;
    }

    public function github_update($transient) {
        if (empty($transient->checked)) return $transient;
        $metadata = $this->get_update_metadata();
        if (!$metadata) return $transient;
        $version = sanitize_text_field($metadata->version);
        if (version_compare($version, UAIO_VERSION, '>')) {
            $plugin = plugin_basename(UAIO_FILE);
            $transient->response[$plugin] = (object)[
                'slug'=>'ua-interactive-objects',
                'plugin'=>$plugin,
                'new_version'=>$version,
                'url'=>esc_url_raw($metadata->details_url ?? 'https://github.com/portallcomua/UA-Interactive-Objects'),
                'package'=>esc_url_raw($metadata->package_url)
            ];
        }
        return $transient;
    }

    public function plugin_info($result,$action,$args) {
        if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== 'ua-interactive-objects') return $result;
        $metadata = $this->get_update_metadata();
        if (!$metadata) return $result;
        return (object)[
            'name'=>'UA Interactive Objects',
            'slug'=>'ua-interactive-objects',
            'version'=>sanitize_text_field($metadata->version),
            'author'=>'UA Server',
            'homepage'=>'https://uaserver.pp.ua/',
            'download_link'=>esc_url_raw($metadata->package_url),
            'sections'=>[
                'description'=>esc_html($metadata->description ?? 'Interactive real-estate plans for WordPress.'),
                'changelog'=>wp_kses_post($metadata->changelog ?? '')
            ]
        ];
    }
}
new UA_Interactive_Objects();
