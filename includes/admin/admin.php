<?php
/**
 * Admin â€“ Panda Indexer (kompletnĂ­)
 * UmĂ­stÄ›nĂ­: includes/admin/admin.php
 */
if (!defined('ABSPATH')) exit;

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
 * Ikona pluginu (lokĂˇlnÄ› â†’ WP.org â†’ null) + cache
 * â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
if (!function_exists('panda_indexer_get_plugin_icon_url')) {
function panda_indexer_get_plugin_icon_url(string $file, array $data): ?string {
    $abs = WP_PLUGIN_DIR . '/' . $file;
    if (!file_exists($abs)) return null;
    $base_url = plugins_url('', $abs);

    $candidates = [
        'assets/icon-256x256.png','assets/icon-192x192.png','assets/icon-128x128.png',
        'assets/icon-64x64.png','assets/icon.png','assets/icon.svg',
        'icon-256x256.png','icon-192x192.png','icon-128x128.png','icon-64x64.png',
        'icon.png','icon.svg','assets/img/icon.png','assets/img/icon.svg',
    ];
    foreach ($candidates as $rel) {
        $try_abs = trailingslashit(dirname($abs)) . $rel;
        if (is_readable($try_abs)) return trailingslashit($base_url) . $rel;
    }

    $slug = dirname($file);
    if ($slug && $slug !== '.' && preg_match('~^[a-z0-9-]+$~i', $slug)) {
        $cache_key = 'panda_idx_icon_' . md5($slug);
        $cached = get_transient($cache_key);
        if ($cached !== false) return $cached ?: null;

        if (!function_exists('plugins_api')) require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        $info = @plugins_api('plugin_information', ['slug' => $slug, 'fields' => ['icons' => true]]);
        if (!is_wp_error($info) && !empty($info->icons) && is_array($info->icons)) {
            foreach (['svg','2x','1x','default'] as $k) {
                if (!empty($info->icons[$k])) {
                    $url = (string)$info->icons[$k];
                    set_transient($cache_key, $url, DAY_IN_SECONDS);
                    return $url;
                }
            }
        }
        set_transient($cache_key, '', HOUR_IN_SECONDS);
    }
    return null;
}}
/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */

if (!function_exists('panda_indexer_detect_related_plugins')) {
    function panda_indexer_detect_related_plugins(): array {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $plugins = function_exists('get_plugins') ? get_plugins() : [];
        $res = [
            'seo_hub'  => ['installed'=>false,'active'=>false,'file'=>null,'version'=>null,'name'=>null],
            'pagespeed'=> ['installed'=>false,'active'=>false,'file'=>null,'version'=>null,'name'=>null],
        ];
        foreach ($plugins as $file => $data) {
            $name = (string) ($data['Name'] ?? '');
            $ver  = (string) ($data['Version'] ?? '');
            $act  = function_exists('is_plugin_active') ? is_plugin_active($file) : false;
            if ($name && stripos($name, 'Panda SEO Hub') !== false) {
                $res['seo_hub'] = ['installed'=>true,'active'=>$act,'file'=>$file,'version'=>$ver,'name'=>$name];
            }
            if ($name && (stripos($name, 'Panda PageSpeed') !== false || stripos($name, 'PageSpeed') !== false)) {
                $res['pagespeed'] = ['installed'=>true,'active'=>$act,'file'=>$file,'version'=>$ver,'name'=>$name];
            }
        }
        return $res;
    }
}

/* Enqueue assets pouze pro naĹˇe strĂˇnky */
add_action('admin_enqueue_scripts', function ($hook) {
    if (!isset($_GET['page']) || !in_array($_GET['page'], ['panda-indexer','panda-indexer-plugins'], true)) return;

    wp_enqueue_style('dashicons');

    $css_rel = '../../assets/css/admin.css';
    $js_rel  = '../../assets/js/admin.js';

    wp_enqueue_style(
        'panda-indexer-admin',
        plugins_url($css_rel, __FILE__),
        [],
        defined('PANDA_INDEXER_VERSION') ? PANDA_INDEXER_VERSION : '1.0'
    );
    wp_enqueue_script(
        'panda-indexer-admin',
        plugins_url($js_rel, __FILE__),
        ['jquery'],
        defined('PANDA_INDEXER_VERSION') ? PANDA_INDEXER_VERSION : '1.0',
        true
    );
});

