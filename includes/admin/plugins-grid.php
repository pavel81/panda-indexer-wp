<?php
if (!defined('ABSPATH')) exit;

/**
 * MĹ™Ă­Ĺľka pluginĹŻ dostupnĂ˝ch v instalaci (pro whitelist nastavenĂ­ atd.)
 * â€“ jednoduchĂ˝ vĂ˝pis s kartami 4â€“5 na Ĺ™Ăˇdek (flex)
 */

if (!function_exists('panda_indexer_render_plugins_grid')) {
function panda_indexer_render_plugins_grid() {
    if (!current_user_can('activate_plugins')) {
        wp_die(__('NemĂˇte oprĂˇvnÄ›nĂ­ zobrazit tuto strĂˇnku.', 'panda-indexer'));
    }

    if (!function_exists('get_plugins')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $plugins = get_plugins();

    // CSS inline (aby to hned fungovalo i bez enqueue souborĹŻ)
    echo '<div class="wrap"><h1>Panda Indexer â€“ nainstalovanĂ© pluginy</h1>';
    echo '<style>
        .pi-grid{display:flex;flex-wrap:wrap;gap:16px;margin-top:12px}
        .pi-card{flex:1 1 calc(20% - 16px);min-width:220px;max-width:260px;background:#fff;border:1px solid #ddd;border-radius:8px;padding:16px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
        .pi-card .pi-icon{width:64px;height:64px;margin:0 auto 8px;display:block;border-radius:8px;background:#f3f4f5;display:flex;align-items:center;justify-content:center;font-size:28px;color:#777}
        .pi-card h3{margin:8px 0 6px;font-size:16px}
        .pi-card p{margin:0;font-size:13px;color:#555;line-height:1.4}
        @media (max-width:1200px){.pi-card{flex-basis:calc(25% - 16px)}}
        @media (max-width:992px){.pi-card{flex-basis:calc(33.333% - 16px)}}
        @media (max-width:782px){.pi-card{flex-basis:calc(50% - 16px)}}
        @media (max-width:480px){.pi-card{flex-basis:100%}}
    </style>';

    echo '<div class="pi-grid">';
    foreach ($plugins as $file => $data) {
        $name = isset($data['Name']) ? $data['Name'] : basename($file);
        $desc = isset($data['Description']) ? wp_kses_post($data['Description']) : '';
        $icon = panda_indexer_guess_plugin_icon($file);

        echo '<div class="pi-card">';
        if ($icon) {
            echo '<img class="pi-icon" src="' . esc_url($icon) . '" alt="" />';
        } else {
            // fallback â€“ Dashicons puzzle
            echo '<div class="pi-icon"><span class="dashicons dashicons-admin-plugins"></span></div>';
        }
        echo '<h3>' . esc_html($name) . '</h3>';
        if ($desc !== '') {
            echo '<p>' . $desc . '</p>';
        } else {
            echo '<p><em>Bez popisu.</em></p>';
        }
        echo '</div>';
    }
    echo '</div></div>';
}}

/**
 * Zkusmo najde ikonku pluginu v jeho sloĹľce (bÄ›ĹľnĂ© konvence).
 * VracĂ­ URL nebo prĂˇzdnĂ˝ string.
 */
if (!function_exists('panda_indexer_guess_plugin_icon')) {
function panda_indexer_guess_plugin_icon(string $plugin_file): string {
    $abs = WP_PLUGIN_DIR . '/' . $plugin_file;
    $dir = dirname($abs);
    $rel = plugin_dir_url($plugin_file); // URL k souboru, WP si to dopoÄŤĂ­tĂˇ

    $candidates = [
        'assets/icon-256x256.png',
        'assets/icon-256x256.jpg',
        'assets/icon-256x256.svg',
        'assets/icon-128x128.png',
        'assets/icon.png',
        'icon-128x128.png',
        'icon.png',
        'logo.png',
        'logo.svg',
    ];

    foreach ($candidates as $relpath) {
        $p = trailingslashit($dir) . $relpath;
        if (file_exists($p) && is_readable($p)) {
            // z URL k pluginu odĹ™Ă­zneme vlastnĂ­ soubor a doplnĂ­me relativnĂ­ cestu
            $base_url = trailingslashit(plugin_dir_url($plugin_file));
            return $base_url . ltrim($relpath, '/');
        }
    }
    return '';
}}
