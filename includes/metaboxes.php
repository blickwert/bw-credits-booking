<?php
if (!defined('ABSPATH')) exit;

/**
 * Meta boxes on the course session: capacity, participant list, format & access.
 *
 * Format: every session is either online (video call, meeting link) or in person
 * (location + notes). Online is the default, so existing sessions stay online.
 * The full address only goes to booked participants (emails, calendar file, access box);
 * the website shows just the public place ("In person · Salzburg (Austria)").
 * For an in-person session the meeting link and access details resolve to '' —
 * every online path (access mails, calendar link, access box) leaves it alone.
 *
 * The fields are stored by the plugin itself (no ACF needed). If the
 * same meta keys still exist in an ACF field group, they should be
 * removed there — otherwise the fields appear twice.
 */

class BW_Metaboxes {

    const META_MEETING_LINK = '_bw_meeting_link';
    const META_ACCESS_INFO  = '_bw_access_info';
    const META_FORMAT          = '_bw_format';          // 'online' (default) | 'in_person'
    const META_LOCATION        = '_bw_location';        // in person: full address, booked participants only
    const META_LOCATION_PUBLIC = '_bw_location_public'; // in person: place shown on the website, e.g. "Salzburg (Austria)"
    const META_LOCATION_NOTES  = '_bw_location_notes';  // in person: directions etc., booked participants only

    const FORMAT_ONLINE    = 'online';
    const FORMAT_IN_PERSON = 'in_person';

    const OPT_DEFAULT_LOCATION       = 'bw_default_location';
    const OPT_DEFAULT_LOCATION_PUBLIC = 'bw_default_location_public';
    const OPT_DEFAULT_LOCATION_NOTES = 'bw_default_location_notes';

    const OPT_USE_DEFAULT_ACCESS   = 'bw_use_default_access';
    const OPT_DEFAULT_MEETING_LINK = 'bw_default_meeting_link';
    const OPT_DEFAULT_ACCESS_INFO  = 'bw_default_access_info';
    const OPT_ACCESS_HOURS         = 'bw_access_details_hours';

    const NONCE_SAVE = 'bw_slot_meta_save';

    public static function init() {
        add_action('add_meta_boxes', [__CLASS__, 'register']);
        add_action('save_post',      [__CLASS__, 'save'], 10, 2);
        add_action('wp_insert_post', [__CLASS__, 'prefill_new_session'], 10, 3);
        add_action('admin_init',     [__CLASS__, 'register_settings']);

        // Print the nonce independently of the meta boxes — otherwise
        // saving is lost as soon as a box is hidden via Screen Options
        add_action('edit_form_after_title', [__CLASS__, 'print_nonce']);

        add_action('admin_post_bw_admin_cancel_booking', [__CLASS__, 'handle_cancel']);
        add_action('admin_post_bw_toggle_no_show',       [__CLASS__, 'handle_no_show']);
        add_action('admin_post_bw_export_participants',  [__CLASS__, 'handle_export']);

        add_action('admin_notices', [__CLASS__, 'show_notice']);

        // Sessions are not SEO pages — drop the Yoast SEO box from their edit screen
        add_action('add_meta_boxes', [__CLASS__, 'remove_seo_box'], 100);
    }

    /** Removes the Yoast SEO meta box from the session edit screen (filter bw_hide_slot_seo_box to keep it). */
    public static function remove_seo_box() {
        if (apply_filters('bw_hide_slot_seo_box', true)) {
            remove_meta_box('wpseo_meta', self::post_type(), 'normal');
        }
    }

    private static function post_type(): string {
        return BW_Settings::get_slot_post_type();
    }

    /* ---------------------------------------------------------
     * Online access: global defaults + per-session resolution
     * --------------------------------------------------------- */

    /**
     * Whether the same access details are used for every session (Settings → Online Access).
     * Before the tick box existed, filled-in defaults were simply used — an unsaved option keeps that behaviour.
     */
    public static function use_default_access(): bool {
        $saved = get_option(self::OPT_USE_DEFAULT_ACCESS, null);
        if ($saved === null || $saved === false) {
            return trim((string) get_option(self::OPT_DEFAULT_MEETING_LINK, '')) !== ''
                || trim((string) get_option(self::OPT_DEFAULT_ACCESS_INFO, '')) !== '';
        }
        return (string) $saved === '1';
    }

    public static function get_default_meeting_link(): string {
        return self::use_default_access() ? (string) get_option(self::OPT_DEFAULT_MEETING_LINK, '') : '';
    }

    public static function get_default_access_info(): string {
        return self::use_default_access() ? (string) get_option(self::OPT_DEFAULT_ACCESS_INFO, '') : '';
    }

