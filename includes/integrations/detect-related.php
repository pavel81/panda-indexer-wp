<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('panda_indexer_get_all_plugins')) {
    function panda_indexer_get_all_plugins(): array {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        return function_exists('get_plugins') ? get_plugins() : [];
    }
}

function panda_indexer_detect_related_plugins(): array {
    $plugins = panda_indexer_get_all_plugins();
    $res = [
        'seo_hub' => ['installed'=>false,'active'=>false,'file'=>null,'version'=>null,'name'=>null],
        'pagespeed' => ['installed'=>false,'active'=>false,'file'=>null,'version'=>null,'name'=>null],
    ];

    foreach ($plugins as $file => $data) {
        $name = (string) ($data['Name'] ?? '');
        $ver  = (string) ($data['Version'] ?? '');
        $is_active = function_exists('is_plugin_active') ? is_plugin_active($file) : false;

        if ($name && stripos($name, 'Panda SEO Hub') !== false) {
            $res['seo_hub'] = ['installed'=>true,'active'=>(bool)$is_active,'file'=>$file,'version'=>$ver,'name'=>$name];
        }
        if ($name && (stripos($name, 'Panda PageSpeed') !== false || stripos($name, 'PageSpeed') !== false)) {
            $res['pagespeed'] = ['installed'=>true,'active'=>(bool)$is_active,'file'=>$file,'version'=>$ver,'name'=>$name];
        }
    }
    return $res;
}

add_action('admin_init', function () {
    if (!current_user_can('manage_options')) return;
    $d = panda_indexer_detect_related_plugins();
    if ($d['pagespeed']['active']) {
        $on = (bool) get_option('panda_indexer_pagespeed_enabled', false);
        if ($on) {
            update_option('panda_indexer_pagespeed_enabled', 0, false);
            update_option('panda_indexer_pagespeed_auto_disabled', 1, false);
        }
    } else {
        delete_option('panda_indexer_pagespeed_auto_disabled');
    }
});
