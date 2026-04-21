<?php
/**
 * Plugin Name: Shipping Subtotal Cost
 * Plugin URI:  https://www.menslaveai.com/
 * Description: Displays per-product fixed shipping subtotals in cart and checkout with separate customizable styles (now with responsive settings).
 * Version:     2.0.2
 * Author:      PeterGPT
 * Author URI:  https://www.menslaveai.com/
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Admin assets: color picker + inline styles + JS for tabs and responsive controls.
 */
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( $hook !== 'toplevel_page_shipping-subtotal-manual' ) return;

    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_script( 'wp-color-picker' );

    // Basic admin layout styles
    wp_add_inline_style( 'wp-color-picker', "
      #ssc-tabs { margin-top: 1em; }
      #ssc-tabs-nav { list-style:none; padding:0; display:flex; border-bottom:1px solid #ccc; }
      #ssc-tabs-nav li { margin-right: 1em; }
      #ssc-tabs-nav li a { text-decoration:none; padding:0.5em; display:block; }
      #ssc-tabs-nav li.active a { font-weight:bold; border-bottom:2px solid #007cba; }
      .ssc-tab { display:none; padding-top:1em; }
      .ssc-tab.active { display:block; }
      .ssc-style-columns { width:100%;max-width:780px;display:flex;gap:0.5em; }
      .ssc-style-col { width:33%;vertical-align:top;border-right:1px solid #ddd;padding-right:2em; }
      .ssc-style-col:last-child { border-right:none;padding-right:0;padding-left:2em;}
      .ssc-style-col table { width:100%; }
      .ssc-style-col strong { font-size:1.05em; }
      .ssc-style-col td { vertical-align: middle;}
      .wp-color-result.disabled { pointer-events: none; opacity: 0.5; cursor: not-allowed; }
    ");

    // Admin JS logic
    wp_add_inline_script( 'wp-color-picker', "
      jQuery(function($){
        $('.ssc-color-field').wpColorPicker();

        function syncMobileColorButton(prefix) {
          var desktopInput = $('#ssc_settings_' + prefix + '_color_desktop');
          var mobileInput  = $('#ssc_settings_' + prefix + '_color_mobile');
          var mobilePickerBtn = mobileInput.closest('.wp-picker-container').find('.wp-color-result');
          var useDef = $('#use_default_' + prefix + '_color');

          if (useDef.is(':checked')) {
            var desktopColor = desktopInput
              .closest('.wp-picker-container')
              .find('.wp-color-result')
              .css('background-color');

            if (desktopColor && desktopColor.indexOf('rgb') === 0) {
              function rgb2hex(rgb) {
                var rgbArr = rgb.match(/\\d+/g);
                return (
                  '#' +
                  ((1 << 24) + (parseInt(rgbArr[0]) << 16) + (parseInt(rgbArr[1]) << 8) + parseInt(rgbArr[2]))
                    .toString(16)
                    .slice(1)
                    .toUpperCase()
                );
              }
              desktopColor = rgb2hex(desktopColor);
            }

            mobilePickerBtn.attr('style', 'background-color: ' + desktopColor + ' !important');
          }
        }

        $('.ssc-color-field').on('change input wpcolorpicker_change irischange', function() {
          var id = $(this).attr('id');
          var matches = id.match(/^ssc_settings_(.+)_color_desktop$/);
          if (matches) {
            var prefix = matches[1];
            var use_def = $('#use_default_' + prefix + '_color');
            if (use_def.is(':checked')) {
              $('#ssc_settings_' + prefix + '_color_mobile')
                .closest('.wp-picker-container')
                .find('.wp-color-result')
                .attr('style', 'background-color: ' + $(this).val() + ' !important');
              syncMobileColorButton(prefix);
            }
          }
        });

        $('[id^=use_default_][id$=_color]').on('change', function() {
          var prefix = $(this).attr('id').replace('use_default_','').replace('_color','');
          syncMobileColorButton(prefix);
        });

        ['cart_price', 'checkout_product_name', 'checkout_product_options', 'checkout_price'].forEach(function(prefix) {
          syncMobileColorButton(prefix);
        });

        // Tabs
        $('#ssc-tabs-nav a').on('click', function(e){
          e.preventDefault();
          var target = $(this).attr('href');
          $('#ssc-tabs-nav li').removeClass('active');
          $(this).parent().addClass('active');
          $('.ssc-tab').removeClass('active');
          $(target).addClass('active');
        });
        $('#ssc-tabs-nav li:first').addClass('active');
        $('.ssc-tab:first').addClass('active');

        // Show/hide style rows based on enable
        function toggleFields(prefix){
          var val_desk = $('#ssc_settings_enable_' + prefix + '_desktop').val();
          var val_mob = $('#ssc_settings_enable_' + prefix + '_mobile').val();
          var show = (val_desk === '1' || val_mob === '1');
          if(show){
            $('tr.ssc-' + prefix + '-style').show();
          } else {
            $('tr.ssc-' + prefix + '-style').hide();
          }
        }
        toggleFields('cart');
        toggleFields('checkout');
        $('[id^=ssc_settings_enable_cart_], [id^=ssc_settings_enable_checkout_]').on('change', function(){
          var prefix = this.id.includes('cart') ? 'cart' : 'checkout';
          toggleFields(prefix);
        });

        $('.ssc-font-family-select').on('change', function() {
          var customInput = $(this).data('custom-input');
          if ($(this).val() === 'custom') {
            $(customInput).show();
          } else {
            $(customInput).hide();
          }
        }).trigger('change');

        function syncMobileToDesktop(prefix, type) {
          var desk = $('#ssc_settings_' + prefix + '_desktop');
          var mob = $('#ssc_settings_' + prefix + '_mobile');
          var use_def = $('#use_default_' + prefix);
          if (use_def.is(':checked')) {
            if (type === 'select' || type === 'number') {
              mob.val(desk.val());
            } else if (type === 'checkbox') {
              mob.prop('checked', desk.prop('checked'));
            }
            mob.prop('disabled', true);
          } else {
            mob.prop('disabled', false);
          }
        }

        syncMobileToDesktop('enable_cart', 'select');
        syncMobileToDesktop('enable_checkout', 'select');
        syncMobileToDesktop('checkout_product_name_char_limit', 'number');
        syncMobileToDesktop('checkout_show_product_options', 'checkbox');
        syncMobileToDesktop('checkout_product_options_char_limit', 'number');

        $('[id^=use_default_enable_cart], [id^=use_default_enable_checkout], [id^=use_default_checkout_product_name_char_limit], [id^=use_default_checkout_show_product_options], [id^=use_default_checkout_product_options_char_limit]').on('change', function(){
          var id = $(this).attr('id');
          var prefix = id.replace('use_default_', '');
          var type = '';
          if (prefix === 'enable_cart' || prefix === 'enable_checkout') type = 'select';
          else if (prefix === 'checkout_product_name_char_limit' || prefix === 'checkout_product_options_char_limit') type = 'number';
          else if (prefix === 'checkout_show_product_options') type = 'checkbox';
          syncMobileToDesktop(prefix, type);
        });

        $('[id$=_desktop]').on('change', function(){
          var id = $(this).attr('id');
          if (id.includes('_font_')) return;
          var prefix = id.replace('_desktop', '').replace('ssc_settings_', '');
          var type = '';
          if (prefix === 'enable_cart' || prefix === 'enable_checkout') type = 'select';
          else if (prefix === 'checkout_product_name_char_limit' || prefix === 'checkout_product_options_char_limit') type = 'number';
          else if (prefix === 'checkout_show_product_options') type = 'checkbox';
          var use_def = $('#use_default_' + prefix);
          if (use_def.is(':checked')) {
            var mob = $('#ssc_settings_' + prefix + '_mobile');
            if (type === 'select' || type === 'number') {
              mob.val($(this).val());
            } else if (type === 'checkbox') {
              mob.prop('checked', $(this).prop('checked'));
            }
          }
        });

        var perFieldPrefixes = ['cart_price', 'checkout_product_name', 'checkout_product_options', 'checkout_price'];
        perFieldPrefixes.forEach(function(prefix) {
          var fields = ['color', 'font_family', 'font_size', 'font_weight', 'font_style', 'line_height', 'text_decoration'];
          fields.forEach(function(key) {
            var use_def_id = 'use_default_' + prefix + '_' + key;
            var desk_id = 'ssc_settings_' + prefix + '_' + key + '_desktop';
            var mob_id = 'ssc_settings_' + prefix + '_' + key + '_mobile';
            var use_def = $('#' + use_def_id);
            if (use_def.length) {
              syncField(prefix, key);
              use_def.on('change', function() { syncField(prefix, key); });
              $('#' + desk_id).on('change', function() {
                if (use_def.is(':checked')) {
                  $('#' + mob_id).val($(this).val());
                  if (key === 'font_family') {
                    $('#' + mob_id).trigger('change');
                  }
                  if (key === 'color') {
                    syncMobileColorButton(prefix);
                  }
                }
              });
              if (key === 'font_family') {
                var desk_custom_id = prefix + '_font_family_desktop_custom';
                var mob_custom_id = prefix + '_font_family_mobile_custom';
                $('#' + desk_custom_id).on('change', function() {
                  if (use_def.is(':checked')) {
                    $('#' + mob_custom_id).val($(this).val());
                  }
                });
              }
            }
          });
        });

        function syncField(prefix, key) {
          var use_def = $('#use_default_' + prefix + '_' + key);
          var desk = $('#ssc_settings_' + prefix + '_' + key + '_desktop');
          var mob = $('#ssc_settings_' + prefix + '_' + key + '_mobile');
          if (use_def.is(':checked')) {
            mob.val(desk.val());
            if (key === 'font_family') {
              mob.trigger('change');
              var desk_custom = $('#' + prefix + '_font_family_desktop_custom').val();
              $('#' + prefix + '_font_family_mobile_custom').val(desk_custom);
            }
            mob.prop('disabled', true);
            if (key === 'font_family') {
              $('#' + prefix + '_font_family_mobile_custom').prop('disabled', true);
            }
            if (key === 'color') {
              mob.closest('.wp-picker-container').find('.wp-color-result').addClass('disabled').css('pointer-events', 'none');
              mob.siblings('.wp-color-picker').prop('disabled', true);
              syncMobileColorButton(prefix);
            }
          } else {
            mob.prop('disabled', false);
            if (key === 'font_family') {
              $('#' + prefix + '_font_family_mobile_custom').prop('disabled', false);
            }
            if (key === 'color') {
              mob.closest('.wp-picker-container').find('.wp-color-result').removeClass('disabled').css('pointer-events', 'auto');
              mob.siblings('.wp-color-picker').prop('disabled', false);
            }
          }
        }
      });
    ");
});

/**
 * Admin menu page.
 */
add_action( 'admin_menu', function() {
    add_menu_page(
        'Shipping Subtotals',
        'Shipping Subtotals',
        'manage_woocommerce',
        'shipping-subtotal-manual',
        'ssc_admin_manual_page',
        'dashicons-money-alt',
        56
    );
});

/**
 * Register settings and fields.
 */
add_action( 'admin_init', function() {
    register_setting( 'ssc_settings_group', 'ssc_settings' );

    // CART settings section
    add_settings_section(
        'ssc_cart_section',
        'Cart Page Settings',
        '__return_false',
        'shipping-subtotal-manual'
    );

    add_settings_field(
        'enable_cart',
        'Enable on Cart Page',
        function() {
            $opts     = get_option( 'ssc_settings', [] );
            $val_desk = $opts['enable_cart_desktop'] ?? '1';
            $val_mob  = $opts['enable_cart_mobile'] ?? '1';
            $use_def  = $opts['use_default_enable_cart'] ?? 1;

            echo '<div class="ssc-style-columns">';
            echo '<div class="ssc-style-col"><strong>Desktop</strong><br>';
            echo '<select id="ssc_settings_enable_cart_desktop" name="ssc_settings[enable_cart_desktop]">';
            echo '<option value="1" ' . selected( $val_desk, '1', false ) . '>On</option>';
            echo '<option value="0" ' . selected( $val_desk, '0', false ) . '>Off</option>';
            echo '</select></div>';

            echo '<div class="ssc-style-col"><strong>Mobile</strong><br>';
            echo '<select id="ssc_settings_enable_cart_mobile" name="ssc_settings[enable_cart_mobile]">';
            echo '<option value="1" ' . selected( $val_mob, '1', false ) . '>On</option>';
            echo '<option value="0" ' . selected( $val_mob, '0', false ) . '>Off</option>';
            echo '</select></div>';

            echo '<div class="ssc-style-col"><strong>Default (same as desktop)</strong><br>';
            echo '<label><input type="checkbox" id="use_default_enable_cart" name="ssc_settings[use_default_enable_cart]" value="1" ' . checked( 1, $use_def, false ) . '></label>';
            echo '</div></div>';
            echo '<p class="description">Show shipping subtotals on cart page</p>';
        },
        'shipping-subtotal-manual',
        'ssc_cart_section'
    );

    add_settings_field(
        'mobile_breakpoint',
        'Mobile Breakpoint (px)',
        function() {
            $opts = get_option( 'ssc_settings', [] );
            $val  = intval( $opts['mobile_breakpoint'] ?? 768 );
            echo '<input type="number" min="300" max="1920" name="ssc_settings[mobile_breakpoint]" value="' . esc_attr( $val ) . '" style="width:90px;" />';
            echo '<p class="description">Screen width at or below this value is considered mobile (default: 768px)</p>';
        },
        'shipping-subtotal-manual',
        'ssc_cart_section'
    );

    ssc_register_font_group( 'shipping-subtotal-manual', 'ssc_cart_section', 'cart_price', 'Price (Cart)' );

    // CHECKOUT settings section
    add_settings_section(
        'ssc_checkout_section',
        'Checkout Page Settings',
        '__return_false',
        'shipping-subtotal-manual'
    );

    add_settings_field(
        'checkout_mobile_breakpoint',
        'Mobile Breakpoint (px)',
        function() {
            $opts = get_option( 'ssc_settings', [] );
            $val  = intval( $opts['checkout_mobile_breakpoint'] ?? 768 );
            echo '<input type="number" min="300" max="1920" name="ssc_settings[checkout_mobile_breakpoint]" value="' . esc_attr( $val ) . '" style="width:90px;" />';
            echo '<p class="description">Screen width at or below this value is considered mobile (default: 768px)</p>';
        },
        'shipping-subtotal-manual',
        'ssc_checkout_section'
    );

    add_settings_field(
        'enable_checkout',
        'Enable on Checkout Page',
        function() {
            $opts     = get_option( 'ssc_settings', [] );
            $val_desk = $opts['enable_checkout_desktop'] ?? '1';
            $val_mob  = $opts['enable_checkout_mobile'] ?? '1';
            $use_def  = $opts['use_default_enable_checkout'] ?? 1;

            echo '<div class="ssc-style-columns">';
            echo '<div class="ssc-style-col"><strong>Desktop</strong><br>';
            echo '<select id="ssc_settings_enable_checkout_desktop" name="ssc_settings[enable_checkout_desktop]">';
            echo '<option value="1" ' . selected( $val_desk, '1', false ) . '>On</option>';
            echo '<option value="0" ' . selected( $val_desk, '0', false ) . '>Off</option>';
            echo '</select></div>';

            echo '<div class="ssc-style-col"><strong>Mobile</strong><br>';
            echo '<select id="ssc_settings_enable_checkout_mobile" name="ssc_settings[enable_checkout_mobile]">';
            echo '<option value="1" ' . selected( $val_mob, '1', false ) . '>On</option>';
            echo '<option value="0" ' . selected( $val_mob, '0', false ) . '>Off</option>';
            echo '</select></div>';

            echo '<div class="ssc-style-col"><strong>Default (same as desktop)</strong><br>';
            echo '<label><input type="checkbox" id="use_default_enable_checkout" name="ssc_settings[use_default_enable_checkout]" value="1" ' . checked( 1, $use_def, false ) . '></label>';
            echo '</div></div>';
            echo '<p class="description">Show shipping subtotals on checkout page</p>';
        },
        'shipping-subtotal-manual',
        'ssc_checkout_section'
    );

    add_settings_field(
        'checkout_product_name_char_limit',
        'Product Name Character Limit',
        function() {
            $opts     = get_option( 'ssc_settings', [] );
            $val_desk = intval( $opts['checkout_product_name_char_limit_desktop'] ?? 20 );
            $val_mob  = intval( $opts['checkout_product_name_char_limit_mobile'] ?? 20 );
            $use_def  = $opts['use_default_checkout_product_name_char_limit'] ?? 1;

            echo '<div class="ssc-style-columns">';
            echo '<div class="ssc-style-col"><strong>Desktop</strong><br>';
            echo '<input type="number" id="ssc_settings_checkout_product_name_char_limit_desktop" name="ssc_settings[checkout_product_name_char_limit_desktop]" value="' . esc_attr( $val_desk ) . '" min="1" max="100" />';
            echo '</div>';

            echo '<div class="ssc-style-col"><strong>Mobile</strong><br>';
            echo '<input type="number" id="ssc_settings_checkout_product_name_char_limit_mobile" name="ssc_settings[checkout_product_name_char_limit_mobile]" value="' . esc_attr( $val_mob ) . '" min="1" max="100" />';
            echo '</div>';

            echo '<div class="ssc-style-col"><strong>Default (same as desktop)</strong><br>';
            echo '<label><input type="checkbox" id="use_default_checkout_product_name_char_limit" name="ssc_settings[use_default_checkout_product_name_char_limit]" value="1" ' . checked( 1, $use_def, false ) . '></label>';
            echo '</div></div>';
            echo '<p class="description">Max characters before truncating product names</p>';
        },
        'shipping-subtotal-manual',
        'ssc_checkout_section',
        [ 'class' => 'ssc-checkout-style' ]
    );

    ssc_register_font_group( 'shipping-subtotal-manual', 'ssc_checkout_section', 'checkout_product_name', 'Product Name (Checkout)' );

    add_settings_field(
        'checkout_show_product_options',
        'Show Product Options',
        function() {
            $opts     = get_option( 'ssc_settings', [] );
            $val_desk = $opts['checkout_show_product_options_desktop'] ?? 1;
            $val_mob  = $opts['checkout_show_product_options_mobile'] ?? 1;
            $use_def  = $opts['use_default_checkout_show_product_options'] ?? 1;

            echo '<div class="ssc-style-columns">';
            echo '<div class="ssc-style-col"><strong>Desktop</strong><br>';
            echo '<input type="checkbox" id="ssc_settings_checkout_show_product_options_desktop" name="ssc_settings[checkout_show_product_options_desktop]" value="1" ' . checked( 1, $val_desk, false ) . ' />';
            echo '</div>';

            echo '<div class="ssc-style-col"><strong>Mobile</strong><br>';
            echo '<input type="checkbox" id="ssc_settings_checkout_show_product_options_mobile" name="ssc_settings[checkout_show_product_options_mobile]" value="1" ' . checked( 1, $val_mob, false ) . ' />';
            echo '</div>';

            echo '<div class="ssc-style-col"><strong>Default (same as desktop)</strong><br>';
            echo '<label><input type="checkbox" id="use_default_checkout_show_product_options" name="ssc_settings[use_default_checkout_show_product_options]" value="1" ' . checked( 1, $use_def, false ) . '></label>';
            echo '</div></div>';
            echo '<p class="description">Show or hide product variation options</p>';
        },
        'shipping-subtotal-manual',
        'ssc_checkout_section',
        [ 'class' => 'ssc-checkout-style' ]
    );

    add_settings_field(
        'checkout_product_options_char_limit',
        'Product Options Character Limit',
        function() {
            $opts     = get_option( 'ssc_settings', [] );
            $val_desk = intval( $opts['checkout_product_options_char_limit_desktop'] ?? 30 );
            $val_mob  = intval( $opts['checkout_product_options_char_limit_mobile'] ?? 30 );
            $use_def  = $opts['use_default_checkout_product_options_char_limit'] ?? 1;

            echo '<div class="ssc-style-columns">';
            echo '<div class="ssc-style-col"><strong>Desktop</strong><br>';
            echo '<input type="number" id="ssc_settings_checkout_product_options_char_limit_desktop" name="ssc_settings[checkout_product_options_char_limit_desktop]" value="' . esc_attr( $val_desk ) . '" min="1" max="100" />';
            echo '</div>';

            echo '<div class="ssc-style-col"><strong>Mobile</strong><br>';
            echo '<input type="number" id="ssc_settings_checkout_product_options_char_limit_mobile" name="ssc_settings[checkout_product_options_char_limit_mobile]" value="' . esc_attr( $val_mob ) . '" min="1" max="100" />';
            echo '</div>';

            echo '<div class="ssc-style-col"><strong>Default (same as desktop)</strong><br>';
            echo '<label><input type="checkbox" id="use_default_checkout_product_options_char_limit" name="ssc_settings[use_default_checkout_product_options_char_limit]" value="1" ' . checked( 1, $use_def, false ) . '></label>';
            echo '</div></div>';
            echo '<p class="description">Max characters before truncating product options</p>';
        },
        'shipping-subtotal-manual',
        'ssc_checkout_section',
        [ 'class' => 'ssc-checkout-style' ]
    );

    ssc_register_font_group( 'shipping-subtotal-manual', 'ssc_checkout_section', 'checkout_product_options', 'Product Options' );
    ssc_register_font_group( 'shipping-subtotal-manual', 'ssc_checkout_section', 'checkout_price', 'Price (Checkout)' );
});

/**
 * Register a font style group.
 */
function ssc_register_font_group( $page, $section, $prefix, $label_prefix ) {
    $style_class = ( strpos( $prefix, 'cart' ) === 0 ) ? 'ssc-cart-style' : 'ssc-checkout-style';

    $font_families = [
        'Default'                                        => 'Default',
        'Arial, Helvetica, sans-serif'                   => 'Arial',
        'Verdana, Geneva, sans-serif'                    => 'Verdana',
        'Trebuchet MS, sans-serif'                       => 'Trebuchet MS',
        'Georgia, serif'                                 => 'Georgia',
        'Times New Roman, Times, serif'                  => 'Times New Roman',
        'Tahoma, Geneva, sans-serif'                     => 'Tahoma',
        'Courier New, Courier, monospace'                => 'Courier New',
        'Lucida Sans Unicode, Lucida Grande, sans-serif' => 'Lucida Sans Unicode',
        'custom'                                         => 'Custom',
    ];

    $text_decorations = [
        'none'               => 'None',
        'underline'          => 'Underline',
        'overline'           => 'Overline',
        'line-through'       => 'Line-through',
        'underline overline' => 'Underline Overline',
    ];

    $fields = [
        'color'           => [ 'Color', '#333333' ],
        'font_family'     => [ 'Font Family', 'Default' ],
        'font_size'       => [ 'Font Size', '14px' ],
        'font_weight'     => [ 'Font Weight', '600' ],
        'font_style'      => [ 'Font Style', 'normal' ],
        'line_height'     => [ 'Line Height', 'normal' ],
        'text_decoration' => [ 'Text Decoration', 'none' ],
    ];

    add_settings_field(
        "{$prefix}_style_group",
        $label_prefix . ' Style',
        function() use ( $prefix, $fields, $font_families, $text_decorations ) {
            $options = get_option( 'ssc_settings', [] );

            echo '<div class="ssc-style-columns">';

            echo '<div class="ssc-style-col"><strong>Desktop</strong><table>';
            foreach ( $fields as $key => $field ) {
                $val  = $options["{$prefix}_{$key}_desktop"] ?? $field[1];
                $name = "ssc_settings[{$prefix}_{$key}_desktop]";
                echo '<tr><td style="padding:0.25em 0.5em 0.25em 0;">' . esc_html( $field[0] ) . '</td><td>';
                ssc_render_font_field( $name, $key, $val, $prefix, $font_families, $text_decorations, 'desktop', $options );
                echo '</td></tr>';
            }
            echo '</table></div>';

            echo '<div class="ssc-style-col"><strong>Mobile</strong><table>';
            foreach ( $fields as $key => $field ) {
                $val  = $options["{$prefix}_{$key}_mobile"] ?? $field[1];
                $name = "ssc_settings[{$prefix}_{$key}_mobile]";
                echo '<tr><td style="padding:0.25em 0.5em 0.25em 0;">' . esc_html( $field[0] ) . '</td><td>';
                ssc_render_font_field( $name, $key, $val, $prefix, $font_families, $text_decorations, 'mobile', $options );
                echo '</td></tr>';
            }
            echo '</table></div>';

            echo '<div class="ssc-style-col"><strong>Default (same as desktop)</strong><table>';
            foreach ( $fields as $key => $field ) {
                $use_def = $options["use_default_{$prefix}_{$key}"] ?? 1;
                echo '<tr><td style="padding:0.25em 0.5em 0.25em 0;"></td><td>';
                echo '<label><input type="checkbox" id="use_default_' . esc_attr( $prefix . '_' . $key ) . '" name="ssc_settings[use_default_' . esc_attr( $prefix . '_' . $key ) . ']" value="1" ' . checked( 1, $use_def, false ) . '></label>';
                echo '</td></tr>';
            }
            echo '</table></div>';

            echo '</div>';
        },
        $page,
        $section,
        [ 'class' => $style_class ]
    );
}

/**
 * Render a single font field cell.
 */
function ssc_render_font_field( $name, $key, $val, $prefix, $font_families, $text_decorations, $type, $options ) {
    $id = 'ssc_settings_' . $prefix . '_' . $key . '_' . $type;

    if ( $key === 'color' ) {
        echo '<input type="text" id="' . esc_attr( $id ) . '" class="ssc-color-field" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" style="width:120px;" />';
    } elseif ( $key === 'font_family' ) {
        echo '<select id="' . esc_attr( $id ) . '" class="ssc-font-family-select" data-custom-input="#' . esc_attr( $prefix . '_font_family_' . $type . '_custom' ) . '" name="' . esc_attr( $name ) . '">';
        foreach ( $font_families as $font_value => $font_label ) {
            echo '<option value="' . esc_attr( $font_value ) . '" ' . selected( $val, $font_value, false ) . '>' . esc_html( $font_label ) . '</option>';
        }
        echo '</select>';
        $custom_font = $options["{$prefix}_font_family_{$type}_custom"] ?? '';
        echo '<input type="text" id="' . esc_attr( $prefix . '_font_family_' . $type . '_custom' ) . '" name="ssc_settings[' . $prefix . '_font_family_' . $type . '_custom]" value="' . esc_attr( $custom_font ) . '" style="width:180px; margin-left:5px; display:' . ( $val === 'custom' ? 'inline-block' : 'none' ) . ';" placeholder="Enter custom font-family" />';
    } elseif ( $key === 'text_decoration' ) {
        echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
        foreach ( $text_decorations as $dec_val => $dec_label ) {
            echo '<option value="' . esc_attr( $dec_val ) . '" ' . selected( $val, $dec_val, false ) . '>' . esc_html( $dec_label ) . '</option>';
        }
        echo '</select>';
    } else {
        echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" style="width:120px;" />';
    }
}

/**
 * Admin page markup.
 */
function ssc_admin_manual_page() {
    ?>
    <div class="wrap">
        <h1>Shipping Subtotal Cost Settings</h1>
        <form method="post" action="options.php">
            <?php settings_fields( 'ssc_settings_group' ); ?>
            <div id="ssc-tabs">
                <ul id="ssc-tabs-nav">
                    <li><a href="#ssc-tab-cart">Cart Settings</a></li>
                    <li><a href="#ssc-tab-checkout">Checkout Settings</a></li>
                </ul>

                <div id="ssc-tab-cart" class="ssc-tab">
                    <table class="form-table">
                        <?php do_settings_fields( 'shipping-subtotal-manual', 'ssc_cart_section' ); ?>
                    </table>
                </div>

                <div id="ssc-tab-checkout" class="ssc-tab">
                    <table class="form-table">
                        <?php do_settings_fields( 'shipping-subtotal-manual', 'ssc_checkout_section' ); ?>
                    </table>
                </div>
            </div>

            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

/**
 * Multibyte-safe truncation.
 */
function ssc_truncate_text( $text, $limit ) {
    if ( mb_strlen( $text ) <= $limit ) {
        return $text;
    }
    return mb_substr( $text, 0, $limit ) . '...';
}

/**
 * Detect if X9K7P/Q2M tier plugin is active.
 */
function ssc_is_q2m_tier_plugin_active() {
    return function_exists( 'x9k7p_q2m_get_group_totals' ) && function_exists( 'x9k7p_q2m_find_matching_row' );
}

/**
 * Detect if a product is managed by the X9K7P/Q2M tier plugin.
 *
 * Here we only check the meta flag _x9k7p_q2m_rule_mode.
 * If it's 'qty' or 'amount', we treat this product as managed by Q2M.
 */
function ssc_product_managed_by_q2m_tier_plugin( $product_id ) {
    if ( ! ssc_is_q2m_tier_plugin_active() ) {
        return false;
    }

    $pid  = (int) $product_id;
    $mode = get_post_meta( $pid, '_x9k7p_q2m_rule_mode', true );

    if ( in_array( $mode, array( 'qty', 'amount' ), true ) ) {
        return true;
    }

    return false;
}

/**
 * Helper: generic fixed rules via fsrp_rules (other plugin).
 */
function ssc_get_rules_shipping_cost( $product_id, $quantity ) {
    $rules = get_option( 'fsrp_rules', [] );
    if ( empty( $rules ) || ! is_array( $rules ) ) {
        return 0;
    }

    $cost = 0;

    foreach ( $rules as $rule ) {
        if ( empty( $rule['products'] ) || ! is_array( $rule['products'] ) ) {
            continue;
        }

        $rule_products = array_map( 'intval', $rule['products'] );
        $min_qty       = isset( $rule['min_qty'] ) ? (int) $rule['min_qty'] : 0;
        $rule_cost     = isset( $rule['shipping_cost'] ) ? (float) $rule['shipping_cost'] : 0.0;

        if ( in_array( (int) $product_id, $rule_products, true ) ) {
            if ( $quantity >= $min_qty ) {
                $cost = $rule_cost;
            }
        }
    }

    return $cost;
}

/**
 * Collect cart shipping info for display logic.
 */
function ssc_collect_cart_shipping_info() {
    $result = array(
        'items'           => array(),
        'per_product_sum' => 0.0,
        'shipping_total'  => 0.0,
        'has_q2m_product' => false,
    );

    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return $result;
    }

    foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
        $product_id = $cart_item['product_id'];
        $quantity   = $cart_item['quantity'];

        $cost = (float) ssc_get_rules_shipping_cost( $product_id, $quantity );
        $result['per_product_sum'] += max( 0, $cost );

        $managed_by_q2m = ssc_product_managed_by_q2m_tier_plugin( $product_id );
        if ( $managed_by_q2m ) {
            $result['has_q2m_product'] = true;
        }

        $result['items'][ $cart_item_key ] = array(
            'cost'           => $cost,
            'managed_by_q2m' => $managed_by_q2m,
        );
    }

    $shipping_total = 0.0;
    if ( function_exists( 'WC' ) && WC()->cart ) {
        $shipping_total = (float) WC()->cart->get_shipping_total();
    }
    $result['shipping_total'] = $shipping_total;

    return $result;
}

