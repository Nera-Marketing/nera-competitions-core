<?php
/**
 * Nera Competitions Standard Theme
 *
 * @package Nera_Competitions
 * @version 1.3.72
 */

use YahnisElsts\PluginUpdateChecker\v5p5\Vcs\GitHubApi;

// Exit if accessed directly
if (!defined('ABSPATH')) {
  exit();
}

// Load theme env from .env.local (no wp-config changes needed)
require_once __DIR__ . '/inc/env-loader.php';

require_once __DIR__ . '/inc/upgrade-temp-backup-helper.php';

// Define theme constants (template directory = parent theme; child-safe when used as a parent)
define('NERA_VERSION', '1.3.72');
define('NERA_DIR', get_template_directory());
define('NERA_URI', get_template_directory_uri());
define('NERA_FRONTEND_DIST_DIR', NERA_DIR . '/frontend/dist');
define('NERA_FRONTEND_DIST_URI', NERA_URI . '/frontend/dist');
define('NERA_ASSETS_URI', NERA_URI . '/frontend/assets');
define('NERA_ATTRIBUTION_ROUTE_SLUG', 'competition-website-by-nera-marketing');
define('NERA_ATTRIBUTION_TEMPLATE_PATH', NERA_DIR . '/page-templates/nera-marketing-attribution.php');

// Composer autoload + Timber
$nera_autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($nera_autoload)) {
    require_once $nera_autoload;
    Timber\Timber::init();
    Timber::$dirname = ['Components', 'views', 'template-parts'];
}

require_once __DIR__ . '/lib/components.php';

/**
 * GitHub theme updates (Plugin Update Checker v5.5). On by default when `lib/plugin-update-checker/load-v5p5.php` exists.
 *
 * Disable: `define( 'NERA_CSTD_DISABLE_GITHUB_UPDATES', true );`
 * Private repo: `define( 'NERA_CSTD_GITHUB_TOKEN', 'ghp_...' );`
 * Custom URL: `define( 'NERA_CSTD_GITHUB_REPO_URL', 'https://github.com/Owner/repo/' );` or filter `nera_cstd_github_repo_url`.
 *
 * PUC compares the **available** version to the installed `Version` in `style.css`: with the default JSON metadata
 * URL that comes from `version` in `nera-theme-update.json`; with GitHub VCS mode it prefers the remote `style.css`
 * on the chosen ref. Bump `Version`, `NERA_VERSION`, and `@version` in this file every release, keep
 * `nera-theme-update.json` in sync (`release.sh` does both), then tag/push to match.
 *
 * When using GitHub VCS (`NERA_CSTD_USE_GITHUB_VCS_FOR_THEME_UPDATES`), `GET /repos/.../releases/latest` can 404
 * when there is no GitHub "latest" stable release. A custom `setReleaseFilter` callback plus `maxReleases` > 1
 * makes `GitHubApi` use the paginated `/releases` list instead of `/latest`. Releases must not be drafts;
 * GitHub "pre-release" flags are skipped via `RELEASE_FILTER_SKIP_PRERELEASE`.
 *
 * The 4th argument to `PucFactory::buildUpdateChecker` is the check interval in hours (here: 6), not a release count.
 *
 * Release zips must use `/` path separators only (`release.sh` uses `zip` or `build-wp-release-zip.php` + PHP
 * `ZipArchive` — never PowerShell `Compress-Archive`, which breaks WordPress theme updates on many hosts).
 *
 * Updates use `nera-theme-update.json` by default: PUC’s metadata URL is the raw GitHub file on `main`
 * (`https://raw.githubusercontent.com/…/main/nera-theme-update.json`), which `release.sh` keeps in sync with each
 * release (`version`, `details_url`, `download_url`). That avoids relying on the GitHub Releases API for every
 * check (rate limits / connectivity) while still serving the same zip URL as in the JSON file.
 *
 * Private GitHub repo: `define( 'NERA_CSTD_USE_GITHUB_VCS_FOR_THEME_UPDATES', true );` plus
 * `NERA_CSTD_GITHUB_TOKEN` so PUC can use the repository URL and the GitHub API (releases + remote `style.css`).
 *
 * Custom JSON host: `define( 'NERA_CSTD_THEME_UPDATE_METADATA_URL', 'https://example.com/theme-update.json' );`
 * or filter `nera_cstd_theme_update_metadata_url`. Optional: filter `nera_cstd_theme_update_json_branch` (default `main`)
 * when using the built-in raw-github URL.
 *
 * @link https://github.com/YahnisElsts/plugin-update-checker
 * @link https://github.com/Nera-Marketing/nera-competitions-core/
 */
if (!function_exists('nera_cstd_theme_update_json_raw_url')) {
  /**
   * Map a github.com repo URL to raw.githubusercontent.com …/nera-theme-update.json for PUC JSON mode.
   *
   * @param string $repository_url e.g. https://github.com/Org/repo/
   * @param string $branch         Branch or tag name (default main).
   * @return string|null Full JSON URL, or null if $repository_url is not a github.com repo.
   */
  function nera_cstd_theme_update_json_raw_url($repository_url, $branch = 'main')
  {
    $repository_url = rtrim((string) $repository_url, '/') . '/';
    if (!preg_match('~^https?://github\.com/(?P<owner>[^/]+)/(?P<repo>[^/#]+)/~i', $repository_url, $m)) {
      return null;
    }
    $branch = is_string($branch) && $branch !== ''
      ? preg_replace('~[^a-zA-Z0-9._/-]~', '', $branch)
      : 'main';
    if ($branch === '') {
      $branch = 'main';
    }

    return sprintf(
      'https://raw.githubusercontent.com/%s/%s/%s/nera-theme-update.json',
      $m['owner'],
      $m['repo'],
      $branch
    );
  }
}

if (!defined('NERA_CSTD_DISABLE_GITHUB_UPDATES') || !NERA_CSTD_DISABLE_GITHUB_UPDATES) {
  $nera_cstd_github_repo_default = 'https://github.com/Nera-Marketing/nera-competitions-core/';
  if (defined('NERA_CSTD_GITHUB_REPO_URL') && is_string(NERA_CSTD_GITHUB_REPO_URL) && NERA_CSTD_GITHUB_REPO_URL !== '') {
    $nera_cstd_github_repo_default = NERA_CSTD_GITHUB_REPO_URL;
  }
  $nera_cstd_github_repo = apply_filters('nera_cstd_github_repo_url', $nera_cstd_github_repo_default);

  $nera_cstd_puc_loader = NERA_DIR . '/lib/plugin-update-checker/load-v5p5.php';
  if (is_readable($nera_cstd_puc_loader)) {
    require_once $nera_cstd_puc_loader;

    $nera_cstd_puc_branch = apply_filters('nera_cstd_theme_update_json_branch', 'main');

    if (defined('NERA_CSTD_THEME_UPDATE_METADATA_URL') && is_string(NERA_CSTD_THEME_UPDATE_METADATA_URL) && NERA_CSTD_THEME_UPDATE_METADATA_URL !== '') {
      $nera_cstd_puc_metadata_url = NERA_CSTD_THEME_UPDATE_METADATA_URL;
    } elseif (defined('NERA_CSTD_USE_GITHUB_VCS_FOR_THEME_UPDATES') && NERA_CSTD_USE_GITHUB_VCS_FOR_THEME_UPDATES) {
      $nera_cstd_puc_metadata_url = $nera_cstd_github_repo;
    } else {
      $nera_cstd_json_default = nera_cstd_theme_update_json_raw_url($nera_cstd_github_repo, $nera_cstd_puc_branch);
      $nera_cstd_puc_metadata_url = apply_filters(
        'nera_cstd_theme_update_metadata_url',
        $nera_cstd_json_default ? $nera_cstd_json_default : $nera_cstd_github_repo,
        $nera_cstd_github_repo,
        $nera_cstd_puc_branch
      );
    }

    $nera_cstd_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
      $nera_cstd_puc_metadata_url,
      NERA_DIR . '/style.css',
      'nera-competitions-standard',
      6
    );

    if (method_exists($nera_cstd_update_checker, 'setBranch')) {
      $nera_cstd_update_checker->setBranch($nera_cstd_puc_branch);
    }

    if (
      defined('NERA_CSTD_GITHUB_TOKEN')
      && is_string(NERA_CSTD_GITHUB_TOKEN)
      && NERA_CSTD_GITHUB_TOKEN !== ''
      && method_exists($nera_cstd_update_checker, 'setAuthentication')
    ) {
      $nera_cstd_update_checker->setAuthentication(NERA_CSTD_GITHUB_TOKEN);
    }

    if (method_exists($nera_cstd_update_checker, 'getVcsApi')) {
      $nera_cstd_puc_vcs = $nera_cstd_update_checker->getVcsApi();
      if ($nera_cstd_puc_vcs instanceof GitHubApi) {
        $nera_cstd_puc_vcs->setReleaseFilter(
          static function ($version_number, $release_object) {
            unset($version_number, $release_object);
            return true;
          },
          \YahnisElsts\PluginUpdateChecker\v5p5\Vcs\Api::RELEASE_FILTER_SKIP_PRERELEASE,
          20
        );
        $nera_cstd_puc_vcs->enableReleaseAssets();
      }
    }
  }
}

/**
 * Sanitize the attribution page URL slug.
 *
 * @param mixed $value Raw slug value.
 * @return string Non-empty sanitized slug.
 */
function nera_sanitize_attribution_slug($value)
{
  $slug = sanitize_title(trim((string) $value, '/'));
  if ($slug === '') {
    return NERA_ATTRIBUTION_ROUTE_SLUG;
  }

  return $slug;
}

/**
 * Public URL slug for the attribution page (ACF option, with default fallback).
 *
 * @return string
 */
function nera_get_attribution_route_slug()
{
  return nera_sanitize_attribution_slug(get_option('options_attr_page_slug', ''));
}

/**
 * Absolute URL of the attribution page.
 *
 * @return string
 */
function nera_get_attribution_page_url()
{
  return home_url(user_trailingslashit(nera_get_attribution_route_slug()));
}

/**
 * Old attribution slugs that should 301 to the current URL.
 *
 * @return string[]
 */
function nera_get_attribution_redirect_slugs()
{
  $current = nera_get_attribution_route_slug();
  $slugs = [];

  foreach ([get_option('nera_attribution_previous_slug', ''), NERA_ATTRIBUTION_ROUTE_SLUG] as $candidate) {
    $candidate = sanitize_title(trim((string) $candidate, '/'));
    if ($candidate === '' || $candidate === $current) {
      continue;
    }
    $slugs[$candidate] = $candidate;
  }

  return array_values($slugs);
}

/**
 * Register virtual public route for the attribution PR page.
 */
function nera_register_attribution_route()
{
  $slug = nera_get_attribution_route_slug();
  add_rewrite_rule(
    '^' . preg_quote($slug, '#') . '/?$',
    'index.php?nera_attribution=1',
    'top',
  );

  foreach (nera_get_attribution_redirect_slugs() as $old_slug) {
    add_rewrite_rule(
      '^' . preg_quote($old_slug, '#') . '/?$',
      'index.php?nera_attribution_redirect=1',
      'top',
    );
  }
}
add_action('init', 'nera_register_attribution_route');

/**
 * Register query vars used by attribution virtual route.
 *
 * @param string[] $vars Query vars.
 * @return string[]
 */
function nera_register_attribution_query_var($vars)
{
  $vars[] = 'nera_attribution';
  $vars[] = 'nera_attribution_redirect';
  return $vars;
}
add_filter('query_vars', 'nera_register_attribution_query_var');

/**
 * Flush rewrite rules when theme is switched.
 */
function nera_flush_rewrites_on_theme_switch()
{
  nera_register_attribution_route();
  flush_rewrite_rules();
}
add_action('after_switch_theme', 'nera_flush_rewrites_on_theme_switch');

/**
 * Ensure rewrite rules include attribution route on existing installs.
 */
function nera_maybe_flush_attribution_rewrites()
{
  $flush_flag = 'nera_attribution_route_rewrite_flushed';
  if (get_option($flush_flag)) {
    return;
  }

  nera_register_attribution_route();
  flush_rewrite_rules(false);
  update_option($flush_flag, 1, true);
}
add_action('init', 'nera_maybe_flush_attribution_rewrites', 20);

