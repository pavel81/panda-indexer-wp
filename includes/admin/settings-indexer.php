<?php
if (!defined('ABSPATH')) exit;

function panda_indexer_register_settings() {
    register_setting('panda_indexer', 'panda_indexer_multiword_enabled', ['type'=>'boolean','default'=>true]);
    register_setting('panda_indexer', 'panda_indexer_plugin_whitelist',  ['type'=>'array','default'=>[]]);
    register_setting('panda_indexer', 'panda_indexer_weights',           ['type'=>'array','default'=>['product_cat'=>1.0,'product_tag'=>0.6]]);
    register_setting('panda_indexer', 'panda_indexer_schedule',          ['type'=>'string','default'=>'panda_7d']);

    register_setting('panda_indexer', 'panda_indexer_pagespeed_enabled',  ['type'=>'boolean','default'=>false]);
    register_setting('panda_indexer', 'panda_indexer_pagespeed_api_key',  ['type'=>'string','default'=>'']);
    register_setting('panda_indexer', 'panda_indexer_pagespeed_strategy', ['type'=>'string','default'=>'mobile']);
    register_setting('panda_indexer', 'panda_indexer_pagespeed_limit',    ['type'=>'integer','default'=>10]);
    register_setting('panda_indexer', 'panda_indexer_pagespeed_keep',     ['type'=>'integer','default'=>200]);
}
add_action('admin_init', 'panda_indexer_register_settings');

function panda_indexer_settings_menu(){
    add_menu_page(
        'Panda Indexer','Panda Indexer','manage_options','panda-indexer',
        'panda_indexer_settings_page','dashicons-filter',58
    );
}
add_action('admin_menu', 'panda_indexer_settings_menu');