/* Menu: hlavnĂ­ + karta â€žDostupnĂ© pluginyâ€ś */
if (!has_action('admin_menu', 'panda_indexer_register_menu')) {
    add_action('admin_menu', 'panda_indexer_register_menu');
}
function panda_indexer_register_menu() {
    add_menu_page(
        __('Panda Indexer', 'panda-indexer'),
        'Panda Indexer',
        'manage_options',
        'panda-indexer',
        'panda_indexer_render_page',
        'dashicons-index-card',
        56
    );

    add_submenu_page(
        'panda-indexer',
        __('DostupnĂ© pluginy', 'panda-indexer'),
        __('DostupnĂ© pluginy', 'panda-indexer'),
        'manage_options',
        'panda-indexer-plugins',
        'panda_indexer_render_plugins_page',
        20
    );
}

/* Registrace nastavenĂ­ (whitelist, Woo vĂˇhy, plĂˇn cronu, PageSpeed) */
add_action('admin_init', function () {

    // VĂ­ceslovnĂ© nĂˇzvy
    add_settings_section('panda_indexer_multiword_section', __('VĂ­ceslovnĂ© nĂˇzvy', 'panda-indexer'), '__return_false', 'panda-indexer');
    register_setting('panda_indexer', 'panda_indexer_multiword_enabled', ['type'=>'boolean','default'=>true]);
    add_settings_field('panda_indexer_multiword_enabled', __('PouĹľĂ­t whitelist', 'panda-indexer'), function () {
        $val = (bool) get_option('panda_indexer_multiword_enabled', true); ?>
        <label>
            <input type="checkbox" name="panda_indexer_multiword_enabled" value="1" <?php checked($val); ?>>
            <?php echo esc_html__('Zapnout whitelist pro vĂ­ceslovnĂ© nĂˇzvy (stopwords uprostĹ™ed tolerovanĂ©; oĹ™ez zaÄŤĂˇtku/konce).', 'panda-indexer'); ?>
        </label>
        <?php
    }, 'panda-indexer', 'panda_indexer_multiword_section');

    // Woo vĂˇhy
    add_settings_section('panda_indexer_wc_section', __('WooCommerce vĂˇhy', 'panda-indexer'), '__return_false', 'panda-indexer');
    register_setting('panda_indexer', 'panda_indexer_wc_weight_cat', [
        'type'=>'number','sanitize_callback'=>function($v){$v=(float)$v; if($v<0)$v=0;if($v>5)$v=5; return round($v,2);}, 'default'=>1.0
    ]);
    register_setting('panda_indexer', 'panda_indexer_wc_weight_tag', [
        'type'=>'number','sanitize_callback'=>function($v){$v=(float)$v; if($v<0)$v=0;if($v>5)$v=5; return round($v,2);}, 'default'=>0.6
    ]);
    add_settings_field('panda_indexer_wc_weight_cat', __('VĂˇha: kategorie', 'panda-indexer'), 'panda_indexer_field_wc_weight_cat', 'panda-indexer', 'panda_indexer_wc_section');
    add_settings_field('panda_indexer_wc_weight_tag', __('VĂˇha: ĹˇtĂ­tky', 'panda-indexer'),    'panda_indexer_field_wc_weight_tag', 'panda-indexer', 'panda_indexer_wc_section');

    // Cron
    add_settings_section('panda_indexer_cron_section', __('PlĂˇnovĂˇnĂ­ (Cron)', 'panda-indexer'), '__return_false', 'panda-indexer');
    register_setting('panda_indexer', 'panda_indexer_schedule', [
        'type'=>'string',
        'sanitize_callback'=>function($v){$a=['panda_7d','panda_14d','panda_28d']; return in_array($v,$a,true)?$v:'panda_7d';},
        'default'=>'panda_7d'
    ]);
    add_settings_field('panda_indexer_schedule', __('Interval bÄ›hu', 'panda-indexer'), function () {
        $sched = (string) get_option('panda_indexer_schedule', 'panda_7d'); ?>
        <select name="panda_indexer_schedule">
            <option value="panda_7d"  <?php selected($sched,'panda_7d');  ?>><?php echo esc_html__('KaĹľdĂ˝ch 7 dnĂ­', 'panda-indexer'); ?></option>
            <option value="panda_14d" <?php selected($sched,'panda_14d'); ?>><?php echo esc_html__('KaĹľdĂ˝ch 14 dnĂ­', 'panda-indexer'); ?></option>
            <option value="panda_28d" <?php selected($sched,'panda_28d'); ?>><?php echo esc_html__('KaĹľdĂ˝ch 28 dnĂ­', 'panda-indexer'); ?></option>
        </select>
        <p class="description"><?php echo esc_html__('ZmÄ›na se okamĹľitÄ› propĂ­Ĺˇe do WP-Cron plĂˇnu.', 'panda-indexer'); ?></p>
        <?php
    }, 'panda-indexer', 'panda_indexer_cron_section');

    // Whitelist â€“ seznam pluginĹŻ (zĹŻstĂˇvĂˇ uloĹľen v jednĂ© options)
    add_settings_section('panda_indexer_plugins_section', __('Aplikace whitelistu na pluginy', 'panda-indexer'), function () {
        echo '<p class="description">'.esc_html__('Vyberte pluginy, u kterĂ˝ch se mĂˇ uplatnit whitelist vĂ­ceslovnĂ˝ch nĂˇzvĹŻ. KompletnĂ­ viz karta â€žDostupnĂ© pluginyâ€ś.', 'panda-indexer').'</p>';
    }, 'panda-indexer');
    register_setting('panda_indexer', 'panda_indexer_plugin_whitelist', [
        'type'=>'array',
        'sanitize_callback'=>function($arr){ if(!is_array($arr)) return []; return array_values(array_unique(array_map('sanitize_text_field',$arr))); },
        'default'=>[],
    ]);
    // Na hlavnĂ­ stranÄ› nechĂˇme jednoduchĂ˝ switch â€žPouĹľĂ­t pro vĹˇechnyâ€ś + link na kartu, mĹ™Ă­Ĺľka je na samostatnĂ© kartÄ›.

    // PageSpeed (PSI)
    add_settings_section('panda_indexer_psi_section', __('PageSpeed (Google PSI)', 'panda-indexer'), '__return_false', 'panda-indexer');
    register_setting('panda_indexer','panda_indexer_pagespeed_enabled',['type'=>'boolean','default'=>false]);
    register_setting('panda_indexer','panda_indexer_pagespeed_api_key',['type'=>'string','default'=>'']);
    register_setting('panda_indexer','panda_indexer_pagespeed_strategy',['type'=>'string','default'=>'mobile']);
    register_setting('panda_indexer','panda_indexer_pagespeed_limit',['type'=>'number','default'=>10]);
    register_setting('panda_indexer','panda_indexer_pagespeed_keep',['type'=>'number','default'=>200]);
    add_settings_field('panda_indexer_pagespeed_enabled',  __('Zapnout mÄ›Ĺ™enĂ­', 'panda-indexer'), 'panda_indexer_field_psi_enabled',  'panda-indexer', 'panda_indexer_psi_section');
    add_settings_field('panda_indexer_pagespeed_api_key',  __('API Key', 'panda-indexer'),         'panda_indexer_field_psi_key',      'panda-indexer', 'panda_indexer_psi_section');
    add_settings_field('panda_indexer_pagespeed_strategy', __('Strategie', 'panda-indexer'),       'panda_indexer_field_psi_strategy', 'panda-indexer', 'panda_indexer_psi_section');
    add_settings_field('panda_indexer_pagespeed_limit',    __('PoÄŤet URL / bÄ›h', 'panda-indexer'), 'panda_indexer_field_psi_limit',    'panda-indexer', 'panda_indexer_psi_section');
    add_settings_field('panda_indexer_pagespeed_keep',     __('Historie (poÄŤet)', 'panda-indexer'),'panda_indexer_field_psi_keep',     'panda-indexer', 'panda_indexer_psi_section');
});

