<?php
/**
 * WooCommerce Customizations
 * Custom hooks and modifications for WooCommerce integration
 *
 * @package Nera_Competitions
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
  exit();
}

/**
 * Resolve purchase-card quantity selector layout (buttons or slider).
 *
 * Product override wins when set to buttons or slider; inherit/empty uses Theme Settings → WooCommerce.
 *
 * @param int|null $product_id Product post ID.
 * @return string buttons|slider
 */
function nera_get_quantity_selector_layout(?int $product_id = null): string
{
  $allowed = ['buttons', 'slider'];

  if ($product_id && function_exists('get_field')) {
    $product_layout = get_field('quantity_selector_layout', $product_id);
    if (is_string($product_layout) && in_array($product_layout, $allowed, true)) {
      return $product_layout;
    }
  }

  $global = function_exists('get_field') ? get_field('quantity_selector_layout', 'option') : 'buttons';

  return in_array($global, $allowed, true) ? $global : 'buttons';
}

/**
 * Resolve mobile purchase card layout (default or details_first).
 *
 * Product override wins when set to default or details_first; inherit/empty uses Theme Settings → WooCommerce.
 *
 * @param int|null $product_id Product post ID.
 * @return string default|details_first
 */
function nera_get_mobile_card_layout(?int $product_id = null): string
{
  $allowed = ['default', 'details_first'];

  if ($product_id && function_exists('get_field')) {
    $override = get_field('mobile_card_layout', $product_id);
    if (is_string($override) && in_array($override, $allowed, true)) {
      return $override;
    }
  }

  $global = function_exists('get_field') ? get_field('mobile_card_layout', 'option') : 'default';
  return in_array($global, $allowed, true) ? $global : 'default';
}

/**
 * Whether the Product Components block (the "Add Component" area — see
 * inc/acf/product-components/acf-product-components.php) applies to this
 * product: the site-wide switch is on, AND the product is a lottery product
 * (the only single-product template this block is built for).
 *
 * @param WC_Product|null $product Product to check.
 * @return bool
 */
function nera_product_components_enabled(?WC_Product $product): bool
{
  if (!$product) {
    return false;
  }

  $enabled = function_exists('get_field') ? (bool) get_field('enable_product_components', 'option') : false;
  if (!$enabled) {
    return false;
  }

  return method_exists($product, 'is_type') && $product->is_type('lottery');
}

/**
 * Resolve whether the Entry List tab is shown on a product page.
 *
 * Product show/hide wins; inherit/empty uses Theme Settings → WooCommerce.
 * Legacy true_false postmeta (0 = hide, 1 = inherit global) is supported.
 *
 * @param int|null $product_id Product post ID.
 * @return bool
 */
function nera_show_entry_list_tab(?int $product_id = null): bool
{
  $global = true;
  if (function_exists('get_field')) {
    $global_value = get_field('show_entry_list_tab', 'option');
    $global = $global_value === null ? true : (bool) $global_value;
  }

  if (!$product_id || !function_exists('get_field')) {
    return $global;
  }

  $override = get_field('show_entry_list_tab', $product_id);

  if ($override === 'show') {
    return true;
  }
  if ($override === 'hide') {
    return false;
  }

  // Legacy true_false postmeta before select migration
  if ($override === 0 || $override === false || $override === '0') {
    return false;
  }

  return $global;
}

/**
 * Resolve whether the "How this draw is run" section is shown on a product page.
 *
 * Product show/hide wins; inherit/empty uses Theme Settings → WooCommerce.
 *
 * @param int|null $product_id Product post ID.
 * @return bool
 */
function nera_show_draw_run(?int $product_id = null): bool
{
  if (!function_exists('get_field')) {
    return true;
  }

  $global_value = get_field('show_draw_run', 'option');
  $global = $global_value === null ? true : (bool) $global_value;

  if (!$product_id) {
    return $global;
  }

  $override = get_field('show_draw_run', $product_id);

  if ($override === 'show') {
    return true;
  }
  if ($override === 'hide') {
    return false;
  }

  return $global;
}

/**
 * "How this draw is run" copy from Theme Settings → WooCommerce.
 *
 * Empty kicker/title fall back to $defaults; an empty card list falls back to
 * $defaults['cards']. Card values keep the {closing_date} token for the caller.
 *
 * @param array{kicker?: string, title?: string, cards?: array} $defaults Theme copy.
 * @return array{kicker: string, title: string, cards: list<array{label: string, value: string, text: string}>}
 */
function nera_get_draw_run_content(array $defaults = []): array
{
  $content = [
    'kicker' => (string) ($defaults['kicker'] ?? ''),
    'title' => (string) ($defaults['title'] ?? ''),
    'cards' => $defaults['cards'] ?? [],
  ];

  if (!function_exists('get_field')) {
    return $content;
  }

  foreach (['kicker', 'title'] as $key) {
    $value = get_field('draw_run_' . $key, 'option');
    if (is_string($value) && trim($value) !== '') {
      $content[$key] = $value;
    }
  }

  $cards = [];
  $rows = get_field('draw_run_cards', 'option');
  foreach (is_array($rows) ? $rows : [] as $row) {
    $card = [
      'label' => trim((string) ($row['label'] ?? '')),
      'value' => trim((string) ($row['value'] ?? '')),
      'text' => trim((string) ($row['text'] ?? '')),
    ];
    if (implode('', $card) !== '') {
      $cards[] = $card;
    }
  }
  if ($cards) {
    $content['cards'] = $cards;
  }

  return $content;
}

/**
 * Logged-out My Account hero copy (Theme Settings → WooCommerce → My Account).
 *
 * A field never saved returns the default text; a field saved empty returns '' (hidden).
 *
 * @return array{login_title: string, login_description: string, register_title: string, register_description: string}
 */
function nera_account_hero_copy(): array
{
  $defaults = [
    'login_title' => __('Welcome Back', 'woocommerce'),
    'login_description' => __('Log in to your account to continue', 'woocommerce'),
    'register_title' => __('Create Account', 'woocommerce'),
    'register_description' => __('Join us and start entering competitions today', 'woocommerce'),
  ];

  $copy = [];
  foreach ($defaults as $key => $default) {
    // Raw option: null = never saved.
    $raw = get_option('options_account_' . $key, null);
    $copy[$key] = $raw === null ? $default : trim((string) $raw);
  }

  return $copy;
}

/**
 * Empty basket badges from Theme Settings → WooCommerce.
 *
 * "Show badges" off → no badges. Otherwise the saved rows that have a title, or the
 * three default badges when none are saved (never saved, or saved with no rows).
 *
 * @return list<array{icon: string, title: string, text: string}>
 */
function nera_cart_empty_badges(): array
{
  // Raw option: null = never saved (default on), '0' = switched off.
  if (get_option('options_cart_empty_badges_show', null) === '0') {
    return [];
  }

  $badges = [];
  if (function_exists('get_field')) {
    $rows = get_field('cart_empty_badges', 'option');
    foreach (is_array($rows) ? $rows : [] as $row) {
      $badge = [
        'icon' => trim((string) ($row['icon'] ?? '')),
        'title' => trim((string) ($row['title'] ?? '')),
        'text' => trim((string) ($row['text'] ?? '')),
      ];
      if ($badge['title'] !== '') {
        $badges[] = $badge;
      }
    }
  }

  if ($badges) {
    return $badges;
  }

  return [
    [
      'icon' => 'verified_user',
      'title' => __('Guaranteed Draws', 'nera-competitions'),
      'text' => __('Regardless of sell out', 'nera-competitions'),
    ],
    [
      'icon' => 'lock',
      'title' => __('Secure Payment', 'nera-competitions'),
      'text' => __('256-bit SSL Encrypted', 'nera-competitions'),
    ],
    [
      'icon' => 'card_giftcard',
      'title' => __('Instant Prizes', 'nera-competitions'),
      'text' => __('Win immediately upon entry', 'nera-competitions'),
    ],
  ];
}

/**
 * Normalise ACF taxonomy values to product_cat term IDs.
 *
 * @param mixed $raw Field value (ids, WP_Term objects, or a single value).
 * @return list<int>
 */
function nera_normalize_product_cat_ids($raw): array
{
  if ($raw === null || $raw === false || $raw === '') {
    return [];
  }
  if (!is_array($raw)) {
    $raw = [$raw];
  }

  $ids = [];
  foreach ($raw as $item) {
    if ($item instanceof WP_Term) {
      $ids[] = (int) $item->term_id;
    } elseif (is_numeric($item)) {
      $ids[] = (int) $item;
    }
  }

  $ids = array_values(array_unique(array_filter($ids)));

  return $ids;
}

/**
 * Whether a product_cat term used to match the legacy Monthly Category rule.
 *
 * Used only to migrate the old switcher onto Hide-progress Categories.
 *
 * @param mixed $term WP_Term or similar object with name/slug.
 * @return bool
 */
function nera_term_is_monthly_category($term): bool
{
  if (!is_object($term) || !isset($term->name, $term->slug)) {
    return false;
  }

  foreach ([(string) $term->name, (string) $term->slug] as $haystack) {
    if (function_exists('mb_stripos')) {
      if (mb_stripos($haystack, 'monthly') !== false) {
        return true;
      }
    } elseif (stripos($haystack, 'monthly') !== false) {
      return true;
    }
  }

  return false;
}

/**
 * One-time: if the old Monthly switcher was On, select matching categories.
 *
 * Empty Hide-progress Category list after migration means hide none.
 *
 * @return void
 */
function nera_maybe_migrate_hide_progress_categories(): void
{
  if (get_option('nera_hide_progress_categories_migrated')) {
    return;
  }
  if (!function_exists('get_field') || !function_exists('update_field')) {
    return;
  }

  $existing = nera_normalize_product_cat_ids(get_field('hide_tickets_progress_categories', 'option'));
  if (!empty($existing)) {
    update_option('nera_hide_progress_categories_migrated', '1', true);
    return;
  }

  $ids = [];
  if ((bool) get_field('hide_monthly_tickets_progress', 'option')) {
    $terms = get_terms([
      'taxonomy' => 'product_cat',
      'hide_empty' => false,
    ]);
    if (!is_wp_error($terms) && is_array($terms)) {
      foreach ($terms as $term) {
        if (nera_term_is_monthly_category($term)) {
          $ids[] = (int) $term->term_id;
        }
      }
    }
  }

  update_field('hide_tickets_progress_categories', $ids, 'option');
  update_option('nera_hide_progress_categories_migrated', '1', true);
}

add_action('init', 'nera_maybe_migrate_hide_progress_categories', 20);

/**
 * Theme Settings → WooCommerce: Hide-progress Category term IDs.
 *
 * Empty list = hide none.
 *
 * @return list<int>
 */
function nera_hide_progress_category_term_ids(): array
{
  nera_maybe_migrate_hide_progress_categories();

  if (!function_exists('get_field')) {
    return [];
  }

  return nera_normalize_product_cat_ids(get_field('hide_tickets_progress_categories', 'option'));
}

/**
 * Whether a product is in a Hide-progress Category (any selected product_cat).
 *
 * @param int $product_id Product post ID.
 * @return bool
 */
function nera_product_in_hide_progress_category(int $product_id): bool
{
  if ($product_id < 1) {
    return false;
  }

  $selected = nera_hide_progress_category_term_ids();
  if (empty($selected)) {
    return false;
  }

  $terms = get_the_terms($product_id, 'product_cat');
  if (empty($terms) || is_wp_error($terms)) {
    return false;
  }

  foreach ($terms as $term) {
    if (in_array((int) $term->term_id, $selected, true)) {
      return true;
    }
  }

  return false;
}

/**
 * Theme Settings → WooCommerce Tickets Counter / Progress Bar toggles.
 *
 * An unset Tickets Counter option follows Show Progress Bar so existing sites
 * keep both visible.
 *
 * @return array{counter:bool,bar:bool}
 */
function nera_tickets_sold_ui_globals(): array
{
  $bar_global = true;
  $counter_global = true;

  if (function_exists('get_field')) {
    $bar_value = get_field('show_tickets_progress', 'option');
    $bar_global = $bar_value === null ? true : (bool) $bar_value;

    $counter_value = get_field('show_tickets_counter', 'option');
    $counter_global = $counter_value === null ? $bar_global : (bool) $counter_value;
  }

  return ['counter' => $counter_global, 'bar' => $bar_global];
}

/**
 * Whether to suppress Remaining Tickets Hints for this product.
 *
 * True when the product is in a Hide-progress Category and at least one of
 * Show Tickets Counter / Show Progress Bar is Hidden. Visible on both shows
 * hints again, including on selected categories.
 *
 * @param int|null $product_id Product post ID.
 * @return bool
 */
function nera_suppress_ticket_capacity_ui(?int $product_id): bool
{
  if (!$product_id) {
    return false;
  }

  if (!nera_product_in_hide_progress_category($product_id)) {
    return false;
  }

  $globals = nera_tickets_sold_ui_globals();

  return !$globals['counter'] || !$globals['bar'];
}

/**
 * @deprecated Use nera_suppress_ticket_capacity_ui().
 * @param int|null $product_id Product post ID.
 * @return bool
 */
function nera_suppress_monthly_ticket_capacity_ui(?int $product_id): bool
{
  return nera_suppress_ticket_capacity_ui($product_id);
}

/**
 * Tickets Counter and Progress Bar visibility for a product.
 *
 * The two Theme Settings toggles are what to hide. Hide-progress Categories
 * are where: empty list = every product; a selected list = only those
 * products (others always show). Visible shows selected categories again.
 * A product Competition Settings override of show/hide applies to both,
 * except product “show” cannot unhide a Hide-progress Category while a
 * toggle is Hidden.
 *
 * @param int|null $product_id Product post ID.
 * @return array{counter:bool,bar:bool}
 */
function nera_tickets_sold_ui(?int $product_id = null): array
{
  $globals = nera_tickets_sold_ui_globals();
  $scoped = nera_hide_progress_category_term_ids() !== [];
  $in_hide_cat = $product_id && nera_product_in_hide_progress_category($product_id);

  $override = null;
  if ($product_id && function_exists('get_field')) {
    $override = get_field('show_tickets_progress', $product_id);
  }

  if ($scoped && $in_hide_cat) {
    if ($override === 'hide') {
      return ['counter' => false, 'bar' => false];
    }

    return $globals;
  }

  if ($override === 'show') {
    return ['counter' => true, 'bar' => true];
  }
  if ($override === 'hide') {
    return ['counter' => false, 'bar' => false];
  }

  if ($scoped) {
    return ['counter' => true, 'bar' => true];
  }

  return $globals;
}

/**
 * Whether to show the Tickets Counter (sold-count line).
 *
 * @param int|null $product_id Product post ID.
 * @return bool
 */
function nera_show_tickets_counter(?int $product_id = null): bool
{
  return nera_tickets_sold_ui($product_id)['counter'];
}

/**
 * Whether to show the Progress Bar (track and percentage).
 *
 * @param int|null $product_id Product post ID.
 * @return bool
 */
function nera_show_tickets_bar(?int $product_id = null): bool
{
  return nera_tickets_sold_ui($product_id)['bar'];
}

/**
 * Whether either the Tickets Counter or the Progress Bar should render.
 *
 * Theme Settings toggles are what to hide; Hide-progress Categories are where.
 * Empty list = every product. Selected list + Hidden = those products only.
 * Selected list + Visible = show again, including selected categories.
 *
 * @param int|null $product_id Product post ID.
 * @return bool
 */
function nera_show_tickets_progress(?int $product_id = null): bool
{
  $ui = nera_tickets_sold_ui($product_id);

  return $ui['counter'] || $ui['bar'];
}

/**
 * Resolve the single-product two-column grid spans (12-column grid).
 *
 * Reads global Theme Settings → WooCommerce options. Each span is clamped to
 * 1–11; if a value is empty/invalid or the pair sums to more than 12, the
 * layout falls back to left 7 / right 5. A set left with an unset right derives
 * right = 12 - left.
 *
 * @return array{left:int,right:int}
 */
function nera_get_single_product_grid_spans(): array
{
  $default = ['left' => 7, 'right' => 5];

  if (!function_exists('get_field')) {
    return $default;
  }

  $left_raw = get_field('single_left_col_span', 'option');
  $right_raw = get_field('single_right_col_span', 'option');

  $left = is_numeric($left_raw) ? (int) $left_raw : 0;
  $right = is_numeric($right_raw) ? (int) $right_raw : 0;

  // Derive the missing span from the other when only one is provided.
  if ($left >= 1 && $right < 1) {
    $right = 12 - $left;
  } elseif ($right >= 1 && $left < 1) {
    $left = 12 - $right;
  }

  $valid =
    $left >= 1 && $left <= 11 &&
    $right >= 1 && $right <= 11 &&
    ($left + $right) <= 12;

  return $valid ? ['left' => $left, 'right' => $right] : $default;
}

/**
 * Resolve the single-product featured image aspect ratio for inline CSS.
 *
 * Reads the global Theme Settings → WooCommerce option and validates it through
 * the shared aspect-ratio sanitizer.
 *
 * @return string|null Valid CSS aspect-ratio value, or null to use the default.
 */
function nera_get_single_product_image_aspect_ratio(): ?string
{
  if (!function_exists('get_field') || !function_exists('nera_sanitize_aspect_ratio')) {
    return null;
  }

  $raw = get_field('single_image_aspect_ratio', 'option');

  return is_string($raw) ? nera_sanitize_aspect_ratio($raw) : null;
}

/**
 * Resolve the single-product featured image max-height for inline CSS.
 *
 * Reads the global Theme Settings → WooCommerce option and validates it as a
 * CSS length, so a tall aspect ratio cannot stretch the gallery column past the
 * fold. Defaults to 70vh (cap on) when unset/invalid; returns null only when the
 * admin explicitly types "none" to disable the cap.
 *
 * @return string|null Valid CSS length, or null to disable the cap.
 */
function nera_get_single_product_image_max_height(): ?string
{
  $default = '70vh';

  if (!function_exists('get_field')) {
    return $default;
  }

  $raw = is_string($raw = get_field('single_image_max_height', 'option')) ? trim($raw) : '';

  if ($raw === '') {
    return $default;
  }
  if (strtolower($raw) === 'none') {
    return null;
  }

  return preg_match('/^\d+(?:\.\d+)?(?:px|vh|vw|rem|em|%)$/', $raw) ? $raw : $default;
}

/**
 * Single-product gallery display options (Theme Settings → WooCommerce).
 *
 * Every default reproduces the behaviour before these options existed, so sites that
 * never set them are unchanged.
 *
 * @return array{lightbox_zoom: string, zoom_level: float, thumb_aspect_ratio: string, thumb_fit: string}
 */
function nera_get_single_product_gallery_options(): array
{
  $options = [
    'lightbox_zoom' => 'all',
    'zoom_level' => 2.0,
    'thumb_aspect_ratio' => '1/1',
    'thumb_fit' => 'cover',
  ];

  if (!function_exists('get_field')) {
    return $options;
  }

  $zoom = get_field('single_lightbox_zoom', 'option');
  if (is_string($zoom) && in_array($zoom, ['all', 'desktop', 'off'], true)) {
    $options['lightbox_zoom'] = $zoom;
  }

  $level = get_field('single_lightbox_zoom_level', 'option');
  if (is_numeric($level)) {
    $options['zoom_level'] = max(1.5, min(4.0, (float) $level));
  }

  $ratio = get_field('single_thumb_aspect_ratio', 'option');
  if (is_string($ratio) && function_exists('nera_sanitize_aspect_ratio')) {
    $ratio = nera_sanitize_aspect_ratio($ratio);
    if ($ratio) {
      $options['thumb_aspect_ratio'] = $ratio;
    }
  }

  $fit = get_field('single_thumb_fit', 'option');
  if (is_string($fit) && in_array($fit, ['cover', 'contain'], true)) {
    $options['thumb_fit'] = $fit;
  }

  return $options;
}

/**
 * Custom template loader for lottery products
 * Uses our custom lottery.php template for lottery product type
 * Supports multiple template styles via ACF field
 */
function nera_lottery_template_loader($template)
{
  if (is_product()) {
    global $post;
    $product = wc_get_product($post->ID);

    if ($product && $product->is_type('lottery')) {
      // Check for template style selection (ACF field)
      $template_style = function_exists('get_field')
        ? get_field('competition_template_style', $post->ID)
        : 'default';

      // Select template based on style
      if ($template_style === 'hybrid-premium') {
        $custom_template = locate_template('woocommerce/single-product/competitions.php');
        if ($custom_template) {
          return $custom_template;
        }
      }

      // Default: use standard lottery template
      $custom_template = locate_template('woocommerce/single-product/lottery.php');
      if ($custom_template) {
        return $custom_template;
      }
    }
  }

  return $template;
}
// add_filter('template_include', 'nera_lottery_template_loader', 99);

/**
 * Add body class for single lottery products
 */
function nera_lottery_body_class($classes)
{
  if (is_product()) {
    global $post;
    $product = wc_get_product($post->ID);

    if ($product && $product->is_type('lottery')) {
      $classes[] = 'nera-single-lottery';
      $classes[] = 'nera-competition-product';
    }
  }

  return $classes;
}
add_filter('body_class', 'nera_lottery_body_class');

/**
 * Enqueue single product scripts with localized data
 */
function nera_enqueue_single_product_scripts()
{
  if (!is_product()) {
    return;
  }

  global $post;
  $product = wc_get_product($post->ID);

  if (!$product || !$product->is_type('lottery')) {
    return;
  }

  // Get lottery product data for JavaScript
  $lottery_data = nera_get_lottery_product_data($product);

  // Localize script with product data
  wp_localize_script('swiper', 'neraLotteryProduct', $lottery_data);
}
add_action('wp_enqueue_scripts', 'nera_enqueue_single_product_scripts', 20);

/**
 * Helper function to get lottery product data
 *
 * @param WC_Product|int $product Product object or ID
 * @return array Lottery product data
 */
function nera_get_lottery_product_data($product = null)
{
  if (!$product) {
    global $post;
    $product = wc_get_product($post->ID);
  }

  if (is_int($product)) {
    $product = wc_get_product($product);
  }

  if (!$product) {
    return [];
  }

  $product_id = $product->get_id();

  // Basic product info
  $data = [
    'id' => $product_id,
    'name' => $product->get_name(),
    'price' => $product->get_price(),
    'priceHtml' => $product->get_price_html(),
    'currency' => get_woocommerce_currency_symbol(),
    'addToCartUrl' => $product->add_to_cart_url(),
  ];

  // Lottery specific data
  $max_tickets = get_post_meta($product_id, '_lty_maximum_tickets', true);
  $sold_tickets = method_exists($product, 'get_purchased_ticket_count')
    ? $product->get_purchased_ticket_count()
    : 0;
  $end_date_gmt = get_post_meta($product_id, '_lty_end_date_gmt', true);

  // Get correct meta keys from lottery plugin
  $order_max = get_post_meta($product_id, '_lty_order_maximum_tickets', true);
  $user_max = get_post_meta($product_id, '_lty_user_maximum_tickets', true);
  $user_min = get_post_meta($product_id, '_lty_user_minimum_tickets', true);

  // Prefer product methods when available (handles guest mode, stock, etc.)
  $min_per_order = method_exists($product, 'get_min_purchase_quantity')
    ? $product->get_min_purchase_quantity()
    : (intval($user_min) > 0 ? intval($user_min) : 1);

  $max_per_order = method_exists($product, 'get_max_purchase_quantity')
    ? $product->get_max_purchase_quantity()
    : (intval($order_max) > 0 ? intval($order_max) : 100);

  // Calculate remaining tickets
  $remaining = $max_tickets ? max(0, intval($max_tickets) - intval($sold_tickets)) : 0;
  $progress = $max_tickets ? min(100, round(($sold_tickets / $max_tickets) * 100)) : 0;

  // Merge lottery data
  $data = array_merge($data, [
    'maxTickets' => intval($max_tickets),
    'soldTickets' => intval($sold_tickets),
    'remainingTickets' => $remaining,
    'progress' => $progress,
    'maxPerOrder' => intval($max_per_order),
    'minPerOrder' => intval($min_per_order),
    'maxPerUser' => intval($user_max) ?: 0, // Keep for display purposes
    'minTickets' => intval($min_per_order), // Keep for backward compatibility
    'endDate' => $end_date_gmt,
    'endTimestamp' => $end_date_gmt ? strtotime($end_date_gmt) * 1000 : 0,
  ]);

  // ACF fields (if available)
  if (function_exists('get_field')) {
    $data['galleryBadge'] = [
      'text' => get_field('gallery_badge_text', $product_id),
      'color' => get_field('gallery_badge_color', $product_id) ?: 'primary',
    ];
    $data['showTrustpilot'] = get_field('show_trustpilot', $product_id);
    $data['trustpilotScore'] = get_field('trustpilot_score', $product_id) ?: '4.8';
  }

  // Add nonce for AJAX
  $data['nonce'] = wp_create_nonce('nera_lottery_nonce');
  $data['ajaxUrl'] = admin_url('admin-ajax.php');

  return $data;
}

/**
 * Predefined-button label, badge or range-slider label with `{discount}` as the money saved
 * in Fixed Price mode and the whole percent in Percentage mode.
 *
 * In Fixed Price mode LTY stores each button's bundle total and fills `{discount}` with it.
 * Here `{discount}` is the saving: quantity × single-ticket price − bundle total. In Percentage
 * mode LTY pads the integer percent to the price decimals ("5.00"); here it is "5".
 *
 * @param WC_Product $product   Lottery product.
 * @param int|string $button_id Predefined button rule id.
 * @param int        $qty       Ticket quantity.
 * @param string     $context   'button', 'badge' or 'range_slider'.
 * @return string Label HTML; '' for a badge or range-slider label when a fixed bundle saves nothing.
 */
function nera_lty_predefined_button_label($product, $button_id, int $qty, string $context = 'button'): string
{
  $template = [
    'button'       => 'get_predefined_buttons_label',
    'badge'        => 'get_lty_predefined_buttons_badge_label',
    'range_slider' => 'get_lty_range_slider_predefined_discount_label',
  ];

  if (!isset($template[$context])) {
    return '';
  }

  if ('1' == $product->get_predefined_buttons_selection_type()) {
    return str_replace(
      ['{ticket_quantity}', '{price}', '{discount}'],
      [
        $qty,
        wc_price($qty * $product->get_predefined_buttons_per_ticket_amount($button_id)),
        (string) absint($product->get_predefined_buttons_discount_amount($button_id)),
      ],
      (string) $product->{$template[$context]}()
    );
  }

  $unit_price = (float) apply_filters('lty_predefined_button_product_price', $product->get_price());
  $total      = (float) $product->get_predefined_buttons_discount_amount($button_id);
  if ($total <= 0) {
    $total = $qty * $unit_price;
  }
  $saving = round($qty * $unit_price - $total, wc_get_price_decimals());

  if ($saving <= 0 && $context !== 'button') {
    return '';
  }

  $html = str_replace(
    ['{ticket_quantity}', '{price}', '{discount}'],
    [
      $qty,
      wc_price($qty * $product->get_predefined_buttons_per_ticket_amount($button_id)),
      wc_price(max(0, $saving)),
    ],
    (string) $product->{$template[$context]}()
  );

  // The badge and the slider chip are inline-flex: without one wrapper the price markup and
  // the text around it become separate flex items and the space between them collapses.
  return $context === 'button' || $html === '' ? $html : '<span>' . $html . '</span>';
}

/**
 * Whether a lottery product has no tickets left (sold out).
 *
 * @param WC_Product     $product      Product object.
 * @param array          $lottery_data Optional; same shape as nera_get_lottery_product_data().
 * @return bool True when max tickets are set and remaining is zero.
 */
function nera_lottery_product_is_sold_out($product, $lottery_data = [])
{
  if (!$product || !is_a($product, 'WC_Product')) {
    return false;
  }

  if ($product->get_type() !== 'lottery') {
    return false;
  }

  if (method_exists($product, 'get_lty_maximum_tickets') && method_exists($product, 'get_remaining_ticket_count')) {
    $max = (int) $product->get_lty_maximum_tickets();
    if ($max <= 0) {
      return false;
    }

    return (int) $product->get_remaining_ticket_count() <= 0;
  }

  $max = isset($lottery_data['maxTickets']) ? (int) $lottery_data['maxTickets'] : 0;
  if ($max <= 0) {
    return false;
  }

  $remaining = isset($lottery_data['remainingTickets']) ? (int) $lottery_data['remainingTickets'] : -1;

  return $remaining <= 0;
}

/**
 * Block add to cart when lottery tickets are sold out (defense in depth).
 *
 * @param bool $passed Validation passed.
 * @param int  $product_id Product ID.
 * @param int  $quantity Quantity.
 * @return bool
 */
function nera_validate_lottery_not_sold_out($passed, $product_id, $quantity)
{
  if (!$passed) {
    return false;
  }

  $product = wc_get_product($product_id);
  if (!$product || $product->get_type() !== 'lottery') {
    return $passed;
  }

  $lottery_data = nera_get_lottery_product_data($product);
  if (!nera_lottery_product_is_sold_out($product, $lottery_data)) {
    return true;
  }

  wc_add_notice(__('This competition is sold out. No tickets are available.', 'nera-competitions'), 'error');

  return false;
}
add_filter('woocommerce_add_to_cart_validation', 'nera_validate_lottery_not_sold_out', 10, 3);

/**
 * Whether this lottery is still before its start time.
 *
 * Matches Lottery for WooCommerce: no start date counts as not started.
 *
 * @param mixed $product Product object.
 */
function nera_lottery_is_not_started($product): bool
{
  if (!is_object($product) || !method_exists($product, 'get_type') || $product->get_type() !== 'lottery') {
    return false;
  }

  if (!method_exists($product, 'is_started')) {
    return false;
  }

  return !$product->is_started();
}

/**
 * Notice shown when a ticket is added before the competition opens.
 */
function nera_lottery_not_started_message(): string
{
  return __('This competition has not opened yet.', 'nera-competitions');
}

/**
 * Keep a not-yet-open lottery out of the basket on every add-to-cart path.
 *
 * @param bool       $purchasable Whether WooCommerce considers the product purchasable.
 * @param WC_Product $product     Product object.
 */
function nera_lottery_not_started_is_purchasable($purchasable, $product)
{
  if (nera_lottery_is_not_started($product)) {
    return false;
  }

  return $purchasable;
}
add_filter('woocommerce_is_purchasable', 'nera_lottery_not_started_is_purchasable', 10, 2);

/**
 * Use the same notice when WooCommerce refuses the product as not purchasable.
 *
 * @param string     $message Message.
 * @param WC_Product $product Product object.
 */
function nera_lottery_not_started_purchasable_message($message, $product)
{
  if (nera_lottery_is_not_started($product)) {
    return nera_lottery_not_started_message();
  }

  return $message;
}
add_filter('woocommerce_cart_product_cannot_be_purchased_message', 'nera_lottery_not_started_purchasable_message', 10, 2);

/**
 * Block the theme AJAX add-to-cart before the item is created.
 *
 * @param bool $passed     Validation passed.
 * @param int  $product_id Product ID.
 * @param int  $quantity   Quantity.
 */
function nera_validate_lottery_not_started($passed, $product_id, $quantity)
{
  if (!$passed) {
    return false;
  }

  $product = wc_get_product($product_id);
  if (!nera_lottery_is_not_started($product)) {
    return $passed;
  }

  wc_add_notice(nera_lottery_not_started_message(), 'error');

  return false;
}
add_filter('woocommerce_add_to_cart_validation', 'nera_validate_lottery_not_started', 8, 3);

/**
 * Drop tickets for a competition that has not opened, including ones added earlier.
 */
function nera_remove_not_started_lottery_from_cart(): void
{
  if (!function_exists('WC') || !WC()->cart) {
    return;
  }

  foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
    $product = $cart_item['data'] ?? null;
    if (!nera_lottery_is_not_started($product)) {
      continue;
    }

    WC()->cart->remove_cart_item($cart_item_key);
    wc_add_notice(nera_lottery_not_started_message(), 'error');
  }
}
add_action('woocommerce_check_cart_items', 'nera_remove_not_started_lottery_from_cart', 5);

/**
 * Lucky Dip adds tickets in its own AJAX handlers and ignores a failed add_to_cart().
 * Stop those requests before the handler runs.
 */
function nera_block_not_started_lottery_ajax(): void
{
  // phpcs:ignore WordPress.Security.NonceVerification.Missing -- reject-only; the plugin handler verifies the nonce.
  $product_id = isset($_POST['product_id']) ? absint(wp_unslash($_POST['product_id'])) : 0;
  $product = $product_id ? wc_get_product($product_id) : null;
  if (!nera_lottery_is_not_started($product)) {
    return;
  }

  wp_send_json_error(['error' => nera_lottery_not_started_message()]);
}
foreach (
  [
    'wp_ajax_lty_process_lucky_dip',
    'wp_ajax_nopriv_lty_process_lucky_dip',
    'wp_ajax_lty_process_regenerate_lucky_dip',
    'wp_ajax_nopriv_lty_process_regenerate_lucky_dip',
    'wp_ajax_lty_regenerate_lucky_dip_add_to_cart',
    'wp_ajax_nopriv_lty_regenerate_lucky_dip_add_to_cart',
  ] as $nera_not_started_ajax_action
) {
  add_action($nera_not_started_ajax_action, 'nera_block_not_started_lottery_ajax', 1);
}

/**
 * Predefined ticket packs add to the cart from a front-end URL, before validation.
 */
function nera_block_not_started_predefined_add_url(): void
{
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reject-only; this request adds nothing when blocked.
  if (empty($_REQUEST['lty_product_id'])) {
    return;
  }

  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reject-only.
  $product_id = absint(wp_unslash($_REQUEST['lty_product_id']));
  $product = $product_id ? wc_get_product($product_id) : null;
  if (!nera_lottery_is_not_started($product)) {
    return;
  }

  wc_add_notice(nera_lottery_not_started_message(), 'error');
  wp_safe_redirect(get_permalink($product_id));
  exit;
}
add_action('wp', 'nera_block_not_started_predefined_add_url', 9);

/**
 * Submitted skill-question answer key from the add-to-cart request.
 */
function nera_get_submitted_question_answer_id(): string
{
  if (!isset($_REQUEST['lty_question_answer_id'])) {
    return '';
  }

  return (string) wc_clean(wp_unslash($_REQUEST['lty_question_answer_id']));
}

/**
 * Whether an answer key is one of this product's answers.
 *
 * The plugin quietly ignores a key it does not know and adds the tickets with no answer
 * saved, so an unknown key counts as no answer at all.
 *
 * @param WC_Product $product    Lottery product.
 * @param string     $answer_key Submitted answer key.
 */
function nera_is_known_skill_question_answer($product, string $answer_key): bool
{
  if ($answer_key === '' || !is_object($product) || !method_exists($product, 'get_answers')) {
    return false;
  }

  $answers = $product->get_answers();

  return is_array($answers) && array_key_exists($answer_key, $answers);
}

/**
 * Whether this lottery product requires a skill question answer before add to cart.
 *
 * @param WC_Product|null $product Product object.
 */
function nera_product_requires_skill_question_answer($product): bool
{
  if (!is_object($product) || $product->get_type() !== 'lottery') {
    return false;
  }

  if (!method_exists($product, 'is_valid_question_answer') || !$product->is_valid_question_answer()) {
    return false;
  }

  if (!method_exists($product, 'is_force_answer_enabled') || 'yes' !== $product->is_force_answer_enabled()) {
    return false;
  }

  return true;
}

