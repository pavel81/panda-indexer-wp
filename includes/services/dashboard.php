<?php
/**
 * Panda Indexer â€“ Dashboard servis (legacy)
 * BezpeÄŤnÄ› vykreslĂ­ info boxy jen v adminu a jen na naĹˇich strĂˇnkĂˇch.
 */

if (!defined('ABSPATH')) exit;

/**
 * VloĹľĂ­ info box do admin zĂˇhlavĂ­ naĹˇich strĂˇnek (nebo na PĹ™ehled pluginĹŻ).
 */
if (!function_exists('panda_indexer_admin_dashboard_widget')) {
    function panda_indexer_admin_dashboard_widget() {

        if ( !is_admin() ) return;

        // get_current_screen mĹŻĹľe bĂ˝t null (napĹ™. pĹ™i ajaxu)
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $screen_id = $screen && isset($screen->id) ? $screen->id : '';

        // ZobrazĂ­me na naĹˇich strĂˇnkĂˇch pluginu + pĹ™Ă­padnÄ› na "Plugins"
        $allow = in_array($screen_id, array(
            'toplevel_page_panda-indexer',
            'panda-indexer_page_panda-indexer-settings',
            'plugins', // seznam pluginĹŻ
        ), true);

        if ( !$allow ) return;

        $sandbox = (bool) get_option('pio_sandbox_mode', false);
        $is_https = is_ssl();

        echo '<div class="notice notice-info">';
        echo '<p><strong>Panda Indexer â€“ stav:</strong> ';
        echo 'Sandbox: <code>' . ($sandbox ? 'ON' : 'OFF') . '</code>, ';
        echo 'HTTPS: <code>' . ($is_https ? 'ANO' : 'NE') . '</code>. ';
        echo '</p>';

        // TlaÄŤĂ­tko â€žOtestovat pĹ™ipojenĂ­â€ś (AJAX nebo REST ping)
        $url = rest_url('panda-indexer/v1/test-connection');
        echo '<p><a href="' . esc_url($url) . '" target="_blank" class="button button-primary">Otestovat pĹ™ipojenĂ­ (REST)</a></p>';
        echo '</div>';
    }
    add_action('admin_notices', 'panda_indexer_admin_dashboard_widget');
}