/* ===== Woo vĂˇhy â€“ renderery ===== */
function panda_indexer_field_wc_weight_cat() {
    $v = (float) get_option('panda_indexer_wc_weight_cat', 1.0); ?>
    <div class="panda-indexer-field">
        <input type="number" class="small-text" name="panda_indexer_wc_weight_cat" id="panda_indexer_wc_weight_cat"
               step="0.1" min="0" max="5" value="<?php echo esc_attr($v); ?>" />
        <span class="panda-tip" data-tip="<?php echo esc_attr__('Kolik mĂˇ kategorie pĹ™ispÄ›t k finĂˇlnĂ­mu skĂłre/prioritÄ› pro indexer. DoporuÄŤeno 0.5â€“2.0.', 'panda-indexer'); ?>">
            <span class="dashicons dashicons-editor-help"></span>
        </span>
        <p class="description"><?php echo esc_html__('DoporuÄŤenĂ˝ rozsah: 0.5â€“2.0 (vĂ˝chozĂ­ 1.0)', 'panda-indexer'); ?></p>
    </div>
<?php }
function panda_indexer_field_wc_weight_tag() {
    $v = (float) get_option('panda_indexer_wc_weight_tag', 0.6); ?>
    <div class="panda-indexer-field">
        <input type="number" class="small-text" name="panda_indexer_wc_weight_tag" id="panda_indexer_wc_weight_tag"
               step="0.1" min="0" max="5" value="<?php echo esc_attr($v); ?>" />
        <span class="panda-tip" data-tip="<?php echo esc_attr__('Vliv produktovĂ˝ch ĹˇtĂ­tkĹŻ na skĂłre/prioritu. DoporuÄŤeno 0.2â€“1.0.', 'panda-indexer'); ?>">
            <span class="dashicons dashicons-editor-help"></span>
        </span>
        <p class="description"><?php echo esc_html__('DoporuÄŤenĂ˝ rozsah: 0.2â€“1.0 (vĂ˝chozĂ­ 0.6)', 'panda-indexer'); ?></p>
    </div>
<?php }