/**
 * Flush attribution rewrites when the page slug is changed in ACF.
 *
 * @param mixed $post_id ACF save target.
 */
function nera_flush_attribution_rewrites_on_acf_save($post_id)
{
  if ($post_id !== 'options') {
    return;
  }

  if (!defined('NERA_ATTRIBUTION_OPTIONS_SLUG')) {
    return;
  }

  $page = isset($_REQUEST['page']) ? sanitize_key(wp_unslash($_REQUEST['page'])) : '';
  if ($page !== NERA_ATTRIBUTION_OPTIONS_SLUG) {
    return;
  }

  $new_slug = nera_get_attribution_route_slug();
  $active_slug = nera_sanitize_attribution_slug(
    get_option('nera_attribution_active_rewrite_slug', NERA_ATTRIBUTION_ROUTE_SLUG)
  );

  if ($new_slug === $active_slug) {
    return;
  }

  update_option('nera_attribution_previous_slug', $active_slug, false);
  update_option('nera_attribution_active_rewrite_slug', $new_slug, false);
  nera_register_attribution_route();
  flush_rewrite_rules(false);
}
add_action('acf/save_post', 'nera_flush_attribution_rewrites_on_acf_save', 20);

/**
 * 301 old attribution URLs to the current slug.
 */
function nera_maybe_redirect_old_attribution_slug()
{
  if ((int) get_query_var('nera_attribution_redirect') !== 1) {
    return;
  }

  wp_safe_redirect(nera_get_attribution_page_url(), 301);
  exit;
}
add_action('template_redirect', 'nera_maybe_redirect_old_attribution_slug', 1);

/**
 * Ensure Spin To Win rewrite exists on first theme load after plugin install.
 */
function nera_maybe_flush_stw_rewrites()
{
  if (!function_exists('nera_stw_get_spin_url')) {
    return;
  }
  $flag = 'nera_stw_rewrite_flushed_v1';
  if (get_option($flag)) {
    return;
  }
  if (class_exists('Nera_STW_Frontend')) {
    Nera_STW_Frontend::register_rewrite();
  }
  flush_rewrite_rules(false);
  update_option($flag, 1, true);
}
add_action('init', 'nera_maybe_flush_stw_rewrites', 21);

/**
 * Load attribution template for virtual route and force non-404 status.
 */
function nera_maybe_load_attribution_template($template)
{
  if ((int) get_query_var('nera_attribution') !== 1) {
    return $template;
  }

  if (!file_exists(NERA_ATTRIBUTION_TEMPLATE_PATH)) {
    return $template;
  }

  global $wp_query;
  $wp_query->is_404 = false;
  status_header(200);

  return NERA_ATTRIBUTION_TEMPLATE_PATH;
}
add_filter('template_include', 'nera_maybe_load_attribution_template', 99);

/**
 * Detect Lottery for WooCommerce entry-list archive context.
 *
 * The plugin sets this query var in pre_get_posts and also forces is_page false,
 * so this must be used instead of is_page() checks.
 *
 * @return bool
 */
function nera_is_entry_list_archive()
{
  return (bool) get_query_var('is_lottery_entry_list_archive', false);
}

/**
 * Replace the default WooCommerce archive output on /giveaway-entry-list/
 * with a custom themed listing template.
 *
 * @param string $template Resolved template path.
 * @return string
 */
function nera_entry_list_template_loader($template)
{
  if (!nera_is_entry_list_archive()) {
    return $template;
  }

  // Let the plugin keep full control for /giveaway-entry-list/{product-slug}/.
  if (get_query_var('lottery_single_entry_list')) {
    return $template;
  }

  $custom = locate_template('page-templates/entry-list-listing-template.php');
  return $custom ?: $template;
}
add_filter('template_include', 'nera_entry_list_template_loader', 50);

/**
 * Register query var for theme entry-list PDF downloads.
 *
 * @param string[] $vars Query vars.
 * @return string[]
 */
function nera_register_entry_list_pdf_query_var($vars)
{
  $vars[] = 'nera_entry_list_pdf';
  return $vars;
}
add_filter('query_vars', 'nera_register_entry_list_pdf_query_var');

/**
 * URL for downloading the lottery entry-list PDF (theme endpoint; avoids plugin ?action=lty-download nonce issues).
 *
 * @param int $product_id Product ID.
 * @return string Empty if disabled or invalid.
 */
function nera_get_entry_list_pdf_download_url($product_id)
{
  $product_id = absint($product_id);
  if ($product_id < 1) {
    return '';
  }
  if (
    !function_exists('lty_can_display_lottery_entry_list_pdf_download_button') ||
    !lty_can_display_lottery_entry_list_pdf_download_button()
  ) {
    return '';
  }

  return esc_url_raw(
    add_query_arg('nera_entry_list_pdf', $product_id, home_url('/')),
  );
}

/**
 * Stream the entry-list PDF (chunked, see inc/helpers/entry-list-pdf.php) when ?nera_entry_list_pdf={id} is requested.
 *
 * @return void
 */
function nera_handle_entry_list_pdf_download()
{
  if (!isset($_GET['nera_entry_list_pdf'])) {
    return;
  }

  if (defined('REST_REQUEST') && REST_REQUEST) {
    return;
  }

  $product_id = absint(wp_unslash($_GET['nera_entry_list_pdf']));
  if ($product_id < 1) {
    return;
  }

  if (
    !function_exists('lty_can_display_lottery_entry_list_pdf_download_button') ||
    !lty_can_display_lottery_entry_list_pdf_download_button()
  ) {
    status_header(403);
    nocache_headers();
    wp_die(
      esc_html__('PDF download is disabled.', 'nera-competitions'),
      '',
      ['response' => 403],
    );
  }

  if (!function_exists('wc_get_product') || !function_exists('lty_is_lottery_product')) {
    status_header(503);
    nocache_headers();
    wp_die(
      esc_html__('Service unavailable.', 'nera-competitions'),
      '',
      ['response' => 503],
    );
  }

  $product = wc_get_product($product_id);
  if (!$product || !$product->exists() || !lty_is_lottery_product($product)) {
    status_header(404);
    nocache_headers();
    wp_die(
      esc_html__('Competition not found.', 'nera-competitions'),
      '',
      ['response' => 404],
    );
  }

  if (!nera_entry_list_pdf_available()) {
    status_header(503);
    nocache_headers();
    wp_die(
      esc_html__('Service unavailable.', 'nera-competitions'),
      '',
      ['response' => 503],
    );
  }

  nocache_headers();
  nera_output_entry_list_pdf($product);
  exit;
}
add_action('template_redirect', 'nera_handle_entry_list_pdf_download', 5);

/**
 * Set a stable SEO title for the virtual attribution route.
 */
function nera_attribution_document_title($title)
{
  if ((int) get_query_var('nera_attribution') !== 1) {
    return $title;
  }

  $page_title = get_option('options_attr_page_title', '');
  if (is_string($page_title) && trim($page_title) !== '') {
    return $page_title;
  }

  return __('Competition Website by Nera Marketing', 'nera-competitions');
}
add_filter('pre_get_document_title', 'nera_attribution_document_title');

/**
 * Check if Vite development server is running
 */
function nera_is_vite_dev_server_running()
{
  // Check if we're in development mode (you can set this via wp-config.php)
  if (!defined('NERA_DEV_MODE') || !NERA_DEV_MODE) {
    return false;
  }

  // Check if Vite dev server is accessible
  $dev_server_url = NERA_VITE_DEV_SERVER_URL;
  $response = @file_get_contents(
    $dev_server_url . '/@vite/client',
    false,
    stream_context_create([
      'http' => ['timeout' => 1],
    ]),
  );

  return $response !== false;
}

/**
 * Get Vite asset URL (production with manifest or development)
 */
function nera_get_vite_asset($entry_point)
{
  $dev_server_url = NERA_VITE_DEV_SERVER_URL;
  $manifest_path = NERA_FRONTEND_DIST_DIR . '/.vite/manifest.json';

  // Development mode with Vite dev server
  if (nera_is_vite_dev_server_running()) {
    return $dev_server_url . '/' . $entry_point;
  }

  // Production mode with manifest
  if (file_exists($manifest_path)) {
    $manifest = json_decode(file_get_contents($manifest_path), true);

    if (isset($manifest[$entry_point])) {
      return NERA_FRONTEND_DIST_URI . '/' . $manifest[$entry_point]['file'];
    }
  }

  return null;
}

/**
 * Get Vite CSS files from manifest
 */
function nera_get_vite_css_files($entry_point)
{
  $manifest_path = NERA_FRONTEND_DIST_DIR . '/.vite/manifest.json';
  $css_files = [];

  if (file_exists($manifest_path)) {
    $manifest = json_decode(file_get_contents($manifest_path), true);

    if (isset($manifest[$entry_point]['css'])) {
      foreach ($manifest[$entry_point]['css'] as $css_file) {
        $css_files[] = NERA_FRONTEND_DIST_URI . '/' . $css_file;
      }
    }
  }

  return $css_files;
}

/**
 * Enqueue theme styles - TailwindCSS
 */
function nera_enqueue_styles()
{
  // Google Fonts - Poppins
  wp_enqueue_style(
    'nera-google-fonts',
    'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap',
    [],
    null,
  );

  // Google Fonts - Playfair Display & DM Sans (for Winners Modal)
  wp_enqueue_style(
    'nera-google-fonts-modal',
    'https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap',
    [],
    null,
  );

  // Google Fonts - Sora & Hanken Grotesk (heading font options)
  wp_enqueue_style(
    'nera-google-fonts-headings',
    'https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=Hanken+Grotesk:wght@400;600;700;800&display=swap',
    [],
    null,
  );

  // Material Symbols Icons
  wp_enqueue_style(
    'nera-material-symbols',
    'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap',
    [],
    null,
  );

  // AOS (Animate On Scroll) CSS
  wp_enqueue_style('aos', 'https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css', [], '2.3.4');

  // Swiper CSS (homepage carousels + single product gallery)
  wp_enqueue_style('swiper', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css', [], '11');

  // Child theme style.css (for WordPress theme info, minimal styles)
  wp_enqueue_style('nera-style', get_stylesheet_directory_uri() . '/style.css', [], NERA_VERSION);

  // Vite/TailwindCSS assets - PRIMARY STYLING
  if (nera_is_vite_dev_server_running()) {
    // Development mode - load from Vite dev server
    // CSS is injected via JS in dev mode, no separate enqueue needed
  } else {
    // Production mode - load CSS from manifest
    $css_files = nera_get_vite_css_files('src/main.js');
    foreach ($css_files as $index => $css_url) {
      wp_enqueue_style(
        'nera-vite-css-' . $index,
        $css_url,
        ['nera-style'], // Load after base style.css
        NERA_VERSION,
      );
    }
  }
}
add_action('wp_enqueue_scripts', 'nera_enqueue_styles', 15);

/**
 * Conditionally enqueue page-scoped CSS extracted from main.css.
 * Each file loads only on the routes that need it.
 */
add_action('wp_enqueue_scripts', function () {
  $css_dir = get_template_directory() . '/frontend/assets/css/';
  $css_uri = get_template_directory_uri() . '/frontend/assets/css/';

  if (is_singular('product') || nera_is_entry_list_archive()) {
    $file = $css_dir . 'lottery-plugin.css';
    wp_enqueue_style(
      'nera-lottery-plugin',
      $css_uri . 'lottery-plugin.css',
      ['nera-style', 'jquery-alertable'],
      file_exists($file) ? filemtime($file) : null
    );

    $js_dir = get_template_directory() . '/frontend/assets/js/';
    $js_uri = get_template_directory_uri() . '/frontend/assets/js/';
    $sync_file = $js_dir . 'lottery-lucky-dip-sync.js';
    if (file_exists($sync_file)) {
      wp_enqueue_script(
        'nera-lottery-lucky-dip-sync',
        $js_uri . 'lottery-lucky-dip-sync.js',
        ['jquery', 'lty-frontend', 'jquery-modal', 'wc-cart-fragments'],
        filemtime($sync_file),
        true
      );
    }

    $alertable_file = $js_dir . 'lottery-alertable.js';
    if (file_exists($alertable_file)) {
      wp_enqueue_script(
        'nera-lottery-alertable',
        $js_uri . 'lottery-alertable.js',
        ['jquery', 'jquery-alertable', 'lty-frontend'],
        filemtime($alertable_file),
        true
      );
    }

    // Gates Lucky Dip add-to-cart on the skill question being answered. Loaded
    // before lty-frontend so its capture-phase listener is registered by the
    // time the plugin's delegated handlers can fire.
    $qa_gate_file = $js_dir . 'lottery-lucky-dip-qa.js';
    if (file_exists($qa_gate_file)) {
      wp_enqueue_script(
        'nera-lottery-lucky-dip-qa',
        $js_uri . 'lottery-lucky-dip-qa.js',
        ['jquery', 'lty-frontend'],
        filemtime($qa_gate_file),
        true
      );
    }
  }

  if (true) {
    $file = $css_dir . 'winners-modal.css';
    wp_enqueue_style(
      'nera-winners-modal',
      $css_uri . 'winners-modal.css',
      ['nera-style'],
      file_exists($file) ? filemtime($file) : null
    );
  }

  if (get_query_var('nera_attribution')) {
    $file = $css_dir . 'attribution.css';
    wp_enqueue_style(
      'nera-attribution',
      $css_uri . 'attribution.css',
      ['nera-style'],
      file_exists($file) ? filemtime($file) : null
    );
  }

  if (is_account_page() && !is_user_logged_in()) {
    $file = $css_dir . 'account-login.css';
    wp_enqueue_style(
      'nera-account-login',
      $css_uri . 'account-login.css',
      ['nera-style'],
      file_exists($file) ? filemtime($file) : null
    );
  }
}, 20);

/**
 * Disable WordPress global styles inline CSS
 * Prevents WordPress from injecting inline CSS that overrides Tailwind classes
 */
function nera_disable_global_styles()
{
  // Remove global styles stylesheet
  wp_dequeue_style('global-styles');

  // Remove the actions that inject global styles
  remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
  remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
  remove_action('wp_footer', 'wp_enqueue_global_styles', 1);

  // Remove core block library styles (optional - uncomment if needed)
  // wp_dequeue_style('wp-block-library');
  // wp_dequeue_style('wp-block-library-theme');
}
add_action('wp_enqueue_scripts', 'nera_disable_global_styles', 100);

/**
 * Completely disable WordPress theme.json global styles
 * This prevents WordPress from generating any global styles CSS
 */
add_filter('wp_theme_json_get_style_nodes', '__return_empty_array');

/**
 * Enqueue theme scripts
 */
function nera_enqueue_scripts()
{
  // AOS (Animate On Scroll) JS
  wp_enqueue_script('aos', 'https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js', [], '2.3.4', true);

  // Swiper JS (homepage carousels + single product gallery; also used by inc/woocommerce.php localize)
  wp_enqueue_script('swiper', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js', [], '11', true);

  // Alpine Stores and Components (MUST load before AlpineJS initializes)
  // Load in specific order to ensure dependencies are met

  // 1. Toast store (includes postDialog)
  wp_enqueue_script(
    'nera-alpine-toast',
    NERA_ASSETS_URI . '/js/alpine-toast.js',
    [],
    NERA_VERSION,
    true,
  );

  // 2. Countdown component
  wp_enqueue_script(
    'nera-alpine-countdown',
    NERA_ASSETS_URI . '/js/alpine-countdown.js',
    [],
    NERA_VERSION,
    true,
  );

  // 3. Single product gallery: Swiper init + Alpine component (before Alpine core)
  if (is_product()) {
    wp_enqueue_script(
      'nera-product-gallery-init',
      NERA_ASSETS_URI . '/js/single-product-gallery.js',
      ['swiper'],
      NERA_VERSION,
      true,
    );
    wp_enqueue_script(
      'nera-alpine-product-gallery',
      NERA_ASSETS_URI . '/js/alpine-product-gallery.js',
      ['nera-alpine-countdown'],
      NERA_VERSION,
      true,
    );
    // Prize Add-ons block on the purchase card (inc/prize-addons.php).
    wp_enqueue_script(
      'nera-alpine-prize-addons',
      NERA_ASSETS_URI . '/js/alpine-prize-addons.js',
      [],
      NERA_VERSION,
      true,
    );
    // Lucky Dip dialogs: prize add-ons, and the spending-limit question before tickets are
    // added. Both are plain JS (the popups arrive after Alpine has started).
    wp_enqueue_script(
      'nera-lucky-dip-addons',
      NERA_ASSETS_URI . '/js/lucky-dip-addons.js',
      ['jquery'],
      NERA_VERSION,
      true,
    );
    wp_add_inline_script(
      'nera-lucky-dip-addons',
      'window.neraLuckyDipAddons = ' .
        wp_json_encode([
          'i18n' => [
            'saved' => __('Add-ons updated in your basket.', 'nera-competitions'),
            'removed' => __('Add-ons removed from your basket.', 'nera-competitions'),
            'error' => __('Could not update your add-ons. Please try again.', 'nera-competitions'),
          ],
        ]) .
        ';',
      'before',
    );
    wp_enqueue_script(
      'nera-lucky-dip-limit',
      NERA_ASSETS_URI . '/js/lucky-dip-limit.js',
      ['jquery'],
      NERA_VERSION,
      true,
    );
    wp_add_inline_script(
      'nera-lucky-dip-limit',
      'window.neraLuckyDipLimit = ' . wp_json_encode(['ajaxUrl' => admin_url('admin-ajax.php')]) . ';',
      'before',
    );
  }

  // 4. Checkout component (must load before Alpine.js initializes)
  if (is_checkout() && !is_order_received_page()) {
    wp_enqueue_script(
      'nera-checkout',
      NERA_ASSETS_URI . '/js/checkout.js',
      [],
      NERA_VERSION,
      true,
    );

    // Wallet Partial Payment controls (ADR 0004/0005). jQuery only for `updated_checkout`
    // flash restore; amount commit is script-only with no edit-time AJAX.
    wp_enqueue_script(
      'nera-wallet-partial-payment',
      NERA_ASSETS_URI . '/js/wallet-partial-payment.js',
      ['jquery'],
      NERA_VERSION,
      true,
    );
  }

  // 5. Winners page Alpine component (must load before Alpine.js initializes)
  if (is_page_template('page-templates/winners-template.php')) {
    wp_enqueue_script(
      'nera-alpine-winners-page',
      NERA_ASSETS_URI . '/js/alpine-winners-page.js',
      ['nera-alpine-countdown'],
      NERA_VERSION,
      true,
    );
  }

  // 6. AlpineJS Collapse Plugin - loads AFTER stores/components
  $alpine_component_deps = ['nera-alpine-toast', 'nera-alpine-countdown'];
  if (is_page_template('page-templates/winners-template.php')) {
    $alpine_component_deps[] = 'nera-alpine-winners-page';
  }
  if (is_product()) {
    $alpine_component_deps[] = 'nera-alpine-product-gallery';
    $alpine_component_deps[] = 'nera-alpine-prize-addons';
  }
  if (is_checkout() && !is_order_received_page()) {
    // nera-checkout defines window.neraCheckout(), which the checkout form's
    // x-data="neraCheckout()" evaluates the instant Alpine boots. It was enqueued
    // earlier in this function (step 4) but never listed here, so nothing forced it
    // ahead of Alpine in the actual print order — the two have equal claim with no
    // declared relationship, so anything that shifts the surrounding enqueue timing
    // (another plugin's own wp_enqueue_scripts callback, here nera-age-shield-plugin)
    // can print Alpine first. Alpine then evaluates neraCheckout() before it exists,
    // throws, and the whole checkout component — terms guard, PayPal button guard,
    // Place Order state — never initializes, with no error visible to a shopper.
    $alpine_component_deps[] = 'nera-checkout';
  }

  wp_enqueue_script(
    'alpinejs-collapse',
    'https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.14.1/dist/cdn.min.js',
    $alpine_component_deps,
    '3.14.1',
    true,
  );

  // 7. AlpineJS Core - loads LAST, after everything else
  wp_enqueue_script(
    'alpinejs',
    'https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js',
    ['alpinejs-collapse'],
    '3.14.1',
    true,
  );

  // Flynt JS Islands data bridge — must run before main.js evaluates.
  add_action('wp_head', function () {
    $script_map = nera_get_components_with_script();
    printf(
      "<script>window.FlyntData = %s;</script>\n",
      wp_json_encode(['componentsWithScript' => $script_map])
    );
  }, 1);

  // Vite/TailwindCSS assets
  if (nera_is_vite_dev_server_running()) {
    // Development mode - load Vite client and main entry
    add_action('wp_head', function () {
      $url = NERA_VITE_DEV_SERVER_URL;
      echo '<script type="module" src="' . esc_url($url . '/@vite/client') . '"></script>';
      echo '<script type="module" src="' . esc_url($url . '/src/main.js') . '"></script>';
    });
  } else {
    // Production mode - load bundled JS from manifest
    $main_js = nera_get_vite_asset('src/main.js');
    if ($main_js) {
      wp_enqueue_script('nera-vite-main', $main_js, [], NERA_VERSION, true);
    }
  }

  // Localize script with theme settings
  wp_localize_script('alpinejs', 'neraSettings', [
    'themeUrl' => NERA_URI,
    'assetsUrl' => NERA_ASSETS_URI,
    'ajaxUrl' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('nera_nonce'),
  ]);
}
add_action('wp_enqueue_scripts', 'nera_enqueue_scripts');

/**
 * Enqueue WooCommerce cart-fragments for real-time header cart icon updates
 * Required for NeraCart.removeItem and other cart changes to update the header badge
 */
function nera_enqueue_cart_fragments()
{
  if (function_exists('wc_get_cart_url')) {
    wp_enqueue_script('wc-cart-fragments');
  }
}
add_action('wp_enqueue_scripts', 'nera_enqueue_cart_fragments', 15);

/**
 * Add type="module" to Vite scripts
 * Vite builds ES modules that need to be loaded with type="module"
 */
function nera_add_module_type_to_scripts($tag, $handle, $src)
{
  // Only add type="module" to Vite-generated scripts (NOT Alpine or other CDN scripts)
  if (
    strpos($handle, 'nera-vite-') === 0 ||
    strpos($handle, 'nera-instant-wins-vue') === 0 ||
    strpos($handle, 'nera-spin-to-win-prizes-vue') === 0 ||
    strpos($handle, 'nera-vue-vendor') === 0
  ) {
    // Make sure we don't add type="module" twice
    if (strpos($tag, 'type="module"') === false) {
      $tag = str_replace('<script ', '<script type="module" ', $tag);
    }
  }
  return $tag;
}
add_filter('script_loader_tag', 'nera_add_module_type_to_scripts', 10, 3);

/**
 * Enqueue Instant Wins Scripts (Vue.js)
 * Only loads on lottery product pages with instant wins enabled
 * Supports Vite dev server and production build
 */
function nera_enqueue_instant_wins_vue()
{
  // Only load on single product pages
  if (!is_product()) {
    return;
  }

  // Always get the product directly, don't rely on global $product
  $product = wc_get_product(get_the_ID());

  if (!$product || !is_a($product, 'WC_Product')) {
    return;
  }

  // Check if product has instant wins
  if (!function_exists('lty_is_lottery_product') || !lty_is_lottery_product($product)) {
    return;
  }

  if (!method_exists($product, 'is_instant_winner') || !$product->is_instant_winner()) {
    return;
  }

  if (nera_is_vite_dev_server_running()) {
    add_action('wp_footer', function () {
      $url = NERA_VITE_DEV_SERVER_URL;
      echo '<script type="module" src="' . esc_url($url . '/instant-wins-vue-init.js') . '"></script>';
    }, 5);
    return;
  }

  // Production mode - load from manifest
  $manifest_path = NERA_FRONTEND_DIST_DIR . '/.vite/manifest.json';

  if (file_exists($manifest_path)) {
    $manifest = json_decode(file_get_contents($manifest_path), true);

    // Vue entry point
    $instant_wins_entry = 'instant-wins-vue-init.js';
    $vendor_chunk_name = 'vue-vendor';
    $handle_prefix = 'vue';

    if (isset($manifest[$instant_wins_entry])) {
      $instant_wins_file = $manifest[$instant_wins_entry]['file'];
      $deps = [];

      // Check for vendor chunk imports
      if (isset($manifest[$instant_wins_entry]['imports'])) {
        foreach ($manifest[$instant_wins_entry]['imports'] as $import_key) {
          // Check if this is the vendor chunk (starts with underscore)
          if (
            isset($manifest[$import_key]) &&
            strpos($import_key, '_' . $vendor_chunk_name) !== false
          ) {
            // Enqueue vendor chunk first with automatic versioning
            $vendor_file_path = NERA_FRONTEND_DIST_DIR . '/' . $manifest[$import_key]['file'];
            $vendor_handle = 'nera-' . $handle_prefix . '-vendor';

            // Register and enqueue as module script
            wp_enqueue_script(
              $vendor_handle,
              NERA_FRONTEND_DIST_URI . '/' . $manifest[$import_key]['file'],
              [],
              file_exists($vendor_file_path) ? filemtime($vendor_file_path) : NERA_VERSION,
              true, // in footer
            );

            $deps[] = $vendor_handle;
          }
        }
      }

      // Enqueue instant wins app with automatic versioning
      $instant_wins_file_path = NERA_FRONTEND_DIST_DIR . '/' . $instant_wins_file;
      $instant_wins_handle = 'nera-instant-wins-' . $handle_prefix;

      // Register and enqueue as module script
      wp_enqueue_script(
        $instant_wins_handle,
        NERA_FRONTEND_DIST_URI . '/' . $instant_wins_file,
        $deps,
        file_exists($instant_wins_file_path) ? filemtime($instant_wins_file_path) : NERA_VERSION,
        true, // in footer
      );
    }
  }
}
add_action('wp_enqueue_scripts', 'nera_enqueue_instant_wins_vue');

/**
 * Enqueue Spin-to-Win Prizes Scripts (Vue.js)
 * Only loads on lottery product pages in the spin-to-win category.
 */
function nera_enqueue_spin_to_win_prizes_vue()
{
  if (!is_product()) {
    return;
  }

  $product_id = get_the_ID();

  if (!has_term('spin-to-win', 'product_cat', $product_id)) {
    return;
  }

  if (nera_is_vite_dev_server_running()) {
    add_action('wp_footer', function () {
      $url = NERA_VITE_DEV_SERVER_URL;
      echo '<script type="module" src="' . esc_url($url . '/spin-to-win-prizes-vue-init.js') . '"></script>';
    }, 5);
    return;
  }

  $manifest_path = NERA_FRONTEND_DIST_DIR . '/.vite/manifest.json';

  if (file_exists($manifest_path)) {
    $manifest = json_decode(file_get_contents($manifest_path), true);

    $entry_key = 'spin-to-win-prizes-vue-init.js';

    if (isset($manifest[$entry_key])) {
      $entry_file = $manifest[$entry_key]['file'];
      $deps = [];

      if (isset($manifest[$entry_key]['imports'])) {
        foreach ($manifest[$entry_key]['imports'] as $import_key) {
          if (
            isset($manifest[$import_key]) &&
            strpos($import_key, '_vue-vendor') !== false
          ) {
            $vendor_file_path = NERA_FRONTEND_DIST_DIR . '/' . $manifest[$import_key]['file'];
            $vendor_handle = 'nera-vue-vendor';

            if (!wp_script_is($vendor_handle, 'registered')) {
              wp_enqueue_script(
                $vendor_handle,
                NERA_FRONTEND_DIST_URI . '/' . $manifest[$import_key]['file'],
                [],
                file_exists($vendor_file_path) ? filemtime($vendor_file_path) : NERA_VERSION,
                true,
              );
            }

            $deps[] = $vendor_handle;
          }
        }
      }

      $entry_file_path = NERA_FRONTEND_DIST_DIR . '/' . $entry_file;

      wp_enqueue_script(
        'nera-spin-to-win-prizes-vue',
        NERA_FRONTEND_DIST_URI . '/' . $entry_file,
        $deps,
        file_exists($entry_file_path) ? filemtime($entry_file_path) : NERA_VERSION,
        true,
      );
    }
  }
}
add_action('wp_enqueue_scripts', 'nera_enqueue_spin_to_win_prizes_vue');

/**
 * Add type="module" to Vue vendor/app scripts
 */
add_filter(
  'script_loader_tag',
  function ($tag, $handle, $src) {
    // List of handles that need type="module"
    $module_handles = ['nera-vue-vendor', 'nera-instant-wins-vue', 'nera-spin-to-win-prizes-vue'];

    if (in_array($handle, $module_handles)) {
      // Replace the script tag to add type="module"
      $tag = str_replace('<script ', '<script type="module" ', $tag);
    }

    return $tag;
  },
  10,
  3,
);

/**
 * Include required files
 */
// Menu Walker Classes
require_once NERA_DIR . '/inc/helpers/menu-walkers.php';

// Custom Competition Shortcodes
require_once get_template_directory() . '/inc/competition-shortcodes.php';

// ACF Homepage Fields
require_once get_template_directory() . '/inc/acf/homepage/acf-homepage.php';

// ACF Single Product Competition Fields
require_once get_template_directory() . '/inc/acf/single-product/acf-single-product.php';
// Site switch + Catalog for Safety & Add-ons: defines the Catalog reader and the settings
// fields, so it loads before the field groups that use them (docs/adr/0014).
require_once get_template_directory() . '/inc/prize-addons-settings.php';
require_once get_template_directory() . '/inc/percentage-entry-cap.php';
require_once get_template_directory() . '/inc/auto-end-date.php';
require_once get_template_directory() . '/inc/postal-entry.php';
require_once get_template_directory() . '/inc/acf/single-product/acf-prize-addons.php';
// One-time move of per-prize Safety items and Add-on options into the Catalog (docs/adr/0014).
require_once get_template_directory() . '/inc/prize-addons-migration.php';

// ACF Contact Page Fields
require_once get_template_directory() . '/inc/acf/contact/acf-contact.php';

// ACF About Us Page Fields
require_once get_template_directory() . '/inc/acf/about-us/acf-about-us.php';

// How It Works hero defaults (shared by template + ACF merge)
require_once get_template_directory() . '/inc/helpers/how-it-works-defaults.php';

// ACF How It Works Page Fields
require_once get_template_directory() . '/inc/acf/how-it-works/acf-how-it-works.php';

// Hide legacy per-page ACF metaboxes when a page uses Timber Page Components
require_once get_template_directory() . '/inc/legacy-acf-visibility.php';

// Heading Style — editor-driven two-tone section headings (helpers must load first)
require_once get_template_directory() . '/inc/helpers/heading-style.php';
require_once get_template_directory() . '/inc/acf/heading-style/acf-heading-style.php';
require_once get_template_directory() . '/inc/heading-style.php';

// Spin To Win — client-editable wheel colours (segments, rim, bulb, pointer, base)
require_once get_template_directory() . '/inc/acf/spin-wheel-colors/acf-spin-wheel-colors.php';
require_once get_template_directory() . '/inc/spin-wheel-colors.php';

// ACF Product Listing Fields
require_once get_template_directory() . '/inc/acf/product-listing/acf-product-listing.php';

// ACF Closed Prizes Fields
require_once get_template_directory() . '/inc/acf/closed-prizes/acf-closed-prizes.php';

// ACF Entry List Listing Fields
require_once get_template_directory() . '/inc/acf/entry-list/acf-entry-list.php';

// ACF Shop listing layout (WooCommerce Shop page)
require_once get_template_directory() . '/inc/acf/shop-listing/acf-shop-listing.php';

// Shop listing helpers (grid, card layout, aspect ratio)
require_once get_template_directory() . '/inc/helpers/shop-listing.php';

// Mobile grid column count, shared across every competition listing grid
require_once get_template_directory() . '/inc/helpers/product-grid.php';

// Catalog order helpers (Featured → menu_order → date) + admin Order column / notice
require_once get_template_directory() . '/inc/helpers/catalog-order.php';
require_once get_template_directory() . '/inc/catalog-order.php';

// ACF Postal Entry Fields
require_once get_template_directory() . '/inc/acf/postal-entry/acf-postal-entry.php';
require_once get_template_directory() . '/inc/helpers/postal-entry.php';

// Header wallet balance (TeraWallet); defines the setting merged into the WooCommerce settings below
require_once get_template_directory() . '/inc/wallet-balance.php';

// ACF WooCommerce Settings
require_once get_template_directory() . '/inc/acf/woocommerce/acf-woocommerce.php';

// ACF Product Components ("Add Component" area on the product edit screen)
require_once get_template_directory() . '/inc/acf/product-components/acf-product-components.php';

// ACF CashFlow Info (CashFlows card payment method copy)
require_once get_template_directory() . '/inc/acf/woocommerce/acf-cashflow-info.php';

// ACF PayPal Info (PayPal payment method copy; self-gated on the gateway being active)
require_once get_template_directory() . '/inc/acf/woocommerce/acf-paypal-info.php';

// Legal Placeholders for T&C and Privacy Policy
require_once get_template_directory() . '/inc/legal-placeholders.php';

// ACF Winners Page Fields
require_once get_template_directory() . '/inc/acf/winners/acf-winners.php';

// ACF Winners (Dynamic) Page Fields (incl. empty-state copy helper)
require_once get_template_directory() . '/inc/acf/winners-dynamic/acf-winners-dynamic.php';

// ACF Attribution Page Fields
require_once get_template_directory() . '/inc/acf/attribution/acf-attribution.php';

// ACF User Profile Fields (author avatar)
require_once get_template_directory() . '/inc/acf/user/acf-user-profile.php';
require_once get_template_directory() . '/inc/helpers/author-avatar.php';

// Winners dataset helpers for server rendering
require_once get_template_directory() . '/inc/helpers/winners-dataset.php';

// Entry-list PDF download, written in chunks (large lists)
require_once get_template_directory() . '/inc/helpers/entry-list-pdf.php';

// Social icon helpers (shared by promo-banner and Twig components)
require_once NERA_DIR . '/inc/helpers/social-icons.php';

/**
 * Enqueue scripts and styles.
 */
if (class_exists('WooCommerce')) {
  require_once NERA_DIR . '/inc/woocommerce.php';
  require_once NERA_DIR . '/inc/instant-win-prizes-section.php';
  require_once NERA_DIR . '/inc/spin-to-win-prizes-section.php';
  // Wallet Partial Payment — buyer-chosen Wallet Contribution at checkout (ADR 0001–0008).
  require_once NERA_DIR . '/inc/wallet-partial-payment.php';
  // Basket Hold — choose-your-own Ticket cart timer (ADR 0009).
  require_once NERA_DIR . '/inc/basket-hold.php';
  // PayPal Smart Button position + styling on checkout (ADR 0003, ADR 0004).
  require_once NERA_DIR . '/inc/paypal-payments.php';
}

// REST API for instant wins lazy loading
if (class_exists('WooCommerce')) {
  require_once NERA_DIR . '/inc/api/instant-wins-api.php';
}

// REST API for entry-list modal (Lottery for WooCommerce)
if (class_exists('WooCommerce') && function_exists('lty_is_lottery_product')) {
  require_once NERA_DIR . '/inc/api/entry-list-api.php';
}

// Giveaway plugin customizations
if (class_exists('WooCommerce_Lottery')) {
  require_once NERA_DIR . '/inc/giveaway-custom.php';
}

// Ticket bundles priced as threshold tiers (Lottery for WooCommerce prices them on an
// exact quantity match only, so 30 tickets got no bundle discount at all).
if (class_exists('WooCommerce')) {
  require_once NERA_DIR . '/inc/lty-bundle-tier-pricing.php';
}

// Prize Safety & Add-ons: per-giveaway free safety list and paid add-ons,
// sold as one cart line per draw (ADR 0012).
if (class_exists('WooCommerce') && function_exists('lty_is_lottery_product')) {
  require_once NERA_DIR . '/inc/helpers/prize-addons.php';
  require_once NERA_DIR . '/inc/prize-addons.php';
}

// Complete lottery orders once tickets are confirmed. WooCommerce leaves them on
// "Processing" forever because lottery products are not downloadable, and nothing
// downstream ever promotes them.
if (class_exists('WooCommerce') && function_exists('lty_is_lottery_product')) {
  require_once NERA_DIR . '/inc/auto-complete-lottery-orders.php';

  // One-off migration engine for orders fulfilled before the above existed.
  // Must load after it — it reuses nera_complete_lottery_order(). Runs nothing
  // on its own; driven by hand from the Tools page below.
  require_once NERA_DIR . '/inc/backfill-complete-lottery-orders.php';

  // Tools → Nera Orders Status Migration. Only exists while the site opts in
  // via wp-config.php, so the page cannot linger and confuse people once the
  // migration has been run.
  if (is_admin() && defined('NERA_ORDERS_STATUS_MIGRATION') && NERA_ORDERS_STATUS_MIGRATION) {
    require_once NERA_DIR . '/inc/admin-orders-status-migration.php';
  }
}

// Giveaway → View (wp-admin): hide buyer emails in Tickets / Winners / Instant Win tables.
if (is_admin()) {
  require_once NERA_DIR . '/inc/admin-giveaway-ticket-privacy.php';
}

// Lottery for WooCommerce — thank-you page result overlays (instant win / prize draw)
if (function_exists('LTY') && class_exists('WooCommerce')) {
  require_once NERA_DIR . '/inc/lty-result-screens-loader.php';
}

/**
 * Add theme support
 */
function nera_theme_support()
{
  // Add support for custom logo
  add_theme_support('custom-logo', [
    'height' => 100,
    'width' => 400,
    'flex-width' => true,
    'flex-height' => true,
  ]);

  // Add support for post thumbnails
  add_theme_support('post-thumbnails');

  // Add support for title tag
  add_theme_support('title-tag');

  // Add support for HTML5
  add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption']);

  // WooCommerce support
  add_theme_support('woocommerce');
  add_theme_support('wc-product-gallery-zoom');
  add_theme_support('wc-product-gallery-lightbox');
  add_theme_support('wc-product-gallery-slider');

  // Register navigation menus
  register_nav_menus([
    'primary-menu' => __('Primary Menu', 'nera-competitions'),
  ]);
}
add_action('after_setup_theme', 'nera_theme_support');

/**
 * Register widget areas
 */
function nera_widgets_init()
{
  register_sidebar([
    'name' => __('Competition Sidebar', 'nera-competitions'),
    'id' => 'competition-sidebar',
    'description' => __(
      'Widgets in this area will be shown on competition pages.',
      'nera-competitions',
    ),
    'before_widget' => '<div id="%1$s" class="widget %2$s">',
    'after_widget' => '</div>',
    'before_title' => '<h3 class="widget-title">',
    'after_title' => '</h3>',
  ]);

  // Footer Column 1 - Brand & Socials
  register_sidebar([
    'name' => __('Footer Column 1', 'nera-competitions'),
    'id' => 'footer-1',
    'description' => __(
      'First column of the footer. Typically for brand info and social links.',
      'nera-competitions',
    ),
    'before_widget' => '<div id="%1$s" class="footer-widget %2$s">',
    'after_widget' => '</div>',
    'before_title' =>
      '<h4 class="font-semibold text-text-primary mb-4 text-sm uppercase tracking-wide">',
    'after_title' => '</h4>',
  ]);

  // Footer Column 2 - Links
  register_sidebar([
    'name' => __('Footer Column 2', 'nera-competitions'),
    'id' => 'footer-2',
    'description' => __('Second column of the footer.', 'nera-competitions'),
    'before_widget' => '<div id="%1$s" class="footer-widget %2$s">',
    'after_widget' => '</div>',
    'before_title' =>
      '<h4 class="font-semibold text-text-primary mb-4 text-sm uppercase tracking-wide">',
    'after_title' => '</h4>',
  ]);

  // Footer Column 3 - Links
  register_sidebar([
    'name' => __('Footer Column 3', 'nera-competitions'),
    'id' => 'footer-3',
    'description' => __('Third column of the footer.', 'nera-competitions'),
    'before_widget' => '<div id="%1$s" class="footer-widget %2$s">',
    'after_widget' => '</div>',
    'before_title' =>
      '<h4 class="font-semibold text-text-primary mb-4 text-sm uppercase tracking-wide">',
    'after_title' => '</h4>',
  ]);

  // Footer Column 4 - Links
  register_sidebar([
    'name' => __('Footer Column 4', 'nera-competitions'),
    'id' => 'footer-4',
    'description' => __('Fourth column of the footer.', 'nera-competitions'),
    'before_widget' => '<div id="%1$s" class="footer-widget %2$s">',
    'after_widget' => '</div>',
    'before_title' =>
      '<h4 class="font-semibold text-text-primary mb-4 text-sm uppercase tracking-wide">',
    'after_title' => '</h4>',
  ]);
}
add_action('widgets_init', 'nera_widgets_init');

/**
 * Add body class for homepage template
 */
function nera_body_classes($classes)
{
  if (is_page_template('page-templates/homepage-template.php') || is_front_page()) {
    $classes[] = 'nera-homepage-template';
  }
  return $classes;
}
add_filter('body_class', 'nera_body_classes');

/**
 * Add body class for product listing template
 */
function nera_product_listing_body_classes($classes)
{
  if (is_page_template('page-templates/product-listing-template.php')) {
    $classes[] = 'nera-product-listing-template';
  }
  return $classes;
}
add_filter('body_class', 'nera_product_listing_body_classes');

/**
 * Add body class for How It Works template
 */
function nera_how_it_works_body_classes($classes)
{
  if (is_page_template('page-templates/how-it-works-template.php')) {
    $classes[] = 'nera-how-it-works-template';
  }
  return $classes;
}
add_filter('body_class', 'nera_how_it_works_body_classes');

/**
 * Category slug → hex colors for advanced filter chips and competition cards.
 *
 * @return array<string, string>
 */
function nera_advanced_filter_category_colors()
{
  return apply_filters(
    'nera_advanced_filter_category_colors',
    [
      'cars' => '#3B82F6',
      'cash' => '#10B981',
      'luxury' => '#8B5CF6',
      'electronics' => '#F59E0B',
      'travel' => '#EC4899',
      'tech' => '#06B6D4',
      'gadgets' => '#F97316',
      'watches' => '#6366F1',
      'lifestyle' => '#14B8A6',
    ],
  );
}

/**
 * Allowed product_cat slugs for advanced competitions filter (matches categories-filter.php).
 *
 * @return string[]
 */
function nera_advanced_filter_allowed_product_cat_slugs()
{
  $categories = get_terms([
    'taxonomy' => 'product_cat',
    'hide_empty' => true,
    'exclude' => get_option('default_product_cat'),
  ]);
  if (empty($categories) || is_wp_error($categories)) {
    return [];
  }
  return array_map(
    static function ($t) {
      return $t->slug;
    },
    $categories,
  );
}

/**
 * Whitelist comma-separated category slugs for advanced filter.
 *
 * @param string $raw Comma-separated segments (GET/POST value).
 * @return string[]
 */
function nera_advanced_filter_whitelist_category_slugs($raw)
{
  $allowed = nera_advanced_filter_allowed_product_cat_slugs();
  $out = [];
  $segments = array_filter(
    array_map('trim', explode(',', (string) $raw)),
  );
  foreach ($segments as $seg) {
    $slug = sanitize_title($seg);
    if (
      $slug !== ''
      && in_array($slug, $allowed, true)
      && !in_array($slug, $out, true)
    ) {
      $out[] = $slug;
    }
  }
  return $out;
}

/**
 * Posts per page for advanced filter grid (pagination + Load More).
 *
 * @return int
 */
function nera_advanced_filter_get_posts_per_page()
{
  return (int) apply_filters('nera_advanced_filter_posts_per_page', 9);
}

/**
 * WP_Query args for advanced filter competitions grid (matches categories-filter.php).
 *
 * @param string[] $url_category_slugs Validated slugs (empty = no product_cat tax filter).
 * @param int      $paged             Page number (1-based).
 * @return array<string, mixed>
 */
function nera_advanced_filter_competitions_wp_query_args(array $url_category_slugs, $paged = 1)
{
  $filter_posts_per_page = nera_advanced_filter_get_posts_per_page();
  $paged = max(1, (int) $paged);
  if (!empty($url_category_slugs)) {
    $filter_tax_query = [
      'relation' => 'AND',
      [
        'taxonomy' => 'product_type',
        'field' => 'slug',
        'terms' => 'lottery',
      ],
      [
        'taxonomy' => 'product_cat',
        'field' => 'slug',
        'terms' => $url_category_slugs,
        'operator' => 'IN',
      ],
    ];
  } else {
    $filter_tax_query = [
      [
        'taxonomy' => 'product_type',
        'field' => 'slug',
        'terms' => 'lottery',
      ],
    ];
  }

  $args = [
    'post_type' => 'product',
    'posts_per_page' => $filter_posts_per_page,
    'paged' => $paged,
    'post_status' => 'publish',
    'tax_query' => $filter_tax_query,
    'meta_query' => function_exists('nera_active_lottery_meta_query') ? nera_active_lottery_meta_query() : [],
    'post__not_in' => function_exists('nera_sold_out_lottery_ids') ? nera_sold_out_lottery_ids() : [],
  ];

  return function_exists('nera_wp_query_args_with_catalog_order')
    ? nera_wp_query_args_with_catalog_order($args)
    : array_merge($args, ['orderby' => 'date', 'order' => 'DESC']);
}

/**
 * Competition cards HTML only (for Load More append).
 *
 * @param WP_Query $competitions      Query positioned at posts to render.
 * @param int      $card_index_offset Unused; reserved for AOS parity.
 */
function nera_advanced_filter_render_prize_cards_html(WP_Query $competitions, $card_index_offset = 0)
{
  ob_start();
  if (!$competitions->have_posts()) {
    return ob_get_clean();
  }
  $colors = nera_advanced_filter_category_colors();
  while ($competitions->have_posts()) {
    $competitions->the_post();
    $card_args = [
      'product' => wc_get_product(get_the_ID()),
      'x_show' => 'categoryMatch($el.dataset.categories) && priceMatch($el.dataset.price)',
      'category_colors' => $colors,
    ];
    get_template_part('template-parts/components/competition-card', null, $card_args);
  }

  return ob_get_clean();
}

/**
 * Inner HTML for #advanced-filter-grid: cards plus empty / no-match blocks.
 *
 * @param WP_Query $competitions Query after running advanced filter args.
 * @param int      $page_id      Optional page ID for per-page empty-state copy.
 */
function nera_advanced_filter_render_grid_html(WP_Query $competitions, $page_id = 0)
{
  $page_id = absint($page_id);
  // A field never saved keeps the default; a field saved empty hides its line.
  $empty_heading = __('No competitions found', 'nera-competitions');
  $empty_description = __('Check back soon for new amazing prizes!', 'nera-competitions');
  if ($page_id > 0) {
    if (metadata_exists('post', $page_id, 'product_listing_empty_heading')) {
      $empty_heading = trim((string) get_post_meta($page_id, 'product_listing_empty_heading', true));
    }
    if (metadata_exists('post', $page_id, 'product_listing_empty_description')) {
      $empty_description = trim((string) get_post_meta($page_id, 'product_listing_empty_description', true));
    }
  }

  ob_start();
  if ($competitions->have_posts()) {
    echo nera_advanced_filter_render_prize_cards_html($competitions, 0);
    ?>
    <div id="advanced-filter-grid-append-sentinel" class="hidden" aria-hidden="true"></div>
    <div class="col-span-full text-center py-16"
      x-show="(selectedCategories.length > 0 || priceRange !== '') && !hasMatchingCards()">
      <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-5">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
          class="text-gray-400">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </div>
      <h3 class="text-xl font-bold text-text-primary mb-2"><?php esc_html_e('No competitions match your filters', 'nera-competitions'); ?></h3>
      <p class="text-text-secondary mb-4"><?php esc_html_e('Try adjusting your filters to see more results.', 'nera-competitions'); ?></p>
      <button type="button" @click="clearFilters()"
        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-primary hover:opacity-90 bg-primary/10 rounded-lg border border-primary/20 transition-all duration-200">
        <?php esc_html_e('Clear All Filters', 'nera-competitions'); ?>
      </button>
    </div>
    <?php
  } else {
    ?>
    <div class="col-span-full text-center py-20">
      <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-gray-100 mb-6">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
          class="text-gray-400">
          <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
          <circle cx="8.5" cy="8.5" r="1.5" />
          <polyline points="21 15 16 10 5 21" />
        </svg>
      </div>
      <?php if ($empty_heading !== ''): ?>
        <h3 class="text-2xl font-bold text-text-primary mb-2"><?php echo esc_html($empty_heading); ?></h3>
      <?php endif; ?>
      <?php if ($empty_description !== ''): ?>
        <p class="text-text-secondary"><?php echo esc_html($empty_description); ?></p>
      <?php endif; ?>
    </div>
    <?php
  }

  return ob_get_clean();
}

/**
 * AJAX: return advanced filter competitions grid HTML (full replace or append cards).
 */
function nera_ajax_advanced_filter_competitions()
{
  check_ajax_referer('nera_nonce', 'nonce');

  $raw = isset($_POST['product_cat']) ? wp_unslash($_POST['product_cat']) : '';
  $url_category_slugs = nera_advanced_filter_whitelist_category_slugs($raw);
  $paged = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
  $append = !empty($_POST['append']) && (string) $_POST['append'] === '1';
  $page_id = isset($_POST['page_id']) ? absint($_POST['page_id']) : 0;

  $args = nera_advanced_filter_competitions_wp_query_args($url_category_slugs, $paged);
  $competitions = new WP_Query($args);
  $found_posts = (int) $competitions->found_posts;
  $max_num_pages = (int) $competitions->max_num_pages;

  if ($append && $paged >= 2) {
    $per_page = nera_advanced_filter_get_posts_per_page();
    $offset = ($paged - 1) * $per_page;
    $html = nera_advanced_filter_render_prize_cards_html($competitions, $offset);
    $has_more = $paged < $max_num_pages;
    wp_reset_postdata();

    wp_send_json_success([
      'html' => $html,
      'found_posts' => $found_posts,
      'max_num_pages' => $max_num_pages,
      'paged' => $paged,
      'has_more' => $has_more,
    ]);
    return;
  }

  $html = nera_advanced_filter_render_grid_html($competitions, $page_id);
  wp_reset_postdata();

  wp_send_json_success([
    'html' => $html,
    'found_posts' => $found_posts,
    'max_num_pages' => $max_num_pages,
    'paged' => 1,
    'has_more' => $max_num_pages > 1,
  ]);
}
add_action('wp_ajax_nera_advanced_filter_competitions', 'nera_ajax_advanced_filter_competitions');
add_action('wp_ajax_nopriv_nera_advanced_filter_competitions', 'nera_ajax_advanced_filter_competitions');

/**
 * AJAX: append next page of cards for the Closed Prizes page.
 */
function nera_ajax_closed_prizes_load_more()
{
  check_ajax_referer('nera_nonce', 'nonce');

  $paged = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
  $args  = function_exists('nera_closed_prizes_wp_query_args')
    ? nera_closed_prizes_wp_query_args($paged)
    : [];

  $query = new WP_Query($args);

  ob_start();
  while ($query->have_posts()) {
    $query->the_post();
    get_template_part('template-parts/closed-prizes/closed-prize-card', null, [
      'product' => wc_get_product(get_the_ID()),
    ]);
  }
  $html = ob_get_clean();
  $has_more = $paged < (int) $query->max_num_pages;
  wp_reset_postdata();

  wp_send_json_success([
    'html'     => $html,
    'has_more' => $has_more,
  ]);
}
add_action('wp_ajax_nera_closed_prizes_load_more',        'nera_ajax_closed_prizes_load_more');
add_action('wp_ajax_nopriv_nera_closed_prizes_load_more', 'nera_ajax_closed_prizes_load_more');

/**
 * AJAX: append next page of cards for the Entry List archive.
 */
function nera_ajax_entry_list_load_more()
{
  check_ajax_referer('nera_nonce', 'nonce');

  $paged = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
  $args  = function_exists('nera_entry_list_wp_query_args')
    ? nera_entry_list_wp_query_args($paged)
    : [];
  $query = new WP_Query($args);

  ob_start();
  while ($query->have_posts()) {
    $query->the_post();
    get_template_part('template-parts/entry-list/entry-list-card', null, [
      'product' => wc_get_product(get_the_ID()),
    ]);
  }
  $html = ob_get_clean();
  $has_more = $paged < (int) $query->max_num_pages;
  wp_reset_postdata();

  wp_send_json_success([
    'html'     => $html,
    'has_more' => $has_more,
  ]);
}
add_action('wp_ajax_nera_entry_list_load_more',        'nera_ajax_entry_list_load_more');
add_action('wp_ajax_nopriv_nera_entry_list_load_more', 'nera_ajax_entry_list_load_more');

/**
 * AJAX: append next page of cards for the dynamic Winners page.
 */
function nera_ajax_winners_dynamic_load_more()
{
  check_ajax_referer('nera_nonce', 'nonce');

  $paged = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
  $raw_filter = isset($_POST['filter']) ? wp_unslash($_POST['filter']) : 'all';

  $page_id = isset($_POST['page_id']) ? absint($_POST['page_id']) : 0;
  $allowed = function_exists('nera_winners_dynamic_get_allowed_types_for_page')
    ? nera_winners_dynamic_get_allowed_types_for_page($page_id)
    : ['main', 'instant'];

  $filter = function_exists('nera_winners_dynamic_whitelist_filter')
    ? nera_winners_dynamic_whitelist_filter(sanitize_text_field($raw_filter), $allowed)
    : 'all';

  if (!function_exists('nera_winners_dynamic_get_page_dataset')) {
    wp_send_json_success([
      'html'     => '',
      'has_more' => false,
      'total'    => 0,
      'showing'  => 0,
      'per_page' => 0,
      'page'     => $paged,
      'filter'   => $filter,
    ]);
  }

  $dataset = nera_winners_dynamic_get_page_dataset($paged, $filter, $allowed);
  $rows    = isset($dataset['rows']) && is_array($dataset['rows']) ? $dataset['rows'] : [];

  $show_participants_cta = isset($_POST['show_participants_cta'])
    && filter_var(wp_unslash($_POST['show_participants_cta']), FILTER_VALIDATE_BOOLEAN);
  $stack_layout = isset($_POST['stack_layout'])
    && filter_var(wp_unslash($_POST['stack_layout']), FILTER_VALIDATE_BOOLEAN);

  ob_start();
  foreach ($rows as $row) {
    get_template_part('template-parts/winners-dynamic/winner-card', null, [
      'row'                   => $row,
      'show_participants_cta' => $show_participants_cta,
      'stack_layout'          => $stack_layout,
    ]);
  }
  $html = ob_get_clean();

  $per_page = isset($dataset['per_page']) ? (int) $dataset['per_page'] : 0;
  $total    = isset($dataset['total']) ? (int) $dataset['total'] : 0;
  $showing  = $per_page > 0 ? min($paged * $per_page, $total) : $total;

  wp_send_json_success([
    'html'     => $html,
    'has_more' => !empty($dataset['has_more']),
    'total'    => $total,
    'showing'  => $showing,
    'per_page' => $per_page,
    'page'     => $paged,
    'filter'   => isset($dataset['filter']) ? (string) $dataset['filter'] : $filter,
  ]);
}
add_action('wp_ajax_nera_winners_dynamic_load_more',        'nera_ajax_winners_dynamic_load_more');
add_action('wp_ajax_nopriv_nera_winners_dynamic_load_more', 'nera_ajax_winners_dynamic_load_more');

/**
 * AJAX handler for filtering products
 */
function nera_ajax_filter_products()
{
  check_ajax_referer('nera_nonce', 'nonce');

  $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
  $price = isset($_POST['price']) ? sanitize_text_field($_POST['price']) : '';
  $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
  $sort = isset($_POST['sort']) ? sanitize_text_field($_POST['sort']) : 'default';
  $page = isset($_POST['page']) ? absint($_POST['page']) : 1;
  $per_page = isset($_POST['per_page']) ? absint($_POST['per_page']) : 12;

  // Build query args
  $args = [
    'post_type' => 'product',
    'posts_per_page' => $per_page,
    'paged' => $page,
    'post_status' => 'publish',
    'tax_query' => [
      [
        'taxonomy' => 'product_type',
        'field' => 'slug',
        'terms' => 'lottery',
      ],
    ],
  ];

  // Only show competitions that have started AND have not yet ended.
  // Both groups are nested so price meta_query conditions appended below are AND'd correctly.
  $now_gmt = current_time('mysql', true);
  $args['meta_query'] = [
    'relation' => 'AND',
    // Group A: start date has been reached (or not set)
    [
      'relation' => 'OR',
      [ 'key' => '_lty_start_date_gmt', 'compare' => 'NOT EXISTS' ],
      [ 'key' => '_lty_start_date_gmt', 'value' => '', 'compare' => '=' ],
      [ 'key' => '_lty_start_date_gmt', 'value' => $now_gmt, 'type' => 'DATETIME', 'compare' => '<=' ],
    ],
    // Group B: end date has not yet passed (or not set)
    [
      'relation' => 'OR',
      [ 'key' => '_lty_end_date_gmt', 'compare' => 'NOT EXISTS' ],
      [ 'key' => '_lty_end_date_gmt', 'value' => $now_gmt, 'type' => 'DATETIME', 'compare' => '>=' ],
    ],
  ];

  // Category filter
  if (!empty($category)) {
    $args['tax_query'][] = [
      'taxonomy' => 'product_cat',
      'field' => 'slug',
      'terms' => $category,
    ];
    $args['tax_query']['relation'] = 'AND';
  }

  // Price filter
  if (!empty($price)) {
    $price_range = explode('-', $price);
    if (count($price_range) === 2) {
      $min_price = floatval($price_range[0]);
      $max_price = floatval($price_range[1]);
      $args['meta_query'][] = [
        'key' => '_price',
        'value' => [$min_price, $max_price],
        'type' => 'NUMERIC',
        'compare' => 'BETWEEN',
      ];
    } elseif (strpos($price, '+') !== false) {
      $min_price = floatval(str_replace('+', '', $price));
      $args['meta_query'][] = [
        'key' => '_price',
        'value' => $min_price,
        'type' => 'NUMERIC',
        'compare' => '>=',
      ];
    }
  }

  // Status filter
  if (!empty($status)) {
    $now = current_time('mysql', true);

    switch ($status) {
      case 'ending-soon':
        // Ending within 24 hours
        $args['meta_query'][] = [
          'key' => '_lty_end_date_gmt',
          'value' => [$now, date('Y-m-d H:i:s', strtotime('+24 hours'))],
          'type' => 'DATETIME',
          'compare' => 'BETWEEN',
        ];
        break;

      case 'last-tickets':
        // We'll filter these in PHP after query since it requires calculation
        break;

      case 'new':
        // Created within last 7 days
        $args['date_query'] = [
          [
            'after' => '7 days ago',
            'inclusive' => true,
          ],
        ];
        break;
    }
  }

  // Sorting: primary visitor key, then catalog layers (menu_order → date)
  $args = function_exists('nera_wp_query_args_with_layered_sort')
    ? nera_wp_query_args_with_layered_sort($args, $sort)
    : array_merge($args, ['orderby' => 'date', 'order' => 'DESC']);

  $query = new WP_Query($args);

  // Filter for last-tickets status (requires post-query filtering)
  $filtered_posts = [];
  if ($status === 'last-tickets' && $query->have_posts()) {
    while ($query->have_posts()) {
      $query->the_post();
      global $product;

      $max_tickets = get_post_meta(get_the_ID(), '_lty_maximum_tickets', true);
      $sold_tickets = method_exists($product, 'get_purchased_ticket_count')
        ? $product->get_purchased_ticket_count()
        : 0;
      $remaining = $max_tickets ? max(0, $max_tickets - $sold_tickets) : 0;

      // Only include if 50 or fewer tickets remaining
      if ($remaining > 0 && $remaining <= 50) {
        $filtered_posts[] = get_the_ID();
      }
    }
    wp_reset_postdata();

    // Re-query with filtered IDs
    if (!empty($filtered_posts)) {
      $args['post__in'] = $filtered_posts;
      unset($args['meta_query']);
      $query = new WP_Query($args);
    } else {
      // No products match
      $query = new WP_Query(['post__in' => [0]]);
    }
  }

  // Build HTML output
  ob_start();

  if ($query->have_posts()) {
    while ($query->have_posts()) {
      $query->the_post();
      global $product;

      get_template_part('template-parts/product-listing/product-card', null, [
        'product' => $product,
      ]);
    }
  } else {
     ?>
        <div class="col-span-full text-center py-16">
            <div class="max-w-md mx-auto">
                <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <h3 class="text-xl font-bold text-text-primary mb-2">
                    <?php _e('No competitions found', 'nera-competitions'); ?>
                </h3>
                <p class="text-text-secondary">
                    <?php _e(
                      'Try adjusting your filters or check back soon!',
                      'nera-competitions',
                    ); ?>
                </p>
            </div>
        </div>
        <?php
  }

  $html = ob_get_clean();
  wp_reset_postdata();

  // Calculate pagination info
  $total = $query->found_posts;
  $total_pages = $query->max_num_pages;
  $showing = min($page * $per_page, $total);
  $has_more = $page < $total_pages;

  wp_send_json_success([
    'html' => $html,
    'total' => $total,
    'showing' => $showing,
    'page' => $page,
    'total_pages' => $total_pages,
    'has_more' => $has_more,
    'next_page' => $has_more ? $page + 1 : null,
  ]);
}
add_action('wp_ajax_nera_filter_products', 'nera_ajax_filter_products');
add_action('wp_ajax_nopriv_nera_filter_products', 'nera_ajax_filter_products');

/**
 * Add header cart count fragments for AJAX cart updates
 */
function nera_add_header_cart_count_fragments($fragments)
{
  $cart_count = function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;

  ob_start();
  ?>
    <span class="nera-header-cart-count-desktop-wrapper absolute -top-1 -right-1">
        <?php if ($cart_count > 0): ?>
            <span class="bg-primary text-white text-xs font-bold rounded-full h-5 min-w-5 px-1.5 flex items-center justify-center leading-none">
                <?php echo esc_html($cart_count); ?>
            </span>
        <?php endif; ?>
    </span>
    <?php
    $fragments['span.nera-header-cart-count-desktop-wrapper'] = ob_get_clean();

    ob_start();
    ?>
    <span class="nera-header-cart-count-mobile-wrapper">
        <?php if ($cart_count > 0): ?>
            <span class="bg-primary text-white text-xs font-bold rounded-full h-5 min-w-5 px-1.5 flex items-center justify-center leading-none">
                <?php echo esc_html($cart_count); ?>
            </span>
        <?php endif; ?>
    </span>
    <?php
    $fragments['span.nera-header-cart-count-mobile-wrapper'] = ob_get_clean();

    ob_start();
    ?>
    <span class="nera-header-cart-count-mobile-nav-wrapper absolute -top-1 -right-1">
        <?php if ($cart_count > 0): ?>
            <span class="bg-primary text-white text-xs font-bold rounded-full h-5 min-w-5 px-1.5 flex items-center justify-center leading-none">
                <?php echo esc_html($cart_count); ?>
            </span>
        <?php endif; ?>
    </span>
    <?php
    $fragments['span.nera-header-cart-count-mobile-nav-wrapper'] = ob_get_clean();

    return $fragments;
}
add_filter('woocommerce_add_to_cart_fragments', 'nera_add_header_cart_count_fragments');

/**
 * Return the first WooCommerce error notice as a plain string and clear only
 * error notices (not success/info notices that may belong to other operations).
 */
function nera_pop_first_wc_error_notice(): string
{
  $error_notices = wc_get_notices('error');
  if (empty($error_notices)) {
    return '';
  }

  // Clear only error notices; preserve success/notice/warning types.
  $all_notices = wc_get_notices();
  unset($all_notices['error']);
  WC()->session->set('wc_notices', $all_notices ?: null);

  $first = reset($error_notices);
  return wp_strip_all_tags(is_array($first) ? ($first['notice'] ?? '') : $first);
}

/**
 * Resolve the user-facing message for a failed AJAX add to cart.
 */
function nera_resolve_ajax_add_to_cart_error_message(int $product_id): string
{
  $message = nera_pop_first_wc_error_notice();
  if ($message !== '') {
    return $message;
  }

  if (function_exists('nera_skill_question_error_message_for_product')) {
    $message = nera_skill_question_error_message_for_product($product_id);
    if ($message !== '') {
      return $message;
    }
  }

  return __('Could not add to cart.', 'nera-competitions');
}

/**
 * AJAX add to cart handler for WooCommerce
 * Ensures proper AJAX response for add to cart requests
 */
function nera_ajax_add_to_cart()
{
  $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
  $quantity = isset($_POST['quantity']) ? absint($_POST['quantity']) : 1;

  if (!$product_id) {
    wp_send_json(['error' => true, 'message' => __('Invalid product.', 'nera-competitions')]);
  }

  $product = wc_get_product($product_id);

  if (!$product) {
    wp_send_json(['error' => true, 'message' => __('Product not found.', 'nera-competitions')]);
  }

  // The Lottery for WooCommerce plugin's add-to-cart validation reads
  // WC()->session->get_customer_id() to evaluate Q&A attempts, reserved-ticket,
  // and IP restrictions. For a fresh guest with no session cookie yet that
  // returns empty and the plugin's Q&A correctness check is skipped entirely,
  // letting wrong answers through. Initialise the session before add_to_cart.
  if (WC()->session && !WC()->session->has_session()) {
    WC()->session->set_customer_session_cookie(true);
  }

  // WC_Cart::add_to_cart() does NOT run the validation filter chain itself.
  // WC's own AJAX handler (WC_AJAX::add_to_cart) invokes it explicitly before
  // adding to cart, and so must we — otherwise filters registered on
  // woocommerce_add_to_cart_validation (Lottery for WooCommerce Q&A checks,
  // theme sold-out check, Woo Wallet restrictions) silently never run.
  $passed_validation = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity);
  if (!$passed_validation) {
    // The answer is picked on the competition page. A caller that has no question on
    // screen (a listing card) is told where to send the customer to answer it.
    $needs_answer = function_exists('nera_skill_question_answer_is_missing')
      && nera_skill_question_answer_is_missing($product_id);

    wp_send_json([
      'error' => true,
      'message' => nera_resolve_ajax_add_to_cart_error_message($product_id),
      'needs_answer' => $needs_answer,
      'product_url' => $needs_answer ? get_permalink($product_id) : '',
    ]);
  }

  // The prize page asks to be told before anything is added if the basket would go over a
  // spending limit (nera_limit_check); other callers of this handler are not gated. Once the
  // customer agreed (nera_limit_ack) the add goes ahead. Basket as it is now, to put back.
  $limit_check = !empty($_POST['nera_limit_check']) && empty($_POST['nera_limit_ack']); // phpcs:ignore WordPress.Security.NonceVerification.Missing
  $basket_before = $limit_check ? WC()->cart->get_cart_contents() : [];

  // Add to cart
  $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity);

  if ($cart_item_key) {
    // Run cart-level validation immediately (e.g. lottery plugin ticket-limit checks).
    // Without this, the lottery plugin's woocommerce_check_cart_items hook would silently
    // remove the item on the cart page with no user-visible feedback.
    do_action('woocommerce_check_cart_items');

    if (!WC()->cart->get_cart_item($cart_item_key)) {
      // Validation removed the item — surface the plugin's error notice as a toast.
      if (WC()->session) {
        WC()->session->save_data();
      }
      wp_send_json([
        'error' => true,
        'message' => nera_resolve_ajax_add_to_cart_error_message($product_id),
      ]);
    }

    /**
     * Tickets are in the cart and passed validation.
     *
     * Prize Add-ons (inc/prize-addons.php) attaches the options ticked on the
     * prize page here, so they are only ever added alongside valid tickets.
     *
     * @param int    $product_id    Lottery product ID.
     * @param string $cart_item_key Ticket cart item key.
     */
    do_action('nera_ajax_add_to_cart_success', $product_id, $cart_item_key);

    if ($limit_check) {
      /**
       * Ask whether the basket, now holding the new tickets and add-ons, needs the
       * customer's confirmation before it stays that way.
       *
       * The Spending Limit plugin answers when the total would exceed the customer's limit.
       *
       * @param array|null $confirmation Null, or ['title', 'message', 'ok', 'cancel'].
       * @param int        $product_id   Lottery product ID being added.
       */
      $confirmation = apply_filters('nera_add_to_cart_confirmation', null, $product_id);
      if (is_array($confirmation)) {
        // Nothing was agreed yet: put the basket back exactly as it was.
        WC()->cart->set_cart_contents($basket_before);
        WC()->cart->calculate_totals();
        WC()->cart->set_session();
        // A signed-in customer's saved basket is updated separately; without this the refused
        // items would come back the next time they sign in on another device.
        if (is_user_logged_in() && WC()->session && apply_filters('woocommerce_persistent_cart_enabled', true)) {
          update_user_meta(get_current_user_id(), '_woocommerce_persistent_cart_' . get_current_blog_id(), [
            'cart' => WC()->session->get('cart'),
          ]);
        }
        if (WC()->session) {
          WC()->session->save_data();
        }
        wp_send_json([
          'error' => true,
          'needs_confirmation' => true,
          'message' => (string) ($confirmation['message'] ?? ''),
          'confirmation' => $confirmation,
        ]);
      }
    }

    // Fire the cart cookies action so woocommerce_items_in_cart cookie is set.
    // SiteGround Dynamic Cache (and similar Nginx caches) bypass caching when this
    // cookie is present, ensuring the cart page is served fresh rather than from cache.
    do_action('woocommerce_set_cart_cookies', true);

    // Flush session to DB before sending the JSON response so the session data
    // is available when the browser navigates to the cart page.
    if (WC()->session) {
      WC()->session->save_data();
    }

    // Get cart fragments for updating mini cart
    ob_start();
    woocommerce_mini_cart();
    $mini_cart = ob_get_clean();

    $fragments = [
      'div.widget_shopping_cart_content' =>
        '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>',
    ];

    // Apply WooCommerce fragments filter
    $fragments = apply_filters('woocommerce_add_to_cart_fragments', $fragments);

    wp_send_json([
      'error' => false,
      'message' => get_field('add_to_cart_success_message', 'option') ?: __('Tickets added to cart.', 'nera-competitions'),
      'cart_hash' => WC()->cart->get_cart_hash(),
      'cart_quantity' => WC()->cart->get_cart_contents_count(),
      'fragments' => $fragments,
    ]);
  } else {
    // add_to_cart() failed — the lottery plugin (or WooCommerce) added a specific notice;
    // surface it so the user sees the real reason instead of a generic message.
    wp_send_json([
      'error' => true,
      'message' => nera_resolve_ajax_add_to_cart_error_message($product_id),
    ]);
  }
}
add_action('wp_ajax_woocommerce_ajax_add_to_cart', 'nera_ajax_add_to_cart');
add_action('wp_ajax_nopriv_woocommerce_ajax_add_to_cart', 'nera_ajax_add_to_cart');