/**
 * User-facing message when a skill question answer is incorrect.
 *
 * @param WC_Product $product    Lottery product.
 * @param string     $answer_key Submitted answer key.
 */
function nera_get_skill_question_incorrect_answer_message($product, string $answer_key = ''): string
{
  $theme_default = __(
    "That's not the correct answer. Please choose the right answer to enter this competition.",
    'nera-competitions',
  );

  $lfw_message = get_option(
    'lty_settings_unlimited_type_error_message',
    'Incorrect answer. Please select the correct answer to participate in the lottery',
  );

  $message = is_string($lfw_message) && $lfw_message !== '' ? $lfw_message : $theme_default;

  /**
   * Filter the incorrect skill-question answer message shown on add to cart failure.
   *
   * @param string     $message    Message text.
   * @param WC_Product $product    Lottery product.
   * @param string     $answer_key Submitted answer key.
   */
  return (string) apply_filters('nera_skill_question_incorrect_answer_message', $message, $product, $answer_key);
}

/**
 * Whether the submitted answer key is present and marked invalid for this product.
 *
 * @param WC_Product $product    Lottery product.
 * @param string     $answer_key Submitted answer key.
 */
function nera_is_submitted_skill_question_answer_incorrect($product, string $answer_key): bool
{
  if ($answer_key === '') {
    return false;
  }

  if (!method_exists($product, 'get_answers')) {
    return false;
  }

  $answers = $product->get_answers();
  if (!is_array($answers) || !array_key_exists($answer_key, $answers)) {
    return false;
  }

  $answer_data = $answers[$answer_key];

  return isset($answer_data['valid']) && 'yes' !== $answer_data['valid'];
}

/**
 * Error message when the current request has a wrong skill answer; empty otherwise.
 */
function nera_skill_question_error_message_for_product(int $product_id): string
{
  if (!$product_id) {
    return '';
  }

  $product = wc_get_product($product_id);
  if (!nera_product_requires_skill_question_answer($product)) {
    return '';
  }

  $answer_key = nera_get_submitted_question_answer_id();
  if (!nera_is_submitted_skill_question_answer_incorrect($product, $answer_key)) {
    return '';
  }

  return nera_get_skill_question_incorrect_answer_message($product, $answer_key);
}

/**
 * Block add to cart when the skill question answer is incorrect.
 *
 * Runs after Lottery for WooCommerce validation (priority 12) so we can supply a
 * clear notice when the plugin fails silently or skips validation.
 *
 * @param bool $passed     Validation passed.
 * @param int  $product_id Product ID.
 * @param int  $quantity   Quantity.
 * @return bool
 */
function nera_validate_skill_question_answer_add_to_cart($passed, $product_id, $quantity)
{
  if (!$passed) {
    return false;
  }

  $product = wc_get_product($product_id);
  if (!nera_product_requires_skill_question_answer($product)) {
    return $passed;
  }

  $answer_key = nera_get_submitted_question_answer_id();
  if (!nera_is_known_skill_question_answer($product, $answer_key)) {
    // No usable answer. The plugin lets an empty or unknown answer through and only
    // cancels the tickets once the order is paid, so the entry is refused here.
    wc_add_notice(nera_get_skill_question_missing_answer_message(), 'error');

    return false;
  }

  if (!nera_is_submitted_skill_question_answer_incorrect($product, $answer_key)) {
    return $passed;
  }

  wc_add_notice(nera_get_skill_question_incorrect_answer_message($product, $answer_key), 'error');

  return false;
}
add_filter('woocommerce_add_to_cart_validation', 'nera_validate_skill_question_answer_add_to_cart', 15, 3);

/**
 * User-facing message when an entry is sent without choosing an answer.
 */
function nera_get_skill_question_missing_answer_message(): string
{
  $theme_default = __('Please choose an answer to the question before adding tickets to your basket.', 'nera-competitions');

  $lfw_message = get_option('lty_settings_question_answer_alert_error_message', '');
  $message     = is_string($lfw_message) && $lfw_message !== '' ? $lfw_message : $theme_default;

  /**
   * Filter the message shown when tickets are added without an answer.
   *
   * @param string $message Message text.
   */
  return (string) apply_filters('nera_skill_question_missing_answer_message', $message);
}

/**
 * Whether this add-to-cart request is for a question product and sent no answer.
 */
function nera_skill_question_answer_is_missing(int $product_id): bool
{
  $product = $product_id ? wc_get_product($product_id) : null;

  return nera_product_requires_skill_question_answer($product)
    && !nera_is_known_skill_question_answer($product, nera_get_submitted_question_answer_id());
}

/**
 * Lucky Dip adds tickets through the plugin's own AJAX actions, which never run
 * woocommerce_add_to_cart_validation, so the answer is checked here instead.
 *
 * Runs before the plugin's handlers (priority 1). It refuses a missing, unknown or wrong
 * answer, the same as the product page does. The answer travels as `answer`, not
 * `lty_question_answer_id`.
 */
function nera_block_lucky_dip_without_answer(): void
{
  // phpcs:disable WordPress.Security.NonceVerification.Missing -- reject-only; the plugin checks the nonce for anything that passes.
  $product_id = isset($_POST['product_id']) ? absint(wp_unslash($_POST['product_id'])) : 0;
  $product    = $product_id ? wc_get_product($product_id) : null;
  if (!nera_product_requires_skill_question_answer($product)) {
    return;
  }

  $answer = isset($_POST['answer']) ? (string) wc_clean(wp_unslash($_POST['answer'])) : '';
  // phpcs:enable WordPress.Security.NonceVerification.Missing
  if (!nera_is_known_skill_question_answer($product, $answer)) {
    wp_send_json_error(['error' => nera_get_skill_question_missing_answer_message()]);
  }

  // Same rule as the product page's add to cart: a wrong answer never reaches the basket.
  if (nera_is_submitted_skill_question_answer_incorrect($product, $answer)) {
    wp_send_json_error(['error' => nera_get_skill_question_incorrect_answer_message($product, $answer)]);
  }
}
foreach (['lty_process_lucky_dip', 'lty_regenerate_lucky_dip_add_to_cart'] as $nera_lucky_dip_action) {
  add_action('wp_ajax_' . $nera_lucky_dip_action, 'nera_block_lucky_dip_without_answer', 1);
  add_action('wp_ajax_nopriv_' . $nera_lucky_dip_action, 'nera_block_lucky_dip_without_answer', 1);
}
unset($nera_lucky_dip_action);

/**
 * Last line of defence: take any entry with no answer out of the basket.
 *
 * Covers every way into the basket (a request that skipped the product page, Lucky Dip,
 * a basket saved before this check existed) and runs on the cart page and again when the
 * order is placed, so an entry without an answer can never be paid for.
 */
function nera_remove_cart_items_without_answer(): void
{
  if (!function_exists('WC') || !WC()->cart) {
    return;
  }

  foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
    $product = wc_get_product((int) ($cart_item['product_id'] ?? 0));
    if (!nera_product_requires_skill_question_answer($product)) {
      continue;
    }

    if (nera_is_known_skill_question_answer($product, (string) ($cart_item['lty_lottery']['answers'] ?? ''))) {
      continue;
    }

    WC()->cart->remove_cart_item($cart_item_key);
    wc_add_notice(
      sprintf(
        /* translators: %s: competition name */
        __('%s was removed from your basket because no answer was chosen. Please choose an answer and add your tickets again.', 'nera-competitions'),
        $product->get_name()
      ),
      'error'
    );
  }
}
add_action('woocommerce_check_cart_items', 'nera_remove_cart_items_without_answer', 20);

/**
 * Get product gallery images
 *
 * @param WC_Product $product Product object
 * @return array Array of image data
 */
function nera_get_product_gallery_images($product)
{
  $images = [];

  // Get main product image
  $main_image_id = $product->get_image_id();
  if ($main_image_id) {
    $images[] = [
      'id' => $main_image_id,
      'full' => wp_get_attachment_image_url($main_image_id, 'full'),
      'large' => wp_get_attachment_image_url($main_image_id, 'large'),
      'thumbnail' => wp_get_attachment_image_url($main_image_id, 'thumbnail'),
      'alt' => get_post_meta($main_image_id, '_wp_attachment_image_alt', true),
    ];
  }

  // Get gallery images
  $gallery_ids = $product->get_gallery_image_ids();
  foreach ($gallery_ids as $image_id) {
    $images[] = [
      'id' => $image_id,
      'full' => wp_get_attachment_image_url($image_id, 'full'),
      'large' => wp_get_attachment_image_url($image_id, 'large'),
      'thumbnail' => wp_get_attachment_image_url($image_id, 'thumbnail'),
      'alt' => get_post_meta($image_id, '_wp_attachment_image_alt', true),
    ];
  }

  return $images;
}

/**
 * Whether the product has the WooCommerce product tag with slug "featured".
 *
 * @param WC_Product|null $product Product object.
 * @return bool
 */
function nera_product_has_featured_tag($product)
{
  if (!$product || !is_a($product, 'WC_Product')) {
    return false;
  }

  return has_term('featured', 'product_tag', $product->get_id());
}

/**
 * Get countdown time parts
 *
 * @param string $end_date_gmt End date in GMT
 * @return array Time parts (days, hours, minutes, seconds)
 */
function nera_get_countdown_parts($end_date_gmt)
{
  if (!$end_date_gmt) {
    return [
      'days' => 0,
      'hours' => 0,
      'minutes' => 0,
      'seconds' => 0,
      'expired' => true,
    ];
  }

  $end_timestamp = strtotime($end_date_gmt);
  $now = time();
  $diff = $end_timestamp - $now;

  if ($diff <= 0) {
    return [
      'days' => 0,
      'hours' => 0,
      'minutes' => 0,
      'seconds' => 0,
      'expired' => true,
    ];
  }

  return [
    'days' => floor($diff / 86400),
    'hours' => floor(($diff % 86400) / 3600),
    'minutes' => floor(($diff % 3600) / 60),
    'seconds' => floor($diff % 60),
    'expired' => false,
    'urgent' => $diff < 3600, // Less than 1 hour
  ];
}

/**
 * Get badge color classes
 *
 * @param string $color Color key
 * @return string Tailwind classes
 */
function nera_get_badge_color_classes($color = 'primary')
{
  $colors = [
    'primary' => 'bg-primary text-white',
    'success' => 'bg-success text-white',
    'danger' => 'bg-danger text-white',
    'warning' => 'bg-warning text-white',
  ];

  return isset($colors[$color]) ? $colors[$color] : $colors['primary'];
}

/**
 * Format draw date for display
 *
 * @param string $date_gmt Date in GMT
 * @return string Formatted date
 */
function nera_format_draw_date($date_gmt)
{
  if (!$date_gmt) {
    return '';
  }

  return wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($date_gmt . ' UTC'));
}

/**
 * Meta query to restrict lottery product queries to active statuses only.
 * Excludes: lty_lottery_failed, lty_lottery_finished, lty_lottery_closed.
 * Includes: lty_lottery_not_started, lty_lottery_started, or missing meta.
 *
 * When the hide_ended_competitions ACF option is ON (default), a third clause
 * is appended that filters out lotteries whose end date is in the past while
 * preserving products with no end date (unlimited/scheduled type).
 *
 * @return array Meta query array (relation AND, two or three OR-groups).
 */
function nera_active_lottery_meta_query()
{
  $now_gmt = current_time('mysql', 1);

  // The start-date clause always applies: never list a lottery before it starts.
  $query = [
    'relation' => 'AND',
    [
      'relation' => 'OR',
      ['key' => '_lty_start_date_gmt', 'compare' => 'NOT EXISTS'],
      ['key' => '_lty_start_date_gmt', 'value' => '', 'compare' => '='],
      ['key' => '_lty_start_date_gmt', 'value' => $now_gmt, 'type' => 'DATETIME', 'compare' => '<='],
    ],
  ];

  // Hide Ended Competitions controls whether *ended/closed* competitions appear in
  // the regular competition listings (homepage grids, All Competitions, etc.):
  //   - OFF: no ended-filtering — ended / closed / finished / failed competitions
  //          are SHOWN in every listing.
  //   - ON : ended competitions are HIDDEN here and appear ONLY on the Closed
  //          Prizes page. This is the exact inverse of nera_closed_lottery_meta_query()
  //          (status finished/closed OR end date < now): a competition is "active"
  //          while its status is not_started/started AND its end time has not passed
  //          (end >= now). Once the end time passes (now >= end time) the Lottery
  //          plugin closes it and it moves to Closed Prizes — no overlap, no gap.
  $hide_ended = function_exists('get_field') ? get_field('hide_ended_competitions', 'option') : true;
  if ($hide_ended !== '0' && $hide_ended !== 0 && $hide_ended !== false) {
    // Not ended by status.
    $query[] = [
      'relation' => 'OR',
      ['key' => '_lty_lottery_status', 'compare' => 'NOT EXISTS'],
      [
        'key'     => '_lty_lottery_status',
        'value'   => ['lty_lottery_not_started', 'lty_lottery_started'],
        'compare' => 'IN',
      ],
    ];
    // Not ended by date (end time still in the future, or no end date).
    $query[] = [
      'relation' => 'OR',
      ['key' => '_lty_end_date_gmt', 'compare' => 'NOT EXISTS'],
      ['key' => '_lty_end_date_gmt', 'value' => '', 'compare' => '='],
      ['key' => '_lty_end_date_gmt', 'value' => $now_gmt, 'type' => 'DATETIME', 'compare' => '>='],
    ];
  }

  return $query;
}

/**
 * Count published lottery products in a category that pass active-lottery rules
 * (same as homepage categories grid: lottery type + nera_active_lottery_meta_query).
 *
 * @param int $term_id product_cat term ID.
 * @return int
 */
function nera_count_active_lottery_products_in_category($term_id)
{
  $term_id = (int) $term_id;
  if ($term_id < 1) {
    return 0;
  }

  $query = new WP_Query([
    'post_type' => 'product',
    'post_status' => 'publish',
    'posts_per_page' => 1,
    'fields' => 'ids',
    'no_found_rows' => false,
    'post__not_in' => function_exists('nera_sold_out_lottery_ids') ? nera_sold_out_lottery_ids() : [],
    'tax_query' => [
      'relation' => 'AND',
      [
        'taxonomy' => 'product_type',
        'field' => 'slug',
        'terms' => 'lottery',
      ],
      [
        'taxonomy' => 'product_cat',
        'field' => 'term_id',
        'terms' => $term_id,
      ],
    ],
    'meta_query' => function_exists('nera_active_lottery_meta_query') ? nera_active_lottery_meta_query() : [],
  ]);

  return (int) $query->found_posts;
}

/**
 * Return an array of published lottery product IDs that are currently sold out.
 *
 * A product is sold out when max tickets are set and sold tickets >= max tickets,
 * matching the card template definition: $max && $sold >= $max.
 *
 * Results are cached in a transient for 5 minutes. The cache is invalidated
 * whenever a ticket is created or an order status changes.
 *
 * When the hide_sold_out_competitions ACF option is explicitly disabled this
 * function returns an empty array immediately (no filtering).
 *
 * @return int[]
 */
function nera_sold_out_lottery_ids()
{
  // Default ON: only an explicit falsy value disables sold-out hiding.
  if (function_exists('get_field')) {
    $hide_sold_out = get_field('hide_sold_out_competitions', 'option');
    if ($hide_sold_out === '0' || $hide_sold_out === 0 || $hide_sold_out === false) {
      return [];
    }
  }

  $transient_key = 'nera_sold_out_lottery_ids';
  $cached = get_transient($transient_key);
  if (is_array($cached)) {
    return $cached;
  }

  $product_query = new WP_Query([
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
    'no_found_rows'  => true,
    'tax_query'      => [
      [
        'taxonomy' => 'product_type',
        'field'    => 'slug',
        'terms'    => 'lottery',
      ],
    ],
    'meta_query'     => function_exists('nera_active_lottery_meta_query') ? nera_active_lottery_meta_query() : [],
  ]);

  $sold_out_ids = [];

  foreach ($product_query->posts as $id) {
    $product = wc_get_product($id);
    if (!is_object($product)) {
      continue;
    }

    $max  = method_exists($product, 'get_lty_maximum_tickets')
      ? (int) $product->get_lty_maximum_tickets()
      : (int) get_post_meta($id, '_lty_maximum_tickets', true);
    $sold = (int) (method_exists($product, 'get_purchased_ticket_count') ? $product->get_purchased_ticket_count() : 0);

    if ($max && $sold >= $max) {
      $sold_out_ids[] = (int) $id;
    }
  }

  set_transient($transient_key, $sold_out_ids, 5 * MINUTE_IN_SECONDS);

  return $sold_out_ids;
}

/**
 * Clear the sold-out lottery IDs transient cache.
 *
 * Registered on ticket creation and order status changes so the cache
 * never shows stale sold-out state for more than 5 minutes even when
 * tickets arrive in rapid succession.
 */
function nera_clear_sold_out_lottery_cache()
{
  delete_transient('nera_sold_out_lottery_ids');
}
add_action('lty_lottery_ticket_after_created', 'nera_clear_sold_out_lottery_cache');
add_action('woocommerce_order_status_changed', 'nera_clear_sold_out_lottery_cache');

/**
 * Get related lottery products
 *
 * @param int $product_id Current product ID
 * @param int $limit Number of products to return
 * @return array Array of product IDs
 */