/**
 * Cart column: Shipping Subtotal (per line).
 */
add_filter( 'woocommerce_cart_item_subtotal', 'ssc_add_shipping_subtotal_column', 10, 3 );
function ssc_add_shipping_subtotal_column( $subtotal, $cart_item, $cart_item_key ) {
    if ( ! is_cart() ) {
        return $subtotal;
    }

    $settings    = get_option( 'ssc_settings', [] );
    $enable_desk = $settings['enable_cart_desktop'] ?? '1';
    $enable_mob  = $settings['enable_cart_mobile'] ?? '1';

    if ( empty( $enable_desk ) && empty( $enable_mob ) ) {
        return $subtotal;
    }

    static $ssc_cart_info = null;
    if ( null === $ssc_cart_info ) {
        $ssc_cart_info = ssc_collect_cart_shipping_info();
    }

    $items           = $ssc_cart_info['items'];
    $per_product_sum = (float) $ssc_cart_info['per_product_sum'];
    $shipping_total  = (float) $ssc_cart_info['shipping_total'];
    $has_q2m         = (bool) $ssc_cart_info['has_q2m_product'];

    $line_info = $items[ $cart_item_key ] ?? array( 'cost' => 0.0, 'managed_by_q2m' => false );
    $cost      = (float) $line_info['cost'];
    $managed   = (bool) $line_info['managed_by_q2m'];

    $mismatch = $has_q2m && $shipping_total > 0 && abs( $shipping_total - $per_product_sum ) > 0.01;

    if ( $cost > 0 ) {
        $display_html = wc_price( $cost );
    } else {
        if ( $managed && $mismatch ) {
            $display_html = esc_html__( '+ Shipping fee', 'shipping-subtotal-cost' );
        } else {
            $display_html = esc_html__( 'Free', 'shipping-subtotal-cost' );
        }
    }

    $price_color = $settings['cart_price_color_desktop'] ?? '#333333';

    $font_family_val = $settings['cart_price_font_family_desktop'] ?? 'Default';
    if ( 'custom' === $font_family_val ) {
        $font_family_val = $settings['cart_price_font_family_desktop_custom'] ?? 'Arial, Helvetica, sans-serif';
    }

    $price_font_family     = $font_family_val;
    $price_font_size       = $settings['cart_price_font_size_desktop'] ?? '14px';
    $price_font_weight     = $settings['cart_price_font_weight_desktop'] ?? '600';
    $price_font_style      = $settings['cart_price_font_style_desktop'] ?? 'normal';
    $price_line_height     = $settings['cart_price_line_height_desktop'] ?? 'normal';
    $price_text_decoration = $settings['cart_price_text_decoration_desktop'] ?? 'none';

    $shipping_cost_cell = sprintf(
        '<td class="product-shipping-subtotal product-subtotal" data-cart-item-key="%s"><div class="ssc-shipping-subtotal" style="
            color:%s;
            font-family:%s;
            font-size:%s;
            font-weight:%s;
            font-style:%s;
            line-height:%s;
            text-decoration:%s;
            font-variant-numeric: tabular-nums;
        ">%s</div></td>',
        esc_attr( $cart_item_key ),
        esc_attr( $price_color ),
        esc_attr( $price_font_family ),
        esc_attr( $price_font_size ),
        esc_attr( $price_font_weight ),
        esc_attr( $price_font_style ),
        esc_attr( $price_line_height ),
        esc_attr( $price_text_decoration ),
        $display_html
    );

    return $subtotal . $shipping_cost_cell;
}

