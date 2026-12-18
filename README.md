# BW Credits + Bookings

WordPress plugin for yoga studios: WooCommerce credit balances + a course booking system based on `course_slot` posts (with or without ACF).

## What the plugin does

Customers buy credit packages (e.g. a 10-pack) through WooCommerce. Each credit is its own DB row. Booking a course spot consumes credits FIFO (oldest first). Cancellations refund the credit.

## Requirements

| Dependency | Version |
|---|---|
| WordPress | ≥ 6.0 |
| PHP | ≥ 7.4 |
| WooCommerce | ≥ 7.0 |
| Advanced Custom Fields (ACF) *(optional since 0.65.0)* | any |
| Paid Memberships Pro *(optional)* | any |

## Installation

1. Download the ZIP (GitHub → Releases → Assets → `Source code (zip)`)
2. WordPress Admin → Plugins → Add New → Upload ZIP
3. Activate the plugin — DB tables are created automatically

**Auto-update:** The plugin registers itself with WordPress as an update source. New releases appear under *Plugins → Updates* (cache: 12 h).

## Database

The plugin creates two tables:

### `wp_bwallet_credits`

Each row = 1 credit.

| Column | Type | Description |
|---|---|---|
| `id` | BIGINT | Primary key |
| `user_id` | BIGINT | WP user |
| `order_id` | BIGINT | WooCommerce order |
| `order_item_id` | BIGINT | Order line item |
| `product_id` | BIGINT | WC product |
| `expires_at` | DATETIME | Expiry date (NULL = unlimited) |
| `status` | VARCHAR(16) | `available` / `used` / `expired` |
| `source` | VARCHAR(20) | `purchase` / `membership` |
| `booking_id` | BIGINT | Linked booking (when `used`) |
| `created_at` | DATETIME | Creation time |

### `wp_bwallet_bookings`

| Column | Type | Description |
|---|---|---|
| `id` | BIGINT | Primary key |
| `user_id` | BIGINT | WP user |
| `course_slot_id` | BIGINT | Post ID of the `course_slot` |
| `status` | VARCHAR(16) | `booked` / `cancelled` |
| `created_at` | DATETIME | Booking time |
| `cancelled_at` | DATETIME | Cancellation time |

## WooCommerce product configuration

Each credit package is a simple WC product with three extra fields (*General* tab):

| Field | Meta key | Description |
|---|---|---|
| Credit Amount | `_bw_credit_amount` | Number of credits granted |
| Valid Days | `_bw_credit_valid_days` | Validity from purchase (0 / empty = unlimited) |
| Credit Source | `_bw_credit_source` | `purchase` (default) or `membership` |

Credits are granted automatically when the order status becomes `completed`.

### Product feature list (optional)

Any WooCommerce product can also get a number of optional title+description pairs — e.g. "Includes a mat", "Beginner friendly" — via `includes/product-features.php`. Meta key for feature `n`: `_bw_feature_{n}_title` / `_bw_feature_{n}_desc`.

Off by default — enable under *BW Credits → Settings → Product feature list*, where you also set **Number of features** (default 3 — how many title+description pairs appear per product). When the switch is off, neither the fields on the product edit screen nor the shortcode below show anything; already-saved values are kept. Lowering the count later hides, but doesn't delete, data in the now-hidden slots — raising it again brings them back. Each field's "?" tooltip on the product edit screen shows its exact meta key and shortcode.

There's deliberately no automatic placement on the product page. Pull an individual field in wherever you want with the `[bw_product_feature]` shortcode:

```
[bw_product_feature n="1" field="title"]
[bw_product_feature n="1" field="desc"]
```

`field` is `title` or `desc`, `n` is `1`–`3`. Defaults to the current product; pass `product_id="123"` to show a different product's feature. Empty string if the switch is off, the combination is invalid, or that field isn't filled in. Or skip the shortcode and read the meta key directly in a theme template (`get_post_meta($product_id, '_bw_feature_1_title', true)`).

### Tax and pricing shortcodes

