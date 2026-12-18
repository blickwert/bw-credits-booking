<?php
/**
 * Plugin Name: BW Credits + Bookings (MVP)
 * Description: WooCommerce credits (1 credit = 1 row) + course_slot bookings table with capacity, FIFO expiry, cancel policy. Includes safe frontend book/cancel buttons (REST + nonce).
 * Version: 0.65.0
 * Author: Blickwert
 * Text Domain: bw-credits-booking
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) exit;

define('BW_CREDITS_BOOKING_FILE', __FILE__);
define('BW_CREDITS_BOOKING_VERSION', '0.65.0');

require_once plugin_dir_path(__FILE__) . 'includes/text.php';
require_once plugin_dir_path(__FILE__) . 'includes/settings.php';
require_once plugin_dir_path(__FILE__) . 'includes/wpml-terms.php';
require_once plugin_dir_path(__FILE__) . 'includes/admin.php';
require_once plugin_dir_path(__FILE__) . 'includes/product-features.php';
require_once plugin_dir_path(__FILE__) . 'includes/product-pricing.php';
require_once plugin_dir_path(__FILE__) . 'includes/metaboxes.php';
require_once plugin_dir_path(__FILE__) . 'includes/session-fields.php';
require_once plugin_dir_path(__FILE__) . 'includes/admin-pages.php';
require_once plugin_dir_path(__FILE__) . 'includes/time-zone.php';
require_once plugin_dir_path(__FILE__) . 'includes/calendar-file.php';
require_once plugin_dir_path(__FILE__) . 'includes/emails.php';
require_once plugin_dir_path(__FILE__) . 'includes/email-language.php';
require_once plugin_dir_path(__FILE__) . 'includes/templates.php';
require_once plugin_dir_path(__FILE__) . 'includes/course-list.php';
require_once plugin_dir_path(__FILE__) . 'includes/course-info.php';
require_once plugin_dir_path(__FILE__) . 'includes/views/access.php';
require_once plugin_dir_path(__FILE__) . 'includes/views/credits.php';
require_once plugin_dir_path(__FILE__) . 'includes/views/overview.php';
require_once plugin_dir_path(__FILE__) . 'includes/credit-checkout.php';
require_once plugin_dir_path(__FILE__) . 'includes/purchase-limit.php';
require_once plugin_dir_path(__FILE__) . 'includes/newsletter.php';
require_once plugin_dir_path(__FILE__) . 'includes/lifecycle.php';
require_once plugin_dir_path(__FILE__) . 'includes/lazy-views.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes.php';
require_once plugin_dir_path(__FILE__) . 'includes/membership.php';
require_once plugin_dir_path(__FILE__) . 'includes/updater.php';

class BW_Credits_Bookings_MVP {
    const CREDITS_TABLE      = 'bwallet_credits';
    const BOOKINGS_TABLE     = 'bwallet_bookings';
    const OPT_CUTOFF_HOURS   = 'bw_booking_cancel_cutoff_hours';

    // Meta keys on course_slot posts
    const META_START_DT      = 'start_datetime';
    const META_CAPACITY      = 'capacity';
    const META_BOOKED_CNT    = 'booked_count';

    // Product meta keys
    const PM_CREDIT_AMOUNT   = '_bw_credit_amount';
    const PM_VALID_DAYS      = '_bw_credit_valid_days';
    const PM_CREDIT_SOURCE   = '_bw_credit_source';

    const DB_VERSION         = 4;

    // 'manual' = credited by the admin (cash payment, goodwill, correction)
    const CREDIT_SOURCES     = ['purchase', 'membership', 'manual'];

    public static function init() {
        register_activation_hook(__FILE__, [__CLASS__, 'activate']);
        register_deactivation_hook(__FILE__, [__CLASS__, 'deactivate']);
        add_action('plugins_loaded', [__CLASS__, 'maybe_migrate']);

        add_action('woocommerce_order_status_completed', [__CLASS__, 'handle_order_completed'], 10, 1);

        // Refunding/cancelling the order revokes any not-yet-used credits
        add_action('woocommerce_order_status_refunded',  [__CLASS__, 'handle_order_reversed'], 10, 1);
        add_action('woocommerce_order_status_cancelled', [__CLASS__, 'handle_order_reversed'], 10, 1);

        // Credit-balance note in WooCommerce's own "order completed" email
        add_action('woocommerce_email_order_details', [__CLASS__, 'inject_credits_into_order_email'], 20, 4);

        // My Account instead of wp-login.php as the login target, with a return to the session
        add_filter('woocommerce_login_redirect', [__CLASS__, 'filter_login_redirect'], 10, 2);

        // Bookings in the WooCommerce account dashboard
        add_action('woocommerce_account_dashboard', [__CLASS__, 'render_account_dashboard'], 20);
        add_action('rest_api_init', [__CLASS__, 'register_rest_routes']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'register_frontend_assets']);
        add_action('wp_ajax_bw_refresh_nonce', [__CLASS__, 'ajax_refresh_nonce']);

        // Frontend shortcodes are registered centrally in includes/shortcodes.php

        // Demo/test helpers
        add_shortcode('bw_demo_book_slot', [__CLASS__, 'sc_demo_book_slot']);
        add_shortcode('bw_demo_cancel_booking', [__CLASS__, 'sc_demo_cancel_booking']);
    }

    public static function activate() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $credits  = $wpdb->prefix . self::CREDITS_TABLE;
        $bookings = $wpdb->prefix . self::BOOKINGS_TABLE;

        // Credits table: 1 credit = 1 row
        $sql1 = "CREATE TABLE {$credits} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT(20) UNSIGNED NOT NULL,
            order_id BIGINT(20) UNSIGNED NULL,
            order_item_id BIGINT(20) UNSIGNED NULL,
            product_id BIGINT(20) UNSIGNED NULL,
            expires_at DATETIME NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'available',
            source VARCHAR(20) NOT NULL DEFAULT 'purchase',
            booking_id BIGINT(20) UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_status_expires (user_id, status, expires_at),
            KEY user_status (user_id, status),
            KEY booking_id (booking_id),
            KEY order_item (order_item_id),
            KEY order_id (order_id)
        ) {$charset_collate};";

        // Bookings table
        $sql2 = "CREATE TABLE {$bookings} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT(20) UNSIGNED NOT NULL,
            slot_id BIGINT(20) UNSIGNED NOT NULL,
            order_id BIGINT(20) UNSIGNED NULL,
            order_item_id BIGINT(20) UNSIGNED NULL,
            credit_id BIGINT(20) UNSIGNED NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'pending',
            is_active TINYINT(1) NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            cancelled_at DATETIME NULL,
            reminded_at DATETIME NULL,
            access_sent_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_active_user_slot (user_id, slot_id, is_active),
            KEY slot_active (slot_id, is_active),
            KEY user_active (user_id, is_active),
            KEY credit_id (credit_id),
            KEY status (status)
        ) {$charset_collate};";

        dbDelta($sql1);
        dbDelta($sql2);

        if (get_option(self::OPT_CUTOFF_HOURS) === false) {
            add_option(self::OPT_CUTOFF_HOURS, 24);
        }

        update_option('bw_db_version', self::DB_VERSION);
    }

    public static function deactivate() {
        BW_Emails::unschedule_cron();
    }

    // Runs the DB migration when the plugin is updated (without deactivation)
    public static function maybe_migrate() {
        $installed = (int) get_option('bw_db_version', 1);
        if ($installed >= self::DB_VERSION) return;

        self::activate();

        if ($installed < 3) {
            global $wpdb;
            $bookings = $wpdb->prefix . self::BOOKINGS_TABLE;
            // is_active=0 collides in the unique index as soon as the same
            // slot is cancelled a second time — NULL allows any number of rows
            $wpdb->query("UPDATE {$bookings} SET is_active = NULL WHERE is_active = 0");
        }

        if ($installed < 4) {
            global $wpdb;
            $bookings = $wpdb->prefix . self::BOOKINGS_TABLE;
            // dbDelta() reliably applies ADD COLUMN/ADD INDEX to existing
            // columns, but not NOT NULL -> NULL — on sites installed before
            // the switch in version 3, is_active therefore stayed NOT NULL,
            // and a written NULL was silently converted to 0 by MySQL in
            // non-strict mode, triggering the same unique-index conflict
            // again. Hence this explicit statement instead of dbDelta().
            $wpdb->query("ALTER TABLE {$bookings} MODIFY is_active TINYINT(1) NULL DEFAULT 1");
            $wpdb->query("UPDATE {$bookings} SET is_active = NULL WHERE is_active = 0");
        }
    }

    /* -------------------------
     * Frontend assets
     * ------------------------- */

    /**
     * Only registers the assets — the actual enqueue happens in the
     * shortcode itself. Page builders (Elementor, Oxygen, …) store their
     * content outside of post_content, so detecting shortcodes by
     * inspecting the content isn't reliable.
     */
    public static function register_frontend_assets() {
        $handle = 'bw-bwallet-frontend';

        wp_register_script(
            $handle,
            plugin_dir_url(__FILE__) . 'assets/bwallet-frontend.js',
            [], BW_CREDITS_BOOKING_VERSION, true
        );

        wp_register_style(
            $handle,
            plugin_dir_url(__FILE__) . 'assets/bwallet-frontend.css',
            [], BW_CREDITS_BOOKING_VERSION
        );

        wp_localize_script($handle, 'BW_BWALLET', [
            'restUrl'        => esc_url_raw(rest_url('bw-credits/v1/')),
            'ajaxUrl'        => esc_url_raw(admin_url('admin-ajax.php')),
            'nonce'          => wp_create_nonce('wp_rest'),
            'availabilityCap' => BW_Settings::get_availability_cap(),
            'i18n'           => [
                'booked'           => __('Booked', 'bw-credits-booking'),
                'cancelled'        => __('Cancelled', 'bw-credits-booking'),
                'bookingIdMissing' => __('booking_id missing (button needs data-booking-id)', 'bw-credits-booking'),
                'cancel'           => __('Cancel', 'bw-credits-booking'),
                /* translators: %s: time of day in the visitor's own time zone */
                'yourTime'         => __('%s your time', 'bw-credits-booking'),
                'yourTimeTitle'    => __('Your local time', 'bw-credits-booking'),
                'book'             => __('Book', 'bw-credits-booking'),
                /* translators: %d: HTTP status code */
                'requestFailed'    => __('Request failed (%d)', 'bw-credits-booking'),
            ],
        ]);
    }

    public static function ensure_assets() {
        wp_enqueue_script('bw-bwallet-frontend');
        wp_enqueue_style('bw-bwallet-frontend');
    }

    /**
     * Delivers a fresh REST nonce. Needed because a nonce embedded in
     * cached HTML can expire — admin-ajax is never cached.
     */
    public static function ajax_refresh_nonce() {
        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'not logged in'], 401);
        }
        wp_send_json_success(['nonce' => wp_create_nonce('wp_rest')]);
    }

    /* -------------------------
     * Woo: Order -> Credits
     * ------------------------- */

    /**
     * Product meta:
     *  - _bw_credit_amount (int)
     *  - _bw_credit_valid_days (int; 0/empty = unlimited)
     */
    public static function handle_order_completed($order_id) {
        if (!class_exists('WC_Order')) return;

        $order = wc_get_order($order_id);
        if (!$order) return;

        $user_id = (int) $order->get_user_id();
        if ($user_id <= 0) return;

        if ($order->get_meta('_bw_credits_processed') === 'yes') {
            return;
        }

        foreach ($order->get_items() as $item_id => $item) {
            $product_id = (int) $item->get_product_id();
            if ($product_id <= 0) continue;

            $credit_amount = (int) get_post_meta($product_id, self::PM_CREDIT_AMOUNT, true);
            $valid_days    = (int) get_post_meta($product_id, self::PM_VALID_DAYS, true);
            $credit_source = get_post_meta($product_id, self::PM_CREDIT_SOURCE, true) ?: 'purchase';

            if ($credit_amount <= 0) continue;

            $expires_at = null;
            if ($valid_days > 0) {
                $dt = new DateTime('now', wp_timezone());
                $dt->modify('+' . $valid_days . ' days');
                $expires_at = $dt->format('Y-m-d H:i:s');
            }

            self::add_credit_units([
                'user_id'       => $user_id,
                'order_id'      => (int) $order_id,
                'order_item_id' => (int) $item_id,
                'product_id'    => $product_id,
                'expires_at'    => $expires_at,
                'amount'        => $credit_amount,
                'source'        => $credit_source,
            ]);
        }

        $order->update_meta_data('_bw_credits_processed', 'yes');
        $order->save();
    }

    /** Sum of the credits this order's line items resolve to. */
    private static function sum_credit_amount(WC_Order $order): int {
        $total = 0;

        foreach ($order->get_items() as $item) {
            $product_id = (int) $item->get_product_id();
            if ($product_id <= 0) continue;

            $amount = (int) get_post_meta($product_id, self::PM_CREDIT_AMOUNT, true);
            if ($amount > 0) $total += $amount;
        }

        return $total;
    }

    /**
     * Inserts a credit-balance note into WooCommerce's own "order
     * completed" email — no interference with Woo mail templates, the
     * hook exists exactly for this. Only applies to the customer email,
     * not the admin copy, and only if the order contained credits. The
     * amount is recalculated from the order's line items rather than
     * stored — so it stays correct even if Woo resends the email later.
     */
    public static function inject_credits_into_order_email($order, $sent_to_admin, $plain_text, $email) {
        if ($sent_to_admin || !$order instanceof WC_Order) return;
        if (!$email || $email->id !== 'customer_completed_order') return;

        $user_id = (int) $order->get_user_id();
        if ($user_id <= 0) return;

        $added = self::sum_credit_amount($order);
        if ($added <= 0) return;

        $vars = [
            'credits_added'     => $added,
            'credits_remaining' => self::get_available_credits($user_id),
            'account_link'      => self::my_account_url(),
        ];

        if ($plain_text) {
            echo "\n\n" . bw_text('order_email.heading') . "\n"
               . bw_text('order_email.body', $vars) . "\n\n";
            return;
        }

        $body = nl2br(esc_html(bw_text('order_email.body', $vars)));

        // Make the account link clickable again after escaping
        $link = $vars['account_link'];
        if ($link !== '' && filter_var($link, FILTER_VALIDATE_URL)) {
            $body = str_replace(
                esc_html($link),
                '<a href="' . esc_url($link) . '">' . esc_html($link) . '</a>',
                $body
            );
        }

        echo '<h2>' . esc_html(bw_text('order_email.heading')) . '</h2>';
        echo '<p>' . $body . '</p>';
    }

    /**
     * Order refunded or cancelled — revoke any still-available credits
     * from it. Already-used ones are left untouched, since they're tied
     * to a booking; that booking is cancelled separately if needed.
     */
    public static function handle_order_reversed($order_id) {
        self::revoke_order_credits((int) $order_id);
    }

    public static function revoke_order_credits(int $order_id): int {
        global $wpdb;
        $table = $wpdb->prefix . self::CREDITS_TABLE;

        return (int) $wpdb->query($wpdb->prepare(
            "UPDATE {$table}
             SET status = 'expired'
             WHERE order_id = %d AND status = 'available'",
            $order_id
        ));
    }

    private static function add_credit_units(array $args) {
        global $wpdb;
        $table = $wpdb->prefix . self::CREDITS_TABLE;

        $user_id       = (int) ($args['user_id'] ?? 0);
        $order_id      = isset($args['order_id']) ? (int) $args['order_id'] : null;
        $order_item_id = isset($args['order_item_id']) ? (int) $args['order_item_id'] : null;
        $product_id    = isset($args['product_id']) ? (int) $args['product_id'] : null;
        $expires_at    = $args['expires_at'] ?? null;
        $amount        = (int) ($args['amount'] ?? 0);
        $source        = in_array($args['source'] ?? '', self::CREDIT_SOURCES, true)
                         ? $args['source']
                         : 'purchase';

        if ($user_id <= 0 || $amount <= 0) return false;

        for ($i=0; $i<$amount; $i++) {
            $wpdb->insert($table, [
                'user_id'       => $user_id,
                'order_id'      => $order_id,
                'order_item_id' => $order_item_id,
                'product_id'    => $product_id,
                'expires_at'    => $expires_at,
                'status'        => 'available',
                'source'        => $source,
                'booking_id'    => null,
            ], ['%d','%d','%d','%d','%s','%s','%s','%s']);
        }
        return true;
    }

    /* -------------------------
     * Credits: balance + consume/refund
     * ------------------------- */

    /**
     * Name of a booking's customer for admin lists. The bookings stay when an account is deleted, then there is
     * no name any more: "Deleted user #17".
     */
    public static function booking_user_label(array $booking): string {
        $name = trim((string) ($booking['display_name'] ?? ''));
        if ($name !== '') return $name;
        /* translators: %d: former user ID */
        return sprintf(__('Deleted user #%d', 'bw-credits-booking'), (int) ($booking['user_id'] ?? 0));
    }

    public static function get_available_credits(int $user_id): int {
        global $wpdb;
        $table = $wpdb->prefix . self::CREDITS_TABLE;
        $now = (new DateTime('now', wp_timezone()))->format('Y-m-d H:i:s');

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table}
             WHERE user_id = %d
               AND status = 'available'
               AND (expires_at IS NULL OR expires_at > %s)",
            $user_id, $now
        ));
    }

    /**
     * A user's credits, including origin and booking reference.
     */
    public static function get_user_credits(int $user_id, int $limit = 200): array {
        global $wpdb;
        $table = $wpdb->prefix . self::CREDITS_TABLE;
        $limit = max(1, min(500, $limit));

        return (array) $wpdb->get_results($wpdb->prepare(
            "SELECT id, order_id, product_id, expires_at, status, source, booking_id, created_at
             FROM {$table}
             WHERE user_id = %d
             ORDER BY created_at DESC, id DESC
             LIMIT %d",
            $user_id, $limit
        ), ARRAY_A);
    }

    /**
     * Counts credits by status. 'available' takes the expiry date into
     * account; expired-but-not-yet-relabeled rows count as 'expired'.
     */
    public static function get_credit_summary(int $user_id): array {
        global $wpdb;
        $table = $wpdb->prefix . self::CREDITS_TABLE;
        $now   = (new DateTime('now', wp_timezone()))->format('Y-m-d H:i:s');

        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT
                SUM(status = 'available' AND (expires_at IS NULL OR expires_at > %s)) AS available,
                SUM(status = 'available' AND expires_at IS NOT NULL AND expires_at <= %s) AS lapsed,
                SUM(status = 'used')     AS used,
                SUM(status = 'expired')  AS expired,
                COUNT(*)                 AS total
             FROM {$table}
             WHERE user_id = %d",
            $now, $now, $user_id
        ), ARRAY_A);

        return [
            'available' => (int) ($row['available'] ?? 0),
            'used'      => (int) ($row['used'] ?? 0),
            'expired'   => (int) ($row['expired'] ?? 0) + (int) ($row['lapsed'] ?? 0),
            'total'     => (int) ($row['total'] ?? 0),
        ];
    }

    /**
     * Manual credit grant by the admin.
     */
    public static function grant_credits(int $user_id, int $amount, ?string $expires_at = null, string $source = 'manual') {
        if (!get_userdata($user_id)) {
            return new WP_Error('bw_user_invalid', __('User not found.', 'bw-credits-booking'));
        }
        if ($amount < 1 || $amount > 500) {
            return new WP_Error('bw_amount_invalid', __('Amount must be between 1 and 500.', 'bw-credits-booking'));
        }

        $ok = self::add_credit_units([
            'user_id'    => $user_id,
            'amount'     => $amount,
            'expires_at' => $expires_at ?: null,
            'source'     => $source,
        ]);

        return $ok ? true : new WP_Error('bw_grant_failed', __('Credit grant failed.', 'bw-credits-booking'));
    }

    /**
     * Revokes a single available credit. Used credits are left untouched
     * — they're tied to a booking.
     */
    public static function revoke_credit(int $credit_id, int $user_id) {
        global $wpdb;
        $table = $wpdb->prefix . self::CREDITS_TABLE;

        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$table}
             SET status = 'expired'
             WHERE id = %d AND user_id = %d AND status = 'available'",
            $credit_id, $user_id
        ));

        if ($updated !== 1) {
            return new WP_Error('bw_revoke_failed', __('Credit not found or already used.', 'bw-credits-booking'));
        }

        return true;
    }

    /**
     * Atomically consume 1 credit for booking_id (FIFO by expiry, unlimited last).
     * Must be called inside an open SQL transaction.
     */
    private static function consume_one_credit(int $user_id, int $booking_id) {
        global $wpdb;
        $table = $wpdb->prefix . self::CREDITS_TABLE;

        $now = (new DateTime('now', wp_timezone()))->format('Y-m-d H:i:s');

        $credit_id = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table}
             WHERE user_id = %d
               AND status = 'available'
               AND (expires_at IS NULL OR expires_at > %s)
             ORDER BY (expires_at IS NULL) ASC, expires_at ASC, id ASC
             LIMIT 1
             FOR UPDATE",
            $user_id, $now
        ));

        if ($credit_id <= 0) {
            return new WP_Error('bw_no_credits', bw_text('error.no_credits'));
        }

        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$table}
             SET status='used', booking_id=%d
             WHERE id=%d AND status='available'",
            $booking_id, $credit_id
        ));

        if ($updated !== 1) {
            return new WP_Error('bw_race_credit', bw_text('error.retry'));
        }

        return $credit_id;
    }

    private static function refund_credit_by_booking(int $user_id, int $booking_id) {
        global $wpdb;
        $table = $wpdb->prefix . self::CREDITS_TABLE;

        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$table}
             SET status='available', booking_id=NULL
             WHERE user_id=%d AND booking_id=%d AND status='used'",
            $user_id, $booking_id
        ));

        if ($updated !== 1) {
            return new WP_Error('bw_no_credit_for_booking', bw_text('error.generic'));
        }

        return true;
    }

    /* -------------------------
     * Slots: capacity + booked_count (system-owned)
     * ------------------------- */

    private static function get_slot_capacity(int $slot_id): int {
        $raw = get_post_meta($slot_id, self::META_CAPACITY, true);
        if ($raw === '' || $raw === null) {
            return BW_Settings::get_default_capacity();
        }
        return max(0, (int) $raw);
    }

    public static function get_slot_start_datetime(int $slot_id): ?DateTime {
        $raw = get_post_meta($slot_id, self::META_START_DT, true);
        if (!$raw) return null;

        $tz = wp_timezone();

        // ACF return_format is Y-m-d H:i:s — try that first
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $raw, $tz);
        if ($dt instanceof DateTime) return $dt;

        $dt = DateTime::createFromFormat('Y-m-d H:i', $raw, $tz);
        if ($dt instanceof DateTime) return $dt;

        try {
            return new DateTime($raw, $tz);
        } catch (Exception $e) {
            return null;
        }
    }

    private static function ensure_booked_count_exists(int $slot_id) {
        $val = get_post_meta($slot_id, self::META_BOOKED_CNT, true);
        if ($val === '' || $val === null) {
            update_post_meta($slot_id, self::META_BOOKED_CNT, 0);
        }
    }

    /**
     * Try to increment booked_count if below capacity (row-level locking via postmeta).
     * Must be called inside a transaction.
     */
    private static function try_increment_booked_count(int $slot_id, int $capacity): bool {
        global $wpdb;
        $pm = $wpdb->postmeta;

        self::ensure_booked_count_exists($slot_id);

        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT meta_id, meta_value
             FROM {$pm}
             WHERE post_id=%d AND meta_key=%s
             LIMIT 1
             FOR UPDATE",
            $slot_id, self::META_BOOKED_CNT
        ), ARRAY_A);

        if (!$row) return false;

        $current = (int) $row['meta_value'];
        if ($capacity > 0 && $current >= $capacity) {
            return false;
        }

        $new = $current + 1;

        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$pm}
             SET meta_value=%s
             WHERE meta_id=%d",
            (string)$new, (int)$row['meta_id']
        ));

        if ($updated === 1) {
            wp_cache_delete($slot_id, 'post_meta');
        }

        return $updated === 1;
    }

    /**
     * Decrement booked_count if > 0. Must be called inside a transaction.
     */
    private static function decrement_booked_count(int $slot_id): bool {
        global $wpdb;
        $pm = $wpdb->postmeta;

        self::ensure_booked_count_exists($slot_id);

        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT meta_id, meta_value
             FROM {$pm}
             WHERE post_id=%d AND meta_key=%s
             LIMIT 1
             FOR UPDATE",
            $slot_id, self::META_BOOKED_CNT
        ), ARRAY_A);

        if (!$row) return false;

        $current = (int) $row['meta_value'];
        $new = max(0, $current - 1);

        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$pm}
             SET meta_value=%s
             WHERE meta_id=%d",
            (string)$new, (int)$row['meta_id']
        ));

        if ($updated === 1) {
            wp_cache_delete($slot_id, 'post_meta');
        }

        return $updated === 1;
    }

    /* -------------------------
     * Bookings: create/cancel
     * ------------------------- */

    public static function book_slot(int $user_id, int $slot_id) {
        return self::create_booking($user_id, $slot_id, true, true);
    }

    /**
     * Booking made by the admin (walk-in). May also enroll into sessions
     * that have already started, optionally without deducting a credit
     * as a free spot.
     */
    public static function admin_book_slot(int $user_id, int $slot_id, bool $consume_credit = true) {
        if (!get_userdata($user_id)) {
            return new WP_Error('bw_user_invalid', __('User not found.', 'bw-credits-booking'));
        }
        return self::create_booking($user_id, $slot_id, $consume_credit, false);
    }

    private static function create_booking(int $user_id, int $slot_id, bool $consume_credit, bool $enforce_future) {
        global $wpdb;

        if ($user_id <= 0 || $slot_id <= 0) {
            return new WP_Error('bw_invalid', bw_text('error.generic'));
        }

        $post = get_post($slot_id);
        if (!$post || $post->post_status !== 'publish') {
            return new WP_Error('bw_slot_invalid', bw_text('error.slot_invalid'));
        }

        $capacity = self::get_slot_capacity($slot_id);
        if ($capacity <= 0) {
            return new WP_Error('bw_capacity_missing', bw_text('error.capacity_missing'));
        }

        if ($enforce_future) {
            $start = self::get_slot_start_datetime($slot_id);
            if ($start && $start <= new DateTime('now', wp_timezone())) {
                return new WP_Error('bw_slot_past', bw_text('error.slot_past'));
            }
            if (self::booking_closed($start)) {
                return new WP_Error('bw_booking_closed', bw_text('error.booking_closed'));
            }
        }

        $bookings_table = $wpdb->prefix . self::BOOKINGS_TABLE;

        $wpdb->query('START TRANSACTION');

        // prevent double active booking (unique index also protects)
        $existing = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$bookings_table}
             WHERE user_id=%d AND slot_id=%d AND is_active=1
             LIMIT 1
             FOR UPDATE",
            $user_id, $slot_id
        ));
        if ($existing > 0) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_already_booked', bw_text('error.already_booked'));
        }

        // capacity + increment booked_count atomically
        $ok = self::try_increment_booked_count($slot_id, $capacity);
        if (!$ok) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_full', bw_text('error.full'));
        }

        // insert booking pending
        $inserted = $wpdb->query($wpdb->prepare(
            "INSERT INTO {$bookings_table}
                (user_id, slot_id, status, is_active, created_at)
             VALUES
                (%d, %d, %s, 1, %s)",
            $user_id, $slot_id, 'pending',
            (new DateTime('now', wp_timezone()))->format('Y-m-d H:i:s')
        ));

        if ($inserted !== 1) {
            self::decrement_booked_count($slot_id);
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_booking_insert_failed', bw_text('error.generic'));
        }

        $booking_id = (int) $wpdb->insert_id;

        // consume credit + link to booking — free spots stay without a credit_id
        $credit_id = 0;
        if ($consume_credit) {
            $credit_id = self::consume_one_credit($user_id, $booking_id);
            if (is_wp_error($credit_id)) {
                self::decrement_booked_count($slot_id);
                $wpdb->query($wpdb->prepare("DELETE FROM {$bookings_table} WHERE id=%d", $booking_id));
                $wpdb->query('ROLLBACK');
                return $credit_id;
            }
        }

        // finalize booking
        $updated = $credit_id > 0
            ? $wpdb->query($wpdb->prepare(
                "UPDATE {$bookings_table} SET status=%s, credit_id=%d WHERE id=%d",
                'booked', (int) $credit_id, $booking_id
              ))
            : $wpdb->query($wpdb->prepare(
                "UPDATE {$bookings_table} SET status=%s, credit_id=NULL WHERE id=%d",
                'booked', $booking_id
              ));

        if ($updated !== 1) {
            if ($credit_id > 0) {
                self::refund_credit_by_booking($user_id, $booking_id);
            }
            self::decrement_booked_count($slot_id);
            $wpdb->query($wpdb->prepare("DELETE FROM {$bookings_table} WHERE id=%d", $booking_id));
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_booking_finalize_failed', bw_text('error.generic'));
        }

        $wpdb->query('COMMIT');

        // After the commit — recipients must not see an open transaction
        do_action('bw_booking_created', $booking_id, $user_id, $slot_id);

        return [
            'booking_id' => $booking_id,
            'credit_id'  => (int)$credit_id,
            'slot_id'    => $slot_id,
            'status'     => 'booked'
        ];
    }

    public static function cancel_booking(int $user_id, int $booking_id) {
        global $wpdb;

        $bookings_table = $wpdb->prefix . self::BOOKINGS_TABLE;

        if ($user_id <= 0 || $booking_id <= 0) {
            return new WP_Error('bw_invalid', bw_text('error.generic'));
        }

        $cutoff_hours = BW_Settings::get_cancel_cutoff_hours();
        $now = new DateTime('now', wp_timezone());

        $wpdb->query('START TRANSACTION');

        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$bookings_table}
             WHERE id=%d AND user_id=%d
             LIMIT 1
             FOR UPDATE",
            $booking_id, $user_id
        ), ARRAY_A);

        if (!$booking) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_booking_not_found', bw_text('error.booking_not_found'));
        }

        if ((int)$booking['is_active'] !== 1 || $booking['status'] !== 'booked') {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_not_active', bw_text('error.not_active'));
        }

        $slot_id = (int) $booking['slot_id'];

        $start = self::get_slot_start_datetime($slot_id);
        if (!$start) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_slot_time_missing', bw_text('error.slot_time_missing'));
        }

        $cutoff = clone $start;
        $cutoff->modify('-' . max(0, $cutoff_hours) . ' hours');

        if ($now >= $cutoff) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_cutoff_passed', bw_text('error.cutoff_passed'));
        }

        $cancelled_at = $now->format('Y-m-d H:i:s');
        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$bookings_table}
             SET status=%s, is_active=NULL, cancelled_at=%s
             WHERE id=%d",
            'cancelled', $cancelled_at, $booking_id
        ));

        if ($updated !== 1) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_cancel_failed', bw_text('error.generic'));
        }

        $ref = self::refund_credit_by_booking($user_id, $booking_id);
        if (is_wp_error($ref)) {
            $wpdb->query('ROLLBACK');
            return $ref;
        }

        $ok = self::decrement_booked_count($slot_id);
        if (!$ok) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_bookedcount_failed', bw_text('error.generic'));
        }

        $wpdb->query('COMMIT');

        do_action('bw_booking_cancelled', $booking_id, $user_id, $slot_id);

        return [
            'ok' => true,
            'booking_id' => $booking_id,
            'status' => 'cancelled'
        ];
    }

    /**
     * All bookings for a session, incl. user data — for the participant list.
     */
    public static function get_slot_bookings(int $slot_id): array {
        global $wpdb;
        $bookings_table = $wpdb->prefix . self::BOOKINGS_TABLE;

        return (array) $wpdb->get_results($wpdb->prepare(
            "SELECT b.id, b.user_id, b.status, b.is_active, b.credit_id,
                    b.created_at, b.cancelled_at,
                    u.display_name, u.user_email
             FROM {$bookings_table} b
             LEFT JOIN {$wpdb->users} u ON u.ID = b.user_id
             WHERE b.slot_id = %d
             ORDER BY b.created_at ASC",
            $slot_id
        ), ARRAY_A);
    }

    /**
     * Filtered booking list for the admin overview.
     * Returns the rows and the total count for pagination.
     */
    public static function query_bookings(array $args = []): array {
        global $wpdb;
        $bookings_table = $wpdb->prefix . self::BOOKINGS_TABLE;

        $where  = [];
        $params = [];

        if (!empty($args['slot_id'])) {
            $where[]  = 'b.slot_id = %d';
            $params[] = (int) $args['slot_id'];
        }
        if (!empty($args['user_id'])) {
            $where[]  = 'b.user_id = %d';
            $params[] = (int) $args['user_id'];
        }
        if (!empty($args['status'])) {
            $where[]  = 'b.status = %s';
            $params[] = (string) $args['status'];
        }
        if (!empty($args['search'])) {
            $like     = '%' . $wpdb->esc_like((string) $args['search']) . '%';
            $where[]  = '(u.display_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $join      = "FROM {$bookings_table} b LEFT JOIN {$wpdb->users} u ON u.ID = b.user_id";

        $count_sql = "SELECT COUNT(*) {$join} {$where_sql}";
        $total     = (int) $wpdb->get_var($params ? $wpdb->prepare($count_sql, $params) : $count_sql);

        $per_page = max(1, min(200, (int) ($args['per_page'] ?? 30)));
        $page     = max(1, (int) ($args['page'] ?? 1));

        $rows_sql    = "SELECT b.*, u.display_name, u.user_email {$join} {$where_sql}
                        ORDER BY b.created_at DESC LIMIT %d OFFSET %d";
        $rows_params = array_merge($params, [$per_page, ($page - 1) * $per_page]);

        return [
            'rows'     => (array) $wpdb->get_results($wpdb->prepare($rows_sql, $rows_params), ARRAY_A),
            'total'    => $total,
            'page'     => $page,
            'per_page' => $per_page,
        ];
    }

    /**
     * Cancellation by the admin — ignores the cancellation deadline,
     * refunds the credit if one was consumed.
     */
    public static function admin_cancel_booking(int $booking_id) {
        global $wpdb;
        $bookings_table = $wpdb->prefix . self::BOOKINGS_TABLE;

        if ($booking_id <= 0) {
            return new WP_Error('bw_invalid', bw_text('error.generic'));
        }

        $wpdb->query('START TRANSACTION');

        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$bookings_table} WHERE id=%d LIMIT 1 FOR UPDATE",
            $booking_id
        ), ARRAY_A);

        if (!$booking) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_booking_not_found', bw_text('error.booking_not_found'));
        }

        if ((int) $booking['is_active'] !== 1) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_not_active', bw_text('error.not_active'));
        }

        $user_id = (int) $booking['user_id'];
        $slot_id = (int) $booking['slot_id'];

        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$bookings_table}
             SET status=%s, is_active=NULL, cancelled_at=%s
             WHERE id=%d",
            'cancelled',
            (new DateTime('now', wp_timezone()))->format('Y-m-d H:i:s'),
            $booking_id
        ));

        if ($updated !== 1) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_cancel_failed', bw_text('error.generic'));
        }

        // Free spots (admin booking without a credit) have nothing to refund
        if (!empty($booking['credit_id'])) {
            $ref = self::refund_credit_by_booking($user_id, $booking_id);
            if (is_wp_error($ref)) {
                $wpdb->query('ROLLBACK');
                return $ref;
            }
        }

        // A session that was deleted in the meantime has no participant counter any more — the booking can
        // still be cancelled (and its credit refunded).
        if (get_post($slot_id) && !self::decrement_booked_count($slot_id)) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('bw_bookedcount_failed', bw_text('error.generic'));
        }

        $wpdb->query('COMMIT');

        do_action('bw_booking_cancelled', $booking_id, $user_id, $slot_id);

        return true;
    }

    /**
     * Marks a booking as a no-show, or reverts that mark.
     * The spot stays booked and the credit stays consumed — hence
     * is_active=1 and booked_count are left unchanged.
     */
    public static function set_no_show(int $booking_id, bool $no_show) {
        global $wpdb;
        $bookings_table = $wpdb->prefix . self::BOOKINGS_TABLE;

        $to   = $no_show ? 'no_show' : 'booked';
        $from = $no_show ? 'booked'  : 'no_show';

        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$bookings_table}
             SET status=%s
             WHERE id=%d AND status=%s AND is_active=1",
            $to, $booking_id, $from
        ));

        if ($updated !== 1) {
            return new WP_Error('bw_no_show_failed', __('Status could not be changed.', 'bw-credits-booking'));
        }

        return true;
    }

    public static function get_my_bookings(int $user_id, int $limit = 50): array {
        global $wpdb;
        $bookings_table = $wpdb->prefix . self::BOOKINGS_TABLE;

        $limit = max(1, min(200, $limit));

        return (array) $wpdb->get_results($wpdb->prepare(
            "SELECT id, slot_id, status, is_active, credit_id, created_at, cancelled_at
             FROM {$bookings_table}
             WHERE user_id=%d
             ORDER BY created_at DESC
             LIMIT %d",
            $user_id, $limit
        ), ARRAY_A);
    }

    /* -------------------------
     * REST API
     * ------------------------- */

    public static function register_rest_routes() {
        register_rest_route('bw-credits/v1', '/balance', [
            'methods' => 'GET',
            'permission_callback' => function() { return is_user_logged_in(); },
            'callback' => function() {
                $uid = get_current_user_id();
                return [
                    'user_id'   => $uid,
                    'available' => self::get_available_credits($uid),
                ];
            }
        ]);

        register_rest_route('bw-credits/v1', '/book', [
            'methods' => 'POST',
            'permission_callback' => function() { return is_user_logged_in(); },
            'callback' => function(WP_REST_Request $req) {
                $uid = get_current_user_id();
                $slot_id = (int) $req->get_param('slot_id');
                $res = self::book_slot($uid, $slot_id);
                if (is_wp_error($res)) {
                    return new WP_REST_Response(['error' => $res->get_error_message()], 400);
                }
                return $res;
            }
        ]);

        register_rest_route('bw-credits/v1', '/cancel', [
            'methods' => 'POST',
            'permission_callback' => function() { return is_user_logged_in(); },
            'callback' => function(WP_REST_Request $req) {
                $uid = get_current_user_id();
                $booking_id = (int) $req->get_param('booking_id');
                $res = self::cancel_booking($uid, $booking_id);
                if (is_wp_error($res)) {
                    return new WP_REST_Response(['error' => $res->get_error_message()], 400);
                }
                return $res;
            }
        ]);

        register_rest_route('bw-credits/v1', '/my-bookings', [
            'methods' => 'GET',
            'permission_callback' => function() { return is_user_logged_in(); },
            'callback' => function(WP_REST_Request $req) {
                $uid = get_current_user_id();
                $limit = (int) $req->get_param('limit');
                return [
                    'user_id'  => $uid,
                    'bookings' => self::get_my_bookings($uid, $limit ?: 50),
                ];
            }
        ]);
    }

    /* -------------------------
     * Shortcodes
     * ------------------------- */

    public static function status_labels(): array {
        return [
            'booked'    => bw_text('bookings.status.booked'),
            'cancelled' => bw_text('bookings.status.cancelled'),
            'pending'   => bw_text('bookings.status.pending'),
            'no_show'   => bw_text('bookings.status.no_show'),
        ];
    }

    // Display balance (block)
    /**
     * [bw_credits_user_balance] — credit balance as a number or a paragraph.
     * Merges the former bw_balance_inline and bw_credits_balance.
     */
    public static function sc_balance($atts = []) {
        $atts = shortcode_atts([
            'mode'       => 'always',      // always | empty_only
            'format'     => 'inline',      // inline | block
            'label'      => '',   // empty = text from the catalogue
            'empty_text' => '',
            'empty_link' => '',
            'logged_out' => '',
        ], $atts, 'bw_credits_user_balance');

        if (!is_user_logged_in()) {
            return $atts['logged_out'] !== '' ? esc_html($atts['logged_out']) : '';
        }

        // A targeted note during a credit purchase instead of an
        // ever-present counter — only visible while a credit product is
        // in the cart, e.g. on the cart/checkout page.
        if (!self::cart_has_credit_product()) {
            return '';
        }

        $atts['label']      = $atts['label']      !== '' ? $atts['label']      : bw_text('balance.label');
        $atts['empty_text'] = $atts['empty_text'] !== '' ? $atts['empty_text'] : bw_text('balance.empty');
        $atts['empty_link'] = $atts['empty_link'] !== '' ? $atts['empty_link'] : bw_text('booking.link.topup');

        $user_id   = get_current_user_id();
        $available = self::get_available_credits($user_id);

        if ($atts['mode'] === 'empty_only') {
            // Anyone who never had a credit balance should be steered
            // toward the shop instead of a note about an empty balance.
            // total counts every credit ever granted — including manual
            // grants from welcome promotions.
            $summary = self::get_credit_summary($user_id);
            if ($summary['total'] < 1) return '';
        }

        self::ensure_assets();

        // data-bw-balance is updated by the JS after booking and cancelling
        $number = '<span data-bw-balance>' . esc_html($available) . '</span>';

        if ($atts['mode'] !== 'empty_only') {
            ob_start();
            bw_get_template('user_balance/user_balance.php', [
                'variant' => 'simple',
                'format'  => $atts['format'],
                'label'   => $atts['label'],
                'number'  => $number,
            ]);
            return ob_get_clean();
        }

        return self::render_balance_states($atts, $number, $available);
    }

    /**
     * Both states go into the markup — the JS switches between them via
     * data-bw-state. If only the currently-applicable branch were there,
     * the note would only appear after a reload — i.e. not at the exact
     * moment the customer uses up their last credit.
     */
    private static function render_balance_states(array $atts, string $number, int $available): string {
        ob_start();
        bw_get_template('user_balance/user_balance.php', [
            'variant'         => 'states',
            'state'           => $available > 0 ? 'has' : 'empty',
            'label'           => $atts['label'],
            'number'          => $number,
            'empty_text'      => $atts['empty_text'],
            'empty_link_html' => $atts['empty_link'] !== '' ? self::shop_link($atts['empty_link']) : '',
        ]);
        return ob_get_clean();
    }

    /** Is a credit package (with _bw_credit_amount set) in the cart? */
    private static function cart_has_credit_product(): bool {
        if (!function_exists('WC') || !WC()->cart) return false;

        foreach (WC()->cart->get_cart() as $cart_item) {
            $product_id = (int) ($cart_item['product_id'] ?? 0);
            if ($product_id <= 0) continue;

            if ((int) get_post_meta($product_id, self::PM_CREDIT_AMOUNT, true) > 0) {
                return true;
            }
        }

        return false;
    }

    /** WooCommerce shop page, the sole source for top-up links. */
    public static function shop_url(): string {
        if (!function_exists('wc_get_page_permalink')) return '';

        $url = wc_get_page_permalink('shop');
        return is_string($url) ? $url : '';
    }

    /** Linked note suffix, empty if no shop page is found. */
    private static function shop_link(string $label): string {
        $url = self::shop_url();
        if ($url === '') return '';

        return ' <a href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
    }

    /** WooCommerce My Account page — where customers manage bookings and their credit balance. */
    public static function my_account_url(): string {
        if (!function_exists('wc_get_page_permalink')) return '';

        $url = wc_get_page_permalink('myaccount');
        return is_string($url) ? $url : '';
    }

    /**
     * Login target for visitors who aren't logged in: My Account instead
     * of bare wp-login.php, with a return to the current session after
     * login. Without WooCommerce, wp_login_url() remains as the fallback.
     */
    private static function login_url(): string {
        $current = get_permalink() ?: '';
        $account = self::my_account_url();

        if ($account === '') return wp_login_url($current);
        if ($current === '') return $account;

        return add_query_arg('bw_redirect_to', rawurlencode($current), $account);
    }

    /**
     * Brings customers back, after login, to the page they visited
     * before logging in. WooCommerce doesn't honor redirect_to on its
     * own when logging in via its own My Account page — hence this filter.
     */
    public static function filter_login_redirect($redirect, $user) {
        $target = isset($_REQUEST['bw_redirect_to']) ? esc_url_raw(wp_unslash($_REQUEST['bw_redirect_to'])) : '';
        if ($target === '') return $redirect;

        // Only allow our own domain, no open redirect
        if (wp_parse_url($target, PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST)) {
            return $redirect;
        }

        return $target;
    }

    /**
     * Slot ID from the shortcode, or — if empty — from the current post.
     * This is what makes the shortcodes work on a session's own single
     * page without anyone having to type in the ID.
     */
    public static function resolve_course_id(int $slot_id): int {
        if ($slot_id > 0) return $slot_id;

        $post = get_post();
        if ($post && $post->post_type === BW_Settings::get_slot_post_type()) {
            return (int) $post->ID;
        }

        return 0;
    }

    public static function get_free_spots(int $slot_id): int {
        $capacity = self::get_slot_capacity($slot_id);
        if ($capacity <= 0) return 0;

        $booked = (int) get_post_meta($slot_id, self::META_BOOKED_CNT, true);
        return max(0, $capacity - $booked);
    }

    public static function get_active_booking(int $user_id, int $slot_id): ?array {
        global $wpdb;
        $bookings_table = $wpdb->prefix . self::BOOKINGS_TABLE;

        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT id, status FROM {$bookings_table}
             WHERE user_id = %d AND slot_id = %d AND is_active = 1
             LIMIT 1",
            $user_id, $slot_id
        ), ARRAY_A);

        return $row ?: null;
    }

    /** Whether booking has closed (the window before the start, see Settings → Booking closes). */
    public static function booking_closed(?DateTime $start): bool {
        if (!$start) return false;

        $closes = (clone $start)->modify('-' . BW_Settings::get_booking_close_minutes() . ' minutes');
        return new DateTime('now', wp_timezone()) >= $closes;
    }

    private static function can_cancel_now(?DateTime $start): bool {
        if (!$start) return false;

        $cutoff = (clone $start)->modify('-' . BW_Settings::get_cancel_cutoff_hours() . ' hours');
        return new DateTime('now', wp_timezone()) < $cutoff;
    }

    /**
     * The cancellation rule for a session as a sentence: until when the booking can be cancelled — or, once
     * that moment has passed, that it no longer can. '' without a rule (deadline 0 hours), without a start
     * or for a session that has started.
     */
    public static function cancel_note_text(int $slot_id, bool $booked = true): string {
        $hours = BW_Settings::get_cancel_cutoff_hours();
        $start = self::get_slot_start_datetime($slot_id);
        $now   = new DateTime('now', wp_timezone());
        if ($hours <= 0 || !$start || $start <= $now) return '';

        $deadline = (clone $start)->modify('-' . $hours . ' hours');
        if ($now < $deadline) {
            return bw_text('booking.cancel_until', ['deadline' => BW_Time_Zone::datetime_with_zone($deadline)]);
        }
        return bw_text($booked ? 'booking.cancel_closed' : 'booking.cancel_late_hint', ['hours' => $hours]);
    }

    /** $suffix_html must already be escaped — intended for a link. */
    private static function note(string $text, string $modifier = '', string $suffix_html = ''): string {
        ob_start();
        bw_get_template('course_booking/course_booking.php', [
            'variant'     => 'note',
            'text'        => $text,
            'modifier'    => $modifier,
            'suffix_html' => $suffix_html,
        ]);
        return ob_get_clean();
    }

    /**
     * [bw_slot_action] — a button that books or cancels depending on state.
     * Without slot_id, the current post is used.
     */
    public static function sc_slot_action($atts) {
        $html = self::slot_action_html($atts);
        if ($html === '') return '';

        // The cancellation rule belongs next to the button: before booking, and for a booking that can no longer be cancelled.
        $atts    = (array) $atts;
        $slot_id = self::resolve_course_id((int) (($atts['course_id'] ?? 0) ?: ($atts['slot_id'] ?? 0)));
        if ($slot_id <= 0) return $html;

        $booked = is_user_logged_in() && self::get_active_booking(get_current_user_id(), $slot_id) !== null;
        $info = self::cancel_info_html($html, $slot_id, $booked);
        return $info === '' ? $html : '<div class="bw-slot-actions">' . $html . $info . '</div>';
    }

    /**
     * The cancellation rule as an info icon with a tooltip (hover, focus, tap). Only where it matters: next to the
     * book button (credits available) and for a booking that can no longer be cancelled — no text taking up room
     * for visitors who cannot book anyway.
     */
    private static function cancel_info_html(string $button_html, int $slot_id, bool $booked): string {
        $book_state   = strpos($button_html, 'data-bw-action="book"') !== false;
        $closed_state = $booked && strpos($button_html, 'bw-is-booked') !== false;
        if (!$book_state && !$closed_state) return '';

        $text = self::cancel_note_text($slot_id, $booked);
        if ($text === '') return '';

        return '<span class="bw-info" data-bw-info>'
             . '<button type="button" class="bw-info__btn" aria-expanded="false" aria-label="' . esc_attr(bw_text('booking.cancel_info_label')) . '">i</button>'
             . '<span class="bw-info__tip" role="tooltip">' . esc_html($text) . '</span>'
             . '</span>';
    }

    private static function slot_action_html($atts) {
        $atts = shortcode_atts([
            'course_id'    => 0,
            'slot_id'      => 0,   // old name, still valid
            'label_book'   => '',  // empty = text from the catalogue
            'label_cancel' => '',
            'class'        => 'bw-bwallet-btn',
        ], $atts, 'bw_credits_course_booking');

        // Attribute beats admin override beats translated default
        $atts['label_book']   = $atts['label_book']   !== '' ? $atts['label_book']   : bw_text('booking.button.book');
        $atts['label_cancel'] = $atts['label_cancel'] !== '' ? $atts['label_cancel'] : bw_text('booking.button.cancel');

        $slot_id = self::resolve_course_id((int) ($atts['course_id'] ?: $atts['slot_id']));
        if ($slot_id <= 0) return '';

        self::ensure_assets();

        $start = self::get_slot_start_datetime($slot_id);
        $past  = $start && $start <= new DateTime('now', wp_timezone());

        if (!is_user_logged_in()) {
            if ($past) return self::note(bw_text('booking.note.past'), 'bw-is-past');
            if (self::booking_closed($start)) return self::note(bw_text('booking.note.closed'), 'bw-is-closed');

            return '<p class="bw-slot-note"><a href="' . esc_url(self::login_url()) . '">'
                 . esc_html(bw_text('booking.note.login')) . '</a></p>';
        }

        $user_id = get_current_user_id();
        $booking = self::get_active_booking($user_id, $slot_id);

        // Already booked → cancel, as long as the deadline hasn't passed
        if ($booking) {
            if ($booking['status'] !== 'booked' || !self::can_cancel_now($start)) {
                return self::note(bw_text('booking.note.booked'), 'bw-is-booked');
            }

            return self::action_button([
                'action'     => 'cancel',
                'booking_id' => (int) $booking['id'],
                'slot_id'    => $slot_id,
                'label'      => $atts['label_cancel'],
                'class'      => $atts['class'],
                'labels'     => $atts,
            ]);
        }

        if ($past)                              return self::note(bw_text('booking.note.past'), 'bw-is-past');
        if (self::booking_closed($start))       return self::note(bw_text('booking.note.closed'), 'bw-is-closed');
        if (self::get_free_spots($slot_id) < 1) return self::note(bw_text('booking.note.full'), 'bw-is-full');

        if (self::get_available_credits($user_id) < 1) {
            return self::note(
                bw_text('booking.note.no_credits'),
                'bw-no-credits',
                self::shop_link(bw_text('booking.link.topup'))
            );
        }

        return self::action_button([
            'action'  => 'book',
            'slot_id' => $slot_id,
            'label'   => $atts['label_book'],
            'class'   => $atts['class'],
            'labels'  => $atts,
        ]);
    }

    /** Toggleable button — the JS swaps action and label after the click. */
    private static function action_button(array $args): string {
        ob_start();
        bw_get_template('course_booking/course_booking.php', [
            'variant'      => 'action',
            'action'       => $args['action'],
            'slot_id'      => (int) $args['slot_id'],
            'booking_id'   => !empty($args['booking_id']) ? (int) $args['booking_id'] : null,
            'label'        => $args['label'],
            'label_book'   => $args['labels']['label_book'],
            'label_cancel' => $args['labels']['label_cancel'],
            'class'        => $args['class'],
        ]);
        return ob_get_clean();
    }

    /**
     * [bw_availability] — spots available, visible even without login.
     * Placeholder {free} instead of a printf format, so a malformed
     * shortcode attribute can't trigger an error.
     */
    public static function sc_availability($atts) {
        $atts = shortcode_atts([
            'course_id' => 0,
            'slot_id'   => 0,   // old name, still valid
            'format'    => '',   // empty = text from the catalogue
            'full'      => '',
        ], $atts, 'bw_credits_course_availability');

        $atts['format'] = $atts['format'] !== '' ? $atts['format'] : bw_text('availability.free');
        $atts['full']   = $atts['full']   !== '' ? $atts['full']   : bw_text('availability.full');

        $slot_id = self::resolve_course_id((int) ($atts['course_id'] ?: $atts['slot_id']));
        if ($slot_id <= 0) return '';

        // A session that has started or is over has no spots to show — only the
        // "session is over" note of the booking button remains.
        $start = self::get_slot_start_datetime($slot_id);
        if ($start && $start <= new DateTime('now', wp_timezone())) return '';

        self::ensure_assets();

        $free = self::get_free_spots($slot_id);
        $cap  = BW_Settings::get_availability_cap();
        $parts = explode('{free}', $atts['format'], 2);

        $state = $free <= 0 ? 'full' : (($cap > 0 && $free > $cap) ? 'many' : 'free');

        ob_start();
        bw_get_template('course_availability/course_availability.php', [
            'slot_id'     => $slot_id,
            'free'        => $free,
            'cap'         => $cap,
            'state'       => $state,
            'free_before' => $parts[0],
            'free_after'  => $parts[1] ?? '',
            'more_text'   => bw_text('availability.more_than', ['n' => $cap]),
            'full_text'   => $atts['full'],
        ]);
        return ob_get_clean();
    }

    /** Overview and bookings in the WooCommerce account dashboard. */
    public static function render_account_dashboard() {
        if (!is_user_logged_in()) return;

        echo BW_View_Overview::render([]);

        echo '<h2>' . esc_html(bw_text('overview.heading.courses')) . '</h2>';
        echo self::sc_my_bookings(['limit' => 10]);
    }

    // [bw_my_bookings limit="20"]
    public static function sc_my_bookings($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . esc_html(bw_text('bookings.login_required')) . '</p>';
        }

        self::ensure_assets();

        $atts = shortcode_atts([
            'limit'       => 20,
            'show_access' => 'true',
        ], $atts, 'bw_credits_user_bookings');
        $uid        = get_current_user_id();
        $bookings   = self::get_my_bookings($uid, (int) $atts['limit']);

        if (empty($bookings)) {
            ob_start();
            bw_get_template('user_bookings/user_bookings.php', [
                'items'         => [],
                'empty_message' => bw_text('bookings.empty'),
            ]);
            return ob_get_clean();
        }

        $cutoff_hours = BW_Settings::get_cancel_cutoff_hours();
        $now          = new DateTime('now', wp_timezone());

        $status_labels = self::status_labels();
        $show_access   = filter_var($atts['show_access'], FILTER_VALIDATE_BOOLEAN);

        $items = [];
        foreach ($bookings as $b) {
            $slot_id    = (int) $b['slot_id'];
            $booking_id = (int) $b['id'];
            $status     = $b['status'];
            $is_active  = (int) $b['is_active'] === 1;

            $slot_title = get_the_title($slot_id) ?: 'Slot #' . $slot_id;
            $start_dt   = self::get_slot_start_datetime($slot_id);
            $start_str  = $start_dt ? $start_dt->format('d.m.Y H:i') . ' (' . BW_Time_Zone::site_label() . ')' : '—';

            $can_cancel = false;
            if ($is_active && $status === 'booked' && $start_dt) {
                $cutoff = clone $start_dt;
                $cutoff->modify('-' . $cutoff_hours . ' hours');
                $can_cancel = $now < $cutoff;
            }

            $permalink = get_permalink($slot_id);

            $items[] = [
                'slot_id'      => $slot_id,
                'booking_id'   => $booking_id,
                'status'       => $status,
                'is_active'    => $is_active,
                'slot_title'   => $slot_title,
                'permalink'    => $permalink ?: '',
                'start_str'    => $start_str,
                'status_label' => $status_labels[$status] ?? ucfirst($status),
                'meta_bits'    => array_filter([
                    bw_cs_first_term($slot_id, 'course_type'),
                    bw_cs_first_term($slot_id, 'course_level'),
                    bw_cs_first_term($slot_id, 'course_lang'),
                ]),
                'can_cancel'   => $can_cancel,
                'show_access'  => $show_access,
            ];
        }

        ob_start();
        bw_get_template('user_bookings/user_bookings.php', [
            'items'         => $items,
            'empty_message' => '',
        ]);
        return ob_get_clean();
    }

    // Demo: [bw_demo_book_slot slot_id="123"]
    public static function sc_demo_book_slot($atts) {
        if (!is_user_logged_in()) return '<p>' . esc_html__('Please log in.', 'bw-credits-booking') . '</p>';
        $atts = shortcode_atts(['slot_id' => 0], $atts);
        $slot_id = (int) $atts['slot_id'];
        if ($slot_id <= 0) return '<p>' . esc_html__('slot_id is missing.', 'bw-credits-booking') . '</p>';

        $uid = get_current_user_id();
        $res = self::book_slot($uid, $slot_id);
        if (is_wp_error($res)) {
            return '<p>❌ ' . esc_html($res->get_error_message()) . '</p>';
        }
        return '<p>✅ ' . esc_html__('Booked.', 'bw-credits-booking') . ' booking_id=' . esc_html($res['booking_id']) . ', credit_id=' . esc_html($res['credit_id']) . '</p>';
    }

    // Demo: [bw_demo_cancel_booking booking_id="123"]
    public static function sc_demo_cancel_booking($atts) {
        if (!is_user_logged_in()) return '<p>' . esc_html__('Please log in.', 'bw-credits-booking') . '</p>';
        $atts = shortcode_atts(['booking_id' => 0], $atts);
        $booking_id = (int) $atts['booking_id'];
        if ($booking_id <= 0) return '<p>' . esc_html__('booking_id is missing.', 'bw-credits-booking') . '</p>';

        $uid = get_current_user_id();
        $res = self::cancel_booking($uid, $booking_id);
        if (is_wp_error($res)) {
            return '<p>❌ ' . esc_html($res->get_error_message()) . '</p>';
        }
        return '<p>✅ ' . esc_html__('Cancelled.', 'bw-credits-booking') . ' booking_id=' . esc_html($booking_id) . '</p>';
    }
}

BW_Credits_Bookings_MVP::init();