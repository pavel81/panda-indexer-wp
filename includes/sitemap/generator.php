<?php
if (!defined('ABSPATH')) exit;

if (!defined('PANDA_INDEXER_OPT_SITEMAP_ENABLED'))      define('PANDA_INDEXER_OPT_SITEMAP_ENABLED',      'panda_indexer_sitemap_enabled');
if (!defined('PANDA_INDEXER_OPT_SITEMAP_PT'))           define('PANDA_INDEXER_OPT_SITEMAP_PT',           'panda_indexer_sitemap_post_types');
if (!defined('PANDA_INDEXER_OPT_SITEMAP_AUTO'))         define('PANDA_INDEXER_OPT_SITEMAP_AUTO',         'panda_indexer_sitemap_auto_approve');
if (!defined('PANDA_INDEXER_OPT_SITEMAP_LAST_TS'))      define('PANDA_INDEXER_OPT_SITEMAP_LAST_TS',      'panda_indexer_last_sitemap_ts');
if (!defined('PANDA_INDEXER_OPT_SITEMAP_PENDING'))      define('PANDA_INDEXER_OPT_SITEMAP_PENDING',      'panda_indexer_sitemap_pending');
if (!defined('PANDA_INDEXER_OPT_SITEMAP_PENDING_LIST')) define('PANDA_INDEXER_OPT_SITEMAP_PENDING_LIST', 'panda_indexer_sitemap_pending_list');

function panda_indexer_sitemap_paths(): array {
    $up  = wp_upload_dir();
    $dir = trailingslashit($up['basedir']) . 'panda-indexer';
    if (!is_dir($dir)) wp_mkdir_p($dir);
    return [
        'dir'      => $dir,
        'staging'  => $dir . '/sitemap-staging.xml',
        'live'     => $dir . '/sitemap.xml',
        'url_live' => trailingslashit($up['baseurl']) . 'panda-indexer/sitemap.xml',
        'url_stg'  => trailingslashit($up['baseurl']) . 'panda-indexer/sitemap-staging.xml',
    ];
}

function panda_indexer_sitemap_collect_new(int $since): array {
    $pts = (array) get_option(PANDA_INDEXER_OPT_SITEMAP_PT, ['post','page']);
    $pts = array_values(array_filter(array_map('sanitize_key', $pts)));
    if (empty($pts)) return [];

    $q = new WP_Query([
        'post_type'      => $pts,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
        'date_query'     => $since > 0 ? [['after' => gmdate('Y-m-d H:i:s', $since), 'inclusive' => true, 'column' => 'post_date_gmt']] : [],
        'posts_per_page' => 1000,
        'fields'         => 'ids',
        'no_found_rows'  => true,
        'ignore_sticky_posts' => true,
    ]);

    $urls = [];
    foreach ($q->posts as $pid) {
        $permalink = get_permalink($pid);
        if ($permalink) {
            $urls[] = [
                'loc'     => esc_url_raw($permalink),
                'lastmod' => get_post_modified_time('c', true, $pid),
            ];
        }
    }
    return $urls;
}

function panda_indexer_sitemap_load_live(): array {
    $paths = panda_indexer_sitemap_paths();
    if (!is_readable($paths['live'])) return [];
    $xml = @simplexml_load_file($paths['live']);
    if ($xml === false || !isset($xml->url)) return [];
    $out = [];
    foreach ($xml->url as $u) {
        $loc = trim((string) $u->loc);
        if ($loc === '') continue;
        $out[$loc] = [
            'loc'     => $loc,
            'lastmod' => isset($u->lastmod) ? trim((string) $u->lastmod) : null,
        ];
    }
    return $out;
}

function panda_indexer_build_sitemap(array $urls): string {
    $urls = array_values($urls);
    $xml  = [];
    $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
    $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $row) {
        $loc = esc_url($row['loc']);
        $lastmod = !empty($row['lastmod']) ? $row['lastmod'] : gmdate('c');
        $xml[] = '  <url>';
        $xml[] = '    <loc>' . esc_xml($loc) . '</loc>';
        $xml[] = '    <lastmod>' . esc_xml($lastmod) . '</lastmod>';
        $xml[] = '  </url>';
    }
    $xml[] = '</urlset>';
    return implode("\n", $xml) . "\n";
}

