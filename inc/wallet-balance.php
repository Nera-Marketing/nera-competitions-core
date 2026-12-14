<?php
/**
 * Header wallet balance (TeraWallet).
 *
 * Shows the logged-in customer's wallet balance (site credit) in the header, linked to
 * the My Account wallet page. Rendered by nera_header_wallet_html(), which the parent
 * header and any child-theme header can call:
 *
 *   <?php echo function_exists('nera_header_wallet_html') ? nera_header_wallet_html() : ''; ?>
 *
 * Switch: Theme Settings > WooCommerce > "Show Wallet Balance in Header" (off by default),
 * plus the `nera_show_header_wallet_balance` filter.
 *
 * Freshness (works behind any page cache):
 *  - the balance is read live from the wallet ledger on every render;
 *  - a logged-in page that shows the chip is flagged DONOTCACHEPAGE;
 *  - header-wallet.js re-reads the balance from a no-store endpoint on page load, on
 *    bfcache/tab restore and after WooCommerce cart / checkout events, so a stale cached
 *    copy is corrected (or the chip removed if the visitor is logged out).
 *
 * @package Nera_Competitions
 */

if (!defined('ABSPATH')) {
  exit();
}

/**
 * ACF field for Theme Settings > WooCommerce.
 *
 * @return array<int, array<string, mixed>>
 */
function nera_wallet_balance_settings_fields(): array
{
  return [
    [
      'key' => 'field_wc_show_header_wallet_balance',
      'label' => 'Show Wallet Balance in Header',
      'name' => 'show_header_wallet_balance',
      'type' => 'true_false',
      'instructions' => 'Shows the logged-in customer\'s wallet (site credit) balance in the header, next to the cart, linking to the My Account wallet page. Hidden for logged-out visitors. Needs the TeraWallet plugin.',
      'default_value' => 0,
      'ui' => 1,
      'ui_on_text' => 'Visible',
      'ui_off_text' => 'Hidden',
      'wrapper' => [
        'width' => '',
        'class' => 'nera-acf-field--toggle',
        'id' => '',
      ],
    ],
  ];
}

/**
 * Whether the header wallet balance is switched on and usable on this site.
 */
function nera_header_wallet_enabled(): bool
{
  $on = false;
  if (function_exists('woo_wallet') && function_exists('wc_get_account_endpoint_url')) {
    $on = function_exists('get_field') ? (bool) get_field('show_header_wallet_balance', 'option') : false;
  }

  return (bool) apply_filters('nera_show_header_wallet_balance', $on);
}

/**
 * URL of the My Account wallet page.
 */
function nera_header_wallet_url(): string
{
  $endpoint = get_option('woocommerce_woo_wallet_endpoint', 'my-wallet');

  return (string) wc_get_account_endpoint_url($endpoint ?: 'my-wallet');
}

/**
 * Formatted balance (wc_price markup) for a user, or '' when unavailable.
 */
function nera_header_wallet_balance_html(int $user_id): string
{
  if ($user_id <= 0 || !function_exists('woo_wallet')) {
    return '';
  }
  $wallet = woo_wallet();
  if (!$wallet || empty($wallet->wallet)) {
    return '';
  }

  return (string) $wallet->wallet->get_wallet_balance($user_id);
}

/**
 * Plain-text version of the formatted balance, for aria-labels.
 */
function nera_header_wallet_plain(string $balance_html): string
{
  return trim(html_entity_decode(wp_strip_all_tags($balance_html), ENT_QUOTES, 'UTF-8'));
}

/**
 * The accessible label of the chip.
 */
function nera_header_wallet_label(string $balance_html): string
{
  /* translators: %s: formatted wallet balance, e.g. £12.50 */
  return sprintf(__('Wallet balance %s, open wallet', 'nera-competitions'), nera_header_wallet_plain($balance_html));
}

/**
 * The chip markup. Empty for logged-out visitors, when the switch is off, or without TeraWallet.
 * The markup does not depend on where it is placed, so the same HTML is used for the
 * WooCommerce fragment refresh.
 */
function nera_header_wallet_html(): string
{
  if (!is_user_logged_in() || !nera_header_wallet_enabled()) {
    return '';
  }
  $balance = nera_header_wallet_balance_html(get_current_user_id());
  if ($balance === '') {
    return '';
  }

  // Page caches: never store a page that carries one customer's balance.
  if (!defined('DONOTCACHEPAGE')) {
    define('DONOTCACHEPAGE', true);
  }

  ob_start();
  ?>
  <a class="nera-header-wallet" href="<?php echo esc_url(nera_header_wallet_url()); ?>" aria-label="<?php echo esc_attr(nera_header_wallet_label($balance)); ?>" data-nera-wallet>
    <span class="nera-header-wallet__pill">
      <svg class="nera-header-wallet__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M6 6V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v1"/><rect x="2" y="6" width="20" height="14" rx="2" ry="2"/><path d="M2 10h20"/><circle cx="18" cy="14" r="1.1" fill="currentColor" stroke="none"/>
      </svg>
      <span class="nera-header-wallet__amount"><?php echo wp_kses_post($balance); ?></span>
    </span>
  </a>
  <?php
  return trim((string) ob_get_clean());
}

/**
 * Keep the chip in step with WooCommerce fragment refreshes (add to cart, checkout update).
 *
 * @param array<string, string> $fragments
 * @return array<string, string>
 */
function nera_header_wallet_fragments($fragments)
{
  $html = nera_header_wallet_html();
  if ($html !== '') {
    $fragments['a.nera-header-wallet'] = $html;
  }

  return $fragments;
}
add_filter('woocommerce_add_to_cart_fragments', 'nera_header_wallet_fragments');

/**
 * No-store endpoint the script polls. Logged-out callers learn they are logged out.
 */
function nera_header_wallet_ajax(): void
{
  nocache_headers();

  if (!is_user_logged_in() || !nera_header_wallet_enabled()) {
    wp_send_json_success(['loggedIn' => false]);
  }
  $balance = nera_header_wallet_balance_html(get_current_user_id());
  if ($balance === '') {
    wp_send_json_success(['loggedIn' => false]);
  }

  wp_send_json_success([
    'loggedIn' => true,
    'html' => wp_kses_post($balance),
    'label' => nera_header_wallet_label($balance),
  ]);
}
add_action('wp_ajax_nera_wallet_balance', 'nera_header_wallet_ajax');
add_action('wp_ajax_nopriv_nera_wallet_balance', 'nera_header_wallet_ajax');

/**
 * Front-end assets, only for logged-in customers on sites with the switch on.
 */
function nera_header_wallet_enqueue(): void
{
  if (!is_user_logged_in() || !nera_header_wallet_enabled()) {
    return;
  }

  wp_enqueue_style('nera-header-wallet', NERA_URI . '/assets/css/header-wallet.css', [], NERA_VERSION);
  wp_enqueue_script('nera-header-wallet', NERA_URI . '/assets/js/header-wallet.js', [], NERA_VERSION, true);
  wp_add_inline_script(
    'nera-header-wallet',
    'window.neraWallet=' . wp_json_encode(['ajaxUrl' => admin_url('admin-ajax.php')]) . ';',
    'before'
  );
}
add_action('wp_enqueue_scripts', 'nera_header_wallet_enqueue', 20);