/* ===== PageSpeed â€“ pole ===== */
function panda_indexer_field_psi_enabled() {
    $det = panda_indexer_detect_related_plugins();
    $ext_on = $det['pagespeed']['active'];
    $on  = (bool) get_option('panda_indexer_pagespeed_enabled', false); ?>
    <label>
        <input type="checkbox" name="panda_indexer_pagespeed_enabled" value="1" <?php checked($on && !$ext_on); ?> <?php disabled($ext_on); ?>>
        <?php echo esc_html__('Zapnout internĂ­ mÄ›Ĺ™enĂ­ PageSpeed (PSI)', 'panda-indexer'); ?>
    </label>
    <?php if ($ext_on): ?>
        <p class="description"><?php echo esc_html__('Je aktivnĂ­ plugin Panda PageSpeed â€“ internĂ­ PSI se vypĂ­nĂˇ, aby nedochĂˇzelo k duplicitĂˇm.', 'panda-indexer'); ?></p>
    <?php endif;
}
function panda_indexer_field_psi_key() {
    $det = panda_indexer_detect_related_plugins();
    $ext_on = $det['pagespeed']['active'];
    $key = (string) get_option('panda_indexer_pagespeed_api_key', ''); ?>
    <input type="text" class="regular-text" name="panda_indexer_pagespeed_api_key" value="<?php echo esc_attr($key); ?>" placeholder="AIza..." <?php disabled($ext_on); ?>>
    <p class="description"><?php echo esc_html__('VolitelnĂ© (doporuÄŤeno) â€“ zvĂ˝ĹˇĂ­ limity API a spolehlivost.', 'panda-indexer'); ?></p>
<?php }
function panda_indexer_field_psi_strategy() {
    $det = panda_indexer_detect_related_plugins();
    $ext_on = $det['pagespeed']['active'];
    $str = (string) get_option('panda_indexer_pagespeed_strategy', 'mobile'); ?>
    <select name="panda_indexer_pagespeed_strategy" <?php disabled($ext_on); ?>>
        <option value="mobile"  <?php selected($str,'mobile');  ?>>Mobile</option>
        <option value="desktop" <?php selected($str,'desktop'); ?>>Desktop</option>
    </select>
<?php }
function panda_indexer_field_psi_limit() {
    $det = panda_indexer_detect_related_plugins();
    $ext_on = $det['pagespeed']['active'];
    $v = (int) get_option('panda_indexer_pagespeed_limit', 10); ?>
    <input type="number" name="panda_indexer_pagespeed_limit" value="<?php echo esc_attr($v); ?>" min="1" max="100" <?php disabled($ext_on); ?>>
<?php }
function panda_indexer_field_psi_keep() {
    $det = panda_indexer_detect_related_plugins();
    $ext_on = $det['pagespeed']['active'];
    $v = (int) get_option('panda_indexer_pagespeed_keep', 200); ?>
    <input type="number" name="panda_indexer_pagespeed_keep" value="<?php echo esc_attr($v); ?>" min="10" max="2000" <?php disabled($ext_on); ?>>
<?php }

/* ===== HlavnĂ­ karta â€“ nastavenĂ­ ===== */
function panda_indexer_render_page() {
    if (!current_user_can('manage_options')) return;

    add_action('admin_head', function () {
        $screen = get_current_screen();
        if (!$screen || $screen->id !== 'toplevel_page_panda-indexer') return;

        $screen->add_help_tab([
            'id'    => 'panda_indexer_wc_weights',
            'title' => __('WooCommerce vĂˇhy', 'panda-indexer'),
            'content' =>
                '<p><strong>Co je â€žvĂˇhaâ€ś?</strong> ÄŚĂ­selnĂ˝ koeficient, kterĂ˝m se nĂˇsobĂ­ pĹ™Ă­nos kategorie/ĹˇtĂ­tkĹŻ do vĂ˝slednĂ© priority a indexace.</p>'.
                '<p><strong>DoporuÄŤenĂ­:</strong> Kategorie obvykle 0.8â€“1.5, ĹˇtĂ­tky 0.3â€“0.8. ZmÄ›ny se projevĂ­ pĹ™i pĹ™Ă­ĹˇtĂ­m bÄ›hu cronu nebo ruÄŤnĂ­ akci.</p>'
        ]);
        $screen->set_help_sidebar(
            '<p><strong>Tipy:</strong></p><ul>'.
            '<li>Hodnoty jsou bezrozmÄ›rnĂ©; 1.0 = neutrĂˇlnĂ­.</li>'.
            '<li>Rozsah je limitovĂˇn 0â€“5 (plugin sanitizuje).</li>'.
            '<li>â€žDostupnĂ© pluginyâ€ś zobrazĂ­ mĹ™Ă­Ĺľku s ikonami a whitelist checkboxy.</li>'.
            '</ul>'
        );
    });

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__('Panda Indexer â€“ NastavenĂ­', 'panda-indexer'); ?></h1>

        <div style="margin:12px 0 18px;">
            <a class="button button-secondary" href="<?php echo esc_url( admin_url('admin.php?page=panda-indexer-plugins') ); ?>">
                <?php echo esc_html__('OtevĹ™Ă­t kartu â€žDostupnĂ© pluginyâ€ś', 'panda-indexer'); ?>
            </a>
        </div>

        <form method="post" action="options.php">
            <?php
            settings_fields('panda_indexer');
            do_settings_sections('panda-indexer');
            submit_button(__('UloĹľit zmÄ›ny', 'panda-indexer'));
            ?>
        </form>
    </div>
    <?php
}

