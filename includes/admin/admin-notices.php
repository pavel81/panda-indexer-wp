<?php
/**
 * Admin notices pro Panda Indexer (legacy)
 * - VarovĂˇnĂ­ na HTTP (pokud nenĂ­ sandbox)
 * - Informace o auto-vypnutĂ­ PageSpeed integrace + moĹľnost skrĂ˝t
 * - VĹˇe pouze pro uĹľivatele s manage_options
 *
 * @package Panda Indexer
 */

if (!defined('ABSPATH')) exit;

/**
 * VykreslenĂ­ vĹˇech administrĂˇtorskĂ˝ch hlĂˇĹˇek pluginu.
 * PouĹľĂ­vĂˇ globĂˇlnĂ­ options a bezpeÄŤnĂ© podmĂ­nky (jen v adminu).
 */
function panda_indexer_admin_notices() {

    if ( !is_admin() || !current_user_can('manage_options') ) {
        return;
    }

    // -- Sandbox reĹľim (pĹ™ebĂ­rĂˇ se z PIO Manageru / globĂˇlnĂ­ch options)
    // Pokud je sandbox aktivnĂ­, SSL varovĂˇnĂ­ se NEzobrazuje.
    $sandbox = (bool) get_option('pio_sandbox_mode', false);

    // -- SSL varovĂˇnĂ­: web bÄ›ĹľĂ­ pĹ™es HTTP a sandbox nenĂ­ aktivnĂ­
    $show_ssl_notice = apply_filters('panda_indexer_show_ssl_notice', true);

    if ( $show_ssl_notice && !$sandbox ) {
        $is_https = is_ssl();
        if (!$is_https) {
            echo '<div class="notice notice-warning">';
            echo '<p><strong>Panda Indexer:</strong> Web bÄ›ĹľĂ­ pĹ™es <code>HTTP</code>. ' .
                 'DoporuÄŤujeme aktivovat <strong>SSL (HTTPS)</strong> kvĹŻli bezpeÄŤnosti komunikace a podpoĹ™e poĹľadavkĹŻ (API/cron).</p>';
            echo '</div>';
        }
    }

    // -- PageSpeed info / auto-disable hlĂˇĹˇka (dĂˇ se skrĂ˝t)
    // Option, kterĂ˝ si plugin nastavĂ­ pĹ™i automatickĂ©m vypnutĂ­ PageSpeed integrace
    $ps_auto_disabled = (bool) get_option('panda_indexer_pagespeed_auto_disabled', false);

    // Dismiss (schovat natrvalo) pĹ™es GET + nonce
    if ( isset($_GET['panda_idx_ps_dismiss']) && $_GET['panda_idx_ps_dismiss'] === '1' ) {
        if ( isset($_GET['_pidx_nonce']) && wp_verify_nonce(sanitize_text_field($_GET['_pidx_nonce']), 'pidx_ps_dismiss') ) {
            update_option('panda_indexer_pagespeed_auto_disabled_dismissed', true);
        }
    }

    $ps_dismissed = (bool) get_option('panda_indexer_pagespeed_auto_disabled_dismissed', false);

    if ( $ps_auto_disabled && !$ps_dismissed ) {

        // Link pro trvalĂ© skrytĂ­
        $dismiss_url = add_query_arg(
            array(
                'panda_idx_ps_dismiss' => '1',
                '_pidx_nonce'          => wp_create_nonce('pidx_ps_dismiss'),
            ),
            admin_url( 'plugins.php' )
        );

        echo '<div class="notice notice-info is-dismissible">';
        echo '<p><strong>Panda Indexer â€“ PageSpeed:</strong> Pro spolehlivÄ›jĹˇĂ­ mÄ›Ĺ™enĂ­/volĂˇnĂ­ byla integrace PageSpeed ' .
             'automaticky <strong>vypnuta</strong>. (Lze pozdÄ›ji znovu zapnout v nastavenĂ­.)</p>';
        echo '<p><a class="button button-secondary" href="' . esc_url($dismiss_url) . '">' .
             'SkrĂ˝t toto upozornÄ›nĂ­</a></p>';
        echo '</div>';
    }
}
add_action('admin_notices', 'panda_indexer_admin_notices');

/**
 * VolitelnĂ˝ filtr pro ĂşplnĂ© vypnutĂ­ jakĂ˝chkoliv admin notices z tohoto souboru.
 * PĹ™Ă­klad: add_filter('panda_indexer_show_ssl_notice', '__return_false');
 */