/**
 * Would adding tickets (and add-ons) take the basket over the customer's spending limit?
 *
 * Used by the Lucky Dip dialogs, which add tickets through Lottery for WooCommerce's own
 * handlers and so cannot be gated inside nera_ajax_add_to_cart(). The script asks first,
 * shows the confirmation if there is one, and only then lets the real request go.
 *
 * It only looks: nothing is added, so there is nothing to put back. The projection is the
 * basket total now, plus quantity x the ticket price, plus the change to the prize's
 * add-on line. Checkout stays the authority.
 *
 * Answers through the same nera_add_to_cart_confirmation filter as the purchase card.
 */
function nera_ajax_add_to_cart_limit_preview()
{
  // phpcs:disable WordPress.Security.NonceVerification.Missing -- read-only projection, changes nothing.
  $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
  // 0 is allowed: ticking add-ons in a Lucky Dip popup, once its tickets are already in the basket.
  $quantity = isset($_POST['quantity']) ? absint($_POST['quantity']) : 1;
  $product = $product_id ? wc_get_product($product_id) : null;

  if (!$product || !function_exists('WC') || !WC()->cart) {
    wp_send_json(['needs_confirmation' => false]);
  }

  WC()->cart->calculate_totals();
  $projected = (float) WC()->cart->get_total('edit') + $quantity * (float) $product->get_price();

  if (
    !empty($_POST['nera_addons_submitted']) &&
    function_exists('nera_prize_addons_site_enabled') &&
    nera_prize_addons_site_enabled() &&
    nera_prize_addons_config($product_id)['enabled']
  ) {
    $raw = isset($_POST['nera_addon_ids']) ? (array) wp_unslash($_POST['nera_addon_ids']) : [];
    $ids = array_values(array_unique(array_filter(array_map('sanitize_key', array_map('strval', $raw)))));
    // Read the posted Term too (docs/adr/0015) — easy to forget, and skipping
    // it would silently under-count this projection for any option bought at
    // more than 1 year.
    $years = function_exists('nera_prize_addons_years_from_request') ? nera_prize_addons_years_from_request($ids) : [];
    $selection = function_exists('nera_prize_addons_years_map') ? nera_prize_addons_years_map($ids, $years) : $ids;
    $quote = nera_prize_addons_quote($product_id, $selection, nera_prize_addons_current_user_purchased($product_id));
    $line = nera_prize_addons_find_cart_line($product_id);
    $projected += (float) $quote['total'] - ($line ? (float) ($line[1]['line_total'] ?? 0) : 0.0);
  }
  // phpcs:enable

  $confirmation = apply_filters('nera_add_to_cart_confirmation', null, $product_id, $projected);
  if (is_array($confirmation)) {
    wp_send_json(['needs_confirmation' => true, 'confirmation' => $confirmation]);
  }

  wp_send_json(['needs_confirmation' => false]);
}
add_action('wp_ajax_nera_add_to_cart_limit_preview', 'nera_ajax_add_to_cart_limit_preview');
add_action('wp_ajax_nopriv_nera_add_to_cart_limit_preview', 'nera_ajax_add_to_cart_limit_preview');