/* ===== Karta: DostupnĂ© pluginy (mĹ™Ă­Ĺľka s ikonami + whitelist) ===== */
function panda_indexer_render_plugins_page() {
    if (!current_user_can('manage_options')) return;

    $chosen = (array) get_option('panda_indexer_plugin_whitelist', []);
    ?>
    <div class="wrap">
      <h1><?php echo esc_html__('Panda Indexer â€“ DostupnĂ© pluginy', 'panda-indexer'); ?></h1>
      <p class="description">
        <?php echo esc_html__('Vyberte pluginy, u kterĂ˝ch se mĂˇ uplatnit whitelist vĂ­ceslovnĂ˝ch nĂˇzvĹŻ. Ikona a popis jsou pĹ™evzatĂ© z pluginu / WordPress.org.', 'panda-indexer'); ?>
      </p>

      <form method="post" action="options.php">
        <?php
          settings_fields('panda_indexer');
          panda_indexer_plugins_grid($chosen);
          submit_button(__('UloĹľit vĂ˝bÄ›r', 'panda-indexer'));
        ?>
      </form>
    </div>
    <?php
}

function panda_indexer_plugins_grid(array $chosen) {
    if (!function_exists('get_plugins')) require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $plugins = function_exists('get_plugins') ? get_plugins() : [];

    echo '<p><label><input type="checkbox" onclick="pandaIndexerToggleAll(this)"> '.
         esc_html__('PouĹľĂ­t whitelist pro vĹˇechny', 'panda-indexer').'</label></p>';

    echo '<div class="panda-plugin-grid">';

    foreach ($plugins as $file => $data) {
        $active   = function_exists('is_plugin_active') ? is_plugin_active($file) : false;
        $checked  = in_array($file, $chosen, true);
        $icon_url = panda_indexer_get_plugin_icon_url($file, $data);

        $name = esc_html($data['Name'] ?? $file);
        $desc_raw = isset($data['Description']) ? wp_strip_all_tags($data['Description']) : '';
        $desc = esc_html(mb_strimwidth($desc_raw, 0, 160, 'â€¦', 'UTF-8'));

        echo '<div class="panda-plugin-card">';

            echo '<div class="panda-plugin-card__icon-wrap">';
            if ($icon_url) {
                echo '<img class="panda-plugin-card__icon" src="'.esc_url($icon_url).'" alt="" loading="lazy">';
            } else {
                echo '<span class="panda-plugin-card__icon dashicons dashicons-admin-plugins" aria-hidden="true"></span>';
            }
            echo '</div>';

            echo '<div class="panda-plugin-card__body">';
                echo '<div class="panda-plugin-card__title">'.$name.'</div>';
                if ($desc) {
                    echo '<div class="panda-plugin-card__desc">'.$desc.'</div>';
                }
                echo '<div class="panda-plugin-card__meta">';
                    echo $active ? '<span class="panda-badge active">'.esc_html__('AktivnĂ­','panda-indexer').'</span>' : '<span class="panda-badge">'.esc_html__('NeaktivnĂ­','panda-indexer').'</span>';
                    echo '<label class="panda-plugin-card__check"><input type="checkbox" name="panda_indexer_plugin_whitelist[]" value="'.esc_attr($file).'" '.checked($checked, true, false).'> '.esc_html__('Whitelist','panda-indexer').'</label>';
                echo '</div>';
            echo '</div>';

        echo '</div>';
    }

    echo '</div>';

    echo '<script>
    function pandaIndexerToggleAll(cb){
        document.querySelectorAll(\'input[name="panda_indexer_plugin_whitelist[]"]\').forEach(x=>x.checked=cb.checked);
    }
    </script>';
}