function panda_indexer_write_staging(array $new_urls): bool {
    $paths = panda_indexer_sitemap_paths();
    $live  = panda_indexer_sitemap_load_live();
    foreach ($new_urls as $row) {
        $live[$row['loc']] = [
            'loc'     => $row['loc'],
            'lastmod' => $row['lastmod'] ?? gmdate('c'),
        ];
    }
    $xml = panda_indexer_build_sitemap($live);
    $ok  = (bool) file_put_contents($paths['staging'], $xml);
    if ($ok) {
        update_option(PANDA_INDEXER_OPT_SITEMAP_PENDING, count($new_urls), false);
        update_option(PANDA_INDEXER_OPT_SITEMAP_PENDING_LIST, wp_list_pluck($new_urls, 'loc'), false);
    }
    return $ok;
}

function panda_indexer_publish_sitemap(): bool {
    $paths = panda_indexer_sitemap_paths();
    if (!is_readable($paths['staging'])) return false;
    $xml = (string) @file_get_contents($paths['staging']);
    if ($xml === '') return false;

    $ok = (bool) @file_put_contents($paths['live'], $xml);
    if ($ok) {
        @unlink($paths['staging']);
        update_option(PANDA_INDEXER_OPT_SITEMAP_PENDING, 0, false);
        update_option(PANDA_INDEXER_OPT_SITEMAP_PENDING_LIST, [], false);
        update_option(PANDA_INDEXER_OPT_SITEMAP_LAST_TS, time(), false);
        panda_indexer_ping_search_engines();
    }
    return $ok;
}

function panda_indexer_ping_search_engines(): void {
    $paths = panda_indexer_sitemap_paths();
    $sitemap_url = $paths['url_live'];
    $targets = [
        'https://www.google.com/ping?sitemap=' . rawurlencode($sitemap_url),
        'https://www.bing.com/ping?sitemap='   . rawurlencode($sitemap_url),
    ];
    foreach ($targets as $url) {
        wp_remote_get($url, ['timeout' => 10, 'sslverify' => true]);
    }
}

// Admin UI pro schvĂˇlenĂ­
add_action('admin_menu', function () {
    add_submenu_page(
        'panda-indexer',
        'Sitemap (NĂˇhled a publikace)',
        'Sitemap',
        'manage_options',
        'panda-indexer-sitemap',
        'panda_indexer_sitemap_admin_page'
    );
});

add_action('admin_post_panda_indexer_publish_sitemap', function () {
    if (!current_user_can('manage_options')) wp_die('Forbidden', 403);
    check_admin_referer('panda_indexer_publish_sitemap');

    $ok = panda_indexer_publish_sitemap();
    wp_safe_redirect(add_query_arg(['page'=>'panda-indexer-sitemap','status'=>$ok?'published':'failed'], admin_url('admin.php')));
    exit;
});

add_action('admin_post_panda_indexer_discard_staging', function () {
    if (!current_user_can('manage_options')) wp_die('Forbidden', 403);
    check_admin_referer('panda_indexer_discard_staging');

    $paths = panda_indexer_sitemap_paths();
    if (is_readable($paths['staging'])) @unlink($paths['staging']);
    update_option(PANDA_INDEXER_OPT_SITEMAP_PENDING, 0, false);
    update_option(PANDA_INDEXER_OPT_SITEMAP_PENDING_LIST, [], false);

    wp_safe_redirect(add_query_arg(['page'=>'panda-indexer-sitemap','status'=>'discarded'], admin_url('admin.php')));
    exit;
});

function panda_indexer_sitemap_admin_page(): void {
    if (!current_user_can('manage_options')) return;

    $paths   = panda_indexer_sitemap_paths();
    $pending = (int) get_option(PANDA_INDEXER_OPT_SITEMAP_PENDING, 0);
    $list    = (array) get_option(PANDA_INDEXER_OPT_SITEMAP_PENDING_LIST, []);
    $enabled = (bool) get_option(PANDA_INDEXER_OPT_SITEMAP_ENABLED, true);
    $auto    = (bool) get_option(PANDA_INDEXER_OPT_SITEMAP_AUTO, false);
    $pts     = (array) get_option(PANDA_INDEXER_OPT_SITEMAP_PT, ['post','page']);

    if (isset($_GET['status'])) {
        if ($_GET['status']==='published') echo '<div class="notice notice-success"><p>Sitemap publikovĂˇna.</p></div>';
        if ($_GET['status']==='failed')    echo '<div class="notice notice-error"><p>Publikace se nezdaĹ™ila.</p></div>';
        if ($_GET['status']==='discarded') echo '<div class="notice notice-warning"><p>Staging byl zahozen.</p></div>';
    }

    echo '<div class="wrap"><h1>Panda Indexer â€“ Sitemap</h1>';

    echo '<h2>NastavenĂ­</h2>';
    echo '<form method="post" action="options.php">';
    settings_fields('panda_indexer_sitemap');
    echo '<table class="form-table">';
    echo '<tr><th scope="row">Zapnout generovĂˇnĂ­ sitemap</th><td><label><input type="checkbox" name="'.esc_attr(PANDA_INDEXER_OPT_SITEMAP_ENABLED).'" value="1" '.checked($enabled, true, false).'> Ano</label></td></tr>';
    echo '<tr><th scope="row">Auto-publikace</th><td><label><input type="checkbox" name="'.esc_attr(PANDA_INDEXER_OPT_SITEMAP_AUTO).'" value="1" '.checked($auto, true, false).'> Bez schvĂˇlenĂ­ (nedoporuÄŤeno na produkci)</label></td></tr>';
    echo '<tr><th scope="row">Post types</th><td>';
    $all_pt = get_post_types(['public'=>true],'names');
    foreach ($all_pt as $pt) {
        echo '<label style="margin-right:12px"><input type="checkbox" name="'.esc_attr(PANDA_INDEXER_OPT_SITEMAP_PT).'[]" value="'.esc_attr($pt).'" '.checked(in_array($pt,$pts,true), true, false).'> '.esc_html($pt).'</label>';
    }
    echo '</td></tr>';
    echo '</table>';
    submit_button('UloĹľit nastavenĂ­');
    echo '</form>';

    echo '<hr><h2>Stav</h2>';
    echo '<p>Staging soubor: '.(is_readable($paths['staging']) ? '<a href="'.esc_url($paths['url_stg']).'" target="_blank">zobrazit</a>' : 'nenĂ­ k dispozici').'</p>';
    echo '<p>PublikovanĂˇ sitemap: '.(is_readable($paths['live']) ? '<a href="'.esc_url($paths['url_live']).'" target="_blank">'.esc_html($paths['url_live']).'</a>' : 'nenĂ­ k dispozici').'</p>';
    echo '<p><strong>ÄŚekĂˇ na schvĂˇlenĂ­:</strong> '.$pending.' URL</p>';

    if ($pending > 0 && is_readable($paths['staging'])) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="margin:12px 0">';
        echo '<input type="hidden" name="action" value="panda_indexer_publish_sitemap">';
        wp_nonce_field('panda_indexer_publish_sitemap');
        submit_button('âś… SchvĂˇlit a publikovat', 'primary', '', false);
        echo '</form>';

        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="display:inline">';
        echo '<input type="hidden" name="action" value="panda_indexer_discard_staging">';
        wp_nonce_field('panda_indexer_discard_staging');
        submit_button('đź—‘ď¸Ź Zahodit staging', 'secondary', '', false);
        echo '</form>';

        echo '<h3>NĂˇhled novĂ˝ch URL (max 200)</h3><ol style="max-height:280px;overflow:auto;padding-left:18px">';
        $i = 0;
        foreach ($list as $u) {
            echo '<li><code>'.esc_html($u).'</code></li>';
            if (++$i >= 200) { echo '<li>â€¦</li>'; break; }
        }
        echo '</ol>';
    }

    echo '</div>';
}

add_action('admin_init', function () {
    register_setting('panda_indexer_sitemap', PANDA_INDEXER_OPT_SITEMAP_ENABLED, ['type'=>'boolean','default'=>true]);
    register_setting('panda_indexer_sitemap', PANDA_INDEXER_OPT_SITEMAP_AUTO,     ['type'=>'boolean','default'=>false]);
    register_setting('panda_indexer_sitemap', PANDA_INDEXER_OPT_SITEMAP_PT,       ['type'=>'array','default'=>['post','page']]);
});
