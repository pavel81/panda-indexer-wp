<?php
/**
 * Panda Indexer â€“ odinstalace
 * â€“ zruĹˇĂ­ cron, odstranĂ­ options
 * â€“ probÄ›hne pouze pĹ™i oficiĂˇlnĂ­ odinstalaci pluginu
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    // bezpeÄŤnost: pĹ™Ă­mĂ˝ pĹ™Ă­stup bez oficiĂˇlnĂ­ odinstalace
    exit;
}

if (!function_exists('panda_indexer_uninstall')) {
    function panda_indexer_uninstall() {

        // ZruĹˇit cron
        $hook = get_option('panda_indexer_cron_run', 'panda_indexer_cron_run');
        $ts   = wp_next_scheduled($hook);
        if ($ts) wp_unschedule_event($ts, $hook);

        // Odstranit vĹˇechny options pluginu
        $options = array(
            'panda_indexer_version',
            'panda_indexer_enabled',
            'panda_indexer_whitelist_enabled',
            'panda_indexer_multisword_enabled',
            'panda_indexer_pagespeed_enabled',
            'panda_indexer_pagespeed_api_key',
            'panda_indexer_last_run',
            'panda_indexer_scheduler',
            'panda_indexer_cron_run',
            'panda_indexer_initial_lang',
            'panda_indexer_woo_weights',
            'panda_indexer_pagespeed_auto_disabled',
        );

        foreach ($options as $opt) {
            delete_option($opt);
        }

        // zde pĹ™Ă­padnÄ› smaĹľ/archivuj dalĹˇĂ­ artefakty (cache, temp soubory apod.)
    }
}

/**
 * Registrace uninstall hooku â€“ odkaz opÄ›t na HLAVNĂŤ soubor.
 * (uninstall.php je v rootu, takĹľe cesta je snadnĂˇ.)
 */
if (function_exists('register_uninstall_hook')) {
    $main_file = __DIR__ . '/panda-indexer.php';
    if (file_exists($main_file)) {
        register_uninstall_hook($main_file, 'panda_indexer_uninstall');
    }
}