Three more small utility shortcodes for the product page (`includes/product-pricing.php`), always available — no settings toggle. All default to the current product (WooCommerce's own `global $product`); pass `product_id="123"` for a different one.

`[bw_product_tax_info]` — the product's tax rate as a bare number (e.g. `20`), nothing else. No "incl. 20% VAT"-style wrapping text on purpose — that wording belongs in the surrounding (translatable) content, not hardcoded in the shortcode, so it works the same on every language version. Empty string without a matching tax rate. (Moved into the plugin from a standalone snippet that previously used the tag `[product_tax_info]` — update any existing usage to the new `bw_` name.)

`[bw_product_price_per_unit]` — the product's price divided by its Credit Amount (`_bw_credit_amount`), e.g. a €150 / 10-credit package shows `15,00 €`. Formatted with `wc_price()`, so it follows the shop's currency settings. Empty string for a product with no credit amount set.

`[bw_product_price]` — the product's plain active price (sale price if it's on sale), formatted with `wc_price()`, e.g. `29,90 €`. An actual price of `0` is shown as `0,00 €`; empty string only if the product has no price set at all.

## ACF dependency (optional)

**Without ACF** (since 0.65.0, `includes/session-fields.php`) the plugin edits
these fields itself: a *Date & duration* box on the session (`start_datetime`,
`duration` in minutes) and an *Image* field on course types and levels (term
meta `img`). Same meta keys as the ACF fields below, so data from an ACF site
works unchanged. All three are registered for the REST API, so sessions and
terms can be created or imported there. The filter `bw_session_fields`
(default: on when ACF is not loaded) forces it on or off.

**With ACF**, the plugin reads one field on the chosen post type
(*BW Credits → Settings → Course session post type*):

| Field name | Type | Description |
|---|---|---|
| `start_datetime` | Date Time Picker | Session start, return format `Y-m-d H:i:s` |

`capacity` and `booked_count` have been the plugin's own meta boxes since
v0.8.0 (`includes/metaboxes.php`) — **no longer** ACF fields. If they're
still in an ACF field group, remove them there, otherwise they'll appear
twice.

Taxonomies (`course_type`, `course_level`, `course_lang`) continue to be
maintained externally, independent of ACF.

## Shortcodes

Scheme: `bw_credits_{group}_{name}` — **course** refers to a session, **user** to the logged-in customer, **view** is a composite view.

On a single session page, `course_id` can be omitted — the current post is used instead. This lets you drop the shortcodes into an Elementor template once.

### Course

#### `[bw_credits_course_list]`
Session list with a calendar-leaf date block (day/month/time) per session, level/language, free spots, and a book button.

```
[bw_credits_course_list]
[bw_credits_course_list days="14" show_filter="false"]
[bw_credits_course_list type="hatha-yoga" limit="5" availability="false"]
```

| Attribute | Default | Meaning |
|---|---|---|
| `limit` | 20 | maximum number of sessions |
| `days` | 0 | only the next N days (0 = no limit) |
| `type` / `level` / `lang` | – | term slug to pre-filter by |
| `show_filter` | true | select fields for course type, level, and language |
| `show_action` | true | book button per session |
| `availability` | true | free spots per session |
| `empty` | *(text)* | message when there are no sessions |

Each row's calendar-leaf block always shows the session's own date, so sessions are no longer grouped under a separate day heading (the `group_by_day` attribute was removed).

Each row groups the level/language, availability, and book button/note together below the title — on desktop this shows as two rows (title, then everything else together); on narrow screens each piece gets its own line. On wide screens (`min-width: 900px`) sessions also show two per row instead of one full-width row each.

