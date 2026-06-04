<?php
if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function () {
    register_rest_route('panda-indexer/v1', '/integrations-status', [
        'methods'  => 'GET',
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
        'callback' => function (WP_REST_Request $req) {

            if (!function_exists('panda_indexer_detect_related_plugins')) {
                $detect_file = dirname(__DIR__) . '/integrations/detect-related.php';
                if (is_readable($detect_file)) require_once $detect_file;
            }

            $related = function_exists('panda_indexer_detect_related_plugins')
                ? panda_indexer_detect_related_plugins()
                : [
                    'seo_hub'  => ['installed'=>false,'active'=>false,'file'=>null,'version'=>null,'name'=>null],
                    'pagespeed'=> ['installed'=>false,'active'=>false,'file'=>null,'version'=>null,'name'=>null],
                ];

            $schedule  = (string) get_option('panda_indexer_schedule', 'panda_7d');
            $psi_on    = (bool)   get_option('panda_indexer_pagespeed_enabled', false);
            $psi_auto  = (bool)   get_option('panda_indexer_pagespeed_auto_disabled', false);
            $last_ts   = (int)    get_option('panda_indexer_last_sitemap_ts', 0);
            $pending   = (int)    get_option('panda_indexer_sitemap_pending', 0);

            $out = [
                'ok' => true,
                'plugins' => [
                    'seo_hub'  => $related['seo_hub'],
                    'pagespeed'=> $related['pagespeed'],
                ],
                'settings' => [
                    'schedule'                 => $schedule,
                    'internal_pagespeed'       => $psi_on,
                    'internal_pagespeed_note'  => $psi_auto ? 'InternĂ­ PSI bylo automaticky vypnuto kvĹŻli aktivnĂ­mu Panda PageSpeed pluginu.' : '',
                    'last_sitemap_timestamp'   => $last_ts,
                    'pending_sitemap_urls'     => $pending,
                ],
            ];

            return new WP_REST_Response($out, 200);
        }
    ]);
});