function nera_get_related_lottery_products($product_id, $limit = 4)
{
  // Shared listing-visibility filters (same helpers the homepage grids use) so the
  // More Competitions section honors the Hide Sold Out / Hide Ended toggles.
  $sold_out_ids = function_exists('nera_sold_out_lottery_ids') ? nera_sold_out_lottery_ids() : [];
  $active_meta  = function_exists('nera_active_lottery_meta_query') ? nera_active_lottery_meta_query() : [];

  // Check for manually selected related products
  $manual_related = get_field('related_products_manual', $product_id);

  if ($manual_related && !empty($manual_related)) {
    // Run the editor's picks through the same visibility rules, preserving their order.
    // No product_type constraint here: nera_active_lottery_meta_query() clauses are all
    // OR'd with NOT EXISTS, so non-lottery picks still pass.
    $manual_ids = array_map('intval', (array) $manual_related);
    $manual_query = new WP_Query([
      'post_type'      => 'product',
      'post_status'    => 'publish',
      'post__in'       => $manual_ids,
      'post__not_in'   => $sold_out_ids,
      'posts_per_page' => $limit,
      'orderby'        => 'post__in',
      'fields'         => 'ids',
      'no_found_rows'  => true,
      'meta_query'     => $active_meta,
    ]);

    return $manual_query->posts;
  }

  // Fall back to auto-related products
  $product_cats = wp_get_post_terms($product_id, 'product_cat', ['fields' => 'ids']);

  $args = [
    'post_type' => 'product',
    'posts_per_page' => $limit,
    'post_status' => 'publish',
    'post__not_in' => array_merge([$product_id], $sold_out_ids),
    'tax_query' => [
      [
        'taxonomy' => 'product_type',
        'field' => 'slug',
        'terms' => 'lottery',
      ],
    ],
    'fields' => 'ids',
    'meta_query' => $active_meta,
  ];

  // Add category filter if available
  if (!empty($product_cats)) {
    $args['tax_query'][] = [
      'taxonomy' => 'product_cat',
      'field' => 'term_id',
      'terms' => $product_cats,
    ];
    $args['tax_query']['relation'] = 'AND';
  }

  // Order by catalog order (menu_order → date)
  $args = function_exists('nera_wp_query_args_with_catalog_order')
    ? nera_wp_query_args_with_catalog_order($args)
    : array_merge($args, ['orderby' => 'date', 'order' => 'DESC']);

  $query = new WP_Query($args);
  $related_ids = $query->posts;

  // Fallback: If no related products found by category, get latest competitions
  if (empty($related_ids)) {
    $fallback_args = [
      'post_type' => 'product',
      'posts_per_page' => $limit,
      'post_status' => 'publish',
      'post__not_in' => array_merge([$product_id], $sold_out_ids),
      'tax_query' => [
        [
          'taxonomy' => 'product_type',
          'field' => 'slug',
          'terms' => 'lottery',
        ],
      ],
      'fields' => 'ids',
      'meta_query' => $active_meta,
    ];
    $fallback_args = function_exists('nera_wp_query_args_with_catalog_order')
      ? nera_wp_query_args_with_catalog_order($fallback_args)
      : array_merge($fallback_args, ['orderby' => 'date', 'order' => 'DESC']);

    $fallback_query = new WP_Query($fallback_args);
    $related_ids = $fallback_query->posts;
  }

  return $related_ids;
}

/**
 * Filter a set of product IDs down to competitions eligible for a listing strip.
 *
 * Applies the same visibility rules the related-competitions strip uses — published,
 * `lottery` type, not sold out, not ended/not-yet-started (nera_active_lottery_meta_query).
 * Eligible IDs are re-sorted by catalog order (menu_order → date), then capped.
 * Shared by upsells (product page) and cross-sells (cart).
 *
 * @param int[] $ids   Candidate product IDs.
 * @param int   $limit Maximum IDs to return.
 * @return int[] Eligible IDs in catalog order, capped at $limit.
 */
function nera_filter_eligible_competition_ids($ids, $limit = 4)
{
  $ids = array_values(array_filter(array_map('intval', (array) $ids)));
  if (empty($ids)) {
    return [];
  }

  $sold_out_ids = function_exists('nera_sold_out_lottery_ids') ? nera_sold_out_lottery_ids() : [];
  $active_meta  = function_exists('nera_active_lottery_meta_query') ? nera_active_lottery_meta_query() : [];

  $query = new WP_Query([
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'post__in'       => $ids,
    'post__not_in'   => $sold_out_ids,
    'posts_per_page' => count($ids),
    'orderby'        => 'post__in',
    'fields'         => 'ids',
    'no_found_rows'  => true,
    'tax_query'      => [
      [
        'taxonomy' => 'product_type',
        'field'    => 'slug',
        'terms'    => 'lottery',
      ],
    ],
    'meta_query'     => $active_meta,
  ]);

  $eligible = array_map('intval', $query->posts);
  if (function_exists('nera_sort_competition_ids_by_catalog_order')) {
    $eligible = nera_sort_competition_ids_by_catalog_order($eligible);
  }

  return array_slice($eligible, 0, $limit);
}

/**
 * Merged product-page "related" strip: eligible WooCommerce Linked Products → Upsells
 * hoisted to the front (badged), then the existing related output, deduped, capped.
 *
 * @param int $product_id Current product ID.
 * @param int $limit      Total cards to show.
 * @return array{ids:int[], upsell_ids:int[]} Ordered IDs and which of them are upsells.
 */
function nera_get_merged_related_ids($product_id, $limit = 4)
{
  $product = wc_get_product($product_id);
  $upsell_ids = $product ? nera_filter_eligible_competition_ids($product->get_upsell_ids(), $limit) : [];

  $ids = $upsell_ids;

  if (count($ids) < $limit && function_exists('nera_get_related_lottery_products')) {
    foreach (nera_get_related_lottery_products($product_id, $limit) as $related_id) {
      $related_id = (int) $related_id;
      if (!in_array($related_id, $ids, true)) {
        $ids[] = $related_id;
      }
      if (count($ids) >= $limit) {
        break;
      }
    }
  }

  $ids = array_slice($ids, 0, $limit);

  return [
    'ids'        => $ids,
    'upsell_ids' => array_values(array_intersect($upsell_ids, $ids)),
  ];
}

/**
 * Eligible cart cross-sell competitions (aggregated across the cart), capped.
 *
 * @param int $limit
 * @return int[]
 */
function nera_get_cart_crosssell_ids($limit = 4)
{
  if (!function_exists('WC') || !WC()->cart) {
    return [];
  }

  return nera_filter_eligible_competition_ids(WC()->cart->get_cross_sells(), $limit);
}

/**
 * Render the cart cross-sell section beneath the cart.
 *
 * Hooked to the custom cart template's `woocommerce_after_cart` action so no cart
 * template edit is needed. Mirrors the product-page strip: same CompetitionCard,
 * 4-up grid, each card carrying the "Recommended" highlight badge.
 */
function nera_render_cart_crosssells()
{
  $crosssell_ids = nera_get_cart_crosssell_ids(4);
  if (empty($crosssell_ids)) {
    return;
  }

  $title = apply_filters(
    'nera_cart_crosssell_title',
    __('Add More Chances to Win', 'nera-competitions'),
  );

  get_template_part('template-parts/cart/cross-sells', null, [
    'crosssell_ids' => $crosssell_ids,
    'title'         => $title,
  ]);
}
add_action('woocommerce_after_cart', 'nera_render_cart_crosssells', 10);

/**
 * Remove default WooCommerce actions for lottery products
 */
function nera_remove_default_wc_actions()
{
  if (is_product()) {
    global $post;
    $product = wc_get_product($post->ID);

    if ($product && $product->is_type('lottery')) {
      // Remove default product summary elements
      remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
      remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10);
      remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
      remove_action(
        'woocommerce_single_product_summary',
        'woocommerce_template_single_excerpt',
        20,
      );
      remove_action(
        'woocommerce_single_product_summary',
        'woocommerce_template_single_add_to_cart',
        30,
      );
      remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
      remove_action(
        'woocommerce_single_product_summary',
        'woocommerce_template_single_sharing',
        50,
      );

      // Remove default tabs
      remove_action(
        'woocommerce_after_single_product_summary',
        'woocommerce_output_product_data_tabs',
        10,
      );
      remove_action('woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15);
      remove_action(
        'woocommerce_after_single_product_summary',
        'woocommerce_output_related_products',
        20,
      );
    }
  }
}
add_action('wp', 'nera_remove_default_wc_actions');

/**
 * Default payment logos (SVG icons)
 */
function nera_get_default_payment_logos()
{
  return [
    [
      'name' => 'Visa',
      'svg' =>
        '<svg viewBox="0 0 48 48" fill="currentColor" class="h-6 w-auto"><path d="M44 12H4c-2.21 0-4 1.79-4 4v16c0 2.21 1.79 4 4 4h40c2.21 0 4-1.79 4-4V16c0-2.21-1.79-4-4-4z" fill="#1A1F71"/><path d="M19.03 29.09l1.59-9.77h2.54l-1.59 9.77h-2.54zm12.69-9.53c-.5-.2-1.29-.41-2.27-.41-2.51 0-4.28 1.33-4.29 3.24-.02 1.41 1.26 2.2 2.22 2.67 1 .48 1.33.79 1.33 1.22-.01.66-.8.96-1.54.96-1.03 0-1.58-.15-2.42-.52l-.34-.16-.36 2.24c.6.28 1.71.52 2.87.53 2.67 0 4.41-1.32 4.43-3.36.01-1.12-.67-1.97-2.14-2.68-.89-.46-1.44-.76-1.43-1.22 0-.41.46-.85 1.46-.85.84-.01 1.44.18 1.91.38l.23.11.35-2.15zm6.55-.24h-1.96c-.61 0-1.06.17-1.33.81l-3.76 8.97h2.66s.44-1.21.54-1.47h3.26c.07.35.31 1.47.31 1.47h2.35l-2.07-9.78zm-3.13 6.31c.21-.57 1.02-2.76 1.02-2.76-.02.03.21-.57.34-.94l.17.85s.49 2.37.6 2.85h-2.13zm-18.64-6.31l-2.49 6.67-.27-1.35c-.46-1.57-1.9-3.27-3.51-4.12l2.27 8.55h2.69l4-9.75h-2.69z" fill="#fff"/></svg>',
    ],
    [
      'name' => 'Mastercard',
      'svg' =>
        '<svg viewBox="0 0 48 48" fill="currentColor" class="h-6 w-auto"><rect width="48" height="36" rx="4" y="6" fill="#fff"/><circle cx="19" cy="24" r="10" fill="#EB001B"/><circle cx="29" cy="24" r="10" fill="#F79E1B"/><path d="M24 17.5a10 10 0 0 0 0 13 10 10 0 0 0 0-13z" fill="#FF5F00"/></svg>',
    ],
    [
      'name' => 'Apple Pay',
      'svg' =>
        '<svg viewBox="0 0 48 48" fill="currentColor" class="h-6 w-auto"><rect width="48" height="36" rx="4" y="6" fill="#000"/><path d="M16.5 18.5c-.5.6-.9 1.3-.8 2.1.7 0 1.5-.5 2-1.1.5-.5.8-1.2.8-2-.7.1-1.5.5-2 1zm.2 2.3c-1.1 0-2.1.6-2.6.6-.6 0-1.5-.6-2.4-.6-1.2 0-2.4.7-3 1.8-1.3 2.2-.3 5.5.9 7.3.6.9 1.4 1.9 2.4 1.9.9 0 1.3-.6 2.4-.6 1.1 0 1.4.6 2.4.6 1 0 1.7-.9 2.3-1.8.7-1 1-2.1 1-2.1 0 0-2-.8-2-3 0-1.9 1.5-2.7 1.6-2.8-.9-1.3-2.3-1.4-2.7-1.4-1.2.1-2.2.7-2.3.1z" fill="#fff"/><path d="M26 22v8.5h1.3v-2.9h1.8c1.7 0 2.9-1.2 2.9-2.8s-1.2-2.8-2.8-2.8H26zm1.3 1.1h1.5c1.1 0 1.7.6 1.7 1.7s-.6 1.7-1.7 1.7h-1.5v-3.4zm6.3 5.6c.8 0 1.6-.4 2-.9v.7h1.2v-5.1c0-1.2-.9-2-2.4-2-1.4 0-2.4.8-2.5 1.9h1.2c.1-.5.6-.9 1.3-.9.8 0 1.3.4 1.3 1.1v.5l-1.7.1c-1.6.1-2.5.8-2.5 1.9-.1 1.1.8 1.7 2.1 1.7zm.3-1c-.7 0-1.1-.3-1.1-.9 0-.5.4-.8 1.2-.9l1.5-.1v.5c0 .8-.7 1.4-1.6 1.4z" fill="#fff"/></svg>',
    ],
    [
      'name' => 'Google Pay',
      'svg' =>
        '<svg viewBox="0 0 48 48" fill="currentColor" class="h-6 w-auto"><rect width="48" height="36" rx="4" y="6" fill="#fff" stroke="#E5E7EB"/><path d="M24.2 23.5v3h4.7c-.2 1-.8 1.9-1.6 2.5l2.6 2c1.5-1.4 2.4-3.5 2.4-6 0-.6 0-1.1-.1-1.6h-8v.1z" fill="#4285F4"/><path d="M17.2 25.3l-.6.5-2.1 1.6c1.3 2.6 4 4.4 7.2 4.4 2.2 0 4-.7 5.3-1.9l-2.6-2c-.7.5-1.6.8-2.7.8-2.1 0-3.9-1.4-4.5-3.4z" fill="#34A853"/><path d="M12.5 20.5c-.3.7-.5 1.5-.5 2.3s.2 1.6.5 2.3l2.7-2.1c-.2-.4-.3-.9-.3-1.4s.1-1 .3-1.4l-2.7-2.1z" fill="#FABB05"/><path d="M21.7 17.8c1.2 0 2.2.4 3.1 1.2l2.3-2.3c-1.4-1.3-3.2-2.1-5.4-2.1-3.2 0-5.9 1.8-7.2 4.4l2.7 2.1c.6-1.9 2.4-3.3 4.5-3.3z" fill="#E94235"/></svg>',
    ],
    [
      'name' => 'PayPal',
      'svg' =>
        '<svg viewBox="0 0 48 48" fill="currentColor" class="h-6 w-auto"><rect width="48" height="36" rx="4" y="6" fill="#fff" stroke="#E5E7EB"/><path d="M19.5 31.7h-2.8c-.2 0-.3-.1-.3-.3l1.9-12c0-.1.1-.2.3-.2h4.6c1.5 0 2.6.3 3.3 1 .6.5.9 1.3.8 2.2-.3 2.6-2.2 4-5.1 4h-1.3c-.2 0-.4.2-.4.4l-.5 3.2c-.1.2-.3.4-.5.4l-.1.3zm6.8-9.5c.2-1.1-.1-1.9-.8-2.5-.8-.7-2-1-3.6-1h-3c-.4 0-.7.3-.8.7l-1.5 9.5c0 .2.1.4.3.4h2.2l.5-3.4c.1-.4.4-.6.8-.6h.6c2.5 0 4.4-1 5-3.8.1-.1.2-.2.3-.3z" fill="#003087"/><path d="M30.4 22c-.2 1.6-1.1 2.9-2.5 3.7-.7.4-1.5.6-2.5.6h-1.1c-.4 0-.7.3-.8.6l-.6 3.8c0 .2.1.4.3.4h2.2c.3 0 .6-.2.7-.5l.4-2.7c.1-.3.3-.5.6-.5h.4c2.1 0 3.8-.9 4.3-3.4.2-1.1 0-2-.5-2.6l-.9.6z" fill="#009CDE"/></svg>',
    ],
  ];

  return $methods;
}

/**
 * ============================================
 * Toast Notification System Integration
 * ============================================
 */

/**
 * Suppress default WooCommerce notice rendering
 * Toasts will handle all notices via JavaScript
 */
function nera_suppress_wc_notices()
{
  // Only suppress if we're on the frontend and not in admin
  if (is_admin()) {
    return;
  }

  // Remove notice display from templates
  remove_action('woocommerce_before_single_product', 'woocommerce_output_all_notices', 10);
  remove_action('woocommerce_before_shop_loop', 'woocommerce_output_all_notices', 10);
  remove_action('woocommerce_before_checkout_form', 'woocommerce_output_all_notices', 10);
  remove_action('woocommerce_before_cart', 'woocommerce_output_all_notices', 10);
}
add_action('wp_head', 'nera_suppress_wc_notices', 1);

/**
 * Collect WooCommerce notices for toast system
 *
 * @return array Formatted notices array
 */
function nera_get_toast_notices()
{
  if (!function_exists('wc_get_notices')) {
    return [];
  }

  $notices = wc_get_notices();
  $formatted = [];

  foreach ($notices as $type => $messages) {
    foreach ($messages as $message) {
      // Convert WC 'notice' type to 'info' for toast
      $toast_type = $type === 'notice' ? 'info' : $type;

      // Get message text
      $message_text =
        is_array($message) && isset($message['notice']) ? $message['notice'] : $message;

      // Format for toast
      $formatted[] = [
        'type' => $toast_type,
        'message' => wp_kses_post($message_text),
        'id' => 'wc-' . md5($message_text . $type . time()),
        'data' => [
          'cart_url' => wc_get_cart_url(),
        ],
      ];
    }
  }

  // Clear notices after collection
  wc_clear_notices();

  return $formatted;
}

/**
 * Whether a message is Lottery for WooCommerce's "Purchased Tickets Message".
 *
 * The plugin adds it as a success notice every time a signed-in customer who has
 * bought tickets opens that prize ("You have bought 2 ticket(s) for this giveaway!").
 * The wording is the admin-editable setting with %d for the count, so it is matched
 * against that setting rather than a fixed sentence.
 *
 * @param string $message Notice text.
 * @return bool
 */
function nera_is_purchased_tickets_notice($message): bool
{
  $template = trim((string) get_option('lty_settings_purchased_tickets_message', ''));
  if ('' === $template) {
    return false;
  }

  $pattern = '/^' . str_replace('%d', '\d+', preg_quote($template, '/')) . '$/u';

  return 1 === preg_match($pattern, trim(wp_strip_all_tags((string) $message)));
}