The filter bar shows automatically whenever a taxonomy has terms to filter by; pass `show_filter="false"` to hide it. Selecting a value refreshes the list via AJAX (`GET /wp-json/bw-credits/v1/course-list`, see [REST API](#rest-api)) — no page reload. The current selection is still reflected in the URL (`bw_type`, `bw_level`, `bw_lang`), so filtered views stay shareable/bookmarkable; attributes you set explicitly are the fallback whenever a taxonomy has no filter field of its own. With JavaScript disabled, or if a request fails, the form still works as a plain page reload.

#### `[bw_credits_course_booking]`
A button that books or cancels depending on state and switches after the click without a reload. Shows a note instead when: not logged in, session over, fully booked, no credits, cancellation deadline passed.

`course_id`, `label_book`, `label_cancel`, `class`

#### `[bw_credits_course_availability]`
Free spots — **visible even without login**. Updates after booking and cancelling.

```
[bw_credits_course_availability format="Only {free} spots left" full="Sorry, fully booked"]
```

`course_id`, `format`, `full`

#### `[bw_credits_course_info]`
One value of a session, so the single-session Elementor template can be built from plain widgets. Without `course_id` it uses the current session.

```
[bw_credits_course_info field="type"]
[bw_credits_course_info field="type_description"]
```

`field`: `type`, `type_description`, `level`, `level_description`, `language` (names and descriptions of the taxonomy terms), `start` (`d.m.Y H:i`), `date`, `time`, `duration`, `detail` (the session's content), `calendar` (the calendar-leaf date block, as in the session list). Empty values print nothing. `course_id`

**WPML:** with the taxonomies `course_type`, `course_level` and `course_lang` set to *translatable*, names and descriptions come out in the current language while the sessions themselves stay untranslated.

**Featured image:** a session's featured image is taken from its course type (the term meta `img`, an ACF image field or the plugin's own field without ACF) when the session is saved and when the type's image changes; existing sessions are filled once after the update. A featured image chosen by hand is never replaced.

#### `[bw_credits_course_access]`
Meeting link and access details. **Visible only to logged-in users with an active booking for this session** — without a booking, nothing is output, not even a hint that the link exists.

`course_id`, `title`

### Only once per customer
A checkbox *Only once per customer* on the product screen (General tab) limits a product to one purchase per person — see `includes/purchase-limit.php`. Orders in the statuses processing, completed and on hold count; the account and the billing e-mail address are checked, at *Add to cart* and at the checkout. Statuses can be changed with the `bw_once_per_customer_statuses` filter.

### Customer

#### `[bw_credits_user_balance]`
Available credit balance. `format="inline"` (default) outputs just the number, `format="block"` a labeled paragraph. Updated via JavaScript.

**Only appears when a credit package is in the cart** — a targeted note during checkout instead of an ever-present counter, e.g. on the cart or checkout page. Without a matching product in the cart (or without login), the shortcode outputs nothing, regardless of `mode`.

With **`mode="empty_only"`**, it becomes a prompt to top up: visible only if the customer is logged in, **has had a credit balance before**, and now has none. Anyone who never had credits sees nothing — they're meant to enter through the shop.

"Had a credit balance before" counts every origin, including manual grants from welcome promotions (newsletter signup, promotional periods).

```
[bw_credits_user_balance mode="empty_only"]
[bw_credits_user_balance mode="empty_only" empty_text="No credits left." empty_link="Buy a pack"]
```

The note appears immediately as soon as the customer uses their last credit — without a reload.

| Attribute | Default | Meaning |
|---|---|---|
| `mode` | always | `always` or `empty_only` |
| `format` | inline | `inline` or `block` (only with `mode="always"`) |
| `label` | Available credits: | Label before the number |
| `empty_text` | Your credit balance is used up. | Text when the balance is empty |
| `empty_link` | Top up now | Label of the shop link |
| `shop_url` | – | overrides the *Shop page* setting |
| `logged_out` | – | Text for visitors who aren't logged in |

The link's target comes from *BW Credits → Settings → Shop page*; if nothing is set there, the WooCommerce shop page is used. If none is found, the note appears without a link.

#### `[bw_credits_user_credits]`
Credit balance in detail: count, origin (purchase / membership / manual credit), and expiry date, grouped rather than shown individually. Anything expiring within the next 30 days is highlighted.

`show_expired`, `empty`

#### `[bw_credits_user_bookings]`
The customer's bookings with status, course type/level/language, a cancel button, and — if available — the access details.

`limit`, `show_access`

### View

#### `[bw_credits_view_overview]`
Credit balance, a short list of upcoming sessions (with availability and a book/cancel button, as in the session list), and entry-point links. Appears automatically in the WooCommerce account dashboard.

`show_balance`, `show_next`, `next_limit` (default 5), `show_links`, `list_url`

### Page cache: lazy views

Shortcodes that depend on the visitor or the moment (free spots, book/cancel button, balance, booking list, account overview, access details) print an empty placeholder; JS (`assets/lazy-views.js`) loads all of them in a single `POST /bw-credits/v1/views` and inserts the answer. A page cache can therefore cache the pages that contain them — including session pages — without showing outdated spots or another user's state.

- **Signed:** tag, attributes and language of a placeholder are signed (HMAC with the site's salt). A changed payload is discarded; only the views listed in `BW_Lazy_Views::views()` are served. The session list's AJAX filter signs its shortcode attributes the same way.
- **Server-side:** user and permissions come only from the logged-in session (WordPress cookie + `X-WP-Nonce`); booking and cancelling remain separate, server-checked routes. Answers are `no-store`.
- **Switch off:** `add_filter('bw_lazy_views_enabled', '__return_false');` or `define('BW_LAZY_VIEWS_DISABLED', true);`.
- **Own JS:** listen for the `bw:views-loaded` event; placeholders added to the DOM later (popups, tabs) are picked up automatically.

### Credit products in the shop

A **credit product** is a WooCommerce product with a credit amount greater than 0 (product data › General) — the category doesn't matter. Two switches in *BW Credits › Settings › Credit products in the shop* (default: on):

- **Direct checkout:** "add to cart" on a credit product leads straight to the checkout. The cart is replaced (with a notice), the quantity is 1, and credit products and other products are never mixed in one cart.
- **Complete after payment:** an order that consists only of credit products and belongs to a customer account is completed once it is paid (Stripe/PayPal via `payment_complete()`, or set to "processing" by hand). Credits are granted when an order is completed, so customers get them immediately. The "processing" mail is skipped for these orders; the "completed" mail carries the credit note. Guest orders and orders with other products stay as they are.

Filters: `bw_credit_direct_checkout`, `bw_credit_auto_complete`. Texts: catalogue group "Cart and Checkout".

## Customizing templates

Every shortcode has exactly one template file, named after the shortcode itself — overridable in the theme, following the same pattern as WooCommerce:

```
wp-content/plugins/bw-credits-booking/templates/
  course_list/course_list.php               [bw_credits_course_list]
  course_availability/course_availability.php [bw_credits_course_availability]
  course_access/course_access.php           [bw_credits_course_access]
  course_booking/course_booking.php         [bw_credits_course_booking]
  user_balance/user_balance.php             [bw_credits_user_balance]
  user_credits/user_credits.php             [bw_credits_user_credits]
  user_bookings/user_bookings.php           [bw_credits_user_bookings]
  view_overview/view_overview.php           [bw_credits_view_overview]
```

**Overriding:** On *BW Credits → Templates*, click **"Copy to theme"** next to the row you want — this creates the file automatically under `wp-content/themes/<your-theme>/bw-credits-booking/<path>.php`. Or copy it by hand. WordPress finds the copy automatically — first in the child theme, then the parent theme, otherwise the plugin's own version.

The templates contain **no wording** — every text comes via `bw_text()` from the [text catalogue](#customizing-texts). A theme copy only sets the layout, never the wording.

**Keeping track of status:** *BW Credits → Templates* lists all eight templates, shows which are overridden in the theme, and flags a copy as outdated as soon as its `@version` header falls behind the plugin's version.

### For small tweaks without a theme copy

| Hook | Purpose |
|---|---|
| `bw_before_course_list` / `bw_after_course_list` *(action)* | around the session list |
| `bw_before_slot_item` / `bw_after_slot_item` *(action, `$slot`)* | before/after each session row |
| `bw_course_list_query_args` *(filter)* | adjust the session list's `WP_Query` arguments — e.g. change sorting or exclude sessions |
| `bw_before_bookings_item` / `bw_after_bookings_item` *(action, `$booking_id`, `$slot_id`)* | before/after each booking-list row |
| `bw_before_credits_item` / `bw_after_credits_item` *(action, `$group`)* | before/after each credit-details row |

```php
// Hide already-booked sessions from the list
add_filter('bw_course_list_query_args', function ($args, $atts, $selected) {
    // your own logic
    return $args;
}, 10, 3);
```

### CSS/JS source layout

The styles and interaction scripts loaded at runtime (`assets/bwallet-frontend.css` / `.js`) are generated files — don't edit them directly, edits are overwritten on the next build. The actual source lives split up, next to what it belongs to:

```
assets/base.css / base.js          shared across all templates (colors, buttons, core booking/cancel logic)
templates/<name>/<name>.css        styles specific to that one template
templates/course_list/course_list.js  the AJAX session-list filter (the only JS specific to one template)
```

After changing any of these source files, rebuild the combined files:

```
php tools/build-assets.php
```

`php tools/build-assets.php --check` rebuilds in memory and compares against what's committed, without writing anything — exits non-zero if a source file was changed but the build wasn't re-run and committed. The [release workflow](#auto-update-workflow) also runs the build automatically before packaging a release, so a forgotten local build never ships stale assets.

## Customizing texts

All 57 texts customers see in the frontend live in a central catalogue and can be changed under *BW Credits → Texts* — no code required. This includes the error messages shown when booking and cancelling.

An empty field uses the default text. Placeholders in curly braces are preserved, e.g. `{free}` in "{free} spots available" or `{date}` in "valid until {date}".

### Three layers

| Layer | How |
|---|---|
| A single placement | Shortcode attribute, e.g. `label_book="Reserve a spot"` |
| The whole site | *BW Credits → Texts* |
| Another language | WPML String Translation, or a `.po` file |

Resolution runs top to bottom: a set shortcode attribute wins, otherwise the admin text applies, otherwise the translated default.

### Translation

The plugin uses the text domain `bw-credits-booking`. The template lives under `languages/bw-credits-booking.pot` and is generated from the catalogue:

```
php tools/make-pot.php
```

With WPML active, all texts also appear under *String Translation* in the context **BW Credits Texte**.

## Booking logic

- **Race conditions**: booking runs in a DB transaction with `SELECT … FOR UPDATE` on the capacity check
- **Past-session lock**: bookings for sessions that have already started/passed are rejected
- **FIFO credit consumption**: credits with an earlier `expires_at` are consumed first
- **Cancellation window**: configurable in hours before the session start (`bw_booking_cancel_cutoff_hours`, default: 2)
- **Credit refund**: on cancellation, the `used` credit is automatically reset to `available`

## REST API

All endpoints under `/wp-json/bw-credits/v1/`:

| Method | Path | Description |
|---|---|---|
| POST | `/book` | Book a slot (`slot_id`) |
| POST | `/cancel` | Cancel a booking (`booking_id`) |
| GET | `/balance` | Credit balance of the logged-in user |
| GET | `/course-list` | Powers the AJAX filter on `[bw_credits_course_list]` — signed attributes (`bw_atts` + `bw_sig`, defaults if altered) plus `bw_type`/`bw_level`/`bw_lang`, returns `{ "html": "…" }` |
| POST | `/views` | Fills the lazy-view placeholders (see *Page cache: lazy views*): `{ "items": [{ "id", "p": payload, "s": signature }] }` → `{ "views": { id: { "ok", "html" } } }`. Public, no-store; unsigned or altered items are discarded |

`/book`, `/cancel`, and `/balance` require a logged-in user. `/course-list` is public — logged-out visitors can filter the session list too. All of them still expect a `nonce` header (`X-WP-Nonce`) from a logged-in browser session; it's simply not required for a logged-out one.

## PMPro Membership Integration (optional)

If Paid Memberships Pro is active:

- Membership products can be set to `Credit Source: Membership`
- Credits with `source = membership` expire automatically when the membership is cancelled (`pmpro_after_change_membership_level` → level 0)
- `purchase` credits (one-time purchases, packs) are unaffected
- Rollover: on monthly renewal, new credits are granted, existing ones are kept

**Without PMPro**: no error — the membership code is fully wrapped in `function_exists()`.

## Admin

Menu **BW Credits** (capability `manage_options`):

| Page | Content |
|---|---|
| Settings | Session post type, default capacity, cancellation deadline, reminder lead time, shop page; **Online Access** defaults (meeting link, access details, when to send them); **In-person sessions** defaults (location, notes) |
| Sessions | All sessions with occupancy and utilization, upcoming/past filter |
| Bookings | Filtered list, cancellation, form for walk-in bookings |
| Credits | User search, view credit balance, grant and revoke manually |
| Emails | Subject and body of all notifications |

**On the course session** (meta boxes):
- **Capacity** — leave empty to use the default; occupancy shown read-only next to it, warning on overbooking
- **Format & Access** — *Online (video call)* or *In person*; online: meeting link and access details, with a button to resend; in person: location and notes for participants
- **Participants** — list with cancel, "No-show", and CSV export of the attendance list

**List view**: columns Start, Level, Type, Language — all sortable.

**Auto-title**: on save, the title is generated as `"Monday, June 2, 10:00 – Hatha Yoga"`. Weekday and month come from the WordPress locale. The format can be changed via the `bw_slot_title_format` filter:

```php
add_filter('bw_slot_title_format', fn() => 'D, j.n. H:i');
```

**Editor**: course sessions are edited in the Classic Editor, so the meta boxes stay in their usual place.

## Emails

Five types, each with its own toggle, subject, and body under *BW Credits → Emails*:

| Type | Trigger |
|---|---|
| Booking confirmation | after a successful booking |
| Cancellation confirmation | after a cancellation |
| Reminder | X hours before the session starts (hourly cron) |
| Access details | immediately or N hours before the start — see below |
| Admin copy | every new booking (off by default) |

Placeholders: `{customer_name}` `{first_name}` `{course_title}` `{course_type}` `{course_level}` `{contact_email}` `{access_timing}` `{customer_email}` `{booked_count}` `{capacity}` `{admin_link}` `{date}` `{time}` `{credits_remaining}` `{meeting_link}` `{access_details}` `{course_link}` `{account_link}`

`{course_link}` and `{account_link}` link to the session and the WooCommerce My Account page respectively, where customers can view and cancel their own bookings. Both are automatically present in the booking confirmation, cancellation, and reminder emails; a URL-shaped placeholder value always becomes clickable in the email automatically, regardless of which one it is.

If you've already customized one of these three texts under *BW Credits → Emails*, you won't automatically see the new placeholders in your own text — only the default text was extended. To add them, just insert `{course_link}`/`{account_link}` into your own text.

Each type has its own **Reset to default** button next to its heading — overwrites just that type's subject and body with the current default text (asks for confirmation first, since it discards anything you've customized).

The body is edited with a WYSIWYG editor (WordPress core's `wp_editor()`, no extra library) — links, bold text, and lists are kept when saved. Avoid formatting only part of a placeholder (e.g. bolding half of `{course_title}`), since that can split it apart in the saved HTML so it no longer gets replaced.

Every booking email is wrapped in WooCommerce's own mailer header/footer (`WC()->mailer()->wrap_message()`) — the same logo, colors, and footer text configured under *WooCommerce → Settings → Emails*, so these emails look consistent with WooCommerce's own order emails. A plain-text version is derived automatically from the HTML body and sent alongside it (`multipart/alternative`) — there's no separate plain-text field to maintain.

### Credit-balance note in the WooCommerce order email

After a credit purchase, the customer gets **no additional email**, but a section directly in WooCommerce's own "order completed" email — how many credits were newly added, the current total balance, and a link to My Account. Runs via the `woocommerce_email_order_details` hook, no interference with Woo mail templates. Wording under *BW Credits → Texts*, group "Order Confirmation Email".

### Access details for online sessions

**Defaults** under *BW Credits → Settings → Online Access*: a default **meeting link** and default **access details / notes**, used for every session that has none of its own (same pattern as the default capacity — the session fields stay empty and show the default greyed out as a hint; a value entered on the session always wins). Applies to the emails, `[bw_credits_course_access]` and the My Account booking list alike.

**Timing** — setting *Send access details (hours before)*:

- **0 (default, previous behavior)** — event-driven:
  1. The instructor enters the meeting link on the session and saves → all existing participants receive the access details
  2. Anyone who books **afterwards** gets them right away with the booking confirmation
- **N > 0** — the hourly cron (same one as the reminder) sends them **N hours before the start** to every booked participant who hasn't received them yet, as soon as the session has a link (its own or the default). This also covers participants who were already booked when a default link was set later. A booking or a newly entered link *inside* that window is sent right away, so late bookers don't miss a session that starts soon.

In both modes:
- `access_sent_at` per booking prevents duplicate sends
- **Resend access details** button on the session — always sends immediately, regardless of the timing setting, e.g. when the link changes later

Note: with `0`, setting a default link afterwards does **not** email participants who already booked (there's no per-session "link entered" event) — use *Resend access details* on those sessions, or set a value above 0 so the cron picks them up.

### Online or in person

Every session is either **online (video call)** — the default, so existing sessions stay as they are — or **in person** (meta box *Format & Access*, meta `_bw_format` = `in_person`). Booking with credits, capacity, participant list and cancellation work the same for both; one session is one or the other, never both.

An in-person session has a **place shown on the website** (`_bw_location_public`, e.g. "Salzburg (Austria)": shown in the session list as "In person · place" and with `[bw_credits_course_info field="location"]`), a full **address** (`_bw_location`) and **notes for participants** (`_bw_location_notes`: directions, doorbell, what to bring). Address and notes are never shown publicly — only in the emails, the calendar file and `[bw_credits_course_access]` for booked participants. Defaults for all three under *BW Credits → Settings → In-person sessions*; a value on the session wins.

For an in-person session:
- the meeting link and access details resolve to empty — no access-details email, no link in the calendar file or the access box, even with a default link set
- the booking confirmation is the separate **Booking confirmation (in person)** email, with `{location}` and `{location_notes}` instead of the Zoom text (a customised online confirmation is not used for it)
- with *Send access details (hours before)* > 0, the **Location details (in person)** email goes out at that time (same cron and `access_sent_at` flag); with 0, or when someone books inside that window, the booking confirmation is all they get
- the `.ics` file has the location as `LOCATION` and the notes in the description

`[bw_credits_course_info field="format"]` prints "Online" or "In person · place"; the admin session list has a *Format* column.

### Language per customer

With WPML active and more than one language, customers get a **Language** dropdown — on the WooCommerce account dashboard and on *My Account → Edit account details* (same setting, either place). It decides which language their booking confirmation, cancellation, reminder, and access-details emails are sent in — not the language of the course session, and not whichever language they happen to be browsing the site in at that moment (both of which produced inconsistent results for emails sent later, like reminders). Captured automatically at registration from the language active at that moment, and changeable anytime afterward.

The **Admin copy** ignores this setting — it always goes out in WPML's default site language, regardless of which customer booked, since it's read by the studio rather than the customer.

### WPML

Subject and body are registered under WPML String Translation, in the context *BW Credits*, when WPML is active — translated per the customer's chosen email language above (or WPML's default language for the admin copy).

The default subject and body for each type are English source text, delivered in German as a standard WordPress translation — same mechanism as the [text catalogue](#customizing-texts), no WPML setup required. This only applies to an **unedited** default; as soon as you save your own text under *BW Credits → Emails*, that text becomes the source and is translated exclusively via WPML String Translation from then on.

*BW Credits → Emails* only edits the source (base-language) text — it's not language-aware, so switching WPML's admin-bar language there shows the same content regardless of the selected language. That's by design: translations for these strings are entered under **WPML → String Translation** (filtered by context *BW Credits*), the same as anywhere else WPML manages translated strings. The page shows a note with a direct link when WPML is active.

## Tests + CI

`tests/test-*.php` are standalone regression tests — each stubs just enough of WordPress/WooCommerce/WPML to load the real plugin file it covers and exercise it directly, no test framework or WordPress install needed. Run them all with:

```
php tools/run-tests.php
```

Each test file runs in its own PHP process (they each define their own stub functions like `add_action()`/`esc_html()`, which would collide with "cannot redeclare function" if two ran in the same process) — the runner aggregates pass/fail and exits non-zero if any file fails.

`.github/workflows/ci.yml` runs this, `php -l` on every PHP file, and drift checks for the two generated-file pipelines (`tools/make-pot.php`/`make-de-po.php`/`make-mo.php` for translations, `tools/build-assets.php --check` for the combined CSS/JS) — automatically on every pull request and push to `main`. Fast and deterministic (no external review queue); a lightweight complement to, not a replacement for, an actual code review.

## Auto-Update Workflow

Releases are created automatically by `.github/workflows/release.yml`:

```
1. Commit + push to main (bump the Version header in bw-credits-booking.php first)
2. GitHub Actions reads that version, tags it (vX.Y.Z), builds a plugin ZIP,
   and publishes a GitHub Release — no manual tagging or release step needed
3. WordPress shows the update under "Plugins → Updates" (cache up to 12 h)
```

The workflow skips itself if a release for the current version already exists (safe to push multiple times without bumping the version — e.g. a docs-only commit). It can also be triggered manually from the *Actions* tab (`workflow_dispatch`) with a specific commit SHA/branch/tag as input — useful for building a release from an older commit, e.g. to backfill a version that predates this workflow.