    /**
     * A newly created session starts with the default link and access details in its own fields,
     * so they can be adjusted per session. Existing values are never touched.
     */
    public static function prefill_new_session($post_id, $post, $update) {
        if ($update || !($post instanceof WP_Post) || $post->post_type !== self::post_type()) return;
        if (!self::use_default_access()) return;

        $defaults = [
            self::META_MEETING_LINK => self::get_default_meeting_link(),
            self::META_ACCESS_INFO  => self::get_default_access_info(),
        ];
        foreach ($defaults as $key => $value) {
            if ($value !== '' && (string) get_post_meta($post_id, $key, true) === '') {
                update_post_meta($post_id, $key, $value);
            }
        }
    }

    /** 0 = send as soon as a link is available; N = send N hours before the start. */
    public static function get_access_details_hours(): int {
        return max(0, (int) get_option(self::OPT_ACCESS_HOURS, 0));
    }

    /** The session's own meeting link, else the default from Settings; '' for an in-person session. */
    public static function get_meeting_link(int $slot_id): string {
        if (self::is_in_person($slot_id)) return '';
        $own = (string) get_post_meta($slot_id, self::META_MEETING_LINK, true);
        return $own !== '' ? $own : self::get_default_meeting_link();
    }

    /** The session's own access details, else the default from Settings; '' for an in-person session. */
    public static function get_access_info(int $slot_id): string {
        if (self::is_in_person($slot_id)) return '';
        $own = (string) get_post_meta($slot_id, self::META_ACCESS_INFO, true);
        return $own !== '' ? $own : self::get_default_access_info();
    }

    /* ---------------------------------------------------------
     * Format: online (video call) or in person
     * --------------------------------------------------------- */

    /** 'online' or 'in_person'; anything else (not set, old sessions) counts as online. */
    public static function get_format(int $slot_id): string {
        return $slot_id > 0 && (string) get_post_meta($slot_id, self::META_FORMAT, true) === self::FORMAT_IN_PERSON
            ? self::FORMAT_IN_PERSON
            : self::FORMAT_ONLINE;
    }

    public static function is_in_person(int $slot_id): bool {
        return self::get_format($slot_id) === self::FORMAT_IN_PERSON;
    }

    /** In person: the session's own full address, else the default from Settings; '' for an online session. Never shown publicly. */
    public static function get_location(int $slot_id): string {
        if (!self::is_in_person($slot_id)) return '';
        $own = trim((string) get_post_meta($slot_id, self::META_LOCATION, true));
        return $own !== '' ? $own : trim((string) get_option(self::OPT_DEFAULT_LOCATION, ''));
    }

    /** In person: the session's own notes, else the default from Settings; '' for an online session. */
    public static function get_location_notes(int $slot_id): string {
        if (!self::is_in_person($slot_id)) return '';
        $own = trim((string) get_post_meta($slot_id, self::META_LOCATION_NOTES, true));
        return $own !== '' ? $own : trim((string) get_option(self::OPT_DEFAULT_LOCATION_NOTES, ''));
    }

    /**
     * In person: the place shown on the website (e.g. "Salzburg (Austria)") — the session's own, else the default
     * from Settings; '' for an online session. Never falls back to the full address.
     */
    public static function get_public_location(int $slot_id): string {
        if (!self::is_in_person($slot_id)) return '';
        $own = trim((string) get_post_meta($slot_id, self::META_LOCATION_PUBLIC, true));
        return $own !== '' ? $own : trim((string) get_option(self::OPT_DEFAULT_LOCATION_PUBLIC, ''));
    }

    /** Short public label for lists and templates: "Online" or "In person · Salzburg (Austria)". */
    public static function format_label(int $slot_id): string {
        if (!self::is_in_person($slot_id)) return bw_text('course_list.format.online');
        $location = self::get_public_location($slot_id);
        return bw_text('course_list.format.in_person') . ($location !== '' ? ' · ' . $location : '');
    }