/**
 * Send no-cache headers for the cart page
 *
 * WooCommerce already sends Cache-Control no-cache headers, but server-level caches
 * like SiteGround Dynamic Cache can bypass them. This adds a secondary layer including
 * the SiteGround-specific X-SG-No-Cache header and the WooCommerce cart/checkout/account
 * page exclusion header, ensuring the cart page is never served stale from cache.
 */
function nera_cart_no_cache_headers()
{
  if (function_exists('is_cart') && is_cart()) {
    nocache_headers();
    header('X-SG-No-Cache: 1');
  }
}
add_action('send_headers', 'nera_cart_no_cache_headers');

/**
 * Mask a username for public display in entry/ticket lists.
 * Shows roughly half the characters then 2–3 asterisks.
 * e.g. Adm1n → Adm**   Lewis → Lew**   NeraAccount → NeraAc***
 */
function nera_mask_username(string $username): string {
  $len = mb_strlen($username);
  if ($len <= 2) {
    return str_repeat('*', $len);
  }
  $visible   = (int) floor($len / 2) + 1;
  $asterisks = min($len - $visible, 3);
  return mb_substr($username, 0, $visible) . str_repeat('*', $asterisks);
}

/**
 * Populate Winners Page with Sample Data
 *
 * Temporary function to add sample winners data for testing.
 * Can be removed after populating real winner data.
 */