/**
 * Cart-page CSS (column visibility + mobile label).
 */
add_action( 'wp_head', function() {
    if ( ! is_cart() ) return;

    $settings    = get_option( 'ssc_settings', [] );
    $enable_desk = $settings['enable_cart_desktop'] ?? '1';
    $enable_mob  = $settings['enable_cart_mobile'] ?? '1';
    $breakpoint  = intval( $settings['mobile_breakpoint'] ?? 768 );
    ?>
    <style>
    <?php if ( empty( $enable_desk ) ) : ?>
      @media (min-width: <?php echo ( $breakpoint + 1 ); ?>px) {
        .product-shipping-subtotal {
          display: none;
        }
      }
    <?php endif; ?>
    <?php if ( empty( $enable_mob ) ) : ?>
      @media (max-width: <?php echo $breakpoint; ?>px) {
        .product-shipping-subtotal {
          display: none;
        }
      }
    <?php endif; ?>
    @media (max-width: <?php echo $breakpoint; ?>px) {
        td.product-shipping-subtotal.product-subtotal::before {
            content: "Shipping Subtotal:" !important;
            display: block;
            font-weight: bold;
            font-size: 0.93em;
            margin-bottom: 0.25em;
            color: inherit;
        }
    }
    @media (min-width: <?php echo ( $breakpoint + 1 ); ?>px) {
        td.product-shipping-subtotal.product-subtotal::before {
            content: "";
        }
    }
    </style>
    <?php
});

