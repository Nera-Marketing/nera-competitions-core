<?php
/**
 * ACF WooCommerce Settings
 *
 * @package Nera_Competitions
 */

if (!defined('ABSPATH')) {
  exit();
}

if (function_exists('acf_add_options_page')) {
  if (!function_exists('acf_get_options_page') || !acf_get_options_page('theme-settings')) {
    acf_add_options_page([
      'page_title' => 'Theme Settings',
      'menu_title' => 'Theme Settings',
      'menu_slug' => 'theme-settings',
      'capability' => 'edit_posts',
      'redirect' => false,
    ]);
  }

  acf_add_options_sub_page([
    'page_title' => 'WooCommerce Settings',
    'menu_title' => 'WooCommerce',
    'parent_slug' => 'theme-settings',
  ]);
}

if (function_exists('acf_add_local_field_group')) {
  $woocommerce_fields = [
    [
      'key' => 'field_wc_quantity_selector_layout',
      'label' => 'Quantity Selector Layout',
      'name' => 'quantity_selector_layout',
      'type' => 'select',
      'instructions' =>
        'Site-wide default for choosing ticket quantity on the purchase card (auto-assign products only). Manual Browse & Choose products are unaffected. Products can override under Competition Settings.',
      'choices' => [
        'buttons' => 'Buttons (+ quick add)',
        'slider' => 'Slider',
      ],
      'default_value' => 'buttons',
      'ui' => 1,
      'wrapper' => [
        'width' => '50',
        'class' => '',
        'id' => '',
      ],
    ],
    [
      'key'          => 'field_wc_mobile_card_layout',
      'label'        => 'Mobile Purchase Card Layout',
      'name'         => 'mobile_card_layout',
      'type'         => 'select',
      'instructions' => 'Controls element order on mobile. "Details Above Image" shows the title, countdown and tickets sold above the gallery image on small screens. Desktop layout is unaffected. Products can override under Competition Settings.',
      'choices'      => [
        'default'       => 'Default (Image → Details)',
        'details_first' => 'Details Above Image (Mobile)',
      ],
      'default_value' => 'default',
      'ui'            => 1,
      'wrapper'       => [
        'width' => '50',
        'class' => '',
        'id'    => '',
      ],
    ],
    [
      'key'          => 'field_wc_product_grid_mobile_layout',
      'label'        => 'Mobile Grid Layout',
      'name'         => 'product_grid_mobile_layout',
      'type'         => 'select',
      'instructions' => 'Competitions per row on mobile, across every competition grid: All Competitions, Closed Prizes, Giveaway Entry List, the homepage competitions section, Related Competitions, and Cart Cross-sells. Desktop layout is unaffected.',
      'choices'      => [
        'feature'  => 'Feature (1 item per row)',
        'multiple' => 'Multiple (2 items per row)',
      ],
      'default_value' => 'feature',
      'ui'            => 1,
      'wrapper'       => [
        'width' => '50',
        'class' => '',
        'id'    => '',
      ],
    ],
    [
      'key' => 'field_add_to_cart_success_message',
      'label' => 'Add to Cart Success Message',
      'name' => 'add_to_cart_success_message',
      'type' => 'text',
      'instructions' => 'Message shown to customers after successfully adding tickets to the cart.',
      'required' => 0,
      'conditional_logic' => 0,
      'wrapper' => [
        'width' => '50',
        'class' => '',
        'id' => '',
      ],
      'default_value' => 'Tickets added to cart!',
      'placeholder' => 'Tickets added to cart!',
      'prepend' => '',
      'append' => '',
      'maxlength' => '',
    ],
    [
      'key' => 'field_wc_show_entry_list_tab',
      'label' => 'Show Entry List Tab',
      'name' => 'show_entry_list_tab',
      'type' => 'true_false',
      'instructions' => 'Site-wide default for the Entry List tab on competition product pages. Products can override under Competition Settings.',
      'default_value' => 1,
      'ui' => 1,
      'ui_on_text' => 'Visible',
      'ui_off_text' => 'Hidden',
    ],
    [
      'key' => 'field_wc_show_tickets_counter',
      'label' => 'Show Tickets Counter',
      'name' => 'show_tickets_counter',
      'type' => 'true_false',
      'instructions' => 'Sold-count line (“Tickets Sold”, X / Y). Hidden hides this line; Visible shows it. Where Hidden applies: the selected categories below, or every product if that list is empty. Visible shows the line again, including on selected categories.',
      'default_value' => 1,
      'ui' => 1,
      'ui_on_text' => 'Visible',
      'ui_off_text' => 'Hidden',
      'wrapper' => [
        'width' => '50',
      ],
    ],
    [
      'key' => 'field_wc_show_tickets_progress',
      'label' => 'Show Progress Bar',
      'name' => 'show_tickets_progress',
      'type' => 'true_false',
      'instructions' => 'Fill bar and percentage. Hidden hides this bar; Visible shows it. Where Hidden applies: the selected categories below, or every product if that list is empty. Visible shows the bar again, including on selected categories.',
      'default_value' => 1,
      'ui' => 1,
      'ui_on_text' => 'Visible',
      'ui_off_text' => 'Hidden',
      'wrapper' => [
        'width' => '50',
      ],
    ],
    [
      'key' => 'field_wc_hide_tickets_progress_categories',
      'label' => 'Hide Tickets Sold Progress on categories',
      'name' => 'hide_tickets_progress_categories',
      'type' => 'taxonomy',
      'instructions' => 'Works with the two toggles above. Empty + Hidden = hide Counter/Bar on every product. Empty + Visible = show on every product. Selected + Hidden = hide only those categories (and Remaining Tickets Hints). Selected + Visible = show again, including selected categories. Other products always show when the list is not empty. A ticket cap is still required. Per-product “show” cannot unhide a selected category while a toggle is Hidden.',
      'taxonomy' => 'product_cat',
      'field_type' => 'multi_select',
      'allow_null' => 1,
      'add_term' => 0,
      'save_terms' => 0,
      'load_terms' => 0,
      'return_format' => 'id',
      'multiple' => 1,
      'ui' => 1,
    ],
    [
      'key' => 'field_wc_single_left_col_span',
      'label' => 'Single product — left column span (of 12)',
      'name' => 'single_left_col_span',
      'type' => 'number',
      'instructions' =>
        'Width of the gallery (left) column on a 12-column grid for single competition pages. Left + right should total 12 or less. Default: 7.',
      'min' => 1,
      'max' => 11,
      'default_value' => 7,
      'placeholder' => '7',
      'wrapper' => [
        'width' => '50',
        'class' => '',
        'id' => '',
      ],
    ],
    [
      'key' => 'field_wc_single_right_col_span',
      'label' => 'Single product — right column span (of 12)',
      'name' => 'single_right_col_span',
      'type' => 'number',
      'instructions' =>
        'Width of the purchase card (right) column on a 12-column grid. Set higher than the left span to make the right side wider. Default: 5.',
      'min' => 1,
      'max' => 11,
      'default_value' => 5,
      'placeholder' => '5',
      'wrapper' => [
        'width' => '50',
        'class' => '',
        'id' => '',
      ],
    ],
    [
      'key' => 'field_wc_single_image_aspect_ratio',
      'label' => 'Single product — featured image aspect ratio',
      'name' => 'single_image_aspect_ratio',
      'type' => 'text',
      'instructions' =>
        'CSS aspect-ratio value for the main gallery image. Leave empty for the default 4/3. Examples: 4/5, 16/9, 1.25.',
      'required' => 0,
      'placeholder' => '4/3',
      'wrapper' => [
        'width' => '50',
        'class' => '',
        'id' => '',
      ],
    ],
    [
      'key' => 'field_wc_single_image_max_height',
      'label' => 'Single product — featured image max height',
      'name' => 'single_image_max_height',
      'type' => 'text',
      'instructions' =>
        'Caps the gallery image height so the left column stays compact (keeps the buy controls above the fold). CSS length: e.g. 70vh, 520px. Defaults to 70vh; type "none" to disable the cap.',
      'required' => 0,
      'default_value' => '70vh',
      'placeholder' => '70vh',
      'wrapper' => [
        'width' => '50',
        'class' => '',
        'id' => '',
      ],
    ],

    [
      'key' => 'field_wc_single_lightbox_zoom',
      'label' => 'Single product — enlarged image: tap/click to zoom',
      'name' => 'single_lightbox_zoom',
      'type' => 'select',
      'instructions' =>
        'Controls the zoom in the enlarged (lightbox) view. "Desktop only" shows the whole image on phones and tablets (the visitor can still pinch-zoom); "Off" never zooms.',
      'choices' => [
        'all' => 'All devices (default)',
        'desktop' => 'Desktop only',
        'off' => 'Off',
      ],
      'default_value' => 'all',
      'ui' => 0,
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],
    [
      'key' => 'field_wc_single_lightbox_zoom_level',
      'label' => 'Single product — enlarged image: zoom level',
      'name' => 'single_lightbox_zoom_level',
      'type' => 'number',
      'instructions' => 'How much the enlarged image magnifies when zoom is on. Between 1.5 and 4. Default: 2.',
      'min' => 1.5,
      'max' => 4,
      'step' => 0.1,
      'default_value' => 2,
      'placeholder' => '2',
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],
    [
      'key' => 'field_wc_single_thumb_aspect_ratio',
      'label' => 'Single product — thumbnail aspect ratio',
      'name' => 'single_thumb_aspect_ratio',
      'type' => 'text',
      'instructions' => 'CSS aspect-ratio value for the gallery thumbnails. Leave empty for square (1/1). Examples: 4/3, 4/5.',
      'required' => 0,
      'placeholder' => '1/1',
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],
    [
      'key' => 'field_wc_single_thumb_fit',
      'label' => 'Single product — thumbnail image fit',
      'name' => 'single_thumb_fit',
      'type' => 'select',
      'instructions' => '"Crop to fill" trims the image to the thumbnail shape; "Show whole image" never cuts anything off.',
      'choices' => [
        'cover' => 'Crop to fill (default)',
        'contain' => 'Show whole image',
      ],
      'default_value' => 'cover',
      'ui' => 0,
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],

    // ── Product Components ──────────────────────────────────────────────────
    // Site-wide switch for the "Add Component" area on lottery product edit
    // screens (see inc/acf/product-components/acf-product-components.php) and
    // its matching display block on the product page, just above the Related
    // Competitions section. Off by default — same reasoning as the Add-ons
    // Bundles switch below: flipping it off must not touch anything already
    // saved, only whether the admin UI and the frontend block appear at all.
    [
      'key' => 'field_wc_enable_product_components',
      'label' => 'Enable Product Page Components',
      'name' => 'enable_product_components',
      'type' => 'true_false',
      'instructions' =>
        'Lets admins add page-style components (FAQ, Testimonials, Promo Banner, etc.) to individual lottery product pages, shown just above Related Competitions. Off hides the "Add Component" area in the product editor and the display block on the frontend — saved component data is kept either way.',
      'default_value' => 0,
      'ui' => 1,
      'ui_on_text' => 'Enabled',
      'ui_off_text' => 'Disabled',
    ],

    // ── Store behaviour ────────────────────────────────────────────────────
    // Moved here from WooCommerce → Settings → General (ADR 0009 / 0010). Never read these
    // directly — nera_basket_hold_minutes() and nera_show_giveaway_buyer_emails() own the
    // resolution, including the fallback to the pre-move option rows. Each field carries its
    // own full context because this group is a mixed bag and its title explains neither.
    [
      'key' => 'field_nera_basket_hold_minutes',
      'label' => 'Basket Hold (minutes)',
      'name' => 'nera_basket_hold_minutes',
      'type' => 'number',
      'instructions' =>
        'How long picked ticket numbers stay reserved in the cart before that line is removed (1–30). Only applies to Competitions where Ticket Generation Type is “User Chooses the Ticket” — automatic ticket Competitions are not timed. Set to 0 to disable Basket Hold entirely: no reserve, no countdown, no auto-remove. Default 5.',
      'required' => 0,
      'min' => 0,
      'max' => 30,
      'step' => 1,
      'default_value' => 5,
      'placeholder' => '5',
      'append' => '',
      'wrapper' => [
        'width' => '',
        'class' => 'nera-acf-field--compact-minutes',
        'id' => '',
      ],
    ],
    [
      'key' => 'field_nera_show_giveaway_buyer_emails',
      'label' => 'Show buyer emails on Giveaway lists',
      'name' => 'nera_show_giveaway_buyer_emails',
      'type' => 'true_false',
      'instructions' =>
        'Whether buyer email addresses appear beside usernames on the Giveaway → View screen (Tickets, Winners, and Instant Win Prizes). Show = the email appears next to the username. Hide = it is removed from those lists (default). Does not change Export CSV, order links, or the billing-name tooltip.',
      'required' => 0,
      'ui' => 1,
      'ui_on_text' => 'Show',
      'ui_off_text' => 'Hide',
      'default_value' => 0,
      'wrapper' => [
        'width' => '',
        'class' => 'nera-acf-field--toggle',
        'id' => '',
      ],
    ],
    [
      'key' => 'field_nera_wallet_refund_guard',
      'label' => 'Wallet refund guard',
      'name' => 'nera_wallet_refund_guard',
      'type' => 'true_false',
      'instructions' =>
        'Stops wallet credit being returned twice when an order whose wallet part was already refunded to the wallet is later cancelled or fails. Off: the full wallet part is returned, as before.',
      'required' => 0,
      'ui' => 1,
      'ui_on_text' => 'On',
      'ui_off_text' => 'Off',
      'default_value' => 0,
      'wrapper' => [
        'width' => '',
        'class' => 'nera-acf-field--toggle',
        'id' => '',
      ],
    ],
    [
      'key' => 'field_nera_show_instant_win_winner_fullname',
      'label' => 'Show Instant Win Prize Winner Fullname',
      'name' => 'nera_show_instant_win_winner_fullname',
      'type' => 'true_false',
      'instructions' =>
        'What name appears on the public Instant Win prize winner cards (the “Won by” tiles). Show = the winner’s First Name and Last Name. Hide = the username, as today (default).',
      'required' => 0,
      'ui' => 1,
      'ui_on_text' => 'Show',
      'ui_off_text' => 'Hide',
      'default_value' => 0,
      'wrapper' => [
        'width' => '',
        'class' => 'nera-acf-field--toggle',
        'id' => '',
      ],
    ],
    [
      'key' => 'field_nera_show_automatic_winner_card_first_initial',
      'label' => 'Show first name on winner cards and ticket logs',
      'name' => 'nera_show_automatic_winner_card_first_initial',
      'type' => 'true_false',
      'instructions' =>
        'What name appears on automatic winner cards, public ticket logs, and the winners table in the Entry List popup. Show = the person’s first name and the first letter of their surname (Henry B.). Hide = the username, as today (default).',
      'required' => 0,
      'ui' => 1,
      'ui_on_text' => 'Show',
      'ui_off_text' => 'Hide',
      'default_value' => 0,
      'wrapper' => [
        'width' => '',
        'class' => 'nera-acf-field--toggle',
        'id' => '',
      ],
    ],

    // ── How this draw is run ───────────────────────────────────────────────
    // Read through nera_show_draw_run() and nera_get_draw_run_content(). Rendered by child
    // themes that output the section; empty text fields fall back to the child's own copy.
    [
      'key' => 'field_wc_draw_run_accordion',
      'label' => 'How This Draw Is Run',
      'name' => '',
      'type' => 'accordion',
      'placement' => 'top',
      'open' => 0,
      'multi_expand' => 0,
      'endpoint' => 0,
    ],
    [
      'key' => 'field_wc_show_draw_run',
      'label' => 'Show "How this draw is run"',
      'name' => 'show_draw_run',
      'type' => 'true_false',
      'instructions' => 'Site-wide default for the "How this draw is run" cards on competition product pages. Products can override under Competition Settings → Content.',
      'default_value' => 1,
      'ui' => 1,
      'ui_on_text' => 'Visible',
      'ui_off_text' => 'Hidden',
    ],
    [
      'key' => 'field_wc_draw_run_kicker',
      'label' => 'Kicker',
      'name' => 'draw_run_kicker',
      'type' => 'text',
      'instructions' => 'Small line above the heading. Leave empty to use the theme default.',
      'placeholder' => 'Nothing happens off camera',
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],
    [
      'key' => 'field_wc_draw_run_title',
      'label' => 'Heading',
      'name' => 'draw_run_title',
      'type' => 'text',
      'instructions' => 'Leave empty to use the theme default.',
      'placeholder' => 'How this draw is run',
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],
    [
      'key' => 'field_wc_draw_run_cards',
      'label' => 'Cards',
      'name' => 'draw_run_cards',
      'type' => 'repeater',
      'instructions' => 'Leave empty to use the theme default cards. Type {closing_date} in a Value to show the product\'s closing date.',
      'layout' => 'block',
      'button_label' => 'Add Card',
      'sub_fields' => [
        [
          'key' => 'field_wc_draw_run_card_label',
          'label' => 'Label',
          'name' => 'label',
          'type' => 'text',
          'placeholder' => 'Closing',
          'wrapper' => ['width' => '30', 'class' => '', 'id' => ''],
        ],
        [
          'key' => 'field_wc_draw_run_card_value',
          'label' => 'Value',
          'name' => 'value',
          'type' => 'text',
          'placeholder' => '{closing_date}',
          'wrapper' => ['width' => '70', 'class' => '', 'id' => ''],
        ],
        [
          'key' => 'field_wc_draw_run_card_text',
          'label' => 'Text',
          'name' => 'text',
          'type' => 'textarea',
          'rows' => 2,
          'new_lines' => '',
        ],
      ],
    ],

    // ── Empty basket badges ────────────────────────────────────────────────
    // Read through nera_cart_empty_badges(); rendered by template-parts/cart/cart-empty.php.
    [
      'key' => 'field_wc_cart_empty_badges_accordion',
      'label' => 'Empty Basket Badges',
      'name' => '',
      'type' => 'accordion',
      'placement' => 'top',
      'open' => 0,
      'multi_expand' => 0,
      'endpoint' => 0,
    ],
    [
      'key' => 'field_wc_cart_empty_badges_show',
      'label' => 'Show badges',
      'name' => 'cart_empty_badges_show',
      'type' => 'true_false',
      'instructions' => 'Badges under the empty basket message.',
      'default_value' => 1,
      'ui' => 1,
      'ui_on_text' => 'Visible',
      'ui_off_text' => 'Hidden',
    ],
    [
      'key' => 'field_wc_cart_empty_badges',
      'label' => 'Badges',
      'name' => 'cart_empty_badges',
      'type' => 'repeater',
      'instructions' => 'Leave empty to show the default badges. Turn off Show badges to hide them.',
      'layout' => 'table',
      'button_label' => 'Add Badge',
      'sub_fields' => [
        [
          'key' => 'field_wc_cart_empty_badges_icon',
          'label' => 'Icon',
          'name' => 'icon',
          'type' => 'text',
          'instructions' => 'Material Symbols icon name.',
          'placeholder' => 'verified_user',
          'wrapper' => ['width' => '20', 'class' => '', 'id' => ''],
        ],
        [
          'key' => 'field_wc_cart_empty_badges_title',
          'label' => 'Title',
          'name' => 'title',
          'type' => 'text',
          'placeholder' => 'Guaranteed Draws',
          'wrapper' => ['width' => '35', 'class' => '', 'id' => ''],
        ],
        [
          'key' => 'field_wc_cart_empty_badges_text',
          'label' => 'Text',
          'name' => 'text',
          'type' => 'text',
          'placeholder' => 'Regardless of sell out',
          'wrapper' => ['width' => '45', 'class' => '', 'id' => ''],
        ],
      ],
    ],

    // ── My Account hero ────────────────────────────────────────────────────
    // Read through nera_account_hero_copy(); shown above the logged-out login / register forms.
    [
      'key' => 'field_wc_account_hero_accordion',
      'label' => 'My Account',
      'name' => '',
      'type' => 'accordion',
      'placement' => 'top',
      'open' => 0,
      'multi_expand' => 0,
      'endpoint' => 0,
    ],
    [
      'key' => 'field_wc_account_login_title',
      'label' => 'Login title',
      'name' => 'account_login_title',
      'type' => 'text',
      'instructions' => 'Hero title on the Login tab. Leave empty to hide.',
      'default_value' => 'Welcome Back',
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],
    [
      'key' => 'field_wc_account_login_description',
      'label' => 'Login description',
      'name' => 'account_login_description',
      'type' => 'text',
      'instructions' => 'Hero description on the Login tab. Leave empty to hide.',
      'default_value' => 'Log in to your account to continue',
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],
    [
      'key' => 'field_wc_account_register_title',
      'label' => 'Register title',
      'name' => 'account_register_title',
      'type' => 'text',
      'instructions' => 'Hero title on the Register tab. Leave empty to hide.',
      'default_value' => 'Create Account',
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],
    [
      'key' => 'field_wc_account_register_description',
      'label' => 'Register description',
      'name' => 'account_register_description',
      'type' => 'text',
      'instructions' => 'Hero description on the Register tab. Leave empty to hide.',
      'default_value' => 'Join us and start entering competitions today',
      'wrapper' => ['width' => '50', 'class' => '', 'id' => ''],
    ],
  ];

  // "Add-ons Bundles": site switch and the Catalog of Safety items and Add-on options.
  // Sits above "Spin To Win" (inc/prize-addons-settings.php).
  if (function_exists('nera_prize_addons_settings_fields')) {
    $woocommerce_fields = array_merge($woocommerce_fields, nera_prize_addons_settings_fields());
  }

  // "Entry cap per person": percentage cap switch and site-wide default (inc/percentage-entry-cap.php).
  if (function_exists('nera_pct_cap_settings_fields')) {
    $woocommerce_fields = array_merge($woocommerce_fields, nera_pct_cap_settings_fields());
  }

  // "Header wallet balance" switch (inc/wallet-balance.php). A plain top-level toggle (no
  // accordion of its own), placed right after the winner name option, above the accordions.
  if (function_exists('nera_wallet_balance_settings_fields')) {
    $wallet_pos = count($woocommerce_fields);
    foreach ($woocommerce_fields as $i => $wc_field) {
      if (($wc_field['key'] ?? '') === 'field_nera_show_automatic_winner_card_first_initial') {
        $wallet_pos = $i + 1;
        break;
      }
    }
    array_splice($woocommerce_fields, $wallet_pos, 0, nera_wallet_balance_settings_fields());
  }

  // "Auto end date": switch and number of days between start and end (inc/auto-end-date.php).
  if (function_exists('nera_auto_end_settings_fields')) {
    $woocommerce_fields = array_merge($woocommerce_fields, nera_auto_end_settings_fields());
  }

  // "Postal entries" (switch and the three emails) now live on Theme Settings > Postal Entry
  // (inc/acf/postal-entry/acf-postal-entry.php).

  if (class_exists('Nera_STW_ACF_Copy_Settings')) {
    $woocommerce_fields = array_merge(
      $woocommerce_fields,
      Nera_STW_ACF_Copy_Settings::get_woocommerce_accordion_fields(),
    );
  }

  acf_add_local_field_group([
    'key' => 'group_neracompetitions_woocommerce',
    'title' => 'WooCommerce Settings',
    'fields' => $woocommerce_fields,
    'location' => [
      [
        [
          'param' => 'options_page',
          'operator' => '==',
          'value' => 'acf-options-woocommerce',
        ],
      ],
    ],
    'menu_order' => 0,
    'position' => 'normal',
    'style' => 'default',
    'label_placement' => 'top',
    'instruction_placement' => 'label',
    'hide_on_screen' => '',
    'active' => true,
    'description' => '',
  ]);
}