    public static function register_settings() {
        $group = 'bw_credits_settings';

        register_setting($group, self::OPT_USE_DEFAULT_ACCESS, [
            'type'              => 'string',
            'sanitize_callback' => function ($value) { return $value ? '1' : '0'; },
        ]);
        register_setting($group, self::OPT_DEFAULT_MEETING_LINK, [
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
        ]);
        register_setting($group, self::OPT_DEFAULT_ACCESS_INFO, [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
        ]);
        register_setting($group, self::OPT_ACCESS_HOURS, [
            'type'              => 'integer',
            'sanitize_callback' => [BW_Settings::class, 'sanitize_positive_int'],
        ]);

        add_settings_section('bw_online_access', __('Online Access', 'bw-credits-booking'), function () {
            echo '<p>' . esc_html__('Defaults for online sessions. A meeting link or access details entered on a session itself take precedence.', 'bw-credits-booking') . '</p>';
        }, BW_Settings::MENU_SLUG);

        add_settings_field(self::OPT_USE_DEFAULT_ACCESS, __('Same access for every session', 'bw-credits-booking'), [__CLASS__, 'field_use_default_access'], BW_Settings::MENU_SLUG, 'bw_online_access');
        add_settings_field(self::OPT_DEFAULT_MEETING_LINK, __('Default meeting link', 'bw-credits-booking'), [__CLASS__, 'field_default_meeting_link'], BW_Settings::MENU_SLUG, 'bw_online_access');
        add_settings_field(self::OPT_DEFAULT_ACCESS_INFO, __('Default access details / notes', 'bw-credits-booking'), [__CLASS__, 'field_default_access_info'], BW_Settings::MENU_SLUG, 'bw_online_access');
        add_settings_field(self::OPT_ACCESS_HOURS, __('Send access details (hours before)', 'bw-credits-booking'), [__CLASS__, 'field_access_hours'], BW_Settings::MENU_SLUG, 'bw_online_access');

        register_setting($group, self::OPT_DEFAULT_LOCATION_PUBLIC, [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ]);
        register_setting($group, self::OPT_DEFAULT_LOCATION, [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ]);
        register_setting($group, self::OPT_DEFAULT_LOCATION_NOTES, [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
        ]);

        add_settings_section('bw_in_person', __('In-person sessions', 'bw-credits-booking'), function () {
            echo '<p>' . esc_html__('Defaults for sessions held in person. A location or notes entered on a session itself take precedence.', 'bw-credits-booking') . '</p>';
        }, BW_Settings::MENU_SLUG);

        add_settings_field(self::OPT_DEFAULT_LOCATION_PUBLIC, __('Default place shown on the website', 'bw-credits-booking'), [__CLASS__, 'field_default_location_public'], BW_Settings::MENU_SLUG, 'bw_in_person');
        add_settings_field(self::OPT_DEFAULT_LOCATION, __('Default address', 'bw-credits-booking'), [__CLASS__, 'field_default_location'], BW_Settings::MENU_SLUG, 'bw_in_person');
        add_settings_field(self::OPT_DEFAULT_LOCATION_NOTES, __('Default notes for participants', 'bw-credits-booking'), [__CLASS__, 'field_default_location_notes'], BW_Settings::MENU_SLUG, 'bw_in_person');
    }

    public static function field_default_location_public() {
        printf(
            '<input type="text" name="%s" value="%s" class="regular-text" placeholder="%s">',
            esc_attr(self::OPT_DEFAULT_LOCATION_PUBLIC),
            esc_attr((string) get_option(self::OPT_DEFAULT_LOCATION_PUBLIC, '')),
            esc_attr__('e.g. Salzburg (Austria)', 'bw-credits-booking')
        );
        echo '<p class="description">' . esc_html__('Shown in the session list and on the session page. Empty = only "In person".', 'bw-credits-booking') . '</p>';
    }

    public static function field_default_location() {
        printf(
            '<input type="text" name="%s" value="%s" class="regular-text" placeholder="%s">',
            esc_attr(self::OPT_DEFAULT_LOCATION),
            esc_attr((string) get_option(self::OPT_DEFAULT_LOCATION, '')),
            esc_attr__('Studio name, street, town', 'bw-credits-booking')
        );
        echo '<p class="description">' . esc_html__('Only for booked participants: in the booking confirmation, the reminder and the calendar file.', 'bw-credits-booking') . '</p>';
    }

    public static function field_default_location_notes() {
        printf(
            '<textarea name="%s" rows="4" class="large-text" placeholder="%s">%s</textarea>',
            esc_attr(self::OPT_DEFAULT_LOCATION_NOTES),
            esc_attr__('How to get there, doorbell, what to bring …', 'bw-credits-booking'),
            esc_textarea((string) get_option(self::OPT_DEFAULT_LOCATION_NOTES, ''))
        );
        echo '<p class="description">' . esc_html__('Only for booked participants: in their emails and on the session page.', 'bw-credits-booking') . '</p>';
    }

    public static function field_use_default_access() {
        echo '<input type="hidden" name="' . esc_attr(self::OPT_USE_DEFAULT_ACCESS) . '" value="0">';
        printf(
            '<label><input type="checkbox" name="%s" value="1"%s> %s</label>',
            esc_attr(self::OPT_USE_DEFAULT_ACCESS),
            checked(self::use_default_access(), true, false),
            esc_html__('Use the meeting link and access details below for all sessions', 'bw-credits-booking')
        );
        echo '<p class="description">' . esc_html__('New sessions start with these values in their own fields; sessions without values of their own use them as well. Untick if every session has its own link.', 'bw-credits-booking') . '</p>';
    }