/**
 * Insert extra <th> in cart header.
 */
add_action( 'template_redirect', function() {
    if ( ! is_cart() ) return;
    ob_start( 'ssc_cart_table_header_filter' );
});

function ssc_cart_table_header_filter( $content ) {
    $content = preg_replace_callback(
        '/(<table[^>]+class="[^"]*shop_table[^"]*cart[^"]*".*?<thead>.*?<tr[^>]*>)(.*?)(<\/tr>)/is',
        function( $matches ) {
            $new_th = '<th class="product-shipping-subtotal">Shipping<br>Subtotal</th>';
            return $matches[1] . $matches[2] . $new_th . $matches[3];
        },
        $content
    );
    return $content;
}

/**
 * Fix colspan in cart actions row.
 */
add_action( 'template_redirect', function() {
    if ( ! is_cart() ) return;
    ob_start( 'ssc_cart_colspan_hack_callback' );
});

function ssc_cart_colspan_hack_callback( $content ) {
    $content = preg_replace_callback(
        '/<td\s+colspan="(\d+)"\s+class="actions"/i',
        function( $matches ) {
            $old_colspan = intval( $matches[1] );
            $new_colspan = $old_colspan + 1;
            return str_replace(
                'colspan="' . $old_colspan . '"',
                'colspan="' . $new_colspan . '"',
                $matches[0]
            );
        },
        $content
    );
    return $content;
}