/**
 * Do not toast "You have bought N ticket(s)…" on arriving at a prize page.
 *
 * Toasts are for what just happened (added to basket, a problem). This one is a
 * standing fact the page shows anyway, and it popped up on every visit to a prize
 * the customer had already entered. An empty notice is dropped by wc_add_notice(),
 * and only the prize page is touched.
 *
 * @param string $message Notice text.
 * @return string
 */
function nera_drop_purchased_tickets_toast($message)
{
  if (function_exists('is_product') && is_product() && nera_is_purchased_tickets_notice($message)) {
    return '';
  }

  return $message;
}
add_filter('woocommerce_add_success', 'nera_drop_purchased_tickets_toast');

/**
 * Whether a message is Lottery for WooCommerce's "Verify Answer Limited Type (1 Attempt)" error.
 *
 * The plugin adds it as an error notice on every visit to a prize by a customer who has already
 * answered its question wrongly ("Incorrect answer. You cannot participate in this giveaway.").
 * Nothing else in the plugin uses that setting, so matching its text finds only this notice.
 *
 * @param string $message Notice text.
 * @return bool
 */
function nera_is_incorrect_answer_arrival_notice($message): bool
{
  $text = trim((string) get_option('lty_settings_limited_type_single_attempt_error_message', ''));

  return '' !== $text && trim(wp_strip_all_tags((string) $message)) === $text;
}

/**
 * Do not toast "Incorrect answer…" on arriving at a prize page.
 *
 * It is a standing state of the customer, repeated on every visit, and it popped up like news.
 * Trying to enter still tells them why they cannot (the answer check on add to cart). Only the
 * prize page is touched: the same words in answer to something the customer just did still show.
 *
 * @param string $message Notice text.
 * @return string
 */
function nera_drop_incorrect_answer_arrival_toast($message)
{
  if (function_exists('is_product') && is_product() && nera_is_incorrect_answer_arrival_notice($message)) {
    return '';
  }

  return $message;
}
add_filter('woocommerce_add_error', 'nera_drop_incorrect_answer_arrival_toast');

/**
 * Output toast data as inline script in footer
 */
function nera_output_toast_data()
{
  $notices = nera_get_toast_notices();

  if (empty($notices)) {
    return;
  }
  ?>
  <script>
    (function () {
    // This prints after Alpine (wp_footer 999 vs the footer scripts), and Alpine starts as
    // soon as its script runs — so alpine:initialized has usually already fired and a bare
    // listener never ran. Show now when the toast store exists, otherwise wait for Alpine.
    var showNeraNotices = function () {
      <?php foreach ($notices as $notice): ?>
          Alpine.store('toast').<?php echo esc_js($notice['type']); ?>(
          <?php echo json_encode(wp_kses_post($notice['message'])); ?>
          <?php if ($notice['type'] === 'success' && !empty($notice['data']['cart_url'])): ?>
              , {
              label: 'View Cart',
              callback: function() { window.location.href = <?php echo json_encode(
                $notice['data']['cart_url'],
              ); ?>; }
              }
          <?php endif; ?>
          );
      <?php endforeach; ?>
    };
    if (window.Alpine && typeof window.Alpine.store === 'function' && window.Alpine.store('toast')) {
      showNeraNotices();
    } else {
      document.addEventListener('alpine:initialized', showNeraNotices);
    }
    })();
  </script>
  <?php
}
add_action('wp_footer', 'nera_output_toast_data', 999);

/**
 * Override Shop Page Template
 *
 * Uses the Product Listing template logic for the main Shop page
 * satisfying the "only for shop" requirement.
 */
function nera_shop_template_loader($template)
{
  if (!is_shop() || is_search()) {
    return $template;
  }

  $shop_id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;
  if ($shop_id <= 0) {
    return $template;
  }

  // Singular pages that are not the configured Shop page keep their own template
  // (e.g. Winners Entry List must not be forced through the shop bridge).
  if (is_singular('page') && (int) get_queried_object_id() !== $shop_id) {
    return $template;
  }

  $custom_template = locate_template('page-templates/shop-template-bridge.php');
  if ($custom_template) {
    return $custom_template;
  }

  return $template;
}
add_filter('template_include', 'nera_shop_template_loader', 20);

/**
 * ============================================
 * Checkout Customizations
 * ============================================
 */

/**
 * Add body class for checkout page
 */
function nera_checkout_body_class($classes)
{
  if (function_exists('is_checkout') && is_checkout() && !is_order_received_page()) {
    $classes[] = 'nera-checkout-page';
  }
  if (function_exists('is_order_received_page') && is_order_received_page()) {
    $classes[] = 'nera-order-received-page';
  }
  return $classes;
}
add_filter('body_class', 'nera_checkout_body_class');

/**
 * Ensure WooCommerce checkout script is loaded
 * Custom checkout template may cause is_checkout() to fail during script enqueue
 */
function nera_enqueue_checkout_scripts()
{
  if (is_checkout() && !is_order_received_page()) {
    wp_enqueue_script('wc-checkout');
  }
}
add_action('wp_enqueue_scripts', 'nera_enqueue_checkout_scripts', 25);

/**
 * Remove shipping fields for lottery-only carts
 * Competition entries are digital — no shipping required
 */
function nera_remove_shipping_for_lottery($fields)
{
  if (!WC()->cart) {
    return $fields;
  }

  $has_shippable = false;
  foreach (WC()->cart->get_cart() as $cart_item) {
    $product = $cart_item['data'];
    if ($product && !$product->is_type('lottery') && $product->needs_shipping()) {
      $has_shippable = true;
      break;
    }
  }

  if (!$has_shippable) {
    unset($fields['shipping']);
  }

  return $fields;
}
add_filter('woocommerce_checkout_fields', 'nera_remove_shipping_for_lottery');

/**
 * Customize default address fields — priorities and labels
 * Runs before locale overrides so our order is preserved
 */
function nera_customize_default_address_fields($fields)
{
  $priorities = [
    'first_name' => 10,
    'last_name' => 20,
    'country' => 50,
    'address_1' => 60,
    'company' => 70,
    'address_2' => 80,
    'city' => 90,
    'state' => 100,
    'postcode' => 110,
  ];

  foreach ($priorities as $key => $priority) {
    if (isset($fields[$key])) {
      $fields[$key]['priority'] = $priority;
    }
  }

  // Ensure address_2 has a visible label
  if (isset($fields['address_2'])) {
    $fields['address_2']['label'] = __('Apartment, suite, unit, etc.', 'nera-competitions');
    $fields['address_2']['label_class'] = [];
  }

  return $fields;
}
add_filter('woocommerce_default_address_fields', 'nera_customize_default_address_fields', 20);

/**
 * Whether the checkout phone field is set to "Required" in
 * Appearance › Customize › WooCommerce › Checkout. Defaults to optional,
 * as before, so existing sites keep their behaviour until the setting is changed.
 */
function nera_checkout_phone_is_required(): bool
{
  // Only an explicit "Required" choice makes it required. When the option was
  // never saved, WooCommerce itself falls back to "required" for the classic
  // checkout, so it must not be asked: the default here is optional.
  return 'required' === get_option('woocommerce_checkout_phone_field', 'optional');
}

/**
 * Default of the Customizer "Phone field" setting is Optional (WooCommerce
 * would otherwise show and apply "Required" until someone saves it).
 */
add_filter('default_option_woocommerce_checkout_phone_field', function () {
  return 'optional';
});

/**
 * Clearer message than "Billing Phone is a required field."
 */
function nera_checkout_phone_required_notice($notice, $field_label, $key)
{
  if ('billing_phone' !== $key) {
    return $notice;
  }

  return esc_html__('Please enter your phone number so we can contact you if you win.', 'nera-competitions');
}
add_filter('woocommerce_checkout_required_field_notice', 'nera_checkout_phone_required_notice', 10, 3);

/**
 * Customize billing field widths and non-address field priorities
 * Creates a balanced 2-column grid layout with proper field pairing
 */
function nera_customize_billing_fields($fields)
{
  $half_width = [
    'billing_first_name',
    'billing_last_name',
    'billing_email',
    'billing_phone',
    'billing_city',
    'billing_state',
  ];
  $full_width = [
    'billing_country',
    'billing_address_1',
    'billing_address_2',
    'billing_company',
    'billing_postcode',
  ];

  // Email and phone priorities (not covered by default_address_fields)
  if (isset($fields['billing']['billing_email'])) {
    $fields['billing']['billing_email']['priority'] = 30;
  }
  if (isset($fields['billing']['billing_phone'])) {
    $fields['billing']['billing_phone']['priority'] = 40;
    // Follow Appearance › Customize › WooCommerce › Checkout › Phone field.
    $fields['billing']['billing_phone']['required'] = nera_checkout_phone_is_required();
  }
  if (isset($fields['billing']['billing_company'])) {
    $fields['billing']['billing_company']['required'] = false;
  }

  foreach ($fields['billing'] as $key => &$field) {
    if (in_array($key, $half_width)) {
      $field['class'][] = 'form-row-half';
    } elseif (in_array($key, $full_width)) {
      $field['class'][] = 'form-row-full';
    }
  }

  return $fields;
}
add_filter('woocommerce_checkout_fields', 'nera_customize_billing_fields');

/**
 * Add required field indicators and autocomplete attributes
 */
function nera_add_required_indicators_and_autocomplete($fields)
{
  // Add autocomplete attributes for better browser autofill
  if (isset($fields['billing']['billing_email'])) {
    $fields['billing']['billing_email']['autocomplete'] = 'email';
    $fields['billing']['billing_email']['custom_attributes'] = ['inputmode' => 'email'];
  }

  if (isset($fields['billing']['billing_phone'])) {
    $fields['billing']['billing_phone']['autocomplete'] = 'tel';
    $fields['billing']['billing_phone']['custom_attributes'] = ['inputmode' => 'tel'];
    $fields['billing']['billing_phone']['type'] = 'tel';
  }

  if (isset($fields['billing']['billing_first_name'])) {
    $fields['billing']['billing_first_name']['autocomplete'] = 'given-name';
  }

  if (isset($fields['billing']['billing_last_name'])) {
    $fields['billing']['billing_last_name']['autocomplete'] = 'family-name';
  }

  if (isset($fields['billing']['billing_address_1'])) {
    $fields['billing']['billing_address_1']['autocomplete'] = 'address-line1';
  }

  if (isset($fields['billing']['billing_address_2'])) {
    $fields['billing']['billing_address_2']['autocomplete'] = 'address-line2';
  }

  if (isset($fields['billing']['billing_city'])) {
    $fields['billing']['billing_city']['autocomplete'] = 'address-level2';
  }

  if (isset($fields['billing']['billing_state'])) {
    $fields['billing']['billing_state']['autocomplete'] = 'address-level1';
  }

  if (isset($fields['billing']['billing_postcode'])) {
    $fields['billing']['billing_postcode']['autocomplete'] = 'postal-code';
    $fields['billing']['billing_postcode']['custom_attributes'] = ['inputmode' => 'text'];
  }

  if (isset($fields['billing']['billing_country'])) {
    $fields['billing']['billing_country']['autocomplete'] = 'country';
  }

  return $fields;
}
add_filter('woocommerce_checkout_fields', 'nera_add_required_indicators_and_autocomplete', 20);

/**
 * ============================================================================
 * TERA WALLET INTEGRATION
 * ============================================================================
 */

/**
 * Add mobile-only back to dashboard link on the wallet page.
 * Uses the plugin's action hook since the template override path (woo-wallet/) differs
 * from the theme's woocommerce/woo-wallet/ location.
 */
function nera_wallet_back_to_dashboard()
{
  if (!is_account_page()) {
    return;
  }
  ?>
  <a href="<?php echo esc_url(wc_get_account_endpoint_url('dashboard')); ?>"
     class="lg:hidden inline-flex items-center text-sm font-medium text-gray-600 hover:text-primary transition-colors mb-4">
    <span class="material-symbols-outlined text-base mr-1">arrow_back</span>
    <?php esc_html_e('Back to Dashboard', 'nera-competitions'); ?>
  </a>
  <?php
}
add_action('woo_wallet_before_my_wallet_content', 'nera_wallet_back_to_dashboard');

/**
 * Map woo_wallet_is_enable_add to topup setting
 * Plugin template checks woo_wallet_is_enable_add but plugin only hooks woo_wallet_is_enable_top_up.
 * This ensures the Wallet topup tab and form are hidden when disabled in settings.
 */
function nera_wallet_is_enable_add_filter($is_enable)
{
  return apply_filters('woo_wallet_is_enable_top_up', true);
}
add_filter('woo_wallet_is_enable_add', 'nera_wallet_is_enable_add_filter');

/**
 * Customize wallet payment gateway icon
 * Replaces default icon with Material Symbols icon matching theme design
 */
function nera_customize_wallet_gateway_icon($icon, $gateway_id)
{
  if ($gateway_id !== 'wallet') {
    return $icon;
  }

  // Return empty - payment-method template already shows wallet icon; avoid purple-tinted duplicate
  return '';
}
add_filter('woocommerce_gateway_icon', 'nera_customize_wallet_gateway_icon', 10, 2);

/**
 * Customize wallet payment gateway title
 * Adds visual emphasis and helpful messaging
 */
function nera_customize_wallet_gateway_title($title, $gateway_id)
{
  if ($gateway_id !== 'wallet') {
    return $title;
  }

  // Check if user has sufficient balance for full payment
  if (!is_user_logged_in()) {
    return $title;
  }

  $user_id = get_current_user_id();
  if (function_exists('woo_wallet') && is_object(woo_wallet()) && is_object(woo_wallet()->wallet)) {
    // Use 'edit' to get raw number - 'view' returns HTML and breaks numeric comparisons
    $balance = (float) woo_wallet()->wallet->get_wallet_balance($user_id, 'edit');
    $cart_total = WC()->cart ? (float) WC()->cart->total : 0;

    if ($balance >= $cart_total && $balance > 0) {
      // Add badge for full payment capability
      $title .=
        ' <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-success-bg text-success-text ml-2">✓ ' .
        esc_html__('Sufficient Balance', 'nera-competitions') .
        '</span>';
    }
  }

  return $title;
}
add_filter('woocommerce_gateway_title', 'nera_customize_wallet_gateway_title', 10, 2);

/**
 * Customize wallet payment gateway description
 * Adds balance information and helpful instructions
 */
function nera_customize_wallet_gateway_description($description, $gateway_id)
{
  if ($gateway_id !== 'wallet') {
    return $description;
  }

  if (!is_user_logged_in()) {
    return $description;
  }

  $user_id = get_current_user_id();
  if (function_exists('woo_wallet') && is_object(woo_wallet()) && is_object(woo_wallet()->wallet)) {
    // Use 'edit' to get raw number - 'view' returns HTML and breaks display
    $balance = (float) woo_wallet()->wallet->get_wallet_balance($user_id, 'edit');

    if ($balance > 0) {
      $custom_description =
        '<div class="nera-wallet-gateway-description mt-2 rounded-xl border border-gray-200 bg-surface p-3 transition-all duration-300">';
      $custom_description .= '<div class="flex items-start gap-2">';
      $custom_description .=
        '<span class="material-symbols-outlined mt-0.5 text-[18px] text-text-secondary">info</span>';
      $custom_description .= '<div class="min-w-0 flex-1">';
      $custom_description .=
        '<p class="mb-1 text-[13px] font-semibold text-text-primary">' .
        esc_html__('Available Balance:', 'nera-competitions') .
        ' <strong class="text-text-primary">' .
        wc_price($balance) .
        '</strong></p>';

      $cart_total = WC()->cart ? (float) WC()->cart->total : 0;
      if ($balance >= $cart_total) {
        $custom_description .=
          '<p class="m-0 text-xs text-text-secondary">' .
          esc_html__(
            'Your wallet balance is sufficient to complete this purchase.',
            'nera-competitions',
          ) .
          '</p>';
      } else {
        $remaining = $cart_total - $balance;
        $custom_description .=
          '<p class="m-0 text-xs text-text-secondary">' .
          sprintf(
            esc_html__(
              'Your wallet will cover %1$s. Remaining amount %2$s will be charged to another payment method.',
              'nera-competitions',
            ),
            '<strong class="text-text-primary">' . wc_price($balance) . '</strong>',
            '<strong class="text-text-primary">' . wc_price($remaining) . '</strong>',
          ) .
          '</p>';
      }

      $custom_description .= '</div></div></div>';

      return $custom_description;
    }
  }

  return $description;
}
add_filter('woocommerce_gateway_description', 'nera_customize_wallet_gateway_description', 10, 2);

/**
 * ============================================
 * CashFlows "Cards" payment method copy
 * ============================================
 *
 * The CashFlows card gateway echoes its description through
 * sanitize_text_field() in payment_fields() (which collapses line breaks) and
 * its title via get_title(). When "Use custom info" is enabled under
 * Theme Settings → WooCommerce → CashFlow Info we override both with the
 * editable copy; otherwise the gateway's own CashFlows defaults are kept.
 *
 * Title override happens here via woocommerce_gateway_title; the multi-paragraph
 * description is rendered in checkout/payment-method.php (so wpautop can keep the
 * paragraph breaks that sanitize_text_field would otherwise strip).
 */

/**
 * Gateway IDs that the CashFlow Info copy applies to.
 *
 * @return string[]
 */
function nera_cashflow_card_gateway_ids()
{
    return ['cashflows_card'];
}

/**
 * Whether the editable CashFlow Info copy should replace the gateway defaults.
 *
 * @return bool
 */
function nera_cashflow_use_custom_info()
{
    // ACF stores options-page values under the "options_" prefix. ACF does not
    // return a field's default_value via get_field() for an options page that has
    // never been saved, so read the raw option and distinguish "not saved yet"
    // (fall back to the field default = enabled) from an explicit "No".
    $stored = get_option('options_cashflow_custom_info', null);

    if ($stored === null) {
        return true;
    }

    return (bool) (int) $stored;
}

/**
 * Editable CashFlows card title (with fallback default).
 *
 * @return string
 */
