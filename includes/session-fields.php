<?php
if (!defined('ABSPATH')) exit;

/**
 * Session fields without ACF.
 *
 * Without Advanced Custom Fields, the plugin edits the fields it reads itself:
 *   - start_datetime (session start, stored as "Y-m-d H:i:s" like the ACF field)
 *   - duration (minutes)
 *   - the image of a course type / level (term meta "img", an attachment id)
 * Same meta keys as the former ACF fields, so data moved from an ACF site works as is.
 *
 * Active when ACF is not loaded; filter bw_session_fields to force it on or off
 * (e.g. off while an ACF field group still edits the same keys, to avoid duplicates).
 *
 * The meta is registered with show_in_rest, so sessions and terms can be created
 * and imported through the REST API.
 */
class BW_Session_Fields {

    const META_START    = 'start_datetime';
    const META_DURATION = 'duration';
    const TERM_IMAGE    = 'img';
    const TAXONOMIES    = ['course_type', 'course_level'];

    public static function active(): bool {
        return (bool) apply_filters('bw_session_fields', !class_exists('ACF'));
    }

    public static function init() {
        add_action('init', [__CLASS__, 'register_meta'], 20);
        // After all plugins are loaded, so class_exists('ACF') does not depend on the load order.
        add_action('plugins_loaded', [__CLASS__, 'boot']);
    }

    public static function boot() {
        if (!self::active()) return;

        add_action('add_meta_boxes', [__CLASS__, 'register_box']);
        // REST sets the terms only after save_post: sync title, image and content again afterwards.
        add_action('rest_after_insert_' . BW_Settings::get_slot_post_type(), [__CLASS__, 'after_rest_insert']);
        add_action('save_post', [__CLASS__, 'save'], 5, 2);

        foreach (self::TAXONOMIES as $taxonomy) {
            add_action("{$taxonomy}_add_form_fields", [__CLASS__, 'render_term_add']);
            add_action("{$taxonomy}_edit_form_fields", [__CLASS__, 'render_term_edit']);
            add_action("created_{$taxonomy}", [__CLASS__, 'save_term']);
            add_action("edited_{$taxonomy}", [__CLASS__, 'save_term']);
        }
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_media']);
    }

    /* ---------------------------------------------------------
     * Meta registration (REST)
     * --------------------------------------------------------- */

    public static function register_meta() {
        $pt   = BW_Settings::get_slot_post_type();
        $auth = static function () { return current_user_can('edit_posts'); };

        register_post_meta($pt, self::META_START, [
            'type' => 'string', 'single' => true, 'show_in_rest' => true,
            'sanitize_callback' => [__CLASS__, 'normalize_start'], 'auth_callback' => $auth,
        ]);
        register_post_meta($pt, self::META_DURATION, [
            'type' => 'integer', 'single' => true, 'show_in_rest' => true,
            'sanitize_callback' => 'absint', 'auth_callback' => $auth,
        ]);
        foreach (self::TAXONOMIES as $taxonomy) {
            register_term_meta($taxonomy, self::TERM_IMAGE, [
                'type' => 'integer', 'single' => true, 'show_in_rest' => true,
                'sanitize_callback' => 'absint', 'auth_callback' => static function () { return current_user_can('manage_categories'); },
            ]);
        }
    }