    public static function field_default_meeting_link() {
        printf(
            '<input type="url" name="%s" value="%s" class="regular-text" placeholder="https://zoom.us/j/...">',
            esc_attr(self::OPT_DEFAULT_MEETING_LINK),
            esc_attr((string) get_option(self::OPT_DEFAULT_MEETING_LINK, ''))
        );
        echo '<p class="description">' . esc_html__('Used for every session that has no meeting link of its own.', 'bw-credits-booking') . '</p>';
    }

    public static function field_default_access_info() {
        printf(
            '<textarea name="%s" rows="4" class="large-text" placeholder="%s">%s</textarea>',
            esc_attr(self::OPT_DEFAULT_ACCESS_INFO),
            esc_attr__('Meeting ID, password, dial-in numbers …', 'bw-credits-booking'),
            esc_textarea((string) get_option(self::OPT_DEFAULT_ACCESS_INFO, ''))
        );
        echo '<p class="description">' . esc_html__('Used for every session that has no access details of its own.', 'bw-credits-booking') . '</p>';
    }

    public static function field_access_hours() {
        printf(
            '<input type="number" min="0" step="1" name="%s" value="%d" class="small-text">',
            esc_attr(self::OPT_ACCESS_HOURS),
            self::get_access_details_hours()
        );
        echo '<p class="description">' . esc_html__('When participants receive the access details email. 0 = immediately, as soon as a meeting link is available. Otherwise this many hours before the session starts — bookings made later receive it right away.', 'bw-credits-booking') . '</p>';
    }

    /* ---------------------------------------------------------
     * Registrierung
     * --------------------------------------------------------- */

    public static function register() {
        $pt = self::post_type();

        add_meta_box('bw_slot_capacity', __('Capacity', 'bw-credits-booking'), [__CLASS__, 'render_capacity'], $pt, 'side', 'high');
        add_meta_box('bw_slot_access', __('Format & Access', 'bw-credits-booking'), [__CLASS__, 'render_access'], $pt, 'normal', 'high');
        add_meta_box('bw_slot_participants', __('Participants', 'bw-credits-booking'), [__CLASS__, 'render_participants'], $pt, 'normal', 'high');
    }

    /* ---------------------------------------------------------
     * Meta box: Capacity
     * --------------------------------------------------------- */

    public static function print_nonce($post) {
        if (!($post instanceof WP_Post) || $post->post_type !== self::post_type()) return;
        wp_nonce_field(self::NONCE_SAVE, 'bw_slot_meta_nonce');
    }

    public static function render_capacity(WP_Post $post) {
        $capacity_raw = get_post_meta($post->ID, BW_Credits_Bookings_MVP::META_CAPACITY, true);
        $booked       = (int) get_post_meta($post->ID, BW_Credits_Bookings_MVP::META_BOOKED_CNT, true);
        $default      = BW_Settings::get_default_capacity();
        $effective    = ($capacity_raw === '' || $capacity_raw === null) ? $default : (int) $capacity_raw;
        ?>
        <p>
            <label for="bw_capacity"><strong><?php esc_html_e('Maximum participants', 'bw-credits-booking'); ?></strong></label><br>
            <input type="number" min="0" step="1" id="bw_capacity" name="bw_capacity"
                   value="<?php echo esc_attr($capacity_raw); ?>" class="widefat"
                   placeholder="<?php echo esc_attr($default); ?>">
            <span class="description">
                <?php echo esc_html(sprintf(
                    /* translators: %s: the default capacity from settings */
                    __('Leave empty to use the default (%s) from settings.', 'bw-credits-booking'),
                    $default
                )); ?>
            </span>
        </p>

        <p>
            <strong><?php esc_html_e('Booked:', 'bw-credits-booking'); ?></strong>
            <?php echo esc_html($booked . ' / ' . $effective); ?>
            <?php if ($effective > 0 && $booked > $effective) : ?>
                <br><span style="color:#b32d2e"><strong><?php esc_html_e('Overbooked', 'bw-credits-booking'); ?></strong> – <?php esc_html_e('capacity is below the number of existing bookings.', 'bw-credits-booking'); ?></span>
            <?php endif; ?>
            <br><span class="description"><?php esc_html_e('Calculated automatically and cannot be edited directly.', 'bw-credits-booking'); ?></span>
        </p>
        <?php
    }

    /* ---------------------------------------------------------
     * Meta box: Online Access
     * --------------------------------------------------------- */

