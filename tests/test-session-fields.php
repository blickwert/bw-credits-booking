<?php
/**
 * Regression test: BW_Session_Fields — session start, duration and the
 * course type image without ACF. Loads the real includes/session-fields.php
 * against a stub WordPress environment.
 */

define('ABSPATH', true);

$GLOBALS['__postmeta'] = [];
$GLOBALS['__termmeta'] = [];
$GLOBALS['__actions']  = [];
$GLOBALS['__acf']      = false;

function add_action($hook, $cb, ...$a) { $GLOBALS['__actions'][$hook][] = $cb; }
function apply_filters($n, $v, ...$a) { return $GLOBALS['__filters'][$n] ?? $v; }
function sanitize_key($t) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $t)); }
function sanitize_text_field($t) { return trim(strip_tags((string) $t)); }
function wp_unslash($v) { return $v; }
function absint($v) { return abs((int) $v); }
function wp_verify_nonce($n, $a) { return $n === 'ok'; }
function current_user_can(...$a) { return true; }
function wp_is_post_revision($id) { return false; }
function get_post_meta($id, $key, $single = false) { return $GLOBALS['__postmeta'][$id][$key] ?? ''; }
function update_post_meta($id, $key, $v) { $GLOBALS['__postmeta'][$id][$key] = $v; }
function delete_post_meta($id, $key) { unset($GLOBALS['__postmeta'][$id][$key]); }
function get_term_meta($id, $key, $single = false) { return $GLOBALS['__termmeta'][$id][$key] ?? ''; }
function update_term_meta($id, $key, $v) { $GLOBALS['__termmeta'][$id][$key] = $v; }
function delete_term_meta($id, $key) { unset($GLOBALS['__termmeta'][$id][$key]); }

class BW_Settings { public static function get_slot_post_type() { return 'course_slot'; } }
class BW_Metaboxes { const NONCE_SAVE = 'bw_slot_meta_save'; }

require __DIR__ . '/../includes/session-fields.php';

$pass = 0; $fail = 0;
function check($label, $cond) {
    global $pass, $fail;
    if ($cond) { $pass++; echo "  ok   $label\n"; } else { $fail++; echo "  FAIL $label\n"; }
}

$slot  = (object) ['post_type' => 'course_slot'];
$other = (object) ['post_type' => 'page'];

// normalize_start
check('normalize_start(): datetime-local value', BW_Session_Fields::normalize_start('2026-12-18T19:30') === '2026-12-18 19:30:00');
check('normalize_start(): ACF format stays', BW_Session_Fields::normalize_start('2026-12-18 07:05:00') === '2026-12-18 07:05:00');
check('normalize_start(): without seconds', BW_Session_Fields::normalize_start('2026-12-18 19:30') === '2026-12-18 19:30:00');
check('normalize_start(): invalid date is empty', BW_Session_Fields::normalize_start('2026-02-30 10:00') === '');
check('normalize_start(): text is empty', BW_Session_Fields::normalize_start('tomorrow') === '');
check('normalize_start(): empty stays empty', BW_Session_Fields::normalize_start('  ') === '');

// active(): ACF absent → on; filter overrides
check('active(): on without ACF', BW_Session_Fields::active() === true);
$GLOBALS['__filters']['bw_session_fields'] = false;
check('active(): filter turns it off', BW_Session_Fields::active() === false);
unset($GLOBALS['__filters']['bw_session_fields']);

// boot() hooks the editing UI only when active
BW_Session_Fields::boot();
check('boot(): meta box and save hooked', !empty($GLOBALS['__actions']['add_meta_boxes']) && !empty($GLOBALS['__actions']['save_post']));
check('boot(): term image fields hooked for course_type and course_level', !empty($GLOBALS['__actions']['edited_course_type']) && !empty($GLOBALS['__actions']['created_course_level']));
check('boot(): REST sync hooked', !empty($GLOBALS['__actions']['rest_after_insert_course_slot']));

// save()
$_POST = ['bw_slot_meta_nonce' => 'ok', 'bw_start_datetime' => '2026-12-18T19:30', 'bw_duration' => '75'];
BW_Session_Fields::save(7, $slot);
check('save(): start stored as Y-m-d H:i:s', ($GLOBALS['__postmeta'][7]['start_datetime'] ?? '') === '2026-12-18 19:30:00');
check('save(): duration stored as minutes', ($GLOBALS['__postmeta'][7]['duration'] ?? 0) === 75);

$_POST = ['bw_slot_meta_nonce' => 'ok', 'bw_start_datetime' => '', 'bw_duration' => '0'];
BW_Session_Fields::save(7, $slot);
check('save(): empty values delete the meta', !isset($GLOBALS['__postmeta'][7]['start_datetime']) && !isset($GLOBALS['__postmeta'][7]['duration']));

$_POST = ['bw_slot_meta_nonce' => 'bad', 'bw_start_datetime' => '2026-12-18T19:30'];
BW_Session_Fields::save(8, $slot);
check('save(): wrong nonce saves nothing', empty($GLOBALS['__postmeta'][8]));

$_POST = ['bw_slot_meta_nonce' => 'ok', 'bw_start_datetime' => '2026-12-18T19:30'];
BW_Session_Fields::save(9, $other);
check('save(): other post types are left alone', empty($GLOBALS['__postmeta'][9]));

$GLOBALS['__postmeta'][10] = ['start_datetime' => '2026-01-01 10:00:00', 'duration' => 60];
$_POST = ['bw_slot_meta_nonce' => 'ok'];
BW_Session_Fields::save(10, $slot);
check('save(): fields missing from the form are kept', $GLOBALS['__postmeta'][10]['start_datetime'] === '2026-01-01 10:00:00' && $GLOBALS['__postmeta'][10]['duration'] === 60);

// save_term()
$_POST = ['bw_term_img' => '230', 'bw_term_img_nonce' => 'ok'];
BW_Session_Fields::save_term(31);
check('save_term(): image id stored as term meta img', ($GLOBALS['__termmeta'][31]['img'] ?? 0) === 230);

$_POST = ['bw_term_img' => '', 'bw_term_img_nonce' => 'ok'];
BW_Session_Fields::save_term(31);
check('save_term(): empty removes the image', !isset($GLOBALS['__termmeta'][31]['img']));

$_POST = ['bw_term_img' => '231'];
BW_Session_Fields::save_term(32);
check('save_term(): without the form field nonce nothing is saved', empty($GLOBALS['__termmeta'][32]));

printf("\n%d/%d checks passed\n", $pass, $pass + $fail);
exit($fail ? 1 : 0);
