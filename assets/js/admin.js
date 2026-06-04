(function($){
  if (typeof PANDA_INDEXER_AJAX === 'undefined') return;

  function feedback(type, html) {
    $('#panda-indexer-feedback')
      .html('<div class="notice notice-' + (type || 'info') + '"><p>' + html + '</p></div>');
  }

  $(document).on('click', '#panda-indexer-test', function(e){
    e.preventDefault();
    feedback('info', PANDA_INDEXER_AJAX.i18n.testing);

    $.post(PANDA_INDEXER_AJAX.ajax_url, {
      action: 'panda_indexer_test_connection',
      nonce: PANDA_INDEXER_AJAX.nonce
    }).done(function(res){
      if (res && res.success) {
        var msg = '<strong>' + PANDA_INDEXER_AJAX.i18n.ok + ':</strong> v' + (res.data.version || '') +
                  ' — ' + (res.data.time || '');
        feedback('success', msg);
      } else {
        feedback('error', PANDA_INDEXER_AJAX.i18n.error);
      }
    }).fail(function(xhr){
      var text = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message)
        ? xhr.responseJSON.data.message : PANDA_INDEXER_AJAX.i18n.error;
      feedback('error', text);
    });
  });

  $(document).on('click', '#panda-indexer-publish', function(e){
    e.preventDefault();
    feedback('info', PANDA_INDEXER_AJAX.i18n.publishing);

    $.post(PANDA_INDEXER_AJAX.ajax_url, {
      action: 'panda_indexer_publish_sitemap',
      nonce: PANDA_INDEXER_AJAX.nonce
    }).done(function(res){
      if (res && res.success) {
        var extra = [];
        if (res.data && res.data.file) extra.push('sitemap: ' + res.data.file);
        if (res.data && res.data.time) extra.push('čas: ' + res.data.time);
        var msg = '<strong>' + PANDA_INDEXER_AJAX.i18n.ok + '.</strong> ' + extra.join(' • ');
        feedback('success', msg);
      } else {
        feedback('error', PANDA_INDEXER_AJAX.i18n.error);
      }
    }).fail(function(xhr){
      var text = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message)
        ? xhr.responseJSON.data.message : PANDA_INDEXER_AJAX.i18n.error;
      feedback('error', text);
    });
  });

})(jQuery);