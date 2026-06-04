<?php
/**
 * Panda Indexer â€“ REST integrace (legacy)
 * Registrace REST rout a pomocnĂ© callbacky.
 */

if (!defined('ABSPATH')) exit;

/**
 * Registrace REST rout â€“ musĂ­ bÄ›Ĺľet na rest_api_init.
 */
if (!function_exists('panda_indexer_register_rest_routes')) {
    function panda_indexer_register_rest_routes() {
        // /wp-json/panda-indexer/v1/test-connection
        register_rest_route(
            'panda-indexer/v1',
            '/test-connection',
            array(
                'methods'             => 'GET',
                'callback'            => 'panda_indexer_rest_test_connection',
                'permission_callback' => function () {
                    // pro veĹ™ejnĂ˝ self-test staÄŤĂ­, aby REST byl povolen;
                    // pokud chceĹˇ omezit, dej napĹ™. current_user_can('manage_options')
                    return true;
                },
            )
        );

        // /wp-json/panda-indexer/v1/status
        register_rest_route(
            'panda-indexer/v1',
            '/status',
            array(
                'methods'             => 'GET',
                'callback'            => 'panda_indexer_rest_status',
                'permission_callback' => '__return_true',
            )
        );
    }
    add_action('rest_api_init', 'panda_indexer_register_rest_routes');
}

/**
 * GET /test-connection â€“ jednoduchĂ˝ ping (200 OK)
 */
if (!function_exists('panda_indexer_rest_test_connection')) {
    function panda_indexer_rest_test_connection( WP_REST_Request $req ) {
        return new WP_REST_Response(array(
            'ok'       => true,
            'plugin'   => 'panda-indexer',
            'version'  => defined('PANDA_INDEXER_VERSION') ? PANDA_INDEXER_VERSION : null,
            'site'     => get_bloginfo('url'),
            'sandbox'  => (bool) get_option('pio_sandbox_mode', false),
            'https'    => is_ssl(),
            'time'     => current_time('mysql'),
        ), 200);
    }
}

/**
 * GET /status â€“ struÄŤnĂ˝ stav
 */
if (!function_exists('panda_indexer_rest_status')) {
    function panda_indexer_rest_status( WP_REST_Request $req ) {
        $cron_hook = 'panda_indexer_cron_run';
        $next = wp_next_scheduled($cron_hook);

        return new WP_REST_Response(array(
            'pagespeed_enabled' => (bool) get_option('panda_indexer_pagespeed_enable', false),
            'sitemap_enabled'   => (bool) get_option('panda_indexer_sitemap_enable', true),
            'whitelist_enabled' => (bool) get_option('panda_indexer_whitelist_enable', true),
            'cron'              => array(
                'hook' => $cron_hook,
                'next' => $next ? date_i18n('Y-m-d H:i:s', $next) : null,
            ),
        ), 200);
    }
}