    /**
     * Any accepted start ("2026-12-18T19:30", "2026-12-18 19:30", "…:00") as "Y-m-d H:i:s";
     * '' for an empty or unreadable value.
     */
    public static function normalize_start($value): string {
        $value = trim((string) $value);
        if ($value === '') return '';

        $value = str_replace('T', ' ', $value);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $dt = DateTime::createFromFormat('!' . $format, $value);
            if ($dt instanceof DateTime && $dt->format($format) === $value) return $dt->format('Y-m-d H:i:s');
        }
        return '';
    }

    public static function after_rest_insert($post) {
        $post_id = (int) $post->ID;
        if (function_exists('bw_cs_sync_slot_title')) bw_cs_sync_slot_title($post_id);
        BW_Course_Info::sync_slot($post_id);
        BW_Course_Info::sync_content($post_id);
    }

    /* ---------------------------------------------------------
     * Meta box on the session
     * --------------------------------------------------------- */

    public static function register_box() {
        add_meta_box('bw_slot_schedule', __('Date & duration', 'bw-credits-booking'), [__CLASS__, 'render_box'], BW_Settings::get_slot_post_type(), 'normal', 'high');
    }

    public static function render_box(WP_Post $post) {
        $start    = (string) get_post_meta($post->ID, self::META_START, true);
        $start    = self::normalize_start($start);
        $value    = $start === '' ? '' : substr(str_replace(' ', 'T', $start), 0, 16);
        $duration = (int) get_post_meta($post->ID, self::META_DURATION, true);
        ?>
        <p>
            <label for="bw_start_datetime"><strong><?php esc_html_e('Start', 'bw-credits-booking'); ?></strong></label><br>
            <input type="datetime-local" id="bw_start_datetime" name="bw_start_datetime" value="<?php echo esc_attr($value); ?>" step="300">
            <span class="description"><?php echo esc_html(sprintf(
                /* translators: %s: time zone of the site, e.g. Europe/Vienna */
                __('Time zone: %s', 'bw-credits-booking'),
                wp_timezone_string()
            )); ?></span>
        </p>
        <p>
            <label for="bw_duration"><strong><?php esc_html_e('Duration (minutes)', 'bw-credits-booking'); ?></strong></label><br>
            <input type="number" id="bw_duration" name="bw_duration" value="<?php echo $duration > 0 ? esc_attr((string) $duration) : ''; ?>" min="0" step="5" class="small-text">
        </p>
        <?php
    }

    /** Runs before the title, image and content sync (priority 20 / 99), so they see the new start. */
    public static function save($post_id, $post) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($post_id)) return;
        if (!isset($post->post_type) || $post->post_type !== BW_Settings::get_slot_post_type()) return;
        if (!isset($_POST['bw_slot_meta_nonce']) || !wp_verify_nonce(sanitize_key($_POST['bw_slot_meta_nonce']), BW_Metaboxes::NONCE_SAVE)) return;
        if (!current_user_can('edit_post', $post_id)) return;

        if (isset($_POST['bw_start_datetime'])) {
            $start = self::normalize_start(sanitize_text_field(wp_unslash($_POST['bw_start_datetime'])));
            if ($start === '') {
                delete_post_meta($post_id, self::META_START);
            } else {
                update_post_meta($post_id, self::META_START, $start);
            }
        }
        if (isset($_POST['bw_duration'])) {
            $minutes = absint(wp_unslash($_POST['bw_duration']));
            if ($minutes > 0) {
                update_post_meta($post_id, self::META_DURATION, $minutes);
            } else {
                delete_post_meta($post_id, self::META_DURATION);
            }
        }
    }

    /* ---------------------------------------------------------
     * Image of a course type / level
     * --------------------------------------------------------- */

    public static function enqueue_media($hook) {
        if (!in_array($hook, ['edit-tags.php', 'term.php'], true)) return;
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || !in_array($screen->taxonomy, self::TAXONOMIES, true)) return;

        wp_enqueue_media();
        wp_add_inline_script('media-editor', self::picker_js());
    }

    private static function picker_js(): string {
        return <<<'JS'
document.addEventListener('click', function (e) {
    var pick = e.target.closest('.bw-term-img-pick'), clear = e.target.closest('.bw-term-img-clear');
    if (!pick && !clear) return;
    e.preventDefault();
    var box = e.target.closest('.bw-term-img'), input = box.querySelector('input'), preview = box.querySelector('.bw-term-img-preview');
    if (clear) { input.value = ''; preview.innerHTML = ''; return; }
    var frame = wp.media({ library: { type: 'image' }, multiple: false });
    frame.on('select', function () {
        var a = frame.state().get('selection').first().toJSON(), s = (a.sizes && a.sizes.thumbnail) || a;
        input.value = a.id;
        preview.innerHTML = '<img src="' + s.url + '" alt="" style="max-width:150px;height:auto">';
    });
    frame.open();
});
JS;
    }

    private static function image_field(int $image_id): string {
        $preview = $image_id > 0 ? wp_get_attachment_image($image_id, 'thumbnail', false, ['style' => 'max-width:150px;height:auto']) : '';
        return '<div class="bw-term-img">'
            . '<input type="hidden" name="bw_term_img" value="' . esc_attr($image_id > 0 ? (string) $image_id : '') . '">'
            . '<div class="bw-term-img-preview">' . $preview . '</div>'
            . '<p><button type="button" class="button bw-term-img-pick">' . esc_html__('Choose image', 'bw-credits-booking') . '</button> '
            . '<button type="button" class="button-link bw-term-img-clear">' . esc_html__('Remove', 'bw-credits-booking') . '</button></p>'
            . '<p class="description">' . esc_html__('Sessions of this type get it as their featured image unless one was chosen by hand.', 'bw-credits-booking') . '</p>'
            . wp_nonce_field('bw_term_img', 'bw_term_img_nonce', true, false)
            . '</div>';
    }

    public static function render_term_add($taxonomy) {
        echo '<div class="form-field"><label>' . esc_html__('Image', 'bw-credits-booking') . '</label>' . self::image_field(0) . '</div>';
    }

    public static function render_term_edit($term) {
        $image_id = (int) get_term_meta((int) $term->term_id, self::TERM_IMAGE, true);
        echo '<tr class="form-field"><th scope="row">' . esc_html__('Image', 'bw-credits-booking') . '</th><td>' . self::image_field($image_id) . '</td></tr>';
    }

    /** Saves the image; the sessions follow through BW_Course_Info::on_term_edited (priority 30). */
    public static function save_term($term_id) {
        if (!isset($_POST['bw_term_img'], $_POST['bw_term_img_nonce'])) return;
        if (!wp_verify_nonce(sanitize_key($_POST['bw_term_img_nonce']), 'bw_term_img')) return;
        if (!current_user_can('manage_categories')) return;

        $image_id = absint(wp_unslash($_POST['bw_term_img']));
        if ($image_id > 0) {
            update_term_meta((int) $term_id, self::TERM_IMAGE, $image_id);
        } else {
            delete_term_meta((int) $term_id, self::TERM_IMAGE);
        }
    }
}

BW_Session_Fields::init();
