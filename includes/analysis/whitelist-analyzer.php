<?php
if (!defined('ABSPATH')) exit;

function panda_indexer_analyze_multiword(string $title, string $lang = 'cs'): array {
    $title = trim(preg_replace('~\s+~u', ' ', $title));
    if ($title === '') return ['tokens'=>[], 'kept'=>[]];

    $stop = [];
    $path = dirname(__DIR__, 2) . '/languages/' . $lang . '.txt';
    if (is_readable($path)) {
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $w) {
            $w = trim($w);
            if ($w !== '') $stop[mb_strtolower($w, 'UTF-8')] = true;
        }
    }

    $parts = preg_split('~[\s/|,;:-]+~u', $title) ?: [];
    $buf   = [];
    $kept  = [];

    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') continue;
        $isStop = isset($stop[mb_strtolower($p, 'UTF-8')]);
        if (!$isStop) {
            $buf[] = $p;
        } else {
            if (!empty($buf)) $buf[] = $p;
        }
    }

    if (!empty($buf)) {
        while (!empty($buf) && isset($stop[mb_strtolower($buf[0], 'UTF-8')])) array_shift($buf);
        while (!empty($buf) && isset($stop[mb_strtolower(end($buf), 'UTF-8')])) array_pop($buf);
        if (!empty($buf)) $kept[] = implode(' ', $buf);
    }

    return ['tokens' => $parts, 'kept' => $kept];
}
