<?php
if (!defined('ABSPATH')) exit;

add_filter('panda_indexer_item_weight', function ($weight, $post_id) {
    if (get_post_type($post_id) !== 'product') return $weight;

    $cfg  = (array) get_option('panda_indexer_weights', ['product_cat'=>1.0, 'product_tag'=>0.6]);
    $cats = wp_get_post_terms($post_id, 'product_cat', ['fields'=>'ids']);
    $tags = wp_get_post_terms($post_id, 'product_tag', ['fields'=>'ids']);

    if (!is_wp_error($cats) && !empty($cats)) $weight += (float) ($cfg['product_cat'] ?? 1.0);
    if (!is_wp_error($tags) && !empty($tags)) $weight += (float) ($cfg['product_tag'] ?? 0.6);

    return $weight;
}, 10, 2);