function nera_cashflow_card_title()
{
    $title = function_exists('get_field') ? (string) get_field('cashflow_title', 'option') : '';

    if ($title === '') {
        $title = 'Pay with Apple / Google Pay ( Debit & Credit )';
    }

    return $title;
}

/**
 * Editable CashFlows card description (with fallback default).
 *
 * @return string
 */
function nera_cashflow_card_description()
{
    $description = function_exists('get_field') ? (string) get_field('cashflow_description', 'option') : '';

    if ($description === '') {
        $description =
            'You will be taken to a third party checkout page, please do not refresh. You will be brought back to the website when payment is processed and tickets will be allocated.';
    }

    return $description;
}

/**
 * Override the CashFlows card title with the editable copy when enabled.
 */
function nera_customize_cashflow_gateway_title($title, $gateway_id)
{
    if (!in_array($gateway_id, nera_cashflow_card_gateway_ids(), true)) {
        return $title;
    }

    if (!nera_cashflow_use_custom_info()) {
        return $title;
    }

    return nera_cashflow_card_title();
}
add_filter('woocommerce_gateway_title', 'nera_customize_cashflow_gateway_title', 10, 2);

/**
 * Paragraph spacing for the CashFlows multi-paragraph description on checkout.
 * Tailwind's preflight resets <p> margins, so add them back for this block.
 */
function nera_cashflow_description_inline_style()
{
    if (!function_exists('is_checkout') || !is_checkout() || is_order_received_page()) {
        return;
    }

    $css = '.woocommerce-checkout .nera-cashflow-description p{margin:0;}'
        . '.woocommerce-checkout .nera-cashflow-description p + p{margin-top:0.6em;}';

    wp_add_inline_style('nera-style', $css);
}
add_action('wp_enqueue_scripts', 'nera_cashflow_description_inline_style', 30);

/**
 * Add wallet balance indicator via JavaScript (to avoid HTML escaping issues)
 * Adds a badge next to "My Wallet" menu item showing current balance
 */
function nera_add_wallet_balance_script()
{
  if (!is_account_page() || !is_user_logged_in()) {
    return;
  }

  if (
    !function_exists('woo_wallet') ||
    !is_object(woo_wallet()) ||
    !is_object(woo_wallet()->wallet)
  ) {
    return;
  }

  $user_id = get_current_user_id();
  // Use 'edit' to get raw number - 'view' returns HTML and causes number_format() to receive string
  $balance = (float) woo_wallet()->wallet->get_wallet_balance($user_id, 'edit');

  if ($balance <= 0) {
    return;
  }

  // Get formatted balance (just the number part)
  $currency_symbol = html_entity_decode(get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8');
  $formatted_balance = number_format($balance, 2);
  ?>
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    // Find the My Wallet menu item
    const walletMenuItem = document.querySelector('.woocommerce-MyAccount-navigation-link--woo-wallet a');
    
    if (walletMenuItem && !walletMenuItem.querySelector('.wallet-balance-badge')) {
      // Create badge element
      const badge = document.createElement('span');
      badge.className = 'wallet-balance-badge';
      badge.textContent = '<?php echo esc_js($currency_symbol . $formatted_balance); ?>';
      
      // Apply inline styles
      badge.style.cssText = 'display: inline-flex; align-items: center; justify-content: center; padding: 2px 8px; margin-left: 8px; background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%); color: var(--color-on-primary); border-radius: 12px; font-size: 11px; font-weight: 700; box-shadow: 0 2px 4px color-mix(in srgb, var(--color-primary) 30%, transparent); vertical-align: middle;';
      
      // Append badge to menu item
      walletMenuItem.appendChild(badge);
    }
  });
  </script>
  <?php
}
add_action('wp_footer', 'nera_add_wallet_balance_script');

/**
 * Remove Downloads tab from My Account navigation
 */
function nera_remove_downloads_from_account_menu($items)
{
  unset($items['downloads']);
  return $items;
}
add_filter('woocommerce_account_menu_items', 'nera_remove_downloads_from_account_menu', 10);

/**
 * Get Material Symbol icon for My Account menu items
 * Maps WooCommerce account endpoints to appropriate icons
 *
 * @param string $endpoint The WooCommerce endpoint slug
 * @return string Icon name for Material Symbols
 */
function nera_get_account_menu_icon($endpoint)
{
  $icons = [
    'dashboard' => 'home',
    'orders' => 'receipt_long',
    'downloads' => 'download',
    'edit-address' => 'location_on',
    'edit-account' => 'person',
    'woo-wallet' => 'account_balance_wallet',
    'customer-logout' => 'logout',
    'payment-methods' => 'credit_card',
    'subscriptions' => 'autorenew',
  ];

  return isset($icons[$endpoint]) ? $icons[$endpoint] : 'chevron_right';
}

/**
 * Add icons to My Account navigation menu items via JavaScript
 * Uses JavaScript to avoid HTML escaping issues
 */
function nera_add_account_menu_icons_script()
{
  if (!is_account_page()) {
    return;
  } ?>
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    const iconMap = {
      'dashboard': 'home',
      'orders': 'receipt_long',
      'downloads': 'download',
      'edit-address': 'location_on',
      'edit-account': 'person',
      'woo-wallet': 'account_balance_wallet',
      'customer-logout': 'logout',
      'payment-methods': 'credit_card',
      'subscriptions': 'autorenew'
    };

    // Find all navigation links
    const navLinks = document.querySelectorAll('.woocommerce-MyAccount-navigation-link');
    
    navLinks.forEach(link => {
      // Get the endpoint from the class name
      const classList = Array.from(link.classList);
      const endpointClass = classList.find(cls => cls.includes('woocommerce-MyAccount-navigation-link--'));
      
      if (endpointClass) {
        const endpoint = endpointClass.replace('woocommerce-MyAccount-navigation-link--', '');
        const icon = iconMap[endpoint] || 'chevron_right';
        
        // Find the anchor tag
        const anchor = link.querySelector('a');
        if (anchor && !anchor.querySelector('.material-symbols-outlined')) {
          // Create icon element
          const iconSpan = document.createElement('span');
          iconSpan.className = 'material-symbols-outlined';
          iconSpan.textContent = icon;
          
          // Prepend icon to anchor
          anchor.insertBefore(iconSpan, anchor.firstChild);
        }
      }
    });
  });
  </script>
  <?php
}
add_action('wp_footer', 'nera_add_account_menu_icons_script');

/**
 * Add custom styles for My Account page
 * Creates modern card-based navigation with icons and hover effects
 */
function nera_my_account_styles()
{
  if (!is_account_page()) {
    return;
  } ?>
  <style>
    /* My Account Page - Main Container */
    body.woocommerce-account.logged-in .site-main,
    body.woocommerce-account.logged-in .content-area,
    body.woocommerce-account.logged-in article {
      max-width: 1280px;
      margin: 0 auto;
      padding: 2rem 1rem;
    }

    /* Two Column Grid Layout - Only for logged-in users */
    body.woocommerce-account.logged-in .woocommerce {
      display: grid !important;
      grid-template-columns: 1fr !important;
      gap: 2rem;
      width: 100%;
      max-width: 100%;
      align-items: start;
    }

    @media (min-width: 1024px) {
      body.woocommerce-account.logged-in .woocommerce,
      body.woocommerce-account.logged-in .content-area .woocommerce,
      body.woocommerce-account.logged-in article .woocommerce,
      .woocommerce-account.logged-in .woocommerce {
        grid-template-columns: 280px minmax(0, 1280px) !important;
        max-width: calc(280px + 1280px + 2rem) !important;
      }
    }

    /* Navigation Sidebar - Only for logged-in users */
    body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation {
      background: transparent;
      border: none;
      padding: 0;
      width: 100%;
      min-width: 0;
      grid-column: 1;
    }
    
    @media (min-width: 1024px) {
      body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation {
        position: sticky !important;
        top: 2rem;
        min-width: 280px !important;
        width: 280px !important;
        max-width: 280px !important;
      }
    }

    body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation ul {
      list-style: none;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
      width: 100%;
    }

    /* Navigation Link Cards - Only for logged-in users */
    body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation-link {
      margin: 0;
      border-radius: 1rem;
      overflow: hidden;
      transition: all 0.3s ease;
      width: 100%;
    }

    body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation-link a {
      display: flex;
      align-items: center;
      padding: 1rem 1.25rem;
      background: var(--color-surface);
      color: var(--color-text-secondary);
      text-decoration: none;
      font-weight: 500;
      border: 1px solid var(--color-gray-100);
      border-radius: 1rem;
      box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
      transition: all 0.3s ease;
      width: 100%;
      box-sizing: border-box;
    }

    body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation-link a:hover {
      background: var(--color-gray-50);
      border-color: var(--color-gray-200);
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
      transform: translateX(4px);
    }

    body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation-link.is-active a {
      background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
      color: var(--color-on-primary);
      border-color: transparent;
      box-shadow: 0 10px 15px -3px color-mix(in srgb, var(--color-primary) 30%, transparent);
    }

    body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation-link.is-active a:hover {
      transform: translateX(4px);
      box-shadow: 0 20px 25px -5px color-mix(in srgb, var(--color-primary) 40%, transparent);
    }

    /* Icon Styling - Only for logged-in users */
    body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation-link a .material-symbols-outlined {
      font-size: 1.5rem;
      line-height: 1;
      flex-shrink: 0;
      margin-right: 0.75rem;
      font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }

    /* Content Area - Only for logged-in users */
    body.woocommerce-account.logged-in .woocommerce-MyAccount-content {
      background: var(--color-surface);
      border-radius: 1.5rem;
      border: 1px solid var(--color-gray-100);
      box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
      padding: 2rem;
      width: 100%;
      min-width: 0;
      max-width: 100%;
      overflow: hidden;
      grid-column: 2;
      box-sizing: border-box;
    }
    
    @media (min-width: 1024px) {
      body.woocommerce-account.logged-in .woocommerce-MyAccount-content {
        width: 100% !important;
        max-width: 1280px !important;
        min-width: 0 !important;
        flex-grow: 1 !important;
      }
    }

    @media (max-width: 640px) {
      body.woocommerce-account.logged-in .woocommerce-MyAccount-content {
        padding: 1.5rem;
      }
    }
    
    /* Ensure dashboard content doesn't overflow - Only for logged-in users */
    body.woocommerce-account.logged-in .woocommerce-MyAccount-content .nera-account-dashboard,
    body.woocommerce-account.logged-in .woocommerce-MyAccount-content .nera-account-orders,
    body.woocommerce-account.logged-in .woocommerce-MyAccount-content .nera-account-addresses,
    body.woocommerce-account.logged-in .woocommerce-MyAccount-content .nera-edit-account,
    body.woocommerce-account.logged-in .woocommerce-MyAccount-content .nera-edit-address,
    body.woocommerce-account.logged-in .woocommerce-MyAccount-content .nera-view-order {
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    
    /* Force content area children to respect container width - Only for logged-in users */
    body.woocommerce-account.logged-in .woocommerce-MyAccount-content > * {
      max-width: 100%;
      box-sizing: border-box;
    }

    /* Page Title - Only for logged-in users */
    body.woocommerce-account.logged-in .entry-header,
    body.woocommerce-account.logged-in .page-header {
      margin-bottom: 2rem;
      max-width: 1280px;
      margin-left: auto;
      margin-right: auto;
      padding: 0 1rem;
    }
    
    body.woocommerce-account.logged-in .entry-title,
    body.woocommerce-account.logged-in .page-title {
      font-size: 2.25rem;
      font-weight: 700;
      color: var(--color-text-primary);
      margin-bottom: 0.5rem;
    }

    /* Dashboard Heading - Only for logged-in users */
    body.woocommerce-account.logged-in .woocommerce-MyAccount-content > h2 {
      color: var(--color-text-primary);
      font-size: 1.875rem;
      font-weight: 700;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }
    
    /* Ensure Material Symbols icons render correctly */
    .material-symbols-outlined {
      font-family: 'Material Symbols Outlined';
      font-weight: normal;
      font-style: normal;
      display: inline-block;
      line-height: 1;
      text-transform: none;
      letter-spacing: normal;
      word-wrap: normal;
      white-space: nowrap;
      direction: ltr;
    }
    
    /* Fix any grid/flex container issues - Only for logged-in users */
    body.woocommerce-account.logged-in .woocommerce > * {
      min-width: 0;
      box-sizing: border-box;
    }

    /* Mobile: Stack navigation as icon+label grid - Only for logged-in users */
    @media (max-width: 1023px) {
      body.woocommerce-account.logged-in .woocommerce {
        grid-template-columns: 1fr !important;
      }

      /* Fix grid-column values so both nav and content sit in the single column */
      body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation {
        grid-column: 1 !important;
      }

      body.woocommerce-account.logged-in .woocommerce-MyAccount-content {
        grid-column: 1 !important;
      }

      /* 2-column icon+label grid nav */
      body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation ul {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        flex-direction: unset;
        overflow-x: unset;
        gap: 0.5rem;
        padding-bottom: 0;
      }

      body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation-link {
        flex-shrink: unset;
      }

      body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation-link a {
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 0.875rem 0.75rem;
        white-space: normal;
        font-size: 0.8125rem;
        min-height: 4.5rem;
      }

      body.woocommerce-account.logged-in .woocommerce-MyAccount-navigation-link a .material-symbols-outlined {
        font-size: 1.5rem;
        margin-right: 0;
        margin-bottom: 0.25rem;
      }
    }

    @media (max-width: 480px) {
      body.woocommerce-account.logged-in .woocommerce-MyAccount-content {
        padding: 1rem;
        border-radius: 1rem;
      }
    }

    /* Address form: stack first/last name fields on mobile */
    @media (max-width: 767px) {
      .woocommerce-account .form-row-first,
      .woocommerce-account .form-row-last,
      .woocommerce-account .form-row--first,
      .woocommerce-account .form-row--last {
        float: none !important;
        width: 100% !important;
        clear: both;
      }
    }
    
    /* Ensure proper spacing and no overflow - Only for logged-in users */
    body.woocommerce-account.logged-in {
      overflow-x: hidden;
    }
    
    /* Force grid layout override - highest specificity - Only for logged-in users */
    @media (min-width: 1024px) {
      body.woocommerce-account.logged-in article .woocommerce,
      body.woocommerce-account.logged-in .content-area > .woocommerce,
      body.woocommerce-account.logged-in main .woocommerce {
        grid-template-columns: 280px minmax(0, 1280px) !important;
      }
    }
  </style>
  <?php
}
add_action('wp_head', 'nera_my_account_styles');

/**
 * ============================================
 * Cart Quantity Update Validation
 * ============================================
 */

/**
 * Validate cart quantity updates for lottery products
 * Prevents invalid quantities from being set before check_cart_items removes them
 *
 * @param bool $passed Validation status
 * @param string $cart_item_key Cart item key
 * @param array $values Cart item values
 * @param int $quantity New quantity
 * @return bool
 */
function nera_validate_cart_quantity_update($passed, $cart_item_key, $values, $quantity)
{
  // Skip non-lottery products
  if (!isset($values['data']) || !$values['data']->is_type('lottery')) {
    return $passed;
  }

  $product = $values['data'];
  $product_id = $product->get_id();

  // Get min/max using same logic as theme data builder
  $min_per_order = method_exists($product, 'get_min_purchase_quantity')
    ? $product->get_min_purchase_quantity()
    : 1;

  $max_per_order = method_exists($product, 'get_max_purchase_quantity')
    ? $product->get_max_purchase_quantity()
    : 100;

  // Validate minimum
  if ($quantity < $min_per_order) {
    wc_add_notice(
      sprintf(
        __('The minimum quantity for %1$s is %2$d.', 'nera-competitions'),
        $product->get_name(),
        $min_per_order,
      ),
      'error',
    );
    return false;
  }

  // Validate maximum
  if ($quantity > $max_per_order) {
    wc_add_notice(
      sprintf(
        __('The maximum quantity for %1$s is %2$d.', 'nera-competitions'),
        $product->get_name(),
        $max_per_order,
      ),
      'error',
    );
    return false;
  }

  return $passed;
}
add_filter('woocommerce_update_cart_validation', 'nera_validate_cart_quantity_update', 10, 4);

/**
 * Replace [Remove] text with trash icon in cart/checkout coupon totals
 * Applies to Summary (Cart) and Order Summary (Checkout)
 *
 * @param string   $coupon_html         The coupon HTML from WooCommerce
 * @param WC_Coupon $coupon              The coupon object
 * @param string   $discount_amount_html The discount amount HTML
 * @return string Modified coupon HTML
 */
function nera_coupon_remove_trash_icon($coupon_html, $coupon, $discount_amount_html)
{
  // Add remove-coupon class for checkout.js AJAX interception
  // Style as inline button matching cart/form coupon remove buttons
  $coupon_html = str_replace(
    'class="woocommerce-remove-coupon"',
    'class="woocommerce-remove-coupon remove-coupon inline-flex items-center justify-center w-5 h-5 rounded-full bg-danger-bg hover:bg-danger-border text-danger ml-1 transition-colors"',
    $coupon_html
  );

  // Replace [Remove] text with trash icon (works with translations)
  $coupon_html = preg_replace(
    '/>([^<]*)<\/a>\s*$/',
    '><span class="material-symbols-outlined !text-xs !font-bold text-danger">delete</span></a>',
    $coupon_html
  );

  return $coupon_html;
}
add_filter('woocommerce_cart_totals_coupon_html', 'nera_coupon_remove_trash_icon', 10, 3);

/**
 * AJAX handler to get applied coupons HTML for checkout page
 * Returns the updated applied coupons display when coupons are applied/removed
 */
function nera_get_applied_coupons_html()
{
  // Get applied coupons
  $applied_coupons = WC()->cart->get_applied_coupons();

  ob_start();
  if (!empty($applied_coupons)) {
    ?>
    <div class="mt-4 space-y-2" id="checkout-applied-coupons">
      <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-2">
        <?php esc_html_e('Applied Coupons:', 'nera-competitions'); ?>
      </p>
      <div class="flex flex-wrap gap-2">
        <?php foreach ($applied_coupons as $code): ?>
          <div class="inline-flex items-center gap-2 bg-success-bg text-success-text px-3 py-1.5 rounded-lg border border-success-bg text-sm font-medium">
            <span class="material-symbols-outlined text-base">local_offer</span>
            <span><?php echo esc_html($code); ?></span>
            <a href="#"
              data-coupon="<?php echo esc_attr($code); ?>"
              class="remove-coupon flex items-center justify-center w-5 h-5 rounded-full bg-success-border hover:bg-success-border text-success-text transition-colors"
              aria-label="<?php esc_attr_e('Remove coupon', 'nera-competitions'); ?>"
              role="button">
              <span class="material-symbols-outlined !text-xs">close</span>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php
  }

  wp_send_json_success(
    array(
      'html' => ob_get_clean(),
      'has_coupons' => !empty($applied_coupons),
    ),
  );
}
add_action('wp_ajax_get_applied_coupons', 'nera_get_applied_coupons_html');
add_action('wp_ajax_nopriv_get_applied_coupons', 'nera_get_applied_coupons_html');

/**
 * Register custom checkout fragments for AJAX updates
 * This ensures the Order Summary section updates automatically when
 * coupons are added/removed or cart contents change
 *
 * @param array $fragments Fragments to refresh via AJAX
 * @return array Modified fragments array
 */
function nera_checkout_order_review_fragment($fragments)
{
  ob_start();
  ?>
  <div class="nera-checkout-order-review-wrapper">
    <?php get_template_part('template-parts/checkout/order-review'); ?>
  </div>
  <?php
  $fragments['.nera-checkout-order-review-wrapper'] = ob_get_clean();
  return $fragments;
}
add_filter('woocommerce_update_order_review_fragments', 'nera_checkout_order_review_fragment');

/**
 * Server-side validation for the custom registration form.
 * Checks that confirm password matches, and that both required checkboxes are ticked.
 *
 * Hooked to `woocommerce_process_registration_errors` which is the correct filter
 * in WooCommerce's process_registration() handler.
 *
 * @param WP_Error $validation_error Existing errors object.
 * @param string   $username         Submitted (or auto-generated) username.
 * @param string   $password         Submitted password.
 * @param string   $email            Submitted email.
 * @return WP_Error
 */
function nera_validate_registration($validation_error, $username, $password, $email)
{
  // Full name required
  if (empty(trim(isset($_POST['billing_first_name']) ? $_POST['billing_first_name'] : ''))) {
    $validation_error->add(
      'name_required',
      __('Please enter your full name.', 'woocommerce'),
    );
  }

  // Confirm password match
  if (
    isset($_POST['password'], $_POST['password2']) &&
    $_POST['password'] !== $_POST['password2']
  ) {
    $validation_error->add(
      'password_mismatch',
      __('The passwords you entered do not match. Please try again.', 'woocommerce'),
    );
  }

  // Terms & Conditions checkbox
  if (empty($_POST['terms_conditions'])) {
    $validation_error->add(
      'terms_required',
      __('You must agree to the Terms &amp; Conditions to register.', 'woocommerce'),
    );
  }

  // Age confirmation checkbox
  if (empty($_POST['age_confirm'])) {
    $validation_error->add(
      'age_required',
      __('You must confirm that you are over the age of 18 to register.', 'woocommerce'),
    );
  }

  return $validation_error;
}
add_filter('woocommerce_process_registration_errors', 'nera_validate_registration', 10, 4);

/**
 * Save the full name entered at registration to user meta.
 * Splits the value on the first space to populate first_name and last_name,
 * and mirrors the values into billing meta so the My Account address is pre-filled.
 *
 * @param int $customer_id Newly created customer user ID.
 */
function nera_save_registration_full_name($customer_id)
{
  if (empty($_POST['billing_first_name'])) {
    return;
  }

  $full_name = sanitize_text_field(wp_unslash($_POST['billing_first_name']));
  $parts     = explode(' ', $full_name, 2);

  $first_name = $parts[0];
  $last_name  = isset($parts[1]) ? $parts[1] : '';

  update_user_meta($customer_id, 'first_name', $first_name);
  update_user_meta($customer_id, 'last_name', $last_name);
  update_user_meta($customer_id, 'billing_first_name', $first_name);
  update_user_meta($customer_id, 'billing_last_name', $last_name);

  wp_update_user([
    'ID'           => $customer_id,
    'display_name' => $full_name,
  ]);
}
add_action('woocommerce_created_customer', 'nera_save_registration_full_name');

/**
 * Force WooCommerce to always use the submitted password during registration.
 *
 * Without this, if the WooCommerce "Automatically generate a customer password"
 * setting is enabled, WooCommerce discards the form password and emails an
 * auto-generated one instead — causing the entered password to silently fail at login.
 */
add_filter('option_woocommerce_registration_generate_password', function ($value) {
  if (isset($_POST['register'], $_POST['woocommerce-register-nonce'])) {
    return 'no';
  }
  return $value;
});

/**
 * Require login to access the checkout page.
 *
 * Redirects unauthenticated visitors to the login/register page with
 * the checkout URL as the redirect destination. This works as a
 * belt-and-suspenders guard alongside the template-level check in
 * woocommerce/checkout/form-checkout.php.
 */
add_action('template_redirect', function () {
  if (is_checkout() && !is_user_logged_in() && !is_wc_endpoint_url('order-received')) {
    wp_safe_redirect(add_query_arg('redirect_to', rawurlencode(wc_get_checkout_url()), wc_get_page_permalink('myaccount')));
    exit;
  }
});

/**
 * Self-service permanent account deletion from Edit Account (danger zone form).
 *
 * Verifies nonce and that the user only deletes their own account. Does not rely on
 * `delete_users` capability (customers typically lack it).
 */
function nera_handle_deactivate_account_request()
{
  if (!isset($_POST['action']) || $_POST['action'] !== 'nera_deactivate_account') {
    return;
  }

  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    return;
  }

  if (!is_user_logged_in()) {
    return;
  }

  $nonce = isset($_POST['nera-deactivate-account-nonce'])
    ? sanitize_text_field(wp_unslash($_POST['nera-deactivate-account-nonce']))
    : '';

  if (!$nonce || !wp_verify_nonce($nonce, 'nera_deactivate_account')) {
    wc_add_notice(
      __('Security check failed. Please try again.', 'nera-competitions-standard'),
      'error',
    );
    wp_safe_redirect(wc_get_account_endpoint_url('edit-account'));
    exit;
  }

  $user_id = get_current_user_id();
  $posted_id = isset($_POST['nera_deactivate_user_id']) ? absint($_POST['nera_deactivate_user_id']) : 0;

  if ($posted_id !== $user_id || $user_id < 1) {
    wc_add_notice(__('Invalid request.', 'nera-competitions-standard'), 'error');
    wp_safe_redirect(wc_get_account_endpoint_url('edit-account'));
    exit;
  }

  /** @var WP_User $current */
  $current = wp_get_current_user();
  if ($current && $current->exists() && in_array('administrator', (array) $current->roles, true)) {
    wc_add_notice(
      __(
        'Administrator accounts cannot be deleted from this page. Please contact the site owner.',
        'nera-competitions-standard',
      ),
      'error',
    );
    wp_safe_redirect(wc_get_account_endpoint_url('edit-account'));
    exit;
  }

  if ((int) $user_id === 1) {
    wc_add_notice(
      __('This account cannot be deleted from here.', 'nera-competitions-standard'),
      'error',
    );
    wp_safe_redirect(wc_get_account_endpoint_url('edit-account'));
    exit;
  }

  require_once ABSPATH . 'wp-admin/includes/user.php';

  $deleted = wp_delete_user($user_id);

  if (!$deleted) {
    wc_add_notice(
      __('We could not delete your account. Please contact support.', 'nera-competitions-standard'),
      'error',
    );
    wp_safe_redirect(wc_get_account_endpoint_url('edit-account'));
    exit;
  }

  wp_clear_auth_cookie();
  wp_set_current_user(0);

  wp_safe_redirect(add_query_arg('nera_account_closed', '1', home_url('/')));
  exit;
}
add_action('template_redirect', 'nera_handle_deactivate_account_request', 0);

