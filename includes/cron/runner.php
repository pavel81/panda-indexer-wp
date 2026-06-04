<?php
if (!defined('ABSPATH')) exit;

add_filter('cron_schedules', function(array $schedules) {
    $schedules['panda_7d']  = ['interval' => DAY_IN_SECONDS * 7,  'display' => __('Panda Indexer â€“ kaĹľdĂ˝ch 7 dnĂ­',  'panda-indexer')];
    $schedules['panda_14d'] = ['interval' => DAY_IN_SECONDS * 14, 'display' => __('Panda Indexer â€“ kaĹľdĂ˝ch 14 dnĂ­', 'panda-indexer')];
    $schedules['panda_28d'] = ['interval' => DAY_IN_SECONDS * 28, 'display' => __('Panda Indexer â€“ kaĹľdĂ˝ch 28 dnĂ­', 'panda-indexer')];
    return $schedules;
});

add_action('panda_indexer_cron_run', 'panda_indexer_run_cron');
function panda_indexer_run_cron(): void
{
    $log = function(string $msg) { error_log('[Panda Indexer Cron] ' . $msg); };
    $log('Start bÄ›hu');

    if (function_exists('panda_indexer_sitemap_cron_step')) {
        panda_indexer_sitemap_cron_step();
    }
    if (function_exists('panda_indexer_run_pagespeed_check')) {
        panda_indexer_run_pagespeed_check();
    }

    $log('Konec bÄ›hu');
}
