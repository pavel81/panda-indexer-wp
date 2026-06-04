<?php
if (!defined('ABSPATH')) exit;

/**
 * AJAX akce: test pĹ™ipojenĂ­ + ruÄŤnĂ­ publikace sitemap
 * Pouze pro uĹľivatele s manage_options. VĹˇe pĹ™es nonces.
 */

// Localize data pro admin.js (nonce + ajax url)
add_action('admin_enqueue_scripts', function () {
    if (!isset($_GET['page']) || !in_array($_GET['page'], ['panda-indexer','panda-indexer-plugins'], true)) return;

    wp_localize_script('panda-indexer-admin', 'PANDA_INDEXER_AJAX', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('panda_indexer_ajax'),
        'i18n'     => [
            'testing'   => __('ProbĂ­hĂˇ test pĹ™ipojenĂ­â€¦', 'panda-indexer'),
            'publishing'=> __('ProbĂ­hĂˇ publikace sitemapâ€¦', 'panda-indexer'),
            'ok'        => __('Hotovo', 'panda-indexer'),
            'error'     => __('Chyba', 'panda-indexer'),
        ],
    ]);
});

// Test pĹ™ipojenĂ­ (rychlĂ˝ ping)
add_action('wp_ajax_panda_indexer_test_connection', function () {
    if (!current_user_can('manage_options')) wp_send_json_error(['message'=>'forbidden'], 403);
    check_ajax_referer('panda_indexer_ajax', 'nonce');

    // jednoduchĂ˝ stav + verze + ÄŤas
    $resp = [
        'ok'      => true,
        'version' => defined('PANDA_INDEXER_VERSION') ? PANDA_INDEXER_VERSION : 'dev',
        'time'    => current_time('mysql'),
    ];
    wp_send_json_success($resp);
});

// RuÄŤnĂ­ publikace sitemap (spustĂ­ nĂˇĹˇ hook)
add_action('wp_ajax_panda_indexer_publish_sitemap', function () {
    if (!current_user_can('manage_options')) wp_send_json_error(['message'=>'forbidden'], 403);
    check_ajax_referer('panda_indexer_ajax', 'nonce');

    // pokud existuje helper, pouĹľij ho; jinak zavolej standardnĂ­ hook, kterĂ˝ zapĂ­Ĺˇe basic sitemap
    if (function_exists('panda_indexer_generate_sitemap_basic')) {
        $ok = panda_indexer_generate_sitemap_basic();
        if ($ok) {
            do_action('panda_indexer_sitemap_publish'); // pro pĹ™Ă­pad dalĹˇĂ­ch posluchaÄŤĹŻ
            wp_send_json_success([
                'ok' => true,
                'file' => defined('PANDA_INDEXER_SITEMAP_FILE') ? PANDA_INDEXER_SITEMAP_FILE : null,
                'time' => current_time('mysql'),
            ]);
        }
        wp_send_json_error(['message'=>__('ZĂˇpis sitemap se nepodaĹ™il.', 'panda-indexer')], 500);
    } else {
        // fallback â€“ aspoĹ vystĹ™elĂ­me publish hook
        do_action('panda_indexer_sitemap_publish');
        wp_send_json_success([
            'ok' => true,
            'note' => __('VolĂˇn hook panda_indexer_sitemap_publish.', 'panda-indexer'),
            'time' => current_time('mysql'),
        ]);
    }
});