/**
 * One-time success notice after account deletion (guest landing with query flag).
 */
function nera_account_closed_flash_notice()
{
  if (!isset($_GET['nera_account_closed']) || (string) $_GET['nera_account_closed'] !== '1') {
    return;
  }

  if (is_user_logged_in()) {
    return;
  }

  if (function_exists('wc_add_notice')) {
    wc_add_notice(
      __('Your account has been permanently deleted.', 'nera-competitions-standard'),
      'success',
    );
  }

  wp_safe_redirect(home_url('/'));
  exit;
}
add_action('template_redirect', 'nera_account_closed_flash_notice', 1);

/**
 * Meta query for closed/finished lottery products: status finished/closed OR end date passed.
 *
 * @return array Meta query (OR relation).
 */
function nera_closed_lottery_meta_query()
{
  $now_gmt = current_time('mysql', 1);

  return [
    'relation' => 'OR',
    [
      'key'     => '_lty_lottery_status',
      'value'   => ['lty_lottery_finished', 'lty_lottery_closed'],
      'compare' => 'IN',
    ],
    [
      'key'     => '_lty_end_date_gmt',
      'value'   => $now_gmt,
      'type'    => 'DATETIME',
      'compare' => '<',
    ],
  ];
}

/**
 * WP_Query args for the Closed Prizes page grid.
 *
 * Orders by _lty_end_date_gmt DESC (most recently closed first).
 * Products without that meta are excluded by the INNER JOIN — safe since
 * every lottery product requires an end date at creation.
 *
 * @param int $paged    Page number (1-based).
 * @param int $per_page Results per page.
 * @return array
 */
function nera_closed_prizes_wp_query_args($paged = 1, $per_page = 12)
{
  return [
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'posts_per_page' => (int) $per_page,
    'paged'          => max(1, (int) $paged),
    'tax_query'      => [
      [
        'taxonomy' => 'product_type',
        'field'    => 'slug',
        'terms'    => 'lottery',
      ],
    ],
    'meta_query'     => [nera_closed_lottery_meta_query()],
    'meta_key'       => '_lty_end_date_gmt',
    'meta_type'      => 'DATETIME',
    'orderby'        => 'meta_value',
    'order'          => 'DESC',
  ];
}

/**
 * Build the lottery entry-list permalink for a product.
 *
 * Mirrors Lottery for WooCommerce URL pattern:
 * /giveaway-entry-list/{product-slug}/
 *
 * @param int $product_id Product ID.
 * @return string
 */
function nera_get_entry_list_url($product_id)
{
  $page_id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('lty_lottery_entry_list') : 0;
  if ($page_id < 1) {
    return '';
  }

  $slug = get_post_field('post_name', (int) $product_id);
  if (!$slug) {
    return '';
  }

  return wc_get_endpoint_url($slug, '', get_page_link($page_id));
}

/**
 * Meta query for entry-list archive products.
 *
 * Includes all lottery statuses except failed, and also includes products
 * without the status meta key for backward compatibility.
 *
 * @return array
 */
function nera_entry_list_meta_query()
{
  return [
    [
      'relation' => 'OR',
      [
        'key'     => '_lty_lottery_status',
        'compare' => 'NOT EXISTS',
      ],
      [
        'key'     => '_lty_lottery_status',
        'value'   => 'lty_lottery_failed',
        'compare' => '!=',
      ],
    ],
  ];
}

/**
 * WP_Query args for the Entry List archive grid.
 *
 * @param int $paged    Page number (1-based).
 * @param int $per_page Results per page.
 * @return array
 */
function nera_entry_list_wp_query_args($paged = 1, $per_page = 12)
{
  return [
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'posts_per_page' => (int) $per_page,
    'paged'          => max(1, (int) $paged),
    'tax_query'      => [
      [
        'taxonomy' => 'product_type',
        'field'    => 'slug',
        'terms'    => 'lottery',
      ],
    ],
    'meta_query'     => nera_entry_list_meta_query(),
    'meta_key'       => '_lty_end_date_gmt',
    'meta_type'      => 'DATETIME',
    'orderby'        => 'meta_value',
    'order'          => 'ASC',
  ];
}

/**
 * Count won instant-win prizes for a closed lottery product.
 *
 * Used for the "N Prizes Awarded" chip on closed-prize cards.
 * Main-draw winners are ACF-managed and not auto-queryable here.
 *
 * @param int $product_id
 * @return int
 */
function nera_get_closed_lottery_won_instant_prize_count($product_id)
{
  if (!function_exists('lty_get_instant_winner_log_ids')) {
    return 0;
  }

  return count(lty_get_instant_winner_log_ids((int) $product_id, false, false, ['lty_won']));
}

/**
 * Items per page for the dynamic Winners page grid.
 *
 * @return int
 */
function nera_winners_dynamic_per_page()
{
  return (int) apply_filters('nera_winners_dynamic_per_page', 12);
}

/**
 * Whether a lottery product is ended (finished or closed) for public winner listings.
 *
 * @param WC_Product|null $product Product.
 * @return bool
 */
function nera_winners_dynamic_is_ended_lottery_product($product)
{
  if (!$product || !function_exists('lty_is_lottery_product') || !lty_is_lottery_product($product)) {
    return false;
  }

  $status = get_post_meta($product->get_id(), '_lty_lottery_status', true);

  return in_array((string) $status, ['lty_lottery_finished', 'lty_lottery_closed'], true);
}

/**
 * Whether an instant winner log should appear on the Dynamic Winners page.
 *
 * By default, won instant prizes show for any lottery product (including live).
 * Set filter `nera_winners_dynamic_show_instant_for_live` to false to require ended products only.
 *
 * @param object          $log     LTY_Instant_Winner_Log instance.
 * @param WC_Product|null $product Lottery product.
 * @return bool
 */
function nera_winners_dynamic_can_show_instant_log($log, $product)
{
  if (!$product || !function_exists('lty_is_lottery_product') || !lty_is_lottery_product($product)) {
    return false;
  }

  $show_for_live = apply_filters('nera_winners_dynamic_show_instant_for_live', true, $log, $product);

  $eligible = $show_for_live ? true : nera_winners_dynamic_is_ended_lottery_product($product);

  return (bool) apply_filters('nera_winners_dynamic_can_show_instant_log', $eligible, $log, $product);
}

/**
 * Normalize a list of winner types to the supported set.
 *
 * Empty / invalid input means "show everything" (both types).
 *
 * @param array|string|null $types Raw type list (e.g. from ACF) or single slug.
 * @return array<int, string> Ordered subset of ['main', 'instant'] (at least one).
 */
function nera_winners_dynamic_allowed_types($types = null)
{
  $supported = ['main', 'instant'];

  if (is_string($types)) {
    $types = [$types];
  }

  $allowed = is_array($types)
    ? array_values(array_intersect($supported, array_map('strval', $types)))
    : [];

  if (empty($allowed)) {
    $allowed = $supported;
  }

  $allowed = apply_filters('nera_winners_dynamic_allowed_types', $allowed, $types);

  // Re-clamp after the filter so an override can't introduce unsupported slugs.
  $allowed = array_values(array_intersect($supported, array_map('strval', (array) $allowed)));

  return empty($allowed) ? $supported : $allowed;
}

/**
 * Resolve the allowed winner types for a given Winners (Dynamic) page.
 *
 * Reads the per-page ACF checkbox `winners_dynamic_show_types`; defaults to both.
 *
 * @param int $page_id Page ID.
 * @return array<int, string> Subset of ['main', 'instant'].
 */
function nera_winners_dynamic_get_allowed_types_for_page($page_id)
{
  $page_id = (int) $page_id;
  $stored  = ($page_id && function_exists('get_field'))
    ? get_field('winners_dynamic_show_types', $page_id)
    : null;

  return nera_winners_dynamic_allowed_types($stored);
}

/**
 * Whether automatic winner cards show first name plus surname initial.
 *
 * Theme Settings → WooCommerce → “Show first name on automatic winner cards”.
 * Default: hide (masked username).
 *
 * @return bool
 */
function nera_show_automatic_winner_card_first_initial()
{
  $stored = get_option('options_nera_show_automatic_winner_card_first_initial', null);

  if (null === $stored || '' === $stored) {
    return false;
  }

  return (bool) (int) $stored;
}

/**
 * Public name for a winner card or a ticket-log row.
 *
 * Hide (default): masked username. Show: "Henry B." from the user profile,
 * then the order billing name. Falls back to the masked username when both
 * first name fields are empty.
 *
 * @param object $winner Lottery winner, instant-winner log, or ticket.
 * @return string
 */
function nera_winner_card_public_name($winner)
{
  // Tickets expose both methods. The public log uses display_user_name_by()
  // (guest label and the lottery display-type setting). Winners only have
  // display_user_name().
  if (method_exists($winner, 'display_user_name_by')) {
    $username = (string) $winner->display_user_name_by();
  } elseif (method_exists($winner, 'display_user_name')) {
    $username = (string) $winner->display_user_name();
  } else {
    $username = '';
  }
  if (function_exists('nera_mask_username')) {
    $username = nera_mask_username($username);
  }

  if (!nera_show_automatic_winner_card_first_initial()) {
    return $username;
  }

  $formatted = nera_format_winner_first_name_last_initial($winner);

  return $formatted !== '' ? $formatted : $username;
}

/**
 * "First L." from a winner's first name and surname.
 *
 * Prefers the WordPress user profile. Uses the order billing name only when
 * the profile has no first name. Empty string means the caller should keep
 * the username.
 *
 * @param object $winner Lottery winner or instant-winner log.
 * @return string
 */