/**
 * Checkout hidden markup for injection.
 */
add_action( 'woocommerce_review_order_after_shipping', 'ssc_output_shipping_subtotals_hidden', 20 );
function ssc_output_shipping_subtotals_hidden() {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
    if ( is_cart() ) return;

    $settings    = get_option( 'ssc_settings', [] );
    $enable_desk = $settings['enable_checkout_desktop'] ?? '1';
    $enable_mob  = $settings['enable_checkout_mobile'] ?? '1';

    if ( empty( $enable_desk ) && empty( $enable_mob ) ) return;
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) return;

    $cart_items = WC()->cart->get_cart();
    if ( empty( $cart_items ) ) return;

    $prefix = 'checkout';

    // Desktop styles
    $item_name_color_desk = $settings[ $prefix . '_product_name_color_desktop' ] ?? '#0073aa';
    $item_font_family_val = $settings[ $prefix . '_product_name_font_family_desktop' ] ?? 'Default';
    if ( 'custom' === $item_font_family_val ) {
        $item_font_family_val = $settings[ $prefix . '_product_name_font_family_desktop_custom' ] ?? 'Arial, Helvetica, sans-serif';
    }
    $item_name_font_family_desk     = $item_font_family_val;
    $item_name_font_size_desk       = $settings[ $prefix . '_product_name_font_size_desktop' ] ?? '14px';
    $item_name_font_weight_desk     = $settings[ $prefix . '_product_name_font_weight_desktop' ] ?? 'normal';
    $item_name_font_style_desk      = $settings[ $prefix . '_product_name_font_style_desktop' ] ?? 'normal';
    $item_name_line_height_desk     = $settings[ $prefix . '_product_name_line_height_desktop' ] ?? 'normal';
    $item_name_text_decoration_desk = $settings[ $prefix . '_product_name_text_decoration_desktop' ] ?? 'none';

    $product_options_color_desk = $settings[ $prefix . '_product_options_color_desktop' ] ?? '#555555';
    $opt_font_family_val        = $settings[ $prefix . '_product_options_font_family_desktop' ] ?? 'Default';
    if ( 'custom' === $opt_font_family_val ) {
        $opt_font_family_val = $settings[ $prefix . '_product_options_font_family_desktop_custom' ] ?? 'Arial, Helvetica, sans-serif';
    }
    $product_options_font_family_desk     = $opt_font_family_val;
    $product_options_font_size_desk       = $settings[ $prefix . '_product_options_font_size_desktop' ] ?? '14px';
    $product_options_font_weight_desk     = $settings[ $prefix . '_product_options_font_weight_desktop' ] ?? 'normal';
    $product_options_font_style_desk      = $settings[ $prefix . '_product_options_font_style_desktop' ] ?? 'normal';
    $product_options_line_height_desk     = $settings[ $prefix . '_product_options_line_height_desktop' ] ?? 'normal';
    $product_options_text_decoration_desk = $settings[ $prefix . '_product_options_text_decoration_desktop' ] ?? 'none';

    $price_color_desk = $settings[ $prefix . '_price_color_desktop' ] ?? '#333333';
    $price_font_family_val = $settings[ $prefix . '_price_font_family_desktop' ] ?? 'Default';
    if ( 'custom' === $price_font_family_val ) {
        $price_font_family_val = $settings[ $prefix . '_price_font_family_desktop_custom' ] ?? 'Arial, Helvetica, sans-serif';
    }
    $price_font_family_desk     = $price_font_family_val;
    $price_font_size_desk       = $settings[ $prefix . '_price_font_size_desktop' ] ?? '14px';
    $price_font_weight_desk     = $settings[ $prefix . '_price_font_weight_desktop' ] ?? '600';
    $price_font_style_desk      = $settings[ $prefix . '_price_font_style_desktop' ] ?? 'normal';
    $price_line_height_desk     = $settings[ $prefix . '_price_line_height_desktop' ] ?? 'normal';
    $price_text_decoration_desk = $settings[ $prefix . '_price_text_decoration_desktop' ] ?? 'none';

    // Mobile styles
    $item_name_color_mob = $settings[ $prefix . '_product_name_color_mobile' ] ?? '#0073aa';
    $item_font_family_val_mob = $settings[ $prefix . '_product_name_font_family_mobile' ] ?? 'Default';
    if ( 'custom' === $item_font_family_val_mob ) {
        $item_font_family_val_mob = $settings[ $prefix . '_product_name_font_family_mobile_custom' ] ?? 'Arial, Helvetica, sans-serif';
    }
    $item_name_font_family_mob     = $item_font_family_val_mob;
    $item_name_font_size_mob       = $settings[ $prefix . '_product_name_font_size_mobile' ] ?? '14px';
    $item_name_font_weight_mob     = $settings[ $prefix . '_product_name_font_weight_mobile' ] ?? 'normal';
    $item_name_font_style_mob      = $settings[ $prefix . '_product_name_font_style_mobile' ] ?? 'normal';
    $item_name_line_height_mob     = $settings[ $prefix . '_product_name_line_height_mobile' ] ?? 'normal';
    $item_name_text_decoration_mob = $settings[ $prefix . '_product_name_text_decoration_mobile' ] ?? 'none';

    $product_options_color_mob = $settings[ $prefix . '_product_options_color_mobile' ] ?? '#555555';
    $opt_font_family_val_mob   = $settings[ $prefix . '_product_options_font_family_mobile' ] ?? 'Default';
    if ( 'custom' === $opt_font_family_val_mob ) {
        $opt_font_family_val_mob = $settings[ $prefix . '_product_options_font_family_mobile_custom' ] ?? 'Arial, Helvetica, sans-serif';
    }
    $product_options_font_family_mob     = $opt_font_family_val_mob;
    $product_options_font_size_mob       = $settings[ $prefix . '_product_options_font_size_mobile' ] ?? '14px';
    $product_options_font_weight_mob     = $settings[ $prefix . '_product_options_font_weight_mobile' ] ?? 'normal';
    $product_options_font_style_mob      = $settings[ $prefix . '_product_options_font_style_mobile' ] ?? 'normal';
    $product_options_line_height_mob     = $settings[ $prefix . '_product_options_line_height_mobile' ] ?? 'normal';
    $product_options_text_decoration_mob = $settings[ $prefix . '_product_options_text_decoration_mobile' ] ?? 'none';

    $price_color_mob = $settings[ $prefix . '_price_color_mobile' ] ?? '#333333';
    $price_font_family_val_mob = $settings[ $prefix . '_price_font_family_mobile' ] ?? 'Default';
    if ( 'custom' === $price_font_family_val_mob ) {
        $price_font_family_val_mob = $settings[ $prefix . '_price_font_family_mobile_custom' ] ?? 'Arial, Helvetica, sans-serif';
    }
    $price_font_family_mob     = $price_font_family_val_mob;
    $price_font_size_mob       = $settings[ $prefix . '_price_font_size_mobile' ] ?? '14px';
    $price_font_weight_mob     = $settings[ $prefix . '_price_font_weight_mobile' ] ?? '600';
    $price_font_style_mob      = $settings[ $prefix . '_price_font_style_mobile' ] ?? 'normal';
    $price_line_height_mob     = $settings[ $prefix . '_price_line_height_mobile' ] ?? 'normal';
    $price_text_decoration_mob = $settings[ $prefix . '_price_text_decoration_mobile' ] ?? 'none';

    $name_char_limit_desk    = max( 1, intval( $settings['checkout_product_name_char_limit_desktop'] ?? 20 ) );
    $name_char_limit_mob     = max( 1, intval( $settings['checkout_product_name_char_limit_mobile'] ?? 20 ) );
    $show_options_desk       = ! empty( $settings['checkout_show_product_options_desktop'] );
    $show_options_mob        = ! empty( $settings['checkout_show_product_options_mobile'] );
    $options_char_limit_desk = max( 1, intval( $settings['checkout_product_options_char_limit_desktop'] ?? 30 ) );
    $options_char_limit_mob  = max( 1, intval( $settings['checkout_product_options_char_limit_mobile'] ?? 30 ) );

    $output_items = [];

    foreach ( $cart_items as $cart_item ) {
        $product           = $cart_item['data'];
        $product_id        = $cart_item['product_id'];
        $quantity          = $cart_item['quantity'];
        $product_name_full = $product->get_name();

        $product_url = $product->is_type( 'variation' ) ? get_permalink( $product->get_parent_id() ) : get_permalink( $product_id );
        if ( $product->is_type( 'variation' ) ) {
            $attributes = $product->get_variation_attributes();
            if ( $attributes ) {
                $query_args = [];
                foreach ( $attributes as $attr_key => $attr_value ) {
                    $taxonomy_key             = sanitize_title( str_replace( 'attribute_', '', $attr_key ) );
                    $query_args[ $taxonomy_key ] = $attr_value;
                }
                $product_url = add_query_arg( $query_args, $product_url );
            }
        }

        $options_string_full = '';
        if ( $product->is_type( 'variation' ) ) {
            $opts = [];
            foreach ( $product->get_variation_attributes() as $attr_name => $attr_value ) {
                $attr_label = wc_attribute_label( str_replace( 'attribute_', '', $attr_name ) );
                $opts[]     = $attr_label . ': ' . $attr_value;
            }
            $options_string_full = implode( ', ', $opts );
        }

        $cost        = ssc_get_rules_shipping_cost( $product_id, $quantity );
        $amount_html = ( $cost <= 0 ) ? esc_html__( 'Free', 'shipping-subtotal-cost' ) : wc_price( $cost );

        $output_items[] = [
            'name_full'            => $product_name_full,
            'name_display_desk'    => ssc_truncate_text( $product_name_full, $name_char_limit_desk ),
            'name_display_mob'     => ssc_truncate_text( $product_name_full, $name_char_limit_mob ),
            'url'                  => esc_url( $product_url ),
            'options_full'         => $options_string_full,
            'options_display_desk' => ssc_truncate_text( $options_string_full, $options_char_limit_desk ),
            'options_display_mob'  => ssc_truncate_text( $options_string_full, $options_char_limit_mob ),
            'amount_html'          => $amount_html,
        ];
    }

    if ( empty( $output_items ) ) return;

    echo '<div id="ssc-shipping-subtotals-hidden" style="display:none;">';

    if ( $enable_desk ) {

        echo '<div id="ssc-shipping-names-desktop">';
        echo '<div style="font-weight:600; margin-bottom:2px;">Shipping Subtotal</div>';
        foreach ( $output_items as $item ) {
            printf(
                '<div><a href="%1$s" style="color:%2$s; font-family:%3$s; font-size:%4$s; font-weight:%5$s; font-style:%6$s; line-height:%7$s; text-decoration:%8$s; text-overflow: ellipsis; white-space: nowrap; overflow: hidden; max-width: 60%%; display: inline-block; vertical-align: middle;" title="%9$s" target="_blank" rel="noopener noreferrer">%10$s</a></div>',
                $item['url'],
                esc_attr( $item_name_color_desk ),
                esc_attr( $item_name_font_family_desk ),
                esc_attr( $item_name_font_size_desk ),
                esc_attr( $item_name_font_weight_desk ),
                esc_attr( $item_name_font_style_desk ),
                esc_attr( $item_name_line_height_desk ),
                esc_attr( $item_name_text_decoration_desk ),
                esc_attr( $item['name_full'] ),
                esc_html( $item['name_display_desk'] )
            );
        }
        echo '</div>';
    }

    if ( $enable_mob ) {
        echo '<div id="ssc-shipping-names-mobile">';
        echo '<div style="font-weight:600; margin-bottom:2px;">Shipping Subtotal</div>';
        foreach ( $output_items as $item ) {
            printf(
                '<div><a href="%1$s" style="color:%2$s; font-family:%3$s; font-size:%4$s; font-weight:%5$s; font-style:%6$s; line-height:%7$s; text-decoration:%8$s; text-overflow: ellipsis; white-space: nowrap; overflow: hidden; max-width: 60%%; display: inline-block; vertical-align: middle;" title="%9$s" target="_blank" rel="noopener noreferrer">%10$s</a></div>',
                $item['url'],
                esc_attr( $item_name_color_mob ),
                esc_attr( $item_name_font_family_mob ),
                esc_attr( $item_name_font_size_mob ),
                esc_attr( $item_name_font_weight_mob ),
                esc_attr( $item_name_font_style_mob ),
                esc_attr( $item_name_line_height_mob ),
                esc_attr( $item_name_text_decoration_mob ),
                esc_attr( $item['name_full'] ),
                esc_html( $item['name_display_mob'] )
            );
        }
        echo '</div>';
    }

    if ( $enable_desk ) {
        echo '<div id="ssc-shipping-prices-desktop">';
        echo '<div style="font-weight:600; margin-bottom:2px;">Subtotal Cost</div>';
        foreach ( $output_items as $item ) {
            echo '<div style="display:flex;justify-content:flex-start;flex-wrap:wrap;">';
            if ( $show_options_desk && ! empty( $item['options_full'] ) ) {
                printf(
                    '<span style="color:%1$s; font-family:%2$s; font-size:%3$s; font-weight:%4$s; font-style:%5$s; line-height:%6$s; text-decoration:%7$s; text-overflow: ellipsis; white-space: nowrap; overflow: hidden; max-width: 30%%; display: inline-block; vertical-align: middle; margin-right: 10px;" title="%8$s">%9$s</span>',
                    esc_attr( $product_options_color_desk ),
                    esc_attr( $product_options_font_family_desk ),
                    esc_attr( $product_options_font_size_desk ),
                    esc_attr( $product_options_font_weight_desk ),
                    esc_attr( $product_options_font_style_desk ),
                    esc_attr( $product_options_line_height_desk ),
                    esc_attr( $product_options_text_decoration_desk ),
                    esc_attr( $item['options_full'] ),
                    esc_html( $item['options_display_desk'] )
                );
            }
            printf(
                '<span style="color:%1$s; font-family:%2$s; font-size:%3$s; font-weight:%4$s; font-style:%5$s; line-height:%6$s; text-decoration:%7$s; min-width: 80px; text-align: left; display: inline-block; vertical-align: middle; font-variant-numeric: tabular-nums;">%8$s</span>',
                esc_attr( $price_color_desk ),
                esc_attr( $price_font_family_desk ),
                esc_attr( $price_font_size_desk ),
                esc_attr( $price_font_weight_desk ),
                esc_attr( $price_font_style_desk ),
                esc_attr( $price_line_height_desk ),
                esc_attr( $price_text_decoration_desk ),
                $item['amount_html']
            );
            echo '</div>';
        }
        echo '</div>';
    }

    if ( $enable_mob ) {
        echo '<div id="ssc-shipping-prices-mobile">';
        echo '<div style="font-weight:600; margin-bottom:2px;">Subtotal Cost</div>';
        foreach ( $output_items as $item ) {
            echo '<div style="display:flex;justify-content:flex-start;flex-wrap:wrap;">';
            if ( $show_options_mob && ! empty( $item['options_full'] ) ) {
                printf(
                    '<span style="color:%1$s; font-family:%2$s; font-size:%3$s; font-weight:%4$s; font-style:%5$s; line-height:%6$s; text-decoration:%7$s; text-overflow: ellipsis; white-space: nowrap; overflow: hidden; max-width: 30%%; display: inline-block; vertical-align: middle; margin-right: 10px;" title="%8$s">%9$s</span>',
                    esc_attr( $product_options_color_mob ),
                    esc_attr( $product_options_font_family_mob ),
                    esc_attr( $product_options_font_size_mob ),
                    esc_attr( $product_options_font_weight_mob ),
                    esc_attr( $product_options_font_style_mob ),
                    esc_attr( $product_options_line_height_mob ),
                    esc_attr( $product_options_text_decoration_mob ),
                    esc_attr( $item['options_full'] ),
                    esc_html( $item['options_display_mob'] )
                );
            }
            printf(
                '<span style="color:%1$s; font-family:%2$s; font-size:%3$s; font-weight:%4$s; font-style:%5$s; line-height:%6$s; text-decoration:%7$s; min-width: 80px; text-align: left; display: inline-block; vertical-align: middle; font-variant-numeric: tabular-nums;">%8$s</span>',
                esc_attr( $price_color_mob ),
                esc_attr( $price_font_family_mob ),
                esc_attr( $price_font_size_mob ),
                esc_attr( $price_font_weight_mob ),
                esc_attr( $price_font_style_mob ),
                esc_attr( $price_line_height_mob ),
                esc_attr( $price_text_decoration_mob ),
                $item['amount_html']
            );
            echo '</div>';
        }
        echo '</div>';
    }

    echo '</div>';
}

/**
 * Inject checkout markup.
 */
add_action( 'wp_footer', function() {
    if ( ! is_checkout() ) return;
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        function sscInjectShippingSubtotals() {
            var names_desk = document.getElementById('ssc-shipping-names-desktop');
            var names_mob = document.getElementById('ssc-shipping-names-mobile');
            var prices_desk = document.getElementById('ssc-shipping-prices-desktop');
            var prices_mob = document.getElementById('ssc-shipping-prices-mobile');
            var shippingRow = document.querySelector('tr.woocommerce-shipping-totals.shipping');

            if (shippingRow) {
                var th = shippingRow.querySelector('th');
                var td = shippingRow.querySelector('td[data-title="Shipping"]');

                if (th && !th.querySelector('.ssc-desktop')) {
                    var names_content = '';
                    if (names_desk) names_content += '<div class="ssc-desktop">' + names_desk.innerHTML + '</div>';
                    if (names_mob) names_content += '<div class="ssc-mobile">' + names_mob.innerHTML + '</div>';
                    th.insertAdjacentHTML('beforeend', names_content);
                }

                if (td && !td.querySelector('.ssc-desktop')) {
                    var prices_content = '';
                    if (prices_desk) prices_content += '<div class="ssc-desktop">' + prices_desk.innerHTML + '</div>';
                    if (prices_mob) prices_content += '<div class="ssc-mobile">' + prices_mob.innerHTML + '</div>';
                    td.insertAdjacentHTML('beforeend', prices_content);
                }
            }
        }

        jQuery(document.body).on('updated_checkout', sscInjectShippingSubtotals);
        sscInjectShippingSubtotals();
    });
    </script>
    <?php
});

/**
 * AJAX for refreshing per-line subtotals.
 */
add_action( 'wp_ajax_ssc_get_cart_shipping_subtotals', 'ssc_get_cart_shipping_subtotals' );
add_action( 'wp_ajax_nopriv_ssc_get_cart_shipping_subtotals', 'ssc_get_cart_shipping_subtotals' );
function ssc_get_cart_shipping_subtotals() {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        wp_send_json_error( array( 'message' => 'no_cart' ) );
    }

    $info            = ssc_collect_cart_shipping_info();
    $items           = $info['items'];
    $per_product_sum = (float) $info['per_product_sum'];
    $shipping_total  = (float) $info['shipping_total'];
    $has_q2m         = (bool) $info['has_q2m_product'];

    $mismatch = $has_q2m && $shipping_total > 0 && abs( $shipping_total - $per_product_sum ) > 0.01;

    $results = array();

    foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
        $line_info = $items[ $cart_item_key ] ?? array( 'cost' => 0.0, 'managed_by_q2m' => false );
        $cost      = (float) $line_info['cost'];
        $managed   = (bool) $line_info['managed_by_q2m'];

        if ( $cost > 0 ) {
            $label = wc_price( $cost );
        } else {
            if ( $managed && $mismatch ) {
                $label = esc_html__( '+ Shipping fee', 'shipping-subtotal-cost' );
            } else {
                $label = esc_html__( 'Free', 'shipping-subtotal-cost' );
            }
        }

        $results[ $cart_item_key ] = $label;
    }

    wp_send_json_success( $results );
}

