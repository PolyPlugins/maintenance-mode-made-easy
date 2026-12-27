jQuery(document).ready(function($) {

  let ajax_url = mmme_dismiss_object.ajax_url;
  let nonce    = mmme_dismiss_object.nonce;

  $('body').on('click', '.maintenance-mode-made-easy .notice-dismiss', function() {
    $.post(ajax_url, {
      action: 'mmme_dismiss_notice_nonce',
      nonce: nonce
    });
  });

});
