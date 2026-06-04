<?php
if (!defined('ABSPATH')) exit;

if (!defined('PANDA_INDEXER_OPT_PSI_ENABLED')) define('PANDA_INDEXER_OPT_PSI_ENABLED', 'panda_indexer_pagespeed_enabled');
if (!defined('PANDA_INDEXER_OPT_PSI_KEY'))     define('PANDA_INDEXER_OPT_PSI_KEY',     'panda_indexer_pagespeed_api_key');
if (!defined('PANDA_INDEXER_OPT_PSI_STRAT'))   define('PANDA_INDEXER_OPT_PSI_STRAT',   'panda_indexer_pagespeed_strategy');
if (!defined('PANDA_INDEXER_OPT_PSI_LIMIT'))   define('PANDA_INDEXER_OPT_PSI_LIMIT',   'panda_indexer_pagespeed_limit');
if (!defined('PANDA_INDEXER_OPT_PSI_KEEP'))    define('PANDA_INDEXER_OPT_PSI_KEEP',    'panda_indexer_pagespeed_keep');

function panda_indexer_pagespeed_collect_urls(int $limit): array {
    $limit = max(1, $limit);
    $out = [];

    $up = wp_upload_dir();
    $live = trailingslashit($up['basedir']) . 'panda-indexer/sitemap.xml';
    if (is_readable($live)) {
        $xml = @simplexml_load_file($live);
        if ($xml !== false && isset($xml->url)) {
            $all = [];
            foreach ($xml->url as $u) {
                $loc = trim((string) $u->loc);
                if ($loc !== '') $all[] = $loc;
            }
            $all = array_values(array_unique($all));
            $all = array_slice(array_reverse($all), 0, $limit);
            return array_reverse($all);
        }
    }

    $q = new WP_Query([
        'post_type'      => ['post','page'],
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
        'posts_per_page' => $limit,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);
    foreach ($q->posts as $pid) {
        $u = get_permalink($pid);
        if ($u) $out[] = esc_url_raw($u);
    }
    return $out;
}

function panda_indexer_run_pagespeed_check(): void {
    $enabled = (bool) get_option(PANDA_INDEXER_OPT_PSI_ENABLED, false);
    if (!$enabled) return;

    $apiKey   = trim((string) get_option(PANDA_INDEXER_OPT_PSI_KEY, ''));
    $strategy = in_array(get_option(PANDA_INDEXER_OPT_PSI_STRAT, 'mobile'), ['mobile','desktop'], true)
        ? get_option(PANDA_INDEXER_OPT_PSI_STRAT, 'mobile') : 'mobile';

    $limit    = max(1, (int) get_option(PANDA_INDEXER_OPT_PSI_LIMIT, 10));
    $keepMax  = max(10,(int) get_option(PANDA_INDEXER_OPT_PSI_KEEP,  200));

    $urls = panda_indexer_pagespeed_collect_urls($limit);
    if (empty($urls)) return;

    $results = get_option('panda_indexer_pagespeed_last', []);
    if (!is_array($results)) $results = [];
    $ts = time();

    foreach ($urls as $url) {
        $row = [
            'ts'       => $ts,
            'url'      => $url,
            'strategy' => $strategy,
            'ok'       => false,
            'code'     => null,
            'metrics'  => [],
            'error'    => null,
        ];

        $query = ['url' => $url, 'strategy' => $strategy];
        if ($apiKey !== '') $query['key'] = $apiKey;
        $endpoint = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        $resp = wp_remote_get($endpoint, [
            'timeout'   => 45,
            'sslverify' => true,
            'headers'   => ['Accept' => 'application/json'],
        ]);

        if (is_wp_error($resp)) {
            $row['error'] = $resp->get_error_message();
        } else {
            $row['code'] = (int) wp_remote_retrieve_response_code($resp);
            $body = (string) wp_remote_retrieve_body($resp);
            $data = json_decode($body, true);

            if ($row['code'] >= 200 && $row['code'] < 300 && is_array($data)) {
                $lh  = $data['lighthouseResult'] ?? [];
                $aud = $lh['audits'] ?? [];
                $cat = $lh['categories']['performance']['score'] ?? null;

                $row['metrics'] = [
                    'performance' => is_numeric($cat) ? round(((float)$cat)*100, 0) : null,
                    'FCP' => $aud['first-contentful-paint']['numericValue']   ?? null,
                    'LCP' => $aud['largest-contentful-paint']['numericValue'] ?? null,
                    'TTI' => $aud['interactive']['numericValue']              ?? null,
                    'CLS' => $aud['cumulative-layout-shift']['numericValue']  ?? null,
                    'TBT' => $aud['total-blocking-time']['numericValue']      ?? null,
                ];
                $row['ok'] = true;
            } else {
                $row['error'] = isset($data['error']['message']) ? (string) $data['error']['message'] : 'PSI error/invalid response';
            }
        }

        array_unshift($results, $row);
        if (count($results) > $keepMax) $results = array_slice($results, 0, $keepMax);
        if (!$row['ok']) error_log('[Panda Indexer][PageSpeed] URL: ' . $url . ' â€“ ERROR: ' . ($row['error'] ?? ''));
    }

    update_option('panda_indexer_pagespeed_last', $results, false);
}