/**
 * Global front-end styles (cart + checkout).
 */
add_action( 'wp_head', function() {
    if ( ! is_cart() && ! is_checkout() ) return;

    $settings = get_option( 'ssc_settings', [] );

    $cart_mobile_breakpoint = intval( $settings['mobile_breakpoint'] ?? 768 );
    if ( $cart_mobile_breakpoint < 320 ) $cart_mobile_breakpoint = 320;

    $checkout_mobile_breakpoint = intval( $settings['checkout_mobile_breakpoint'] ?? 768 );
    if ( $checkout_mobile_breakpoint < 320 ) $checkout_mobile_breakpoint = 320;

    $cart_styles = [
        'color'          => $settings['cart_price_color_desktop'] ?? '#333333',
        'font_family'    => ( $settings['cart_price_font_family_desktop'] ?? 'Default' ) === 'custom'
            ? ( $settings['cart_price_font_family_desktop_custom'] ?? 'Arial, Helvetica, sans-serif' )
            : ( $settings['cart_price_font_family_desktop'] ?? 'Default' ),
        'font_size'      => $settings['cart_price_font_size_desktop'] ?? '14px',
        'font_weight'    => $settings['cart_price_font_weight_desktop'] ?? '600',
        'font_style'     => $settings['cart_price_font_style_desktop'] ?? 'normal',
        'line_height'    => $settings['cart_price_line_height_desktop'] ?? 'normal',
        'text_decoration'=> $settings['cart_price_text_decoration_desktop'] ?? 'none',
    ];

    $cart_styles_mobile = [
        'color'          => $settings['cart_price_color_mobile'] ?? $cart_styles['color'],
        'font_family'    => ( $settings['cart_price_font_family_mobile'] ?? $cart_styles['font_family'] ) === 'custom'
            ? ( $settings['cart_price_font_family_mobile_custom'] ?? $cart_styles['font_family'] )
            : ( $settings['cart_price_font_family_mobile'] ?? $cart_styles['font_family'] ),
        'font_size'      => $settings['cart_price_font_size_mobile'] ?? '15px',
        'font_weight'    => $settings['cart_price_font_weight_mobile'] ?? $cart_styles['font_weight'],
        'font_style'     => $settings['cart_price_font_style_mobile'] ?? $cart_styles['font_style'],
        'line_height'    => $settings['cart_price_line_height_mobile'] ?? $cart_styles['line_height'],
        'text_decoration'=> $settings['cart_price_text_decoration_mobile'] ?? $cart_styles['text_decoration'],
    ];

    ?>
    <style>
    .ssc-shipping-subtotal,
    .ssc-shipping-subtotal .woocommerce-Price-amount,
    .ssc-shipping-subtotal .woocommerce-Price-amount .woocommerce-Price-currencySymbol,
    .ssc-shipping-subtotal .woocommerce-Price-amount bdi {
        color: <?php echo esc_attr( $cart_styles['color'] ); ?> !important;
        font-family: <?php echo esc_attr( $cart_styles['font_family'] ); ?> !important;
        font-size: <?php echo esc_attr( $cart_styles['font_size'] ); ?> !important;
        font-weight: <?php echo esc_attr( $cart_styles['font_weight'] ); ?> !important;
        font-style: <?php echo esc_attr( $cart_styles['font_style'] ); ?> !important;
        line-height: <?php echo esc_attr( $cart_styles['line_height'] ); ?> !important;
        text-decoration: <?php echo esc_attr( $cart_styles['text_decoration'] ); ?> !important;
        font-variant-numeric: tabular-nums;
        max-width: 100%;
        word-break: break-word;
        box-sizing: border-box;
    }
    @media (max-width: <?php echo esc_attr( $cart_mobile_breakpoint ); ?>px) {
        .ssc-shipping-subtotal,
        .ssc-shipping-subtotal .woocommerce-Price-amount,
        .ssc-shipping-subtotal .woocommerce-Price-amount .woocommerce-Price-currencySymbol,
        .ssc-shipping-subtotal .woocommerce-Price-amount bdi {
            color: <?php echo esc_attr( $cart_styles_mobile['color'] ); ?> !important;
            font-family: <?php echo esc_attr( $cart_styles_mobile['font_family'] ); ?> !important;
            font-size: <?php echo esc_attr( $cart_styles_mobile['font_size'] ); ?> !important;
            font-weight: <?php echo esc_attr( $cart_styles_mobile['font_weight'] ); ?> !important;
            font-style: <?php echo esc_attr( $cart_styles_mobile['font_style'] ); ?> !important;
            line-height: <?php echo esc_attr( $cart_styles_mobile['line_height'] ); ?> !important;
            text-decoration: <?php echo esc_attr( $cart_styles_mobile['text_decoration'] ); ?> !important;
        }
    }

    #ssc-shipping-prices-desktop > div > span:last-child,
    #ssc-shipping-prices-desktop span[style],
    #ssc-shipping-prices-mobile > div > span:last-child,
    #ssc-shipping-prices-mobile span[style] {
        min-width: 80px;
        text-align: left;
        display: inline-block;
        vertical-align: middle;
        font-variant-numeric: tabular-nums;
        max-width: 100%;
        box-sizing: border-box;
    }

    .ssc-desktop { display: block; }
    .ssc-mobile { display: none; }
    @media (max-width: <?php echo esc_attr( $checkout_mobile_breakpoint ); ?>px) {
        .ssc-desktop { display: none; }
        .ssc-mobile { display: block; }
    }
    </style>
    <?php
});
