# Changelog

Alle relevanten Änderungen werden in dieser Datei dokumentiert.
New entries from v0.17.0 onward are written in English — see [0.17.0](#0170--2026-09-04).

---

## [0.65.1] – 2026-12-18

### Fixed
- A click on an anchor link (`#section`) on a page with the course list no longer reloads the page. The `popstate` handler now reloads only when the query string (course filter) differs from what is shown.

## [0.65.0] – 2026-12-18

### Added
- Works **without ACF**: when Advanced Custom Fields is not active, a "Date & duration" box on the session edits `start_datetime` and `duration`, and course types and levels get an "Image" field (term meta `img`). Same meta keys as before, so existing data needs no migration. Filter `bw_session_fields` to force it on or off.
- `start_datetime`, `duration` and the term meta `img` are registered for the REST API; sessions created through REST get their title, featured image and content right after the terms are set.

### Changed
- Without ACF, the session title, the featured image from the course type and the generated content follow on a normal save (previously only after `acf/save_post`). Sites with ACF behave as before.

## [0.64.0] – 2026-12-02

### Changed
- In-person sessions: the website no longer shows the full address. A new field "Place shown on the website" (e.g. "Salzburg (Austria)", default under Settings → In-person sessions) appears in the session list and with `[bw_credits_course_info field="location"]`; the full address only goes to booked participants (booking confirmation, reminder, calendar file, access box). Without a place, the list shows just "In person".
- `[bw_credits_course_info field="format"]` now prints "Online" or "In person · place", so the session page can show the format too.

## [0.63.0] – 2026-11-25

### Added
- Sessions can be held **online (video call)** or **in person**: a new "Format" choice on the session (default online, so existing sessions are unchanged), with a location and notes for participants for in-person sessions and defaults for both under Settings → In-person sessions.
- In-person sessions get their own booking confirmation with the location and notes instead of the Zoom text, and — when access details are sent N hours before the start — a "Location details (in person)" email at that time. Both are editable under Emails (German default texts included). No meeting link is ever sent for them.
- The session list shows "Online" or "In person · location"; the calendar file carries the location; `[bw_credits_course_access]` shows location and notes to booked participants; `[bw_credits_course_info]` has the new fields `format` and `location`; the admin session list has a "Format" column.

## [0.62.2] – 2026-11-09

### Changed
- The "Session cancelled" email now speaks in Helena's voice, like the booking email (greeting with first name, "With warmth, Helena"); subject "Your class has been cancelled: …" (German: "Dein Kurs wurde abgesagt: …"). Only the untouched default changes; a text saved under Emails stays as it is.

## [0.62.1] – 2026-11-09

### Changed
- German newsletter notices read "Neu hier?" instead of "Neu bei uns?" (matches the English "New here?").

## [0.62.0] – 2026-10-23

### Added
- A session that is moved to the trash or deleted: its upcoming bookings are cancelled, every credit is refunded and the customers get the new "Session cancelled" email (editable under Emails); the studio gets one summary mail. Bookings of sessions that already took place are left alone.
- An account that is deleted: its upcoming bookings are cancelled and refunded (no email to the customer, the spot is free again); the credits stay on file without a name (they can no longer be used) so the sales and usage figures stay correct; the studio gets a summary mail with the unused credits. The "Delete users" confirmation screen warns beforehand.

## [0.61.0] – 2026-10-23

### Fixed
- Cancelling a booking in the admin failed with "The action could not be completed." when its session had been deleted: the participant counter of the session no longer exists. The booking is now cancelled and the credit refunded anyway.

## [0.60.0] – 2026-10-23

### Changed
- Bookings of deleted accounts show "Deleted user #17" (German: "Gelöschter Benutzer #17") instead of "User #17", without a link, in the participant list of a session, the bookings list, the CSV list and the participant email to the studio.

## [0.59.0] – 2026-10-19

### Changed
- The cancellation rule next to the booking button is now an info icon with a tooltip (hover, keyboard focus, tap on touch screens) instead of a text line, and only appears when it matters: next to the book button (credits available) and for a booking that can no longer be cancelled. It disappears once the booking is made.

### Added
- `[bw_newsletter_notice]`: the newsletter invitation as a WooCommerce notice with a button (for the packages overview); nothing for confirmed subscribers or while the opt-in is off.

## [0.58.0] – 2026-10-19

### Changed
- The newsletter checkbox at the checkout is gone: the notice in the order review (invitation or "discount applied") replaces it. The checkbox stays at the account registration.

## [0.57.0] – 2026-10-19

### Changed
- The newsletter discount code is now only valid for confirmed newsletter subscribers (checked at Brevo by the billing / account e-mail address, cached for two minutes), however it gets into the cart. It is no longer applied when the checkbox is ticked.
- Cart and checkout with the Beginner Special: confirmed subscribers get the code applied automatically with a notice; everyone else sees the invitation to sign up (link opens in a new tab). The code is removed again if the address is not a subscriber.
- The swap notice (other credit product in the cart) also links to the newsletter sign-up.

## [0.56.0] – 2026-10-19

### Added
- Newsletter offer around the Beginner Special (all behind Settings › Newsletter opt-in, off by default):
  - Cart and checkout: while another credit product is in the cart (and the customer has not bought the special yet) a notice offers to switch to the Beginner Special; the button replaces the cart through the existing direct-checkout logic.
  - Checkout: with the special in the cart, the newsletter checkbox gets its own wording and applies the discount code immediately when ticked (removed again when unticked).
  - Product page: one line under the price of the special linking to the newsletter page.
  - New settings: product ID of the special and the discount code.

## [0.55.0] – 2026-10-19

### Added
- Optional newsletter checkbox at the account registration and at the checkout (Settings › Newsletter opt-in, off by default). Ticking it starts the double opt-in of the Brevo newsletter form (form 4 German, form 5 other languages): the DOI mail is sent, the contact joins the list only after the confirmation click; addresses already on the list get no second mail. The wording is editable under Newsletter Opt-in in the text settings. The order stores the time of the consent (`_bw_newsletter_optin_at`).

## [0.54.0] – 2026-10-17

### Changed
- Customer emails (booking, access link, cancellation, reminder) carry a `Reply-To` header with the address from WooCommerce › Settings › Emails › Reply-to, when enabled. Admin copies are unchanged.

## [0.53.0] – 2026-10-15

### Added
- **Participant list to the studio before the class** — new email type *Admin: participant list* and setting *Participant list to the studio (minutes before start)* (default **30**, 0 = off). Once booking has closed and the session is that many minutes from its start, the studio gets one email with the active participants (name and e-mail). It goes to the same address as the other admin copies, once per session; sessions without participants are skipped. A 5-minute cron (`bw_send_participant_lists`) takes care of the timing; new placeholder `{participant_list}`.

---

## [0.52.0] – 2026-10-15

### Added
- **Booking closes N minutes before the start** — new setting *Booking closes (minutes before start)* (BW Credits → Settings, default **60**, 0 = until the start). Afterwards the session shows "Booking for this session has closed." instead of the book button, and booking is refused on the server too (`error.booking_closed`). Bookings made by the admin (walk-ins) are not affected; existing bookings and cancelling are unchanged.

---

## [0.51.2] – 2026-10-15

### Changed
- The **Yoast SEO** meta box is no longer shown on the session (course slot) edit screen. Filter `bw_hide_slot_seo_box` (return `false`) brings it back.

---

## [0.51.1] – 2026-10-14

### Changed
- **Admin copies of the booking e-mails** now go, unless an address is entered under *BW Credits → E-mails*, to the recipient of the WooCommerce "New order" e-mail (first address) instead of the general site admin address. The field shows that address as a placeholder.

---

## [0.51.0] – 2026-10-14

### Added
- **Only once per customer** — a checkbox on the WooCommerce product screen (General tab) for offers such as an introductory package. Whoever already has an order with the product (processing, completed or on hold; filter `bw_once_per_customer_statuses`) can't buy it again: customers with an account are stopped at *Add to cart* (and a leftover item is removed from the cart with a notice); the checkout also checks the billing e-mail address (guests, a second account) and blocks the order with a notice. The product in the cart carries the hint "Only available once per person". Language versions (WPML) count as one product.

## [0.50.1] – 2026-10-14

### Changed
- German cancellation note next to the booking button and in the booking e-mail: "…dein **Guthaben** wird dir gutgeschrieben" instead of "dein Credit".

## [0.50.0] – 2026-10-14

### Added
- **"Same access for every session"** (Settings → Online Access): a tick box for studios that use one Zoom room for everything. When ticked, the default meeting link and access details are copied into the own fields of every newly created session (editable per session), and sessions without values of their own use them too. Unticked, the stored defaults are ignored.

### Changed
- Installations that already had a default link or access details saved keep today's behaviour (the box counts as ticked until the settings are saved once).

## [0.49.1] – 2026-10-14

### Fixed
- **The calendar file (.ics) now reaches customers on sites with an API mailer** (Brevo, …). It was attached through `phpmailer_init`, which mail plugins that replace `wp_mail()` never run. It is now passed as wp_mail's `$attachments` argument (a short-lived temp file), which every mailer honours.

## [0.49.0] – 2026-10-14

### Added
- **Session times name their time zone.** The site's time zone (Settings → General) is the zone of every session; customers elsewhere read "08:30" as their own time. Times now say "(Madrid time)" — text catalogue key `time.zone_label`, city taken from the site time zone — in `[bw_credits_course_info field="start|time"]`, the calendar leaf, the session list, the account's booking list and in emails (`{time}` for customer mails, new `{timezone}`).
- **The visitor's own time on the website.** Times render as `<time class="bw-time" datetime="…+01:00">`; `assets/base.js` adds the visitor's time ("07:30 your time") when the browser's offset for that moment differs. The server output is the same for everyone, so pages stay cacheable; lists and lazy views are picked up through a `MutationObserver`.
- **The customer's own time in emails.** Emails are built on the server — no browser, no Ajax — so the customer's time zone is stored: detected by the browser (checkout form, and once per browser for logged-in customers via `POST /bw-credits/v1/timezone`) and changeable under Account details ("Time zone"; "Automatic" returns to detection). A zone the customer chose is never overwritten by detection. Customer mails show "08:30 (Madrid time) · 07:30 in your time zone (Europe/London)" when the offset differs; the studio's mails stay plain.
- **Calendar file (.ics) with the Zoom details** on the booking confirmation and the access-details email: the session in UTC (every calendar app shows it in the customer's own zone), a reminder one hour before, and — when they may be shared — the Zoom link and access details. A booking mail sent long before the class carries no link (same rule as the mail text, "access details N hours before"); with access hours 0 or in the access email itself it does.
- **The cancellation rule is shown.** Next to the booking button ("You can cancel until 23.10.2026 08:30 (Madrid time); your credit is refunded."), for a booking that can no longer be cancelled ("Cancellation is no longer possible (less than 24 hours before the start)."), before booking a session inside the deadline ("If you book now, you can no longer cancel …"), and in the booking confirmation (new placeholder `{cancel_note}`, new line in the default text). Texts `booking.cancel_until`, `booking.cancel_closed`, `booking.cancel_late_hint`; nothing is shown with a deadline of 0 hours.
- Previously the booking block just said "You are booked for this session." inside the deadline — the cancel button vanished without a word.
- `tests/test-calendar-file.php`; time zone, `.ics` and cancellation-line cases in `tests/test-emails.php`.

### Changed
- The default booking confirmation gets the line `{cancel_note}`. A booking text saved as the earlier default (by saving or resetting the Emails page) still counts as untouched and receives the new default; a customised text is kept as it is.

## [0.48.4] – 2026-10-14

### Fixed
- **The German translation file could not be read by WordPress.** `tools/make-mo.php` wrote the hash table offset as 0; WordPress's reader takes the translations table as ending at that offset and the string data as starting there, so it rejected the whole `.mo` (0 entries). No German text of the plugin came from the file — only what WPML happened to supply for some strings. That is why some emails (reminder, access details, parts of the cancellation mail) went out in English although a German translation existed. The compiler now writes the offset right after the translations table, and its self-check applies the same rules.
- **Email default texts are read straight from the customer's `.mo`.** Emails are built on the server (cron run, booking request) with no page language and no browser, so the language comes from the customer's account. The untouched default subject/body is now looked up in the compiled file of that locale (WordPress's `MO` reader) instead of whatever gettext translations the request or a plugin happened to load; gettext stays as the fallback.
- `tests/test-mo-format.php` checks the committed `.mo` files against WordPress's reader rules (fails on 0.48.3).

## [0.48.3] – 2026-10-14

### Fixed
- **Emails stayed English although German is installed.** Saving the Emails page (or "Reset") stores the English default as an option, and the editor reformats it. A saved text counted as a customisation and was then only translated through WPML String Translation — where nothing is translated — so German customers got the English text (booking confirmation: English body, German "Einen Tag vor deiner Klasse" from the .mo). A saved subject/body that says the same as the English default (compared as plain text, whitespace collapsed) is now treated as untouched and goes through the .mo translation again. A real customisation is kept as saved.
- Tests for both in `tests/test-emails.php` (they fail on 0.48.2).

## [0.48.2] – 2026-10-13

### Fixed
- **Emails could come out in the wrong language, or half and half.** A booking confirmation to a customer who prefers German went out in English with one German sentence ("Einen Tag vor deiner Klasse, you will receive the Zoom link …"). The plugin's translations were whatever WordPress had loaded for the request — for a logged-in customer that is their own locale, not the language of the email. `BW_Emails::send()` now loads the plugin text domain explicitly for the customer's language, resolves the subject, body **and** the placeholders (access timing phrase) in it, and restores the request's own translations afterwards.
- **A customer's email language is taken from the order** when they register while ordering. WooCommerce's ajax checkout does not always carry the page language when the account is created; the order does (WPML stores it). After checkout the order's language replaces the guess made at registration for an account created in that checkout, and is used for customers who never set one. A language chosen in the account is never overwritten.
- Tests in `tests/test-emails.php` for both (they fail on 0.48.1).

## [0.48.1] – 2026-10-12

### Changed
- The add-to-cart button of a credit product says "Buy now" ("Jetzt kaufen") instead of "Add to cart", on the product page and in shop lists — it leads straight to the checkout. Text catalogue key `cart.credit_button`; follows the "Direct checkout" switch.

## [0.48.0] – 2026-10-12

### Added
- **Credit products go straight to the checkout.** A credit product is a product with a credit amount greater than 0 (not a category). After "add to cart" the customer lands on the checkout; the cart page is skipped. The cart is replaced (anything in it is removed, with the notice "Your cart was replaced by the selected credit package."), and the quantity is fixed to 1 (WooCommerce's "sold individually"). Shop buttons of credit products are plain links instead of AJAX buttons so the redirect works.
- **No mixing in one cart.** While a credit product is in the cart, another product can't be added (error notice); an already mixed cart (e.g. from an old session) blocks the checkout with the same notice. A newer package replaces the earlier one, so the cart holds one package at a time.
- **Completed after payment.** An order that consists only of credit products and belongs to a customer account is completed once it is paid (`payment_complete()` — Stripe, PayPal — and orders set to "processing" by hand, e.g. bank transfers). Credits are granted when an order is completed, so customers get them right after paying. The separate "processing" mail is skipped for such orders; the "completed" mail carries the credit note. Guest orders and orders with other products stay as they are.
- Two switches in BW Credits › Settings ("Credit products in the shop"), also available as filters `bw_credit_direct_checkout` and `bw_credit_auto_complete`. New texts in the catalogue group "Cart and Checkout" (`cart.credit_replaced`, `cart.credit_only`), with German translations.
- `tests/test-credit-checkout.php`.

## [0.47.2] – 2026-10-12

### Changed
- `[bw_credits_course_availability]` prints nothing for a session that has started or is over (it used to show "more than 5 spots available" next to "This session is over."). Booking was already refused server-side for such sessions (`book_slot()`), and the book button shows only the "over" note.

## [0.47.1] – 2026-10-12

### Fixed
- **Lazy views inside Elementor popups stayed empty.** Elementor copies the hidden content of a popup; the copy carried the `data-bw-loading` attribute set while the original's request was still on the way, so it was never loaded (the session list in the "Upcoming classes" popup showed no spots and no book button). The in-flight state is now kept in memory (`WeakSet`) instead of an attribute, so a copy of a placeholder is picked up by the next scan.

## [0.47.0] – 2026-10-12

### Added
- **Lazy views: visitor- and time-dependent shortcodes load via JS, so a page cache can't freeze them.** Free spots, book/cancel button, credit balance, credit details, booking list, account overview and access details (`bw_credits_course_availability`, `_course_booking`, `_course_access`, `_user_balance`, `_user_credits`, `_user_bookings`, `_view_overview`) now print an empty placeholder; `assets/lazy-views.js` collects all placeholders of a page, requests them in one `POST /wp-json/bw-credits/v1/views` and inserts the answer. The page itself holds no personal data and no spot counts and can be cached (WP Super Cache, WP Rocket, CDN); session pages no longer need to be excluded from the cache. Placeholders are `display: contents`, so the layout is unchanged. Content added later (popups, filter results) is picked up too; `bw:views-loaded` fires after each load.
- Session list: free spots and the book button of each row are placeholders as well (also in the AJAX filter result).
- Page builder editor/preview and the admin render directly as before. Switch off with `add_filter('bw_lazy_views_enabled', '__return_false')` or `define('BW_LAZY_VIEWS_DISABLED', true)`.
- `tests/test-lazy-views.php`.

### Security
- **Signed placeholders.** Tag, attributes and language are signed with an HMAC (server secret); the route discards any payload that was changed (`hash_equals`), so the client can't pick another session or other attributes. Only the seven views above can be requested, even with a valid signature. Items per request (30) and payload size (4000 bytes) are capped; answers carry `Cache-Control: no-store`.
- Nothing about the user comes from the client: the views use the logged-in user; WordPress' cookie + nonce check applies as before (expired nonce: refreshed for logged-in users, guests continue without).
- **Session list AJAX filter:** the shortcode attributes (`limit`, `days`, `empty`, …) are now signed; an altered or missing signature falls back to the defaults. `limit` is capped at 100.
- Booking and cancelling are unchanged: separate routes, login + nonce, checked in `book_slot()` / `cancel_booking()`.

## [0.46.0] – 2026-10-08

### Added
- **Session content from its data.** Sessions keep type, level, language, date and duration in terms and meta, so the post content stayed empty — SEO plugins, search engines, the WP search and the REST API saw an empty page. On save the content is now generated from that data (`BW_Course_Info::sync_content()`): type, level and language, date and duration, and the type and level descriptions. Terms are used as saved (default language); the access data (meeting link, passcode) is never part of it.
- Content written by hand is never replaced: only empty content, or content that is still the generated one (tracked via `_bw_content_auto`), follows the data. Editing a type, level or language updates the content of its sessions; existing sessions are filled once after the update.
- Filters `bw_course_content_enabled` (switch it off) and `bw_course_content_html` (change the generated HTML).

### Changed
- `[bw_credits_course_info field="detail"]` prints only text written by hand, not the generated content (it would repeat what the other fields show).

## [0.45.0] – 2026-10-06

### Added
- **Course types, levels and languages follow WPML.** Sessions stay untranslated and keep the term they were saved with; every output now maps that term to the current WPML language (`bw_cs_translate_term()` in `includes/wpml-terms.php`): the single-session shortcode `[bw_credits_course_info]`, the session list, My Account, and the e-mail placeholders `{course_type}` / `{course_level}`.
- The session **title** is shown in the current language on the front end (the stored title stays the type name in the default language).
- **E-mails:** WPML is switched to the customer's language while the placeholders are built, so type and level come out in the language of the mail.
- **Session list filter:** the filter offers the terms of the current language and matches sessions assigned the default-language term; a translated term counts as used when its default-language counterpart is.

## [0.44.0] – 2026-10-05

### Added
- `[bw_credits_course_info field="calendar"]` — the calendar-leaf date block (weekday, day, month, time) of a session, the same markup and styling as in the session list.

## [0.43.0] – 2026-10-05

### Added
- **`[bw_credits_course_info field="…"]`** — one value of a session for the single-session template (type, level and language names/descriptions, start, date, time, duration, detail).
- **Featured image from the course type** — the type's ACF image becomes the session's featured image on save and when the type's image changes; existing sessions are filled once after the update. A featured image set by hand is never replaced.

## [0.42.0] – 2026-10-05

### Added
- **Admin notification on cancellation** — new email type *Admin: cancellation*, sent to the admin address whenever a participant cancels (the admin mail for new bookings already existed).
- Both admin mails now show how many participants the session has (`{booked_count}` of `{capacity}`) and link to the participant list of that session in the plugin (`{admin_link}` → BW Credits → Bookings filtered by the session). New placeholders: `{booked_count}`, `{capacity}`, `{admin_link}`, `{customer_email}`.

### Changed
- The admin mails (*Admin: new booking* — formerly *Admin copy* — and *Admin: cancellation*) are now **on by default** (until now the booking copy was off unless switched on). Anyone who saved the setting keeps their choice. The address is the one set on BW Credits → Emails (the site admin e-mail if empty); the texts use the site default language.
- New default text for the admin booking mail; use *Reset to default* / *Reset all to default* to adopt it.

## [0.41.0] – 2026-10-05

### Added
- **Reset all to default** button on BW Credits → Emails: sets subject and body of every email type back to the default text in one step (with confirmation). The active flags and the admin-copy address stay untouched.
- The placeholder list on that page now includes `{first_name}`, `{course_type}`, `{course_level}`, `{contact_email}` and `{access_timing}`.

## [0.40.3] – 2026-10-05

### Changed
- Sign-off in the booking and access-details defaults: emoji now sits next to the name ("With warmth,\nHelena 🌸") instead of at the end of the greeting line.

## [0.40.2] – 2026-10-05

### Fixed
- Plugin e-mails (booking, access details, cancellation) went out without the WooCommerce / Kadence Email Designer styling: the header/footer templates were rendered but the CSS was never inlined. The mail is now run through WooCommerce's own `style_inline()` after wrapping.

### Changed
- Default booking-confirmation text now links to My Account so participants can view, manage or cancel their booking.

## [0.40.1] – 2026-10-05

### Added
- New e-mail placeholder `{access_timing}` — the phrase for when the access details are sent, derived from *Settings → Online Access → Send access details (hours before)* (e.g. "Two days before your class", "Before your class" for 0), translated to German. The default booking-confirmation text uses it instead of a fixed "Two days before".

## [0.40.0] – 2026-10-05

### Added
- New e-mail placeholders `{first_name}` (falls back to the display name), `{course_type}`, `{course_level}` (terms of the session) and `{contact_email}` (WooCommerce from address).

### Changed
- New default texts for the booking-confirmation and access-details e-mails (EN + DE). Already saved overrides are kept — use *Reset to default* under BW Credits → Emails to adopt the new texts.

## [0.39.1] – 2026-10-04

### Fixed
- `[bw_product_price]`, `[bw_product_price_per_unit]` and `[bw_product_tax_info]` now resolve the product from the current post when there is no `global $product` — previously they rendered empty inside an Elementor atomic Loop (`e-collection-loop`), which sets the post but not WooCommerce's global. `product_id` and `global $product` still take precedence.

## [0.39.0] – 2026-10-01

### Added
- **Settings → Online Access** — new section with a default **meeting link** and default **access details / notes**, used for every session that has none of its own. Resolved at read time like the default capacity: session fields stay empty and show the default as a greyed-out placeholder; a value on the session always wins. New `BW_Metaboxes::get_meeting_link()`/`get_access_info()` are used by the access-details email, `[bw_credits_course_access]` and the My Account booking list.
- **Send access details (hours before)** — `0` (default) keeps the previous event-driven behavior unchanged. With `N > 0`, the existing hourly cron sends the access details N hours before the session start to every booked participant who hasn't received them yet. This also covers participants who were already booked when a default link was set later. A booking or a link entered *inside* that window still sends immediately. The manual *Resend access details* button always sends immediately.

### Changed
- Access-details email type description under *BW Credits → Emails* now points to the new timing setting.
- `tests/test-emails.php` loads the real `includes/metaboxes.php` (instead of a constant-only stub) plus a minimal `$wpdb` stub; new checks cover the fallback, both timing modes, the cron and the manual resend.

## [0.38.0] – 2026-10-01

### Fixed
- **"&" in a course-type name showed up as "&amp;"** in the auto-generated course session title. Root cause: WordPress stores term names entity-escaped (`Ground &amp; Connect`), and `bw_cs_first_term()` returned that verbatim — so the auto-title saved a literal `&amp;` into `post_title`, and every other caller (admin "Course type" column, course list meta line, My Account booking meta line) escaped it a second time. `bw_cs_first_term()` now returns the decoded raw name. **Existing sessions keep their old title until they are saved once more** (re-saving regenerates the title).
- Same double-escaping class fixed at three remaining title outputs: the Bookings admin table's "Session" column, the slot title in the My Account booking list (`templates/user_bookings/user_bookings.php`), and the `{course_title}` email placeholder — the latter also showed `&amp;` in the plain-text **subject** line.
- `tests/test-emails.php`: new regression test for an `&` in the course title (subject shows `&`, body shows `&amp;` exactly once).

## [0.37.0] – 2026-09-30

### Added
- **`[bw_product_price]` shortcode** (`includes/product-pricing.php`) — the product's plain active price (sale price if on sale), formatted via `wc_price()`, e.g. `29,90 €`. Complements the existing `[bw_product_tax_info]`/`[bw_product_price_per_unit]`, same conventions (optional `product_id` attribute, defaults to the current product). Empty string only if the product has no price set at all — an actual price of `0` is shown as `0,00 €`, not treated as empty.

## [0.36.0] – 2026-09-30

### Added
- **CI workflow** (`.github/workflows/ci.yml`) — runs automatically on every pull request and push to `main`, no external review queue to wait on: `php -l` on every PHP file, the full regression test suite, and drift checks for both generated-file pipelines (translations, combined CSS/JS). A fast, deterministic complement to (not a replacement for) an actual code review.
- **Regression tests moved into the repository** under `tests/test-*.php` (`test-emails.php`, `test-product-features.php`, `test-product-pricing.php`) — previously these only existed as session-scratchpad files and were never committed, so they weren't runnable by anyone else (or by CI). Each test file stubs its own WordPress/WooCommerce/WPML environment and loads the real plugin file it covers directly, no test framework or WordPress install needed. New `tools/run-tests.php` runs every test file (each in its own PHP process, since they each define their own global stub functions) and aggregates pass/fail — `php tools/run-tests.php`.

### Fixed
- `languages/bw-credits-booking.pot`/`-de_DE.po` had stale `#:` source-location line numbers left over from v0.35.0 (it added a line to `bw-credits-booking.php` without re-running the i18n pipeline, since it introduced no new translatable strings) — regenerated. No effect on the compiled `.mo` (comments aren't compiled in), found by this release's own new CI drift check.

## [0.35.0] – 2026-09-30

### Added
- **Two new product-page shortcodes** (`includes/product-pricing.php`, new `BW_Product_Pricing` class), always available, no settings toggle:
  - `[bw_product_tax_info]` — the product's tax rate as a bare number (e.g. `20`), intentionally with no wrapping text like "incl. 20% VAT" — that wording belongs in the surrounding translatable content, not hardcoded in the shortcode. Moved into the plugin from a standalone snippet the user had been running under the tag `[product_tax_info]` — **renamed** to `[bw_product_tax_info]` to match the plugin's shortcode naming, and the snippet's hardcoded German "inkl. …% USt." text was dropped for the same multi-language reason. Update any existing usage of the old tag to the new one.
  - `[bw_product_price_per_unit]` — the product's price divided by its Credit Amount (`_bw_credit_amount`), e.g. a €150 / 10-credit package shows `15,00 €` — lets customers compare packages of different sizes. Formatted via `wc_price()` (shop currency settings). Empty for a product with no credit amount set.
  - Both default to the current product (WooCommerce's own `global $product`); accept an optional `product_id` attribute to target a different one.

## [0.34.0] – 2026-09-24

### Added
- **Configurable feature count**: new setting **"Number of features"** under *BW Credits → Settings* (default 3) controls how many title+description pairs appear per product, instead of a hardcoded 3. Lowering the count hides, but doesn't delete, data already saved in the now-hidden slots.
- **Help tooltips on the product edit screen**: each Feature Title/Description field now has a "?" tooltip showing its exact meta key and the matching `[bw_product_feature]` shortcode usage, so you don't need to look them up elsewhere.

### Fixed
- `range(1, 0)` in PHP returns `[1, 0]`, not an empty array — setting the feature count to 0 would have still made slot 1 available. Fixed in the internal slot-list helper (caught by a new regression test, no user-facing impact since this shipped in the same release as the configurable count).

## [0.33.0] – 2026-09-24

### Added
- **Product feature list**: 3 optional title+description pairs (`includes/product-features.php`, new `BW_Product_Features` class) on the WooCommerce Product edit screen — e.g. to list "Includes a mat", "Beginner friendly", etc. under a product. Stored as regular post meta (`_bw_feature_1_title`/`_bw_feature_1_desc` … `_bw_feature_3_desc`).
- Gated behind a new global switch, **"Product feature list"** under *BW Credits → Settings* — off by default. When off, neither the fields on the product edit screen nor the new shortcode show anything; already-saved values are kept, so turning it back on doesn't lose data.
- New shortcode `[bw_product_feature n="1" field="title"]` (`field`: `title` or `desc`) to pull an individual field into the product description or anywhere else — by design there's no automatic placement on the product page; place the shortcode where you want it, or read the meta key directly in a theme template. Defaults to the current product if no `product_id` attribute is given.

## [0.32.1] – 2026-09-16

### Fixed
- **Fatal error saving the language on the account dashboard**: `Call to undefined function wc_add_notice()`. The dashboard's save handler runs via `admin-post.php`, where `is_admin()` is true, so WooCommerce skips loading its frontend-only function files (including `wc_add_notice()`) even though the request originated from a frontend form. Replaced with the plugin's own redirect+notice pattern (already used for the email "Reset to default" action), which doesn't depend on any WooCommerce frontend-only function.
- **The chosen language is now captured automatically at registration** (`user_register`), not only once a customer proactively visits their account and clicks Save. Previously, the dropdown showed the currently active language as a live default but saved nothing until submitted — meaning a customer who never opens their account settings kept getting the old, request-dependent behavior this feature was meant to replace.

### Changed
- Renamed the field from "Email language" to "Language" for clarity — it's still specifically the language used for BW Credits emails, not a general site-language switcher, but "Email language" read as unclear rather than more precise.

## [0.32.0] – 2026-09-16

### Changed
- **Email language is now a persistent per-customer preference, not derived from context.** Previously, an unedited email default was translated based on whatever WordPress locale happened to be active for the request that triggered it (the page the customer was browsing at that moment, or the site's default for the reminder cron), while a customer-saved override was translated via WPML String Translation based on the *course session's* language — two different, both request-dependent mechanisms that could send the same customer German one time and English the next. Both are replaced by one persistent setting: a new **Email language** dropdown (on the WooCommerce account dashboard and *My Account → Edit account details*, `includes/email-language.php`, new `BW_Email_Language` class, stored as user meta `_bw_email_language`) that determines the language for all of a customer's future booking confirmation, cancellation, reminder, and access-details emails — only shown with WPML active and more than one language. The **Admin copy** is unaffected by a customer's choice and always sends in WPML's default site language, since it's read by the studio, not the customer.
- `BW_Emails::send()` now switches the active locale (`switch_to_locale()`) around the gettext-resolved default, using the customer's chosen language, so the shipped default text picks the right translation regardless of what triggered the send — this was the main gap, since the WPML-translation step alone never covered an unedited default that isn't set up in WPML String Translation.
- Removed `BW_Emails::slot_language()` (the course-session-language lookup it existed for is gone).

## [0.31.0] – 2026-09-16

Phase 2 of switching the plugin's source language from German to English (phase 1 was the text catalogue, [0.17.0](#0170--2026-09-04)): the 5 email templates (`includes/emails.php`, *BW Credits → Emails*) now default to English, with German delivered as a standard WordPress translation — the same mechanism, and the same split, as the text catalogue: an unedited default is translated automatically via gettext (.po/.mo, ships with the plugin, no setup needed); a saved custom text continues to be translated exclusively via WPML String Translation, as before.

### Added
- **"Reset to default" button** next to each email type's heading on *BW Credits → Emails* — overwrites just that type's saved subject and body with the current default text (with a confirmation prompt, since it discards any customization). Needed because a saved option value doesn't pick up a changed PHP default on its own; this is the supported way to pull in the new English/translated defaults below on a site that already saved this settings page.
- Admin placeholder hint now lists all 9 supported tokens — `{course_link}` and `{account_link}` were already substituted but missing from the hint text (pre-existing gap, fixed in passing).

### Changed
- **Email defaults are now English**, translated to German via gettext exactly like the text catalogue (see above).
- `languages/bw-credits-booking-de_DE.po`/`.mo` regenerated — includes the German translation for all 5 email types (subject + body) alongside the existing catalogue/UI strings. `tools/make-pot.php`/`make-de-po.php` gained a 4th source pass for `BW_Emails::defaults()`, mirroring how the text catalogue is already pulled in as a direct array iteration (not a scannable `__()` literal).

### Breaking change for saved email texts
- **Placeholder names in email templates changed to English**, matching the flip: `{kundenname}`→`{customer_name}`, `{kurs_titel}`→`{course_title}`, `{datum}`→`{date}`, `{uhrzeit}`→`{time}`, `{credits_verbleibend}`→`{credits_remaining}`, `{zugangsdaten}`→`{access_details}`, `{kurs_link}`→`{course_link}`, `{konto_link}`→`{account_link}` (`{meeting_link}` unchanged). If you've customized a subject or body under *BW Credits → Emails*, update its placeholders to the new names — otherwise substitution silently stops working for the old ones — or use the new **Reset to default** button to start over from the new (translated) default. There is no backward-compatible alias for the old tokens, same as the catalogue rename in v0.17.0.

## [0.30.0] – 2026-09-08

### Changed
- **Reorganized CSS/JS source layout for maintainability.** `assets/bwallet-frontend.css` and `assets/bwallet-frontend.js` (the files actually enqueued at runtime) are now generated — the source is split into `assets/base.css`/`base.js` (shared across all templates) plus one `<name>.css` per template folder (`templates/<name>/<name>.css`), so template-specific styles sit next to that template's `.php` file. JS only splits out one genuinely template-exclusive piece, `templates/course_list/course_list.js` (the AJAX session-list filter) — everything else (booking/cancel clicks, availability updates, balance refresh, the shared REST/nonce helpers) is used by multiple templates and stays in `assets/base.js`.
- New build tool `tools/build-assets.php` concatenates the source files into the two combined runtime files (same content, only reordered — no behavior change) and supports `--check` to detect a source change that wasn't rebuilt. `.github/workflows/release.yml` now runs it automatically before packaging a release, so a forgotten local build never ships stale assets.

## [0.29.0] – 2026-09-08

### Fixed
- `.github/workflows/release.yml`'s `Checkout` step now uses `fetch-depth: 0`. Without it, manually triggering the workflow (`workflow_dispatch`) with a short/abbreviated commit SHA (e.g. `07e3973`) made `actions/checkout@v4` treat the value as a branch/tag name pattern instead of a commit — the shallow fetch it built from that pattern matched nothing, and the step failed after three retries. A full-history checkout resolves any commit reference (short or full SHA, branch, or tag) correctly. Discovered while backfilling the 12 releases missing since v0.16.0 — the full 40-character SHAs worked around it, but this fixes the underlying issue so short SHAs work too. The normal `push`-triggered path was never affected (`github.sha` is always a full SHA there).

## [0.28.0] – 2026-09-08

### Added
- **Automated releases via GitHub Actions** (`.github/workflows/release.yml`): every push to `main` now reads the plugin version, tags it, builds a plugin ZIP, and publishes a GitHub Release automatically — no more manual `git tag` + "Draft a new release" steps. Skips itself if a release for the current version already exists (safe against repeated pushes without a version bump). Also supports manual triggering (`workflow_dispatch`, with a commit SHA/branch/tag input) to build a release for an older commit — used to backfill releases for versions that predate this workflow.

## [0.27.0] – 2026-09-07

### Added
- *BW Credits → Emails* now shows a note (when WPML is active) explaining that the page only edits the source text, with a direct link to WPML → String Translation (context *BW Credits*) — translations for these strings always worked correctly at send time, but the admin page gave no indication of where to enter them, which looked like switching the WPML admin-bar language did nothing.
- The email body field is now a WYSIWYG editor (`wp_editor()`, WordPress core, no extra library) instead of a plain textarea — links, bold text, and lists are preserved when saved.
- Every booking email is now wrapped in WooCommerce's own mailer header/footer (`WC()->mailer()->wrap_message()`), inheriting the logo/colors/footer text configured under *WooCommerce → Settings → Emails*, instead of a bare unstyled HTML shell. Falls back to the previous plain wrapper if WooCommerce's mailer is unavailable.
- Emails are now sent as `multipart/alternative`: a plain-text version is derived automatically from the HTML body (via WooCommerce's plain-text mailer wrapper) and attached alongside the HTML version — no separate plain-text field to maintain.

### Changed
- The email body option's sanitization changed from `sanitize_textarea_field()` (strips all HTML) to `wp_kses_post()` (keeps safe HTML), to match the new WYSIWYG editor. **Note**: any literal `<`/`>` characters in a previously-saved plain-text body will now be interpreted as HTML rather than shown as literal text — an unlikely edge case for typical booking-confirmation copy, but worth a quick look at any heavily customized email texts after upgrading.

## [0.26.0] – 2026-09-07

### Changed
- `.bw-course-slot-item` now uses `flex-wrap: nowrap` instead of `wrap`, so a session card's date block, title/info, and side content always stay on one line instead of occasionally wrapping onto multiple lines (most noticeable on the narrower cards of the 2-column desktop layout added in 0.25.0).

## [0.25.0] – 2026-09-07

### Added
- `[bw_credits_course_list]`'s filter bar now works over AJAX: selecting a Type/Level/Language dropdown refreshes the list in place (no page reload), and the resetting link does the same. New public read-only REST route `GET /wp-json/bw-credits/v1/course-list` powers this. The filter selection is still reflected in the URL (`bw_type`/`bw_level`/`bw_lang`, via `history.pushState`), so filtered views stay shareable/bookmarkable and the browser back/forward buttons still work. The filter form remains a real `method="get"` form throughout — with JavaScript disabled, or if a fetch fails, it still works exactly as before (full-page reload).
- `.bw-course-slot-item` cards now show two per row on wide screens (`min-width: 900px`), instead of always one full-width card per row.

### Changed
- `templates/course_list/course_list.php` split: the results themselves (empty message or the session list) now live in a new `templates/course_list/course_list-results.php` partial, so the AJAX response can return just that fragment. Both are overridable in a theme the same way as before.

## [0.24.0] – 2026-09-07

### Changed
- `[bw_credits_course_list]` rows: level/language, availability, and the book button/note are now grouped together in `.bw-course-slot-info` inside `.bw-course-slot-main` — the separate `.bw-course-slot-side` container is removed. On narrow screens each piece still gets its own line; on desktop (`min-width: 640px`) the card becomes a 2-row grid — the title on row 1, and the grouped info on row 2, laid out inline.
- **Breaking**: `show_filter` now defaults to `true` (previously `false`) — the type/level/language filter bar shows automatically on any page using `[bw_credits_course_list]`, as long as at least one of those taxonomies has terms. Pass `show_filter="false"` to hide it.

## [0.23.0] – 2026-09-07

### Changed
- **`[bw_credits_course_list]` redesigned**: each session row now shows a calendar-leaf date block (weekday, day, month, and time) instead of a plain time column, replacing the previous separate "grouped by day" heading — every row already carries its own date, so the heading was redundant and has been removed along with the now-unused `group_by_day` attribute (**breaking**: the attribute is simply ignored now if still passed, per `shortcode_atts()`'s normal handling of unknown attributes — remove it from any shortcode usages).
- The per-row meta line now shows only **Level** and **Language** (the course type is already part of the auto-generated session title, so showing it again was redundant). The existing type/level/language filter bar (`show_filter="true"`) is unchanged and still offers all three.
- Restyled session rows as cards and refreshed the filter bar's styling (`assets/bwallet-frontend.css`) to match.

## [0.22.0] – 2026-09-07

### Fixed
- **Auto-generated session titles no longer show double-escaped HTML entities.** A session title built from a taxonomy term containing `&` (e.g. `Ground & Connect`) is stored by WordPress' own save pipeline as `Ground &amp; Connect` — already-safe HTML. Four display sites (the session list `[bw_credits_course_list]`, the admin *Sessions* table, and two admin `<select>` dropdowns) wrapped that already-escaped title in `esc_html()` again, turning it into `Ground &amp;amp; Connect`, which browsers then rendered as the literal text `Ground &amp; Connect` instead of `Ground & Connect`. Fixed by no longer re-escaping `post_title` at those four call sites (`templates/course_list/course_list.php`, `includes/admin-pages.php`).

## [0.21.0] – 2026-09-04

Phase 4 of the English-source migration, and the last one in this series: `README.md` is now fully English.

### Changed
- **`README.md`** is now entirely in English — installation, database schema, WooCommerce product configuration, ACF dependency, the full shortcode reference, template customization, text customization, booking logic, REST API, PMPro integration, admin, emails, and the auto-update workflow. All 15 sections translated, no content dropped or restructured.
- Two illustrative shortcode-attribute examples (`format="..."` on `[bw_credits_course_availability]`, `empty_text`/`empty_link` on `[bw_credits_user_balance]`) now show English example text, matching the rest of the document — these are just examples of custom text you can put there, not the plugin's own defaults.
- The auto-title example date (`"Monday, June 2, 10:00 – Hatha Yoga"`) now uses English weekday/month names, matching what an English-locale WordPress site actually produces — the German original showed a German-locale example (`"Montag, 2. Juni …"`).

### Note
Intentionally left as-is: the literal email placeholder tokens (`{kundenname}`, `{kurs_titel}`, `{datum}`, etc.) and the WPML String Translation context name `BW Credits Texte` — both are exact strings from the (deliberately untouched) email subsystem's actual code, not prose to translate.

`CHANGELOG.md` itself keeps its existing German entries as historical record, unchanged — only new entries are written in English, as established starting with 0.17.0.

This completes the four-phase English-source migration: source code, comments, and documentation are now English throughout, with German available as a standard WordPress translation shipped alongside every plugin update.

---

## [0.20.0] – 2026-09-04

Phase 3 of the English-source migration: all code comments across the plugin are now English, plus a few genuinely user-facing strings that earlier phases missed.

### Changed
- **All PHP/JS/CSS code comments** across the plugin — `bw-credits-booking.php`, every file under `includes/`, all eight `templates/*/*.php` files, and `assets/bwallet-frontend.js`/`.css` — are now written in English. Comments were previously out of scope for the English-source migration; the codebase is now consistently English apart from one deliberate exception (see below).
- **The Templates admin page's descriptions** (`includes/templates.php`'s template registry, shown under *BW Credits → Templates*) are now English by default, translated the same way as everything else — this mirrors the `GROUPS`/description fix from 0.18.0, since the value has to be wrapped at its source in `templates.php`, not at the display call site.
- **The Emails settings page** (`includes/emails.php`) — its email-type labels/descriptions and the settings-page chrome (headings, field labels) are now English by default, translated via the standard pipeline. This page was out of scope for phases 1–2 (a separate subsystem) but was clearly the same kind of admin-facing string, so it's fixed now rather than left inconsistent.
- **The GitHub-updater's "View Details" text** (`includes/updater.php`) — the plugin description and the changelog fallback message shown in WordPress's plugin-update modal are now translated.

### Fixed
- **Five genuine user-facing strings** that earlier phases missed, found during the comment sweep — all in `bw-credits-booking.php`: the `set_no_show()` error, three `WP_Error` messages in `grant_credits()`/`revoke_credit()`/`admin_book_slot()`, and the two `[bw_demo_book_slot]`/`[bw_demo_cancel_booking]` demo shortcodes' output text. These were plain hardcoded German strings with no translation wrapper at all; they're now `__()`-wrapped and translated like everything else.

### Note
**Deliberately left untouched**: the actual default email subject/body content in `BW_Emails::defaults()` (the customer-facing wording of the booking confirmation, cancellation, reminder, access-details, and admin-copy emails) is a separate, WPML-driven subsystem with its own placeholder syntax (`{kundenname}`, `{kurs_titel}`, etc.) — translating the business copy itself is a bigger content decision than a comment sweep, and is left for a future release if wanted.

Still to come: an English README (the CHANGELOG stays German for historical entries, English going forward, as already noted in 0.17.0).

---

## [0.19.0] – 2026-09-04

Phase 2b of the English-source migration: the admin screens and the frontend booking/cancel JS messages are now English source, with German covered by the same translation pipeline.

### Changed
- **~160 previously hardcoded German strings** across `includes/admin-pages.php`, `includes/metaboxes.php`, and `includes/settings.php` — page headings, table columns, form labels, button text, confirmation dialogs, admin notices, and the shortcode reference table — are now English source, wrapped with the appropriate WordPress i18n function (`esc_html__()`, `esc_attr__()`, `_e()`, or plain `__()` depending on context) and covered by the German `.po`/`.mo`.
- **`includes/admin.php`**: the remaining ACF/WooCommerce product-field descriptions and labels are now wrapped and translated.
- **CSV attendee export** (*BW Credits → [a session] → Export*) headers are translated the same way as the on-screen table they mirror.
- **Frontend booking/cancel JS messages** (`assets/bwallet-frontend.js`) are now sourced from PHP via a new `i18n` key on the existing `BW_BWALLET` script-localization object, instead of being hardcoded in the JS file — so they're translated exactly like everything else.
- `tools/scan-source-strings.php` (added in 0.18.0) now covers all five files above; `tools/make-de-po.php`'s validation continues to fail loudly on anything left untranslated.

### Note
Still to come in a later release: translating the remaining code comments to English, and an English README (the CHANGELOG stays German for historical entries, English going forward, as already noted in 0.17.0).

---

## [0.18.0] – 2026-09-04

Phase 2a of the English-source migration: build tooling to cover the remaining hardcoded strings in the admin screens, plus two fixes surfaced along the way.

### Added
- **`tools/scan-source-strings.php`**: a dependency-free PHP scanner (using `token_get_all()`, since neither `xgettext` nor `msgfmt` exist in the build environment) that finds literal-string calls to `__()`/`esc_html__()`/`esc_html_e()`/`esc_attr__()`/`esc_attr_e()`/`_e()` using the `bw-credits-booking` text domain across the admin-facing PHP files. Unlike the text catalogue's runtime-variable strings, these are genuine literals a scanner can see safely.
- **`tools/make-pot.php`** now merges three sources into one `.pot`: the text catalogue (unchanged), `BW_Text::GROUPS` headings (new), and the scanner's output (new) — deduplicated by text across all three.
- **`tools/make-de-po.php`**'s `MISSING:`/`EXTRA:` validation now checks the combined set from all three sources, so a newly-wrapped string can never silently ship without a German translation.

### Fixed
- **`includes/text.php`'s `GROUPS` headings and the Text-Katalog admin screen's per-entry descriptions are now translatable.** Phase 1 left these two spots unwrapped because the fix could only happen at their `admin-pages.php` render call sites, not in `text.php` itself (PHP forbids function calls in `const` initializers) — done now.
- **A pre-existing bug in `includes/admin.php`**: the `course_slot` admin list's column headers (`Title`, `Start`, `Level`, `Type`, `Language`) called `__()` with no text domain, so they silently fell back to WordPress core's own translation instead of this plugin's — never actually translatable by this plugin's `.mo`, even though the text was already English. Fixed by adding the domain argument.

### Note
This is phase 2a — the actual ~190 hardcoded strings across `admin-pages.php`, `metaboxes.php`, `settings.php` and the JS booking/cancel messages are still German-only, and are covered in the next release (2b), which builds on this tooling.

---

## [0.17.0] – 2026-09-04

Phase 1 of switching the plugin's source language from German to English: the text catalogue (`includes/text.php`, admin/frontend copy shown to users) now defaults to English, with German delivered as a standard WordPress translation.

### Changed
- **Text catalogue defaults are now English.** All 57 entries in `includes/text.php` (booking/cancellation labels, error messages, account overview, etc.) — previously German — are now English source text, resolved through the existing `__()`/gettext call that was already in place.
- **German is now a real WordPress translation**, not the hardcoded default: `languages/bw-credits-booking-de_DE.po`/`.mo` ship in this release with the original German wording for every catalogue text, loaded automatically via the plugin's existing `load_plugin_textdomain()` call on any site running with German as its WordPress language. No admin setup needed. Since this plugin isn't hosted on wordpress.org, there's no separate "update translations" channel — the `.mo` file simply ships with the plugin itself and updates whenever the plugin updates, same as every other file.
- New build tooling under `tools/`: `make-pot.php` (fixed — a pre-existing bug left multi-line text unescaped in the generated `.pot`), `make-de-po.php` (generates the German `.po` from a maintained translation-memory map, validated against the live catalogue), and `make-mo.php` (a dependency-free PHP `.po`→`.mo` compiler with a built-in self-check, since this environment has no `msgfmt`).

### Breaking change for saved text overrides
- **Placeholder names inside catalogue texts changed to English** to stay consistent with the flip: `{frei}`→`{free}`, `{datum}`→`{date}`, `{credits_hinzugefuegt}`→`{credits_added}`, `{credits_verbleibend}`→`{credits_remaining}`, `{konto_link}`→`{account_link}`. If you've customized a text under *BW Credits → Texte* that uses one of these placeholders, update it to the new placeholder name — otherwise the substitution silently stops working for that override. (This does **not** affect the separate email-template placeholders under *BW Credits → E-Mails*, e.g. `{datum}`/`{kurs_link}` there — those are a different, untouched system.)

### Note
This is phase 1 of a larger, multi-release effort. Still to come in later releases: the ~100+ remaining hardcoded strings in the admin screens and the booking/cancel buttons' JS messages, a full translation of code comments, and an English README.

---

## [0.16.1] – 2026-09-02

Zwei Fehler aus dem Produktions-Log beim Stornieren einer Buchung.

### Behoben
- **`Duplicate entry '...-0' for key 'uniq_active_user_slot'` beim Stornieren.** Die Spalte `is_active` wurde seit v0.8.0 (DB-Version 3) im Code als nullable definiert, damit stornierte Buchungen (`is_active=NULL`) nie mit dem Unique-Index kollidieren. `dbDelta()` stellt bestehende Spalten aber nicht zuverlässig von `NOT NULL` auf `NULL` um — auf Sites, die vor v0.8.0 installiert und seither nur aktualisiert wurden, blieb die Spalte `NOT NULL`, wodurch ein geschriebenes `NULL` von MySQL im nicht-strict Modus still zu `0` konvertiert wurde und die zweite Stornierung desselben Termins mit einer vorherigen kollidierte. Eine neue Migration (DB-Version 4) stellt die Spalte jetzt per explizitem `ALTER TABLE ... MODIFY is_active TINYINT(1) NULL DEFAULT 1` um (statt über `dbDelta()`) und räumt betroffene Zeilen erneut auf.
- **Fataler Fehler `Call to undefined method WP_Error::get_message()`** beim Buchen/Stornieren über die REST-API oder die Demo-Shortcodes. Der korrekte Methodenname ist `get_error_message()` — vier Stellen betroffen, die Fehlerantwort kommt jetzt wie vorgesehen als saubere `400`-Antwort statt eines Serverabsturzes zurück.

---

## [0.16.0] – 2026-09-02

Drei Punkte aus dem Praxistest des Buchungs-Workflows.

### Neu
- **Login-Link führt zu My Account statt `wp-login.php`.** „Bitte einloggen um zu buchen" auf der Terminliste verlinkt jetzt auf die WooCommerce-My-Account-Seite, mit Rücksprung zum ursprünglichen Termin nach dem Login (über einen neuen `woocommerce_login_redirect`-Filter, der das Ziel gegen die eigene Domain prüft). Ohne WooCommerce bleibt `wp_login_url()` als Rückfall.
- **`{kurs_link}` und `{konto_link}`** in Buchungsbestätigung, Stornierung und Erinnerung — Link zum Termin bzw. zur My-Account-Seite, wo Kunden ihre Buchungen selbst verwalten. Beide Mails existierten bereits seit v0.8.0; ihnen fehlte nur der Weg zurück ins Konto.
- **Guthaben-Hinweis in der WooCommerce-Bestell-Mail.** Nach einem Credit-Kauf zeigt die Woo-eigene „Bestellung abgeschlossen"-Mail jetzt einen Abschnitt mit der Anzahl neu gutgeschriebener Credits, dem aktuellen Gesamtguthaben und einem Link zu My Account — über `woocommerce_email_order_details`, ohne Eingriff in Woo-Mail-Templates. Kein zusätzlicher Mail-Typ, funktioniert für HTML- und Klartext-Mails gleichermaßen.

### Hinweis
`[bw_credits_user_balance]` zeigt weiterhin absichtlich nichts an, wenn kein Credit-Produkt im Warenkorb liegt (seit v0.15.0) — kein Bug.

---

## [0.15.0] – 2026-09-02

### Neu
- **Template-Konsolidierung: 20 Dateien → 8.** Jeder Shortcode hat jetzt genau eine Template-Datei, benannt nach dem Shortcode selbst (`course_booking/course_booking.php` statt vormals `booking/action.php` + `booking/note.php` in getrennten Ordnern). Wer einen Shortcode anpassen will, öffnet eine Datei statt mehrere zusammengehörige zu suchen. Alle Hooks (`bw_before_slot_item` usw.) bleiben erhalten, feuern jetzt innerhalb der jeweils einen Datei.
- **„In Theme kopieren"-Button** auf *BW Credits → Templates* — kopiert eine Vorlage direkt ins aktive Theme, keine manuelle Dateiarbeit mehr nötig. Erscheint nur bei Templates ohne bestehenden Override.
- **`[bw_credits_user_balance]` erscheint nur noch mit Credit-Paket im Warenkorb.** Aus dem allgegenwärtigen Guthaben-Zähler wird ein gezielter Hinweis während des Kaufs — z. B. auf der Warenkorb- oder Checkout-Seite. Gilt unabhängig vom `mode`-Attribut und betrifft ausschließlich diesen Shortcode; die Konto-Übersicht berechnet ihr Guthaben weiterhin unabhängig davon.
- **Kommende Kurse im WooCommerce-Dashboard.** `[bw_credits_view_overview]` zeigt statt des einen nächsten gebuchten Termins jetzt eine kurze Liste kommender Kurstermine — mit Verfügbarkeit und Buchen/Stornieren-Button, durch Wiederverwendung der Terminliste. Ein bereits gebuchter Termin darin zeigt automatisch „Stornieren" statt „Buchen". Neues Attribut `next_limit` (Standard 5).

### Geändert
- Text-Katalog: `overview.next.label`/`overview.next.none` durch `overview.upcoming.label` ersetzt — der Leerfall läuft jetzt über die ohnehin vorhandene Leermeldung der Terminliste.

---

## [0.14.0] – 2026-09-02

Acht Änderungen aus einer Sammel-Rückmeldung, größter Posten ist die
Ausweitung des Template-Systems auf alle übrigen Shortcode-Ausgaben —
bisher hatte nur die Terminliste eigene Templates.

### Neu
- **16 weitere Templates** für Buchen/Stornieren-Button, Hinweise, Verfügbarkeit, Guthaben (beide Modi), Buchungsliste, Guthaben-Details, Zugangsdaten und Konto-Übersicht — die Registry wächst von 4 auf 20 Einträge, alle unter *BW Credits → Templates* sichtbar.
- Zwei neue Hooks für Eingriffe ohne Theme-Kopie: `bw_before_bookings_item`/`bw_after_bookings_item` und `bw_before_credits_item`/`bw_after_credits_item`.
- **CSS-Root-Variablen für Textfarben** (`--bw-color-primary/secondary/text/accent/success/warning/error/info`), mit Fallback auf WordPress' Global-Styles-Presets (`--wp--preset--color--*`) und dahinter einen statischen Wert. Die vier zuvor uneinheitlichen Grauwerte (`#444`/`#555`/`#666`/`#777`) sind zu einem Sekundär-Ton zusammengeführt.
- **Verfügbarkeits-Schwelle** (Einstellung, Standard 5): ab dieser Zahl freier Plätze erscheint „mehr als N Plätze frei" statt der exakten Zahl. Der dritte Zustand (`data-bw-state="many"`) aktualisiert sich wie die anderen beiden live ohne Neuladen.

### Geändert
- **Auto-Titel enthält nur noch den Namen der Kursart** (z. B. „Hatha Yoga") statt zusätzlich Datum und Uhrzeit — die Startzeit wird in Terminliste und Buchungsliste bereits separat angezeigt. Ohne zugeordnete Kursart bleibt ein vorhandener Titel unverändert. `bw_slot_title_format` entfällt, ersetzt durch den Filter `bw_slot_title`.
- Katalogtext `booking.note.no_credits`: „Du hast keine Credits mehr." → „Du hast keine Credits." — passt jetzt auch für Kunden ohne bisherige Buchung.
- **My-Account-Übersicht**: CSS-Klassen von `bw-overview*` auf `bw-credits-overview*` umbenannt; neuer Link „Guthaben aufladen" neben „Meine Bestellungen".
- **README**: ACF-Abschnitt korrigiert — nur `start_datetime` ist noch ein ACF-Feld, `capacity`/`booked_count` sind seit v0.8.0 plugin-eigene Metaboxen, das nirgends gelesene `duration`-Feld ist raus.

### Entfernt
- **Shop-URL-Einstellung** vollständig entfernt, inklusive des Shortcode-Attributs `shop_url`. Alle Aufladen-Links nutzen jetzt ausschließlich `wc_get_page_permalink('shop')`.
- **Alte Shortcode-Namen** (`bw_course_slots`, `bw_slot_action`, `bw_availability`, `bw_my_bookings`, `bw_balance_inline`, `bw_credits_balance`, `bw_book_button`, `bw_cancel_button`) sind nicht mehr registriert — kein Alias-Mechanismus, keine Nutzungserfassung, kein Admin-Hinweis mehr. Seiten die noch alte Namen verwenden, zeigen ab dieser Version nichts mehr an.

---

## [0.13.0] – 2026-09-02

Trennt die letzte der drei Ebenen: **Struktur** (Markup) ist jetzt vom Code
getrennt, nach WooCommerce-Vorbild im Theme überschreibbar. Wortlaut (0.12.0)
und Sprache waren bereits getrennt — die Reihenfolge war mit Absicht:
die Templates entstehen dadurch ohne ein einziges deutsches Wort, eine
Theme-Kopie legt also nur das Layout fest, nie die Formulierung.

### Neu
- **Template-System** (`includes/templates.php`) — `bw_locate_template()` und `bw_get_template()` suchen Child-Theme → Parent-Theme → Plugin, exakt wie bei WooCommerce.
- **Vier Templates für die Terminliste** unter `templates/course-list/`: `list.php` (Rahmen, Tagesgruppierung), `item.php` (eine Terminzeile), `filter.php` (Filterformular), `empty.php` (Meldung ohne Treffer). Jedes mit `@version`-Header und dokumentierten `@var`-Variablen.
- **Seite BW Credits → Templates** — zeigt je Template ob eine Theme-Kopie existiert und markiert sie als veraltet, sobald ihr `@version` hinter der Plugin-Version zurückliegt. Ohne das fällt eine vergessene alte Kopie oft erst Monate später auf, wenn sie eine neue Funktion verschluckt.
- **Drei Hooks** für Eingriffe ohne Theme-Kopie: `bw_before_course_list` / `bw_after_course_list`, `bw_before_slot_item` / `bw_after_slot_item`, und der Filter `bw_course_list_query_args` für die zugrundeliegende `WP_Query`.

### Geändert
- `includes/course-list.php` enthält kein Markup mehr — nur noch Abfrage-Logik und `bw_get_template()`-Aufrufe.

### Nicht enthalten
Buchungsliste und Konto-Übersicht folgen als Templates in einer späteren Version, sobald sich das Muster an der Terminliste bewährt hat.

---

## [0.12.0] – 2026-09-02

Trennt drei Ebenen, die bisher im Code vermischt waren: **Struktur** (Markup),
**Wortlaut** (welche Worte) und **Sprache** (Übersetzung). Diese Version bringt
Wortlaut und Sprache; die Templates folgen in 0.13.0 — dann entstehen sie ohne
ein einziges deutsches Wort darin.

### Neu
- **Text-Katalog** (`includes/text.php`) mit 54 Einträgen. Jeder Text hat einen Schlüssel, einen Standard, eine Beschreibung und eine Gruppe. Ein neuer Text braucht einen einzigen Array-Eintrag und erscheint dadurch automatisch auf der Einstellungsseite, in der WPML-Registrierung und in der `.pot`.
- **Seite BW Credits → Texte** — alle Texte nach Gruppen sortiert, mit Standard als Platzhalter. Gespeichert wird nur, was tatsächlich abweicht: eine einzige Option statt 54 Datenbankeinträgen.
- **Übersetzbarkeit** — Textdomain `bw-credits-booking`, `load_plugin_textdomain()`, `languages/bw-credits-booking.pot`. Zusätzlich WPML-Registrierung im Kontext *BW Credits Texte*.
- **`tools/make-pot.php`** erzeugt die `.pot` aus dem Katalog. Nötig, weil die Standards zur Laufzeit als Variable an `__()` gehen — das übersetzt korrekt, ist für `xgettext` aber unsichtbar.

### Behoben
- **Fehlermeldungen erschienen beim Kunden auf Englisch.** Wer einen vollen Kurs buchen wollte, bekam „Slot is full.", wer kein Guthaben hatte „No available credits." — beides ging über die REST-Schnittstelle direkt in die Meldungszeile auf der Seite. Betraf 23 Meldungen.
- **Derselbe Fehlercode lieferte je nach Pfad unterschiedlichen Text** — `bw_booking_not_found`, `bw_not_active`, `bw_cancel_failed` und `bw_bookedcount_failed` existierten in deutscher und englischer Fassung nebeneinander. Jetzt eine Quelle je Code.

### Geändert
- Shortcode-Attribute für Beschriftungen sind standardmäßig leer und greifen auf den Katalog zurück. Gesetzte Attribute wirken unverändert.
- Nicht enthalten: Adminbereich und die beiden Demo-Shortcodes behalten ihre festen Texte.

---

## [0.11.0] – 2026-09-01

### Neu
- **`[bw_credits_user_balance mode="empty_only"]`** — die Guthaben-Anzeige wird zur Aufforderung zum Nachkaufen: sichtbar nur wenn der Kunde eingeloggt ist, schon einmal Guthaben hatte und jetzt keines mehr hat. Wer nie Credits hatte, sieht nichts.

  „Schon einmal Guthaben gehabt" zählt jede Herkunft mit — auch manuelle Gutschriften aus Willkommensaktionen wie Newsletter-Anmeldung oder Aktionszeitraum. Geprüft wird über `total` aus `get_credit_summary()`, ohne neue Datenhaltung.

  Der Hinweis erscheint **sofort** wenn der letzte Credit verbucht wird. Beide Zustände stehen im Markup und werden über `data-bw-state` umgeschaltet — dasselbe Muster wie bei der Verfügbarkeitsanzeige. Ohne das erschiene der Hinweis erst nach einem Neuladen, also gerade nicht in dem Moment in dem er zählt.

  Neue Attribute: `mode`, `empty_text`, `empty_link`, `shop_url`.

- **Einstellung Shop-Seite** (`bw_shop_url`) — wohin Kunden zum Aufladen geschickt werden. Leer lassen nutzt die WooCommerce-Shopseite.

### Geändert
- Der Hinweis „Du hast keine Credits mehr" bei `[bw_credits_course_booking]` verlinkt jetzt auf die Shop-Seite. Bisher stand dort eine Aufforderung ohne Ziel.

---

## [0.10.0] – 2026-09-01

Vereinheitlicht die Shortcode-Namen und schließt drei Lücken, die beim
Durchspielen des Kundenprozesses aufgefallen sind.

### Namensschema

Alle Frontend-Shortcodes folgen jetzt `bw_credits_{gruppe}_{name}` mit drei
Gruppen: **course** (spricht über einen Termin), **user** (über den
eingeloggten Kunden), **view** (zusammengesetzte Ansicht).

| Alt | Neu |
|---|---|
| `bw_course_slots` | `bw_credits_course_list` |
| `bw_slot_action` | `bw_credits_course_booking` |
| `bw_availability` | `bw_credits_course_availability` |
| `bw_my_bookings` | `bw_credits_user_bookings` |
| `bw_balance_inline` | `bw_credits_user_balance` |
| `bw_credits_balance` | `bw_credits_user_balance` mit `format="block"` |
| `bw_book_button` / `bw_cancel_button` | `bw_credits_course_booking` |

Die alten Namen funktionieren weiterhin. Der frühere Parameter `slot_id` wird
automatisch auf `course_id` übersetzt.

### Neu
- **`[bw_credits_course_access]`** — Meeting-Link und Zugangsdaten im Frontend, sichtbar ausschließlich für eingeloggte Nutzer mit aktiver Buchung für diesen Termin. Bisher erreichten die Zugangsdaten den Kunden nur per E-Mail.
- **`[bw_credits_user_credits]`** — Guthaben im Detail: Herkunft und Ablaufdatum, gebündelt statt einzeln. Was in den nächsten 30 Tagen verfällt, wird hervorgehoben. Bisher sah der Kunde nur eine Zahl.
- **`[bw_credits_view_overview]`** — Guthaben, nächster Termin samt Zugangsdaten und Einstiegslinks. Steht automatisch im WooCommerce-Konto-Dashboard.
- **Seite BW Credits → Shortcodes** — vollständige Referenz aller Shortcodes und eine Liste der Seiten, die noch alte Namen verwenden, mit Bearbeiten-Link.

### Geändert
- `bw_balance_inline` und `bw_credits_balance` sind zu `bw_credits_user_balance` mit `format="inline|block"` zusammengefasst — beide taten dasselbe in unterschiedlichem Markup.
- `[bw_credits_user_bookings]` zeigt bei gebuchten Terminen die Zugangsdaten mit an (`show_access="false"` schaltet das ab).
- Das Konto-Dashboard zeigt die Übersicht über der Buchungsliste.
- Die Shortcode-Registrierung liegt jetzt zentral in `includes/shortcodes.php`.

### Hinweis
`[bw_demo_book_slot]` und `[bw_demo_cancel_booking]` sind unverändert. Sie
führen die Buchung beim **Seitenaufruf** aus, nicht auf Klick — ein
eingeloggter Besucher verbraucht damit ungewollt einen Credit. Sie gehören
nicht auf öffentliche Seiten.

---

## [0.9.0] – 2026-08-28

Übernimmt Funktionen, die bisher als externe Snippets liefen.

### Neu
- **`[bw_course_slots]`** — Terminliste mit kommenden Terminen, gruppiert nach Tagen, mit freien Plätzen und Buchen-Button. Optionale Auswahlfelder für Kursart, Level und Sprache (`show_filter="true"`), Vorfilterung über Attribute, Begrenzung auf die nächsten N Tage.
- **Classic Editor** für Kurstermine — die Metaboxen stehen damit an der gewohnten Stelle statt in der unteren Leiste des Block-Editors

### Geändert
- **Auto-Titel** jetzt `"Montag, 2. Juni 10:00 – Hatha Yoga"` statt `"2.6.26 10:00 – Hatha Yoga – German"`. Wochentag und Monat kommen über `wp_date()` aus der WordPress-Locale; das Format ist über den Filter `bw_slot_title_format` anpassbar. Die Sprache steht weiterhin als eigene Spalte in der Listenansicht.
- Die Zeitberechnung im Auto-Titel nutzt die WordPress-Zeitzone statt der Serverzeit

### Hinweis zu externen Snippets

Mit dieser Version können folgende Snippets entfallen — sie sind im Plugin enthalten und kollidieren sonst:

| Snippet | Grund |
|---|---|
| `booked_count` readonly + Woo-Produktfelder | doppelt — die Produktfelder erscheinen sonst zweimal |
| Auto-Titel für `course_slot` | doppelt — beide schreiben `post_title`, das Ergebnis hängt von der Ladereihenfolge ab |
| `[bw_course_slot_output]` | war Platzhalter mit Beispieldaten, ersetzt durch `[bw_course_slots]` |
| `[bw_course_slots]` (Snippet-Fassung) | ersetzt durch die Plugin-Fassung |
| Gutenberg-Abschaltung | im Plugin, nutzt den eingestellten Inhaltstyp |

---

## [0.8.0] – 2026-08-28

### Neu — Adminbereich
- **Menü BW Credits** mit Einstellungen, Termine, Buchungen, Credits, E-Mails (Berechtigung `manage_options`)
- **Inhaltstyp der Termine frei wählbar** — das Plugin ist nicht mehr an einen von ACF registrierten `course_slot` gebunden
- **Metaboxen am Termin**: Kapazität (mit Fallback auf Standardwert und Überbuchungs-Warnung), Online-Zugang, Teilnehmerliste
- **Teilnehmerliste** mit Stornieren, „Nicht erschienen" und CSV-Export der Anwesenheitsliste
- **Credits-Verwaltung**: Guthaben einsehen, manuell gutschreiben (`source = manual`) und einzeln entwerten
- **Walk-in-Buchungen** durch den Admin, optional als Freiplatz ohne Credit-Abzug

### Neu — E-Mails
- Fünf Typen mit Schalter, Betreff und Text: Buchung, Storno, Erinnerung, Zugangsdaten, Admin-Kopie
- **Erinnerungs-Cron** stündlich, `reminded_at` verhindert Doppelversand
- **Zugangsdaten-Versand** ereignisgesteuert: beim ersten Eintragen des Meeting-Links an alle bestehenden Buchungen, bei späteren Buchungen sofort; `access_sent_at` verhindert Doppelversand
- WPML String Translation, Sprache des Termins bestimmt die Sprache der Mail

### Neu — Frontend
- **`[bw_slot_action]`** — ein Button der je nach Zustand bucht oder storniert und ohne Neuladen umschaltet
- **`[bw_availability]`** — freie Plätze, auch ohne Login sichtbar, aktualisiert sich nach Buchung und Storno
- Beide erkennen die Slot-ID automatisch aus dem aktuellen Beitrag
- `[bw_my_bookings]` zeigt zusätzlich Kurstyp, Level und Sprache und erscheint automatisch im WooCommerce-Konto-Dashboard

### Neu — WooCommerce
- Bestellung erstattet oder storniert → noch verfügbare Credits daraus werden entwertet, verbrauchte bleiben unangetastet

### Behoben
- **Zweites Storno pro Benutzer und Termin schlug fehl** — der Unique-Index `(user_id, slot_id, is_active)` kollidierte, weil beim Stornieren `is_active = 0` gesetzt wurde. Jetzt `NULL`, wovon MySQL beliebig viele zulässt.
- **Assets luden auf Page-Builder-Seiten nicht** — die Shortcode-Erkennung prüfte `post_content`, Elementor und Oxygen legen ihren Inhalt aber in Postmeta ab. Assets werden jetzt vom Shortcode selbst eingebunden.
- **`booked_count` wurde veraltet gecacht** — Raw-SQL-Schreibzugriffe invalidieren jetzt den Meta-Cache
- **Abgelaufener Nonce bei Full-Page-Caching** — das JS holt bei 401/403 einen frischen Nonce und wiederholt den Request einmal

### Datenbank
- Migration v3: `reminded_at` und `access_sent_at` in `bwallet_bookings`, `is_active` NULL-fähig
- `CREDIT_SOURCES` kennt zusätzlich `manual`

---

## [0.7.0] – 2026-05-28

### Neu
- **PMPro Membership Integration** (`includes/membership.php`): Optionale Unterstützung für Paid Memberships Pro. Credits mit `source = membership` laufen automatisch ab wenn die Mitgliedschaft gekündigt wird. Vollständig in `function_exists()` gekapselt — kein Fehler ohne PMPro.
- **Credit Source Feld** in WooCommerce-Produkten: Neues Dropdown-Feld `_bw_credit_source` (Purchase / Membership) im Tab Allgemein.
- **DB-Migration v2**: Neue Spalte `source VARCHAR(20) DEFAULT 'purchase'` in `wp_bwallet_credits`. Bestehende Credits erhalten automatisch den Default `purchase`.

### Geändert
- `handle_order_completed()` liest `_bw_credit_source` vom Produkt und übergibt den Wert an `add_credit_units()`
- `add_credit_units()` akzeptiert neuen `source`-Parameter (validiert: `purchase` | `membership`)
- Neue Konstante `PM_CREDIT_SOURCE`, `DB_VERSION = 2`

---

## [0.6.0] – 2026-05-28

### Neu
- **GitHub Auto-Updater** (`includes/updater.php`): WordPress zeigt neue Releases automatisch unter *Plugins → Updates* an (GitHub Releases API, Cache 12 h).
- Fix WooCommerce Helper Warning (`Undefined array key 1`): Updater trägt Plugin jetzt immer in `no_update[]` ein und liefert vollständige Update-Objekte mit allen Standard-WP-Feldern.

---

## [0.5.0] – 2026-05-28

### Neu
- **`[bw_my_bookings]` Shortcode**: Zeigt alle Buchungen des eingeloggten Nutzers mit Status-Badges (grün/rot) und Stornieren-Button.
- **Admin-Columns** für `course_slot`: Start, Level, Type, Language — alle sortierbar (Datum via `meta_key`, Taxonomien via SQL JOIN).
- **Auto-Titel** für `course_slot` beim Speichern via `acf/save_post`: Format `"23.2.26 17:00 – Hatha Yoga – German"`, Rekursionsschutz via `static $running`.
- **`booked_count` readonly** im ACF-Admin-Formular (via `acf/prepare_field`).
- WooCommerce Produktfelder Credit Amount + Valid Days ins Plugin integriert (aus Snippets).

### Admin
- Snippets aus der WordPress-Codebase in `includes/admin.php` konsolidiert

---

## [0.4.0] – 2026-05-27

### Neu
- **Vergangenheitssperre**: Buchungen für Slots deren `start_datetime` in der Vergangenheit liegt werden mit HTTP 400 abgelehnt.
- `get_slot_start_datetime()` erkennt beide ACF-Formate (`Y-m-d H:i:s` und `Y-m-d H:i`).

---

## [0.3.0] – 2026-05-27

### Initial-Release
- `wp_bwallet_credits` Tabelle: 1 Credit = 1 Zeile, FIFO-Verbrauch, Ablaufdatum, Status (`available` / `used` / `expired`)
- `wp_bwallet_bookings` Tabelle: Buchungen mit `booked` / `cancelled` Status
- WooCommerce Order Completed Hook → Credits gutschreiben
- REST Endpunkte: `/book`, `/cancel`, `/balance` (Nonce-gesichert)
- DB-Transaktion mit `SELECT … FOR UPDATE` für Race-Condition-Schutz bei Buchungen
- Shortcodes: `[bw_book_button]`, `[bw_cancel_button]`, `[bw_balance_inline]`, `[bw_credits_balance]`
- Frontend CSS + JS (`assets/bwallet-frontend.css`, `assets/bwallet-frontend.js`)
