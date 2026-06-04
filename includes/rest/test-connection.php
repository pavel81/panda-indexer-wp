<?php
if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function () {
    register_rest_route('panda-indexer/v1', '/test-connection', [
        'methods'  => 'POST',
        'permission_callback' => function () { return current_user_can('manage_options'); },
        'callback' => function (WP_REST_Request $r) {
            return new WP_REST_Response(['ok'=>true, 'time'=>time()], 200);
        }
    ]);
});