function nera_format_winner_first_name_last_initial($winner)
{
  $first = '';
  $last  = '';

  $user_id = method_exists($winner, 'get_user_id') ? (int) $winner->get_user_id() : 0;
  if ($user_id > 0) {
    $user = method_exists($winner, 'get_user') ? $winner->get_user() : get_user_by('ID', $user_id);
    if ($user instanceof WP_User) {
      $first = (string) $user->first_name;
      $last  = (string) $user->last_name;
    }
  }

  if (trim($first) === '') {
    $order = null;
    if (method_exists($winner, 'get_order')) {
      $order = $winner->get_order();
    } elseif (method_exists($winner, 'get_ticket_order')) {
      $order = $winner->get_ticket_order();
    }
    if (is_object($order) && method_exists($order, 'get_billing_first_name')) {
      $first = (string) $order->get_billing_first_name();
      $last  = (string) $order->get_billing_last_name();
    }
  }

  $first = sanitize_text_field(trim($first));
  $last  = sanitize_text_field(trim($last));

  if ($last === '' && preg_match('/^(.+)\s+(\S+)$/u', $first, $parts)) {
    $first = $parts[1];
    $last  = $parts[2];
  }

  if ($first === '') {
    return '';
  }

  if ($last === '') {
    return $first;
  }

  $initial = mb_strtoupper(mb_substr($last, 0, 1), 'UTF-8');

  return $first . ' ' . $initial . '.';
}

/**
 * Build merged, sorted list of main winner rows (ended only) + instant winner rows (won logs).
 *
 * @param array|null $allowed Allowed winner types (subset of main|instant); null = both.
 * @return array<int, array<string, mixed>>
 */
function nera_winners_dynamic_get_merged_entries($allowed = null)
{
  $allowed = nera_winners_dynamic_allowed_types($allowed);
  $name_mode = nera_show_automatic_winner_card_first_initial() ? 'initial' : 'user';
  $cache_key = implode('-', $allowed) . '-' . $name_mode;

  static $cache = [];
  if (isset($cache[$cache_key])) {
    return $cache[$cache_key];
  }

  $entries = [];

  if (!function_exists('lty_get_lottery_winner') || !function_exists('lty_get_instant_winner_log')) {
    $cache[$cache_key] = $entries;
    return $entries;
  }

  $main_ids = in_array('main', $allowed, true) ? get_posts([
    'post_type'              => 'lty_lottery_winner',
    'post_status'            => 'lty_publish',
    'posts_per_page'         => -1,
    'orderby'                => 'post_date',
    'order'                  => 'DESC',
    'fields'                 => 'ids',
    'no_found_rows'          => true,
    'update_post_meta_cache' => false,
    'update_post_term_cache' => false,
  ]) : [];

  foreach ($main_ids as $winner_post_id) {
    $winner = lty_get_lottery_winner((int) $winner_post_id);
    if (!is_object($winner) || !method_exists($winner, 'get_product')) {
      continue;
    }
    $product = $winner->get_product();
    if (!$product || !nera_winners_dynamic_is_ended_lottery_product($product)) {
      continue;
    }

    $product_id = (int) $product->get_id();
    $end_gmt    = get_post_meta($product_id, '_lty_end_date_gmt', true);
    $draw_label = $end_gmt && function_exists('nera_format_draw_date') ? nera_format_draw_date($end_gmt) : '';

    $winner_gmt = (string) get_post_field('post_date_gmt', (int) $winner_post_id, 'raw');
    $sort_ts    = $winner_gmt ? (int) strtotime($winner_gmt . ' GMT') : 0;

    $prize_line = '';
    if (method_exists($winner, 'get_winning_details')) {
      $prize_line = wp_strip_all_tags((string) $winner->get_winning_details());
    }

    $name = nera_winner_card_public_name($winner);

    $ticket = method_exists($winner, 'get_lottery_ticket_number') ? (string) $winner->get_lottery_ticket_number() : '';

    $entries[] = [
      'type'          => 'main',
      'source_id'     => (int) $winner_post_id,
      'sort_ts'       => $sort_ts,
      'product_id'    => $product_id,
      'product_title' => $product->get_name(),
      'product_url'   => get_permalink($product_id),
      'image_id'      => (int) $product->get_image_id(),
      'draw_label'    => $draw_label,
      'ticket_number' => $ticket,
      'winner_name'   => $name,
      'prize_line'    => $prize_line,
      'badge_label'   => __('Main winner', 'nera-competitions'),
    ];
  }

  $instant_ids = in_array('instant', $allowed, true) ? get_posts([
    'post_type'              => 'lty_ins_winner_log',
    'post_status'            => 'lty_won',
    'posts_per_page'         => -1,
    'orderby'                => 'post_date',
    'order'                  => 'DESC',
    'fields'                 => 'ids',
    'no_found_rows'          => true,
    'update_post_meta_cache' => false,
    'update_post_term_cache' => false,
  ]) : [];

  foreach ($instant_ids as $log_id) {
    $log = lty_get_instant_winner_log((int) $log_id);
    if (!is_object($log) || !method_exists($log, 'get_product')) {
      continue;
    }
    $product = $log->get_product();
    if (!nera_winners_dynamic_can_show_instant_log($log, $product)) {
      continue;
    }

    $product_id = (int) $product->get_id();
    $end_gmt    = get_post_meta($product_id, '_lty_end_date_gmt', true);
    $draw_label = $end_gmt && function_exists('nera_format_draw_date') ? nera_format_draw_date($end_gmt) : '';

    $post_gmt = (string) get_post_field('post_date_gmt', (int) $log_id, 'raw');
    $sort_ts  = $post_gmt ? (int) strtotime($post_gmt . ' GMT') : 0;

    $prize_line = '';
    if (method_exists($log, 'get_prize_message')) {
      $prize_line = wp_strip_all_tags((string) $log->get_prize_message());
    }

    $name = nera_winner_card_public_name($log);

    $ticket = method_exists($log, 'get_ticket_number') ? (string) $log->get_ticket_number() : '';

    $entries[] = [
      'type'          => 'instant',
      'source_id'     => (int) $log_id,
      'sort_ts'       => $sort_ts,
      'product_id'    => $product_id,
      'product_title' => $product->get_name(),
      'product_url'   => get_permalink($product_id),
      'image_id'      => (int) $product->get_image_id(),
      'draw_label'    => $draw_label,
      'ticket_number' => $ticket,
      'winner_name'   => $name,
      'prize_line'    => $prize_line,
      'badge_label'   => __('Instant winner', 'nera-competitions'),
    ];
  }

  usort(
    $entries,
    static function ($a, $b) {
      return (int) ($b['sort_ts'] ?? 0) <=> (int) ($a['sort_ts'] ?? 0);
    },
  );

  $cache[$cache_key] = $entries;

  return $entries;
}

/**
 * Whitelist filter key for dynamic winners (tab bar).
 *
 * @param string     $filter  Raw filter slug.
 * @param array|null $allowed Allowed winner types (subset of main|instant); null = both.
 * @return string One of all|main|instant.
 */
function nera_winners_dynamic_whitelist_filter($filter, $allowed = null)
{
  $allowed = nera_winners_dynamic_allowed_types($allowed);
  $filter  = is_string($filter) ? strtolower(trim($filter)) : '';

  // 'all' is valid whenever more than one type is shown; otherwise it collapses
  // to the single allowed type. A requested type that isn't allowed falls back.
  if (in_array($filter, $allowed, true)) {
    return $filter;
  }

  return count($allowed) === 1 ? $allowed[0] : 'all';
}

/**
 * Filter merged winner rows by tab (live draw / instant win / all).
 *
 * @param array<int, array<string, mixed>> $rows    Merged entries.
 * @param string                           $filter  all|main|instant.
 * @param array|null                       $allowed Allowed winner types; null = both.
 * @return array<int, array<string, mixed>>
 */
function nera_winners_dynamic_filter_entries(array $rows, $filter, $allowed = null)
{
  $filter = nera_winners_dynamic_whitelist_filter((string) $filter, $allowed);
  if ($filter === 'all') {
    return $rows;
  }

  $want = $filter === 'main' ? 'main' : 'instant';

  return array_values(
    array_filter(
      $rows,
      static function ($row) use ($want) {
        return isset($row['type']) && (string) $row['type'] === $want;
      },
    ),
  );
}

/**
 * Badge counts per tab from the merged dataset (single pass).
 *
 * @param array|null $allowed Allowed winner types; null = both.
 * @return array{all:int,main:int,instant:int}
 */
function nera_winners_dynamic_get_filter_counts($allowed = null)
{
  $merged  = nera_winners_dynamic_get_merged_entries($allowed);
  $main    = 0;
  $instant = 0;

  foreach ($merged as $row) {
    $t = isset($row['type']) ? (string) $row['type'] : '';
    if ($t === 'main') {
      $main++;
    } elseif ($t === 'instant') {
      $instant++;
    }
  }

  return [
    'all'     => count($merged),
    'main'    => $main,
    'instant' => $instant,
  ];
}

/**
 * Paginated slice of dynamic winner rows (filter-aware).
 *
 * @param int        $page    Page (1-based).
 * @param string     $filter  all|main|instant.
 * @param array|null $allowed Allowed winner types; null = both.
 * @return array{rows:array,total:int,max_pages:int,per_page:int,has_more:bool,filter:string}
 */
function nera_winners_dynamic_get_page_dataset($page, $filter = 'all', $allowed = null)
{
  $allowed    = nera_winners_dynamic_allowed_types($allowed);
  $filter     = nera_winners_dynamic_whitelist_filter((string) $filter, $allowed);
  $per        = nera_winners_dynamic_per_page();
  $merged     = nera_winners_dynamic_get_merged_entries($allowed);
  $filtered   = nera_winners_dynamic_filter_entries($merged, $filter, $allowed);
  $total      = count($filtered);
  $max_pages  = $total > 0 && $per > 0 ? (int) ceil($total / $per) : 0;
  $page       = max(1, (int) $page);
  $offset     = ($page - 1) * $per;
  $rows       = $per > 0 ? array_slice($filtered, $offset, $per) : [];
  $has_more   = $max_pages > 0 && $page < $max_pages;

  return [
    'rows'       => $rows,
    'total'      => $total,
    'max_pages'  => $max_pages,
    'per_page'   => $per,
    'has_more'   => $has_more,
    'filter'     => $filter,
  ];
}

/**
 * ============================================
 * Theme Settings → WooCommerce field tweaks
 * ============================================
 *
 * Small square Basket Hold number input (no ACF append chip). The wrapper classes this
 * targets are declared on the fields in inc/acf/woocommerce/acf-woocommerce.php — keep the
 * two in step if either is renamed.
 *
 * @param string $hook_suffix Current admin page hook.
 * @return void
 */
function nera_theme_settings_woocommerce_admin_css($hook_suffix)
{
    // Options pages vary by menu depth; the query arg is the stable gate.
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ('acf-options-woocommerce' !== $page) {
        return;
    }

    wp_register_style('nera-theme-settings-woocommerce', false, [], null);
    wp_enqueue_style('nera-theme-settings-woocommerce');
    wp_add_inline_style(
        'nera-theme-settings-woocommerce',
        '.acf-field.nera-acf-field--compact-minutes .acf-input-wrap{'
        . 'width:auto;'
        . 'max-width:5rem;'
        . '}'
        . '.acf-field.nera-acf-field--compact-minutes .acf-input-wrap input[type="number"]{'
        . 'width:5rem !important;'
        . 'max-width:5rem !important;'
        . 'border-radius:0 !important;'
        . '}'
    );
}
add_action('admin_enqueue_scripts', 'nera_theme_settings_woocommerce_admin_css');

/**
 * Whether this product's Lucky Dip must collect a skill answer before adding to cart.
 *
 * @param mixed $product Product object.
 * @return bool
 */
function nera_lucky_dip_requires_answer($product): bool
{
  if (!is_object($product) || !method_exists($product, 'is_valid_question_answer')) {
    return false;
  }

  if (!function_exists('lty_is_lottery_product') || !lty_is_lottery_product($product)) {
    return false;
  }

  return (bool) $product->is_valid_question_answer();
}

/**
 * Whether this product is configured to add Lucky Dip tickets straight to the cart.
 *
 * LFW encodes the setting as a string: '2' is "Only Display the Tickets",
 * anything else is "Display & Add the Tickets to the Cart Directly".
 *
 * @param mixed $product Product object.
 * @return bool
 */
function nera_lucky_dip_is_direct_method($product): bool
{
  if (!is_object($product) || !method_exists($product, 'get_lty_lucky_dip_method_type')) {
    return false;
  }

  return '2' !== (string) $product->get_lty_lucky_dip_method_type();
}

/**
 * Route "add directly" Lucky Dip through the preview popup when a skill answer is needed.
 *
 * LFW picks the Lucky Dip flow purely from the button's class:
 *
 *   lty-add-to-cart-lucky-dip-button  → lty_process_lucky_dip, adds immediately
 *   lty-regenerate-lucky-dip-button   → lty_process_regenerate_lucky_dip, shows a popup first
 *
 * "Add directly" has no popup before the cart, so there is nowhere to ask the
 * skill question — the customer never answers, and the order arrives with its
 * tickets cancelled. Swapping the class sends it down the flow that already
 * has a popup, where the question can be asked and validated. Both methods
 * then share one popup, differing only in whether re-generating is offered.
 *
 * Only for products that actually ask a question. Everything else keeps its
 * configured behaviour untouched.
 *
 * @param array $classes Button classes.
 * @param mixed $product Product object.
 * @return array
 */
function nera_lucky_dip_force_answer_flow($classes, $product): array
{
  $classes = (array) $classes;

  if (!nera_lucky_dip_requires_answer($product) || !nera_lucky_dip_is_direct_method($product)) {
    return $classes;
  }

  $classes = array_values(array_diff($classes, ['lty-add-to-cart-lucky-dip-button']));

  if (!in_array('lty-regenerate-lucky-dip-button', $classes, true)) {
    $classes[] = 'lty-regenerate-lucky-dip-button';
  }

  return $classes;
}
add_filter('lty_single_product_lucky_dip_button_classes', 'nera_lucky_dip_force_answer_flow', 10, 2);

/**
 * Skill-question data for a lottery product, resolved once for every surface.
 *
 * The product page (woocommerce/single-product/competitions.php) and the Lucky
 * Dip popup both need the same question, the same answers and the same
 * already-chosen answer. Resolving it in one place keeps the popup from
 * offering a different question than the page behind it.
 *
 * @param mixed $product Product object.
 * @return array{can_display:bool,question_text:string,answers:array,cart_answer_id:string}
 */
function nera_lucky_dip_question_data($product): array
{
  $empty = ['can_display' => false, 'question_text' => '', 'answers' => [], 'cart_answer_id' => ''];

  if (!nera_lucky_dip_requires_answer($product) || !method_exists($product, 'get_question_answers')) {
    return $empty;
  }

  $started = !method_exists($product, 'is_started') || $product->is_started();
  $closed = method_exists($product, 'is_closed') && $product->is_closed();
  if (!$started || $closed) {
    return $empty;
  }

  $questions = (array) $product->get_question_answers();
  if (empty($questions[0]['answers'])) {
    return $empty;
  }

  /*
   * The answer that is actually committed is the one on the LAST matching cart
   * item, not the first. Adding more tickets appends items, so stopping at the
   * first match showed whatever was answered earliest — which is how a popup
   * came back displaying a previously rejected answer instead of the one that
   * had just passed.
   */
  $cart_answer_id = '';
  if (function_exists('WC') && WC()->cart) {
    foreach (WC()->cart->get_cart() as $cart_item) {
      if (isset($cart_item['product_id']) && (int) $cart_item['product_id'] === (int) $product->get_id()) {
        $answer = (string) ($cart_item['lty_lottery']['answers'] ?? '');
        if ('' !== $answer) {
          $cart_answer_id = $answer;
        }
      }
    }
  }

  return [
    'can_display' => true,
    'question_text' => (string) ($questions[0]['question'] ?? ''),
    'answers' => (array) $questions[0]['answers'],
    'cart_answer_id' => $cart_answer_id,
  ];
}

/**
 * Resolve the product a Lucky Dip template is rendering for.
 *
 * LFW passes `$product` to some of its Lucky Dip templates and not others —
 * ticket-lucky-dip-popup.php receives only the ticket numbers and quantity. The
 * request that rendered it always carries the product id, and its nonce was
 * verified before the template ran, so falling back to it is safe.
 *
 * @param mixed $candidate Product already in scope, if any.
 * @return mixed Product object or null.
 */
function nera_lucky_dip_resolve_product($candidate = null)
{
  if (is_object($candidate) && method_exists($candidate, 'get_id')) {
    return $candidate;
  }

  global $product;
  if (is_object($product) && method_exists($product, 'get_id')) {
    return $product;
  }

  // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the calling AJAX handler.
  $product_id = isset($_POST['product_id']) ? absint(wp_unslash($_POST['product_id'])) : 0;

  return $product_id ? wc_get_product($product_id) : null;
}

/**
 * The note shown above the quantity field in a Lucky Dip popup.
 *
 * Both popup templates render this line, and it must never disappear between
 * steps — a note that vanishes after adding to the cart reads as the rule
 * having lapsed. Only the wording changes: before answering it explains what
 * is blocked, afterwards it explains why the question can no longer be edited.
 *
 * Resolved here so the two templates cannot drift apart on the copy.
 *
 * @param mixed $product   Product object.
 * @param bool  $committed Whether the answer is already on a cart item.
 * @return string Empty when the product asks no question.
 */
function nera_lucky_dip_gate_note($product, bool $committed): string
{
  if (!nera_lucky_dip_requires_answer($product)) {
    return '';
  }

  if ($committed) {
    return __(
      'Your answer is locked for this competition — it applies to every ticket you add.',
      'nera-competitions'
    );
  }

  return nera_lucky_dip_is_direct_method($product)
    ? __('Answer the question first — then you can add more tickets.', 'nera-competitions')
    : __('Answer the question first — then you can add to cart.', 'nera-competitions');
}