function nera_populate_sample_winners_data()
{
  // Find the Winners page
  $winners_page = get_posts([
    'post_type' => 'page',
    'meta_key' => '_wp_page_template',
    'meta_value' => 'page-templates/winners-template.php',
    'posts_per_page' => 1,
  ]);

  if (empty($winners_page)) {
    return [
      'success' => false,
      'message' => 'Winners page not found. Please create a page using the Winners template first.',
    ];
  }

  $page_id = $winners_page[0]->ID;

  // Sample winners data from screenshot
  $sample_winners = [
    [
      'name' => 'Donald Yeoman',
      'prize' => 'Target Omni Ultimate Home Dart Bundle',
      'date' => '2026-01-05',
      'quote' => "I can't believe I won! This is absolutely amazing, thank you so much!",
      'category' => 'live-draw',
    ],
    [
      'name' => 'Stephen Lamb',
      'prize' => '75" LG QNED EVO AI MiniLED 4K Smart TV',
      'date' => '2026-01-01',
      'quote' =>
        "What an incredible prize! I've always wanted a TV like this. Dreams do come true!",
      'category' => 'live-draw',
    ],
    [
      'name' => 'Stephanie Scott',
      'prize' => 'Free Entry - Bambu Lab P1S Combo',
      'date' => '2026-02-02',
      'quote' => 'Free entry and I actually won! This has made my entire year!',
      'category' => 'instant-win',
    ],
    [
      'name' => 'Marvin Chaplin',
      'prize' => 'Pokémon TCG Prismatic Evolutions Bundle',
      'date' => '2026-01-29',
      'quote' => 'My kids are going to be so excited! Best competition ever!',
      'category' => 'live-draw',
    ],
  ];

  // Update ACF fields
  if (function_exists('update_field')) {
    // Set hero section if empty
    if (!get_field('winners_heading', $page_id)) {
      update_field('winners_heading', 'Recent Winners', $page_id);
    }
    if (!get_field('winners_subheading', $page_id)) {
      update_field('winners_subheading', 'Our Lucky Winners', $page_id);
    }
    if (!get_field('winners_description', $page_id)) {
      update_field(
        'winners_description',
        'Congratulations to all our amazing winners! See who\'s been lucky recently and get inspired for your next entry.',
        $page_id,
      );
    }

    // Set display settings
    update_field('winners_per_page', 12, $page_id);
    update_field('winners_show_filters', 1, $page_id);
    update_field('winners_show_quotes', 1, $page_id);

    // Populate winners list
    update_field('winners_list', $sample_winners, $page_id);

    return [
      'success' => true,
      'message' => 'Sample winners data added successfully! You can now view the Winners page.',
      'page_id' => $page_id,
    ];
  } else {
    return [
      'success' => false,
      'message' =>
        'ACF Pro plugin is not active. Please ensure ACF Pro is installed and activated.',
    ];
  }
}