    public static function render_access(WP_Post $post) {
        $link         = get_post_meta($post->ID, self::META_MEETING_LINK, true);
        $info         = get_post_meta($post->ID, self::META_ACCESS_INFO, true);
        $default_link = self::get_default_meeting_link();
        $default_info = self::get_default_access_info();
        $hours        = self::get_access_details_hours();
        $format       = self::get_format($post->ID);
        $location     = (string) get_post_meta($post->ID, self::META_LOCATION, true);
        $public       = (string) get_post_meta($post->ID, self::META_LOCATION_PUBLIC, true);
        $default_pub  = trim((string) get_option(self::OPT_DEFAULT_LOCATION_PUBLIC, ''));
        $notes        = (string) get_post_meta($post->ID, self::META_LOCATION_NOTES, true);
        $default_loc  = trim((string) get_option(self::OPT_DEFAULT_LOCATION, ''));
        $default_note = trim((string) get_option(self::OPT_DEFAULT_LOCATION_NOTES, ''));
        ?>
        <p class="bw-format">
            <strong><?php esc_html_e('Format', 'bw-credits-booking'); ?></strong><br>
            <label style="margin-right:1.5em"><input type="radio" name="bw_format" value="<?php echo esc_attr(self::FORMAT_ONLINE); ?>"<?php checked($format, self::FORMAT_ONLINE); ?>> <?php esc_html_e('Online (video call)', 'bw-credits-booking'); ?></label>
            <label><input type="radio" name="bw_format" value="<?php echo esc_attr(self::FORMAT_IN_PERSON); ?>"<?php checked($format, self::FORMAT_IN_PERSON); ?>> <?php esc_html_e('In person', 'bw-credits-booking'); ?></label>
        </p>

        <div class="bw-format-in-person"<?php echo $format === self::FORMAT_IN_PERSON ? '' : ' style="display:none"'; ?>>
            <p>
                <label for="bw_location_public"><strong><?php esc_html_e('Place shown on the website', 'bw-credits-booking'); ?></strong></label><br>
                <input type="text" id="bw_location_public" name="bw_location_public" value="<?php echo esc_attr($public); ?>" class="widefat"
                       placeholder="<?php echo esc_attr($default_pub !== '' ? $default_pub : __('e.g. Salzburg (Austria)', 'bw-credits-booking')); ?>">
                <span class="description"><?php esc_html_e('Shown in the session list and on the session page. Empty = only "In person".', 'bw-credits-booking'); ?></span>
            </p>
            <p>
                <label for="bw_location"><strong><?php esc_html_e('Address', 'bw-credits-booking'); ?></strong></label><br>
                <input type="text" id="bw_location" name="bw_location" value="<?php echo esc_attr($location); ?>" class="widefat"
                       placeholder="<?php echo esc_attr($default_loc !== '' ? $default_loc : __('Studio name, street, town', 'bw-credits-booking')); ?>">
                <span class="description"><?php esc_html_e('Only for booked participants: in the booking confirmation, the reminder and the calendar file.', 'bw-credits-booking'); ?></span>
            </p>
            <p>
                <label for="bw_location_notes"><strong><?php esc_html_e('Notes for participants', 'bw-credits-booking'); ?></strong></label><br>
                <textarea id="bw_location_notes" name="bw_location_notes" rows="4" class="widefat"
                          placeholder="<?php echo esc_attr($default_note !== '' ? $default_note : __('How to get there, doorbell, what to bring …', 'bw-credits-booking')); ?>"><?php echo esc_textarea($notes); ?></textarea>
                <span class="description"><?php esc_html_e('Only for booked participants: in their emails and on the session page.', 'bw-credits-booking'); ?></span>
            </p>
            <?php if ($default_loc !== '' || $default_note !== '' || $default_pub !== '') : ?>
                <p class="description"><?php esc_html_e('Leave empty to use the default from Settings (shown in grey).', 'bw-credits-booking'); ?></p>
            <?php endif; ?>
            <p class="description">
                <?php if ($hours > 0) : ?>
                    <?php echo esc_html(sprintf(
                        /* translators: %d: hours before the session start, from Settings */
                        __('The booking confirmation contains the location. %d hours before the session starts, participants receive a reminder with the location and notes.', 'bw-credits-booking'),
                        $hours
                    )); ?>
                <?php else : ?>
                    <?php esc_html_e('The booking confirmation contains the location and notes. No meeting link is sent.', 'bw-credits-booking'); ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="bw-format-online"<?php echo $format === self::FORMAT_ONLINE ? '' : ' style="display:none"'; ?>>
        <p>
            <label for="bw_meeting_link"><strong><?php esc_html_e('Meeting link', 'bw-credits-booking'); ?></strong></label><br>
            <input type="url" id="bw_meeting_link" name="bw_meeting_link"
                   value="<?php echo esc_attr($link); ?>" class="widefat"
                   placeholder="<?php echo esc_attr($default_link !== '' ? $default_link : 'https://zoom.us/j/...'); ?>">
        </p>

        <p>
            <label for="bw_access_info"><strong><?php esc_html_e('Access details / notes', 'bw-credits-booking'); ?></strong></label><br>
            <textarea id="bw_access_info" name="bw_access_info" rows="4" class="widefat"
                      placeholder="<?php echo esc_attr($default_info !== '' ? $default_info : __('Meeting ID, password, dial-in numbers …', 'bw-credits-booking')); ?>"><?php echo esc_textarea($info); ?></textarea>
        </p>

        <?php if ($default_link !== '' || $default_info !== '') : ?>
            <p class="description"><?php esc_html_e('Leave empty to use the default from Settings (shown in grey).', 'bw-credits-booking'); ?></p>
        <?php endif; ?>

        <p class="description">
            <?php if ($hours > 0) : ?>
                <?php echo esc_html(sprintf(
                    /* translators: %d: hours before the session start, from Settings */
                    __('The access details are sent to all participants automatically %d hours before the session starts. Anyone who books later receives them right away.', 'bw-credits-booking'),
                    $hours
                )); ?>
            <?php else : ?>
                <?php esc_html_e('As soon as a link is saved here for the first time, the access details are sent to all participants automatically. Anyone who books afterwards receives them directly with the booking confirmation.', 'bw-credits-booking'); ?>
            <?php endif; ?>
        </p>

        <?php if (self::get_meeting_link($post->ID) !== '') : ?>
            <p>
                <a class="button"
                   href="<?php echo esc_url(wp_nonce_url(
                       admin_url('admin-post.php?action=bw_resend_access&slot_id=' . $post->ID),
                       'bw_resend_access_' . $post->ID
                   )); ?>"
                   onclick="return confirm('<?php echo esc_js(__('Resend access details to all participants?', 'bw-credits-booking')); ?>');">
                    <?php esc_html_e('Resend access details', 'bw-credits-booking'); ?>
                </a>
                <span class="description"><?php esc_html_e('Only necessary if the link has changed since.', 'bw-credits-booking'); ?></span>
            </p>
        <?php endif; ?>
        </div>
        <script>
        (function () {
            var box = document.getElementById('bw_slot_access');
            if (!box) return;
            box.querySelectorAll('input[name="bw_format"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    var inPerson = radio.value === '<?php echo esc_js(self::FORMAT_IN_PERSON); ?>' && radio.checked;
                    box.querySelector('.bw-format-in-person').style.display = inPerson ? '' : 'none';
                    box.querySelector('.bw-format-online').style.display = inPerson ? 'none' : '';
                });
            });
        })();
        </script>
        <?php
    }

    /* ---------------------------------------------------------
     * Meta box: Participants
     * --------------------------------------------------------- */

    public static function render_participants(WP_Post $post) {
        $bookings = BW_Credits_Bookings_MVP::get_slot_bookings($post->ID);
        $labels   = BW_Credits_Bookings_MVP::status_labels();

        if (empty($bookings)) {
            echo '<p>' . esc_html__('No bookings for this session yet.', 'bw-credits-booking') . '</p>';
            return;
        }

        $export_url = wp_nonce_url(
            admin_url('admin-post.php?action=bw_export_participants&slot_id=' . $post->ID),
            'bw_export_participants_' . $post->ID
        );
        ?>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th style="width:3em"><?php esc_html_e('No.', 'bw-credits-booking'); ?></th>
                    <th><?php esc_html_e('Name', 'bw-credits-booking'); ?></th>
                    <th><?php esc_html_e('Email', 'bw-credits-booking'); ?></th>
                    <th><?php esc_html_e('Booked on', 'bw-credits-booking'); ?></th>
                    <th><?php esc_html_e('Status', 'bw-credits-booking'); ?></th>
                    <th style="width:16em"><?php esc_html_e('Actions', 'bw-credits-booking'); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php $nr = 0; foreach ($bookings as $b) :
                $nr++;
                $active  = ((int) $b['is_active'] === 1);
                $status  = (string) $b['status'];
                $label   = $labels[$status] ?? $status;
                // LEFT JOIN: user data is missing if the account was deleted
                $name    = BW_Credits_Bookings_MVP::booking_user_label($b);
                $has_user = trim((string) $b['display_name']) !== '';
                $email   = (string) ($b['user_email'] ?? '');
                $created = mysql2date('d.m.Y H:i', $b['created_at']);
            ?>
                <tr<?php echo $active ? '' : ' style="opacity:.55"'; ?>>
                    <td><?php echo esc_html($nr); ?></td>
                    <td>
                        <?php if ($has_user) : ?>
                        <a href="<?php echo esc_url(get_edit_user_link((int) $b['user_id'])); ?>">
                            <?php echo esc_html($name); ?>
                        </a>
                        <?php else : ?>
                        <em><?php echo esc_html($name); ?></em>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html($email ?: '—'); ?></td>
                    <td><?php echo esc_html($created); ?></td>
                    <td><?php echo esc_html($label); ?></td>
                    <td>
                        <?php if ($active) : ?>
                            <a class="button button-small"
                               href="<?php echo esc_url(self::action_url('bw_admin_cancel_booking', (int) $b['id'], $post->ID)); ?>"
                               onclick="return confirm('<?php echo esc_js(__('Cancel booking? A consumed credit will be refunded.', 'bw-credits-booking')); ?>');">
                                <?php esc_html_e('Cancel', 'bw-credits-booking'); ?>
                            </a>
                            <?php if ($status === 'booked') : ?>
                                <a class="button button-small"
                                   href="<?php echo esc_url(self::action_url('bw_toggle_no_show', (int) $b['id'], $post->ID, ['no_show' => 1])); ?>">
                                    <?php esc_html_e('No-show', 'bw-credits-booking'); ?>
                                </a>
                            <?php elseif ($status === 'no_show') : ?>
                                <a class="button button-small"
                                   href="<?php echo esc_url(self::action_url('bw_toggle_no_show', (int) $b['id'], $post->ID, ['no_show' => 0])); ?>">
                                    <?php esc_html_e('Reset', 'bw-credits-booking'); ?>
                                </a>
                            <?php endif; ?>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <p style="margin-top:1em">
            <a class="button" href="<?php echo esc_url($export_url); ?>"><?php esc_html_e('Attendance list as CSV', 'bw-credits-booking'); ?></a>
        </p>
        <?php
    }

    private static function action_url(string $action, int $booking_id, int $slot_id, array $extra = []): string {
        $args = array_merge([
            'action'     => $action,
            'booking_id' => $booking_id,
            'slot_id'    => $slot_id,
        ], $extra);

        return wp_nonce_url(
            add_query_arg($args, admin_url('admin-post.php')),
            $action . '_' . $booking_id
        );
    }

    /* ---------------------------------------------------------
     * Speichern
     * --------------------------------------------------------- */

    public static function save($post_id, $post) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($post_id)) return;
        if (!isset($post->post_type) || $post->post_type !== self::post_type()) return;

        if (!isset($_POST['bw_slot_meta_nonce']) ||
            !wp_verify_nonce(sanitize_key($_POST['bw_slot_meta_nonce']), self::NONCE_SAVE)) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) return;

        // Leer = Standardwert aus den Einstellungen verwenden
        if (isset($_POST['bw_capacity'])) {
            $raw = trim((string) wp_unslash($_POST['bw_capacity']));
            if ($raw === '') {
                delete_post_meta($post_id, BW_Credits_Bookings_MVP::META_CAPACITY);
            } else {
                update_post_meta($post_id, BW_Credits_Bookings_MVP::META_CAPACITY, max(0, (int) $raw));
            }
        }

        $link_before      = (string) get_post_meta($post_id, self::META_MEETING_LINK, true);
        $link_after       = $link_before;
        $was_in_person    = self::is_in_person($post_id);

        if (isset($_POST['bw_format'])) {
            $format = sanitize_key(wp_unslash($_POST['bw_format'])) === self::FORMAT_IN_PERSON ? self::FORMAT_IN_PERSON : self::FORMAT_ONLINE;
            if ($format === self::FORMAT_IN_PERSON) {
                update_post_meta($post_id, self::META_FORMAT, self::FORMAT_IN_PERSON);
            } else {
                delete_post_meta($post_id, self::META_FORMAT);
            }
        }

        foreach (['bw_location_public' => [self::META_LOCATION_PUBLIC, 'sanitize_text_field'], 'bw_location' => [self::META_LOCATION, 'sanitize_text_field'], 'bw_location_notes' => [self::META_LOCATION_NOTES, 'sanitize_textarea_field']] as $field => [$meta, $sanitize]) {
            if (!isset($_POST[$field])) continue;
            $value = call_user_func($sanitize, wp_unslash($_POST[$field]));
            if ($value === '') {
                delete_post_meta($post_id, $meta);
            } else {
                update_post_meta($post_id, $meta, $value);
            }
        }

        if (isset($_POST['bw_meeting_link'])) {
            $link_after = esc_url_raw(trim((string) wp_unslash($_POST['bw_meeting_link'])));
            if ($link_after === '') {
                delete_post_meta($post_id, self::META_MEETING_LINK);
            } else {
                update_post_meta($post_id, self::META_MEETING_LINK, $link_after);
            }
        }

        if (isset($_POST['bw_access_info'])) {
            $info = sanitize_textarea_field(wp_unslash($_POST['bw_access_info']));
            if ($info === '') {
                delete_post_meta($post_id, self::META_ACCESS_INFO);
            } else {
                update_post_meta($post_id, self::META_ACCESS_INFO, $info);
            }
        }

        // Fire only now — the access-details email also needs the notes field.
        // Only on the empty → set transition, otherwise every save would resend it.
        // Switched from in person to online with a link already in place: the link counts as new too.
        if (($link_before === '' && $link_after !== '' && !self::is_in_person($post_id))
            || ($was_in_person && !self::is_in_person($post_id) && self::get_meeting_link($post_id) !== '')) {
            do_action('bw_meeting_link_added', $post_id);
        }
    }

    /* ---------------------------------------------------------
     * Actions from the participant list
     * --------------------------------------------------------- */

    private static function verify_action(string $action): array {
        if (!current_user_can(BW_Settings::CAPABILITY)) {
            wp_die(__('Not authorized.', 'bw-credits-booking'));
        }

        $booking_id = isset($_GET['booking_id']) ? (int) $_GET['booking_id'] : 0;
        $slot_id    = isset($_GET['slot_id']) ? (int) $_GET['slot_id'] : 0;

        check_admin_referer($action . '_' . $booking_id);

        return [$booking_id, $slot_id];
    }

    private static function redirect_back(int $slot_id, string $notice) {
        $back = get_edit_post_link($slot_id, 'raw') ?: admin_url('edit.php?post_type=' . self::post_type());
        wp_safe_redirect(add_query_arg('bw_notice', rawurlencode($notice), $back));
        exit;
    }

    public static function handle_cancel() {
        [$booking_id, $slot_id] = self::verify_action('bw_admin_cancel_booking');

        $res = BW_Credits_Bookings_MVP::admin_cancel_booking($booking_id);
        self::redirect_back(
            $slot_id,
            is_wp_error($res) ? 'err:' . $res->get_error_message() : 'ok:' . __('Booking cancelled.', 'bw-credits-booking')
        );
    }

    public static function handle_no_show() {
        [$booking_id, $slot_id] = self::verify_action('bw_toggle_no_show');

        $no_show = !empty($_GET['no_show']);
        $res     = BW_Credits_Bookings_MVP::set_no_show($booking_id, $no_show);

        self::redirect_back(
            $slot_id,
            is_wp_error($res)
                ? 'err:' . $res->get_error_message()
                : 'ok:' . ($no_show
                    ? __('Marked as no-show.', 'bw-credits-booking')
                    : __('No-show mark removed.', 'bw-credits-booking'))
        );
    }

    public static function handle_export() {
        if (!current_user_can(BW_Settings::CAPABILITY)) {
            wp_die(__('Not authorized.', 'bw-credits-booking'));
        }

        $slot_id = isset($_GET['slot_id']) ? (int) $_GET['slot_id'] : 0;
        check_admin_referer('bw_export_participants_' . $slot_id);

        $bookings = BW_Credits_Bookings_MVP::get_slot_bookings($slot_id);
        $labels   = BW_Credits_Bookings_MVP::status_labels();
        $title    = get_the_title($slot_id) ?: ('slot-' . $slot_id);
        $filename = sanitize_file_name('participants-' . $title . '.csv');

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM for Excel
        fputcsv($out, [
            __('No.', 'bw-credits-booking'),
            __('Name', 'bw-credits-booking'),
            __('Email', 'bw-credits-booking'),
            __('Booked on', 'bw-credits-booking'),
            __('Status', 'bw-credits-booking'),
        ]);

        $nr = 0;
        foreach ($bookings as $b) {
            $nr++;
            fputcsv($out, array_map([__CLASS__, 'csv_cell'], [
                $nr,
                BW_Credits_Bookings_MVP::booking_user_label($b),
                (string) ($b['user_email'] ?? ''),
                mysql2date('d.m.Y H:i', $b['created_at']),
                $labels[$b['status']] ?? $b['status'],
            ]));
        }

        fclose($out);
        exit;
    }

    /**
     * Display names come from the user. Spreadsheet programs evaluate
     * cells starting with = + - @ as a formula — hence a leading apostrophe.
     */
    private static function csv_cell($value): string {
        $value = (string) $value;
        if ($value !== '' && strpos("=+-@\t\r", $value[0]) !== false) {
            return "'" . $value;
        }
        return $value;
    }

    /* ---------------------------------------------------------
     * Feedback after an action
     * --------------------------------------------------------- */

    public static function show_notice() {
        if (empty($_GET['bw_notice'])) return;

        $raw = sanitize_text_field(wp_unslash($_GET['bw_notice']));
        if (strpos($raw, 'err:') === 0) {
            $class = 'notice-error';
            $msg   = substr($raw, 4);
        } else {
            $class = 'notice-success';
            $msg   = substr($raw, 3);
        }

        printf(
            '<div class="notice %s is-dismissible"><p>%s</p></div>',
            esc_attr($class),
            esc_html($msg)
        );
    }
}

BW_Metaboxes::init();
