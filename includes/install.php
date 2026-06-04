<?php
if (!defined('ABSPATH')) exit;

/**
 * Panda Indexer â€“ instalaÄŤnĂ­ skript
 * - zaloĹľĂ­/vyplnĂ­ vĂ˝chozĂ­ options
 * - pĹ™ipravĂ­ adresĂˇĹ™ /languages (pokud chybĂ­)
 * - naplĂˇnuje prvnĂ­ cron dle zvolenĂ©ho intervalu
 * - provede pĹ™Ă­padnĂ© migrace mezi verzemi
 */

if (!function_exists('panda_indexer_install')) {
    function panda_indexer_install() {

        // ------- vĂ˝chozĂ­ options -------
        $defaults = array(
            'panda_indexer_version'            => '1.5.5',
            'panda_indexer_enabled'            => true,
            'panda_indexer_whitelist_enabled'  => true,
            'panda_indexer_multisword_enabled' => 1,
            'panda_indexer_pagespeed_enabled'  => 0,
            'panda_indexer_pagespeed_api_key'  => '',
            'panda_indexer_last_run'           => 0,
            'panda_indexer_scheduler'          => 'panda_28d',
            'panda_indexer_cron_run'           => 'panda_indexer_cron_run',
            'panda_indexer_initial_lang'       => 'cs',
            'panda_indexer_woo_weights'        => array('category' => 1.0, 'tag' => 0.6),
        );

        foreach ($defaults as $k => $v) {
            if (get_option($k, null) === null) {
                add_option($k, $v);
            }
        }

        // ------- jazykovĂ˝ adresĂˇĹ™ (pokud chybĂ­) -------
        $lang_dir = trailingslashit(dirname(__DIR__)) . 'languages';
        if (!is_dir($lang_dir)) {
            wp_mkdir_p($lang_dir);
        }

        // ------- prvnĂ­ cron plĂˇn -------
        $hook = get_option('panda_indexer_cron_run', 'panda_indexer_cron_run');
        if (!wp_next_scheduled($hook)) {
            $sched = get_option('panda_indexer_scheduler', 'panda_28d');
            wp_schedule_event(time() + HOUR_IN_SECONDS, $sched, $hook);
        }

        // ------- pĹ™Ă­padnĂ© migrace mezi verzemi -------
        $current = get_option('panda_indexer_version', '0.0.0');
        if (version_compare($current, '1.5.5', '<')) {
            // sem pĹ™Ă­padnĂ© Ăşpravy dat pĹ™i upgrade
            update_option('panda_indexer_version', '1.5.5');
        }
    }
}

/**
 * Registrace activation hooku MUSĂŤ odkazovat na HLAVNĂŤ pluginovĂ˝ soubor.
 * (install.php mĂˇ vlastnĂ­ cestu, proto zde dopoÄŤĂ­tĂˇvĂˇme sprĂˇvnou cestu.)
 */
if (function_exists('register_activation_hook')) {
    $main_file = trailingslashit(dirname(__DIR__)) . 'panda-indexer.php';
    if (file_exists($main_file)) {
        register_activation_hook($main_file, 'panda_indexer_install');
    }
}