/**
 * Handle sample data population action
 */
function nera_handle_populate_sample_winners()
{
  // Check nonce and capabilities
  if (!isset($_GET['nera_populate_winners']) || !isset($_GET['_wpnonce'])) {
    return;
  }

  if (!wp_verify_nonce($_GET['_wpnonce'], 'nera_populate_winners_sample')) {
    wp_die('Security check failed');
  }

  if (!current_user_can('manage_options')) {
    wp_die('You do not have permission to perform this action');
  }

  $result = nera_populate_sample_winners_data();

  // Redirect with result message
  $redirect_url = admin_url('admin.php?page=nera-winners-sample');

  if ($result['success']) {
    $redirect_url = add_query_arg(
      [
        'nera_sample_success' => '1',
        'page_id' => $result['page_id'],
      ],
      admin_url('edit.php?post_type=page'),
    );
  } else {
    $redirect_url = add_query_arg(
      'nera_sample_error',
      urlencode($result['message']),
      admin_url('index.php'),
    );
  }

  wp_redirect($redirect_url);
  exit();
}
add_action('admin_init', 'nera_handle_populate_sample_winners');

/**
 * Display admin notice with button to populate sample winners
 */
function nera_sample_winners_admin_notice()
{
  // Only show to administrators
  if (!current_user_can('manage_options')) {
    return;
  }

  // Check if Winners page exists
  $winners_page = get_posts([
    'post_type' => 'page',
    'meta_key' => '_wp_page_template',
    'meta_value' => 'page-templates/winners-template.php',
    'posts_per_page' => 1,
  ]);

  if (empty($winners_page)) {
    return;
  }

  $page_id = $winners_page[0]->ID;
  $existing_winners = get_field('winners_list', $page_id);

  // Show success message
  if (isset($_GET['nera_sample_success'])) {

    $page_id = isset($_GET['page_id']) ? absint($_GET['page_id']) : 0;
    $view_url = $page_id ? get_permalink($page_id) : '';
    ?>
        <div class="notice notice-success is-dismissible">
            <p>
                <strong>Success!</strong> Sample winners data has been added to your Winners page.
                <?php if ($view_url): ?>
                    <a href="<?php echo esc_url(
                      $view_url,
                    ); ?>" target="_blank" class="button button-small" style="margin-left: 10px;">View Winners Page</a>
                <?php endif; ?>
            </p>
        </div>
        <?php return;
  }

  // Show error message
  if (isset($_GET['nera_sample_error'])) { ?>
        <div class="notice notice-error is-dismissible">
            <p><strong>Error:</strong> <?php echo esc_html(
              urldecode($_GET['nera_sample_error']),
            ); ?></p>
        </div>
        <?php return;}

  // Don't show populate button if winners already exist
  if (!empty($existing_winners) && is_array($existing_winners) && count($existing_winners) > 0) {
    return;
  }

  // Show populate button
  $populate_url = wp_nonce_url(
    add_query_arg('nera_populate_winners', '1', admin_url('admin.php')),
    'nera_populate_winners_sample',
  );
  ?>
    <div class="notice notice-info">
        <p>
            <strong>Winners Page Sample Data</strong><br>
            Your Winners page is empty. Would you like to add sample winner data for testing?
        </p>
        <p>
            <a href="<?php echo esc_url(
              $populate_url,
            ); ?>" class="button button-primary">Add Sample Winners Data</a>
            <a href="<?php echo esc_url(
              get_edit_post_link($page_id),
            ); ?>" class="button" style="margin-left: 10px;">Edit Winners Page</a>
        </p>
    </div>
    <?php
}
add_action('admin_notices', 'nera_sample_winners_admin_notice');