function panda_indexer_settings_page() {
    if (!current_user_can('manage_options')) return;

    if (!function_exists('get_plugins')) require_once ABSPATH . 'wp-admin/includes/plugin.php';

    $multi   = (bool)  get_option('panda_indexer_multiword_enabled', true);
    $chosen  = (array) get_option('panda_indexer_plugin_whitelist', []);
    $weights = (array) get_option('panda_indexer_weights', ['product_cat'=>1.0,'product_tag'=>0.6]);
    $sched   = (string) get_option('panda_indexer_schedule', 'panda_7d');
    $plugins = function_exists('get_plugins') ? get_plugins() : [];

    $psi_on   = (bool)  get_option('panda_indexer_pagespeed_enabled', false);
    $psi_key  = (string)get_option('panda_indexer_pagespeed_api_key', '');
    $psi_str  = (string)get_option('panda_indexer_pagespeed_strategy', 'mobile');
    $psi_lim  = (int)   get_option('panda_indexer_pagespeed_limit', 10);
    $psi_keep = (int)   get_option('panda_indexer_pagespeed_keep', 200);

    if (!function_exists('panda_indexer_detect_related_plugins')) {
        require_once dirname(__DIR__) . '/integrations/detect-related.php';
    }
    $det = panda_indexer_detect_related_plugins();
    $seo = $det['seo_hub'];
    $pps = $det['pagespeed'];
    $psi_disabled_by_external = $pps['active'];
    ?>
    <div class="wrap">
      <h1>Panda Indexer â€“ NastavenĂ­</h1>

      <h2 class="title">SouvisejĂ­cĂ­ pluginy</h2>
      <table class="widefat striped" style="max-width:900px;margin-bottom:20px">
        <thead><tr><th>Plugin</th><th>Stav</th><th>Verze</th><th>UmĂ­stÄ›nĂ­</th></tr></thead>
        <tbody>
          <tr>
            <td><?php echo esc_html($seo['name'] ?: 'Panda SEO Hub'); ?></td>
            <td><?php echo $seo['installed'] ? ($seo['active'] ? 'AktivnĂ­' : 'NainstalovĂˇn, neaktivnĂ­') : 'NenainstalovĂˇn'; ?></td>
            <td><?php echo esc_html($seo['version'] ?: 'â€”'); ?></td>
            <td><code><?php echo esc_html($seo['file'] ?: 'â€”'); ?></code></td>
          </tr>
          <tr>
            <td><?php echo esc_html($pps['name'] ?: 'Panda PageSpeed'); ?></td>
            <td><?php echo $pps['installed'] ? ($pps['active'] ? 'AktivnĂ­' : 'NainstalovĂˇn, neaktivnĂ­') : 'NenainstalovĂˇn'; ?></td>
            <td><?php echo esc_html($pps['version'] ?: 'â€”'); ?></td>
            <td><code><?php echo esc_html($pps['file'] ?: 'â€”'); ?></code></td>
          </tr>
        </tbody>
      </table>

      <form method="post" action="options.php">
        <?php settings_fields('panda_indexer'); ?>

        <h2>VĂ­ceslovnĂ© nĂˇzvy</h2>
        <label>
            <input type="checkbox" name="panda_indexer_multiword_enabled" value="1" <?php checked($multi); ?>>
            PouĹľĂ­vat whitelist pro vĂ­ceslovnĂ© nĂˇzvy
        </label>

        <h2>WooCommerce vĂˇhy</h2>
        <table class="form-table">
          <tr>
            <th scope="row">VĂˇha: kategorie</th>
            <td><input type="number" step="0.1" min="0" name="panda_indexer_weights[product_cat]" value="<?php echo esc_attr($weights['product_cat'] ?? 1.0); ?>"></td>
          </tr>
          <tr>
            <th scope="row">VĂˇha: ĹˇtĂ­tky</th>
            <td><input type="number" step="0.1" min="0" name="panda_indexer_weights[product_tag]" value="<?php echo esc_attr($weights['product_tag'] ?? 0.6); ?>"></td>
          </tr>
        </table>

        <h2>Interval pro Cron</h2>
        <select name="panda_indexer_schedule">
          <option value="panda_7d"  <?php selected($sched,'panda_7d');  ?>>KaĹľdĂ˝ch 7 dnĂ­</option>
          <option value="panda_14d" <?php selected($sched,'panda_14d'); ?>>KaĹľdĂ˝ch 14 dnĂ­</option>
          <option value="panda_28d" <?php selected($sched,'panda_28d'); ?>>KaĹľdĂ˝ch 28 dnĂ­</option>
        </select>

        <h2>Pluginy, kde aplikovat whitelist</h2>
        <p><label><input type="checkbox" onclick="pandaIndexerToggleAll(this)"> PouĹľĂ­t pro vĹˇechny</label></p>
        <table class="widefat striped">
          <thead><tr><th>AktivnĂ­</th><th>Plugin</th><th>Aplikovat whitelist</th></tr></thead>
          <tbody>
          <?php foreach ($plugins as $file=>$data):
              $active  = function_exists('is_plugin_active') ? is_plugin_active($file) : false;
              $checked = in_array($file, $chosen, true);
          ?>
            <tr>
              <td><?php echo $active ? 'âś“' : 'â€“'; ?></td>
              <td><?php echo esc_html($data['Name'] ?? $file); ?></td>
              <td>
                <input type="checkbox" name="panda_indexer_plugin_whitelist[]"
                  value="<?php echo esc_attr($file); ?>" <?php checked($checked); ?>>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>

        <script>
          function pandaIndexerToggleAll(cb){
            document.querySelectorAll('input[name="panda_indexer_plugin_whitelist[]"]').forEach(x=>x.checked=cb.checked);
          }
        </script>

        <hr>
        <h2>PageSpeed (Google PSI)</h2>
        <?php if ($psi_disabled_by_external): ?>
            <p class="description"><em>AktivnĂ­ samostatnĂ˝ plugin Panda PageSpeed â€“ internĂ­ PSI mÄ›Ĺ™enĂ­ v Indexeru je vypnuto, aby nedochĂˇzelo k duplicitĂˇm.</em></p>
        <?php endif; ?>
        <table class="form-table">
          <tr>
            <th scope="row">Zapnout PageSpeed kontrolu</th>
            <td>
              <label>
                <input type="checkbox" name="panda_indexer_pagespeed_enabled" value="1"
                       <?php checked($psi_on && !$psi_disabled_by_external); ?>
                       <?php disabled($psi_disabled_by_external); ?>>
                Ano
              </label>
            </td>
          </tr>
          <tr>
            <th scope="row">API Key</th>
            <td>
              <input type="text" class="regular-text" name="panda_indexer_pagespeed_api_key"
                     value="<?php echo esc_attr($psi_key); ?>" autocomplete="off" placeholder="AIza..."
                     <?php disabled($psi_disabled_by_external); ?>>
              <p class="description">VolitelnĂ©, ale doporuÄŤenĂ© â€“ vyĹˇĹˇĂ­ limity a spolehlivost.</p>
            </td>
          </tr>
          <tr>
            <th scope="row">Strategie</th>
            <td>
              <select name="panda_indexer_pagespeed_strategy" <?php disabled($psi_disabled_by_external); ?>>
                <option value="mobile"  <?php selected($psi_str,'mobile');  ?>>Mobile</option>
                <option value="desktop" <?php selected($psi_str,'desktop'); ?>>Desktop</option>
              </select>
            </td>
          </tr>
          <tr>
            <th scope="row">PoÄŤet URL na jeden bÄ›h</th>
            <td><input type="number" min="1" max="100" name="panda_indexer_pagespeed_limit"
                       value="<?php echo esc_attr($psi_lim); ?>" <?php disabled($psi_disabled_by_external); ?>></td>
          </tr>
          <tr>
            <th scope="row">DrĹľet vĂ˝sledkĹŻ v historii</th>
            <td><input type="number" min="10" max="2000" name="panda_indexer_pagespeed_keep"
                       value="<?php echo esc_attr($psi_keep); ?>" <?php disabled($psi_disabled_by_external); ?>></td>
          </tr>
        </table>

        <p class="submit"><button class="button button-primary">UloĹľit zmÄ›ny</button></p>
      </form>
    </div>
    <?php
}

// Reschedule po zmÄ›nÄ› intervalu
add_action('update_option_panda_indexer_schedule', function($old, $new){
    if ($old === $new) return;
    $hook = 'panda_indexer_cron_run';
    $ts = wp_next_scheduled($hook);
    if ($ts) wp_unschedule_event($ts, $hook);
    if (in_array($new, ['panda_7d','panda_14d','panda_28d'], true)) {
        wp_schedule_event(time() + HOUR_IN_SECONDS, $new, $hook);
    }
}, 10, 2);