// ACE Footer Fields
require_once get_template_directory() . '/inc/acf/footer/acf-footer.php';

// ACF Listing Visibility Fields
require_once get_template_directory() . '/inc/acf/listing-visibility/acf-listing-visibility.php';

// This line disables all default WooCommerce stylesheets from loading on the frontend,
// allowing the theme to control all styling. To re-enable default WooCommerce CSS, remove this filter.
add_filter('woocommerce_enqueue_styles', '__return_empty_array');

// ACF Flexible Content — 'Add Component' live search filter (admin only)
add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }
    $file = get_template_directory() . '/assets/js/admin-page-components-search.js';
    if (!file_exists($file)) {
        return;
    }
    wp_enqueue_script(
        'nera-admin-fc-search',
        get_template_directory_uri() . '/assets/js/admin-page-components-search.js',
        [],
        filemtime($file),
        true
    );
});

// Product edit: fix Lottery Start/End (and other) datepicker position
add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== 'product') {
        return;
    }

    $css = get_template_directory() . '/assets/css/admin-product-datepicker.css';
    $js  = get_template_directory() . '/assets/js/admin-product-datepicker-fix.js';
    if (file_exists($css)) {
        wp_enqueue_style(
            'nera-admin-product-datepicker',
            get_template_directory_uri() . '/assets/css/admin-product-datepicker.css',
            [],
            (string) filemtime($css)
        );
    }
    if (!file_exists($js)) {
        return;
    }

    $deps = ['jquery', 'jquery-ui-datepicker'];
    if (wp_script_is('lty-enhanced', 'registered') || wp_script_is('lty-enhanced', 'enqueued')) {
        $deps[] = 'lty-enhanced';
    }
    if (wp_script_is('jquery-ui-timpicker-addon', 'registered') || wp_script_is('jquery-ui-timpicker-addon', 'enqueued')) {
        $deps[] = 'jquery-ui-timpicker-addon';
    }

    wp_enqueue_script(
        'nera-admin-product-datepicker-fix',
        get_template_directory_uri() . '/assets/js/admin-product-datepicker-fix.js',
        $deps,
        (string) filemtime($js),
        true
    );
}, 30);
