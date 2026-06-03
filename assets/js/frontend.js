(function($){
  'use strict';

  function escapeHtml(text){ return $('<div/>').text(text || '').html(); }
  function isImage(file){ return file && file.type && file.type.indexOf('image/') === 0; }
  function formatSize(bytes){
    bytes = parseInt(bytes || 0, 10);
    if(bytes >= 1048576){ return (bytes / 1048576).toFixed(2) + ' MB'; }
    return Math.max(1, Math.round(bytes / 1024)) + ' KB';
  }
  function getUploaded($wrap){
    try { return JSON.parse($wrap.find('.aafw-uploaded-files').val() || '[]'); } catch(e){ return []; }
  }
  function setUploaded($wrap, files){ $wrap.find('.aafw-uploaded-files').val(JSON.stringify(files)); }
  function progressBar(percent){
    return '<div class="aafw-progress"><span style="width:'+ percent +'%"></span></div><b class="aafw-percent">'+ percent +'%</b>';
  }
  function renderUploaded($wrap){
    var $list = $wrap.find('.aafw-file-list');
    var files = getUploaded($wrap);
    $list.empty();
    files.forEach(function(file, index){
      var image = isImage(file) && file.url ? '<img src="'+ escapeHtml(file.url) +'" alt="">' : '<span class="aafw-file-icon">📄</span>';
      var href = file.url ? file.url : '#';
      $list.append('<div class="aafw-file is-uploaded" data-index="'+ index +'"><a href="'+ escapeHtml(href) +'" class="aafw-mini-preview" '+ (isImage(file) && aafwFrontend.imageLightbox === 'yes' ? 'data-aafw-lightbox="1"' : 'target="_blank" rel="noopener"') +'><span class="aafw-file-tooltip">'+ escapeHtml(file.name) +'</span>'+ image +'</a><small>'+ formatSize(file.size) +'</small><button type="button" class="aafw-remove" aria-label="'+ escapeHtml(aafwFrontend.i18n.remove) +'">×</button></div>');
    });
  }
  function addTempRow($wrap, file){
    var id = 'aafw-' + Math.random().toString(36).slice(2);
    $wrap.find('.aafw-file-list').append('<div class="aafw-file is-uploading" id="'+ id +'"><span>'+ escapeHtml(file.name) +'</span><small>'+ escapeHtml(aafwFrontend.i18n.uploading) +'</small>'+ progressBar(0) +'</div>');
    return $('#' + id);
  }
  function uploadAjax($wrap, file){
    $wrap.data('aafwUploading', (parseInt($wrap.data('aafwUploading') || 0, 10) + 1));
    var maxFiles = parseInt($wrap.data('max-files') || 1, 10);
    var uploaded = getUploaded($wrap);
    if(uploaded.length >= maxFiles){ return; }
    var $row = addTempRow($wrap, file);
    var fd = new FormData();
    fd.append('action', 'aafw_upload_file');
    fd.append('nonce', aafwFrontend.nonce);
    fd.append('context', $wrap.data('context') || 'product');
    fd.append('file', file);
    $.ajax({
      url: aafwFrontend.ajaxUrl,
      type: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      xhr: function(){
        var xhr = $.ajaxSettings.xhr();
        if(xhr.upload && aafwFrontend.showProgress === 'yes'){
          xhr.upload.addEventListener('progress', function(e){
            if(e.lengthComputable){
              var percent = Math.round((e.loaded / e.total) * 100);
              $row.find('.aafw-progress span').css('width', percent + '%');
              $row.find('.aafw-percent').text(percent + '%');
            }
          }, false);
        }
        return xhr;
      },
      complete: function(){
        $wrap.data('aafwUploading', Math.max(0, parseInt($wrap.data('aafwUploading') || 0, 10) - 1));
      },
      success: function(resp){
        if(resp && resp.success && resp.data){
          uploaded = getUploaded($wrap);
          uploaded.push(resp.data);
          setUploaded($wrap, uploaded);
          renderUploaded($wrap);
        } else {
          $row.addClass('has-error').find('small').text((resp && resp.data && resp.data.message) ? resp.data.message : aafwFrontend.i18n.error);
        }
      },
      error: function(xhr){
        var message = aafwFrontend.i18n.error;
        if(xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message){ message = xhr.responseJSON.data.message; }
        $row.addClass('has-error').find('small').text(message);
      }
    });
  }
  function handleFiles($wrap, files){
    if(aafwFrontend.ajaxUploads === 'yes'){
      Array.prototype.forEach.call(files, function(file){ uploadAjax($wrap, file); });
    } else {
      var $list = $wrap.find('.aafw-file-list');
      $list.empty();
      Array.prototype.forEach.call(files, function(file){
        $list.append('<div class="aafw-file"><span>'+ escapeHtml(file.name) +'</span><small>'+ formatSize(file.size) +'</small></div>');
      });
    }
  }

  $(document).on('change', '.aafw-file-input', function(){ handleFiles($(this).closest('.aafw-uploader'), this.files); });
  $(document).on('click', '.aafw-dropzone', function(e){ if(e.target.tagName !== 'INPUT'){ $(this).find('.aafw-file-input').trigger('click'); } });
  $(document).on('dragover dragenter', '.aafw-dropzone', function(e){ e.preventDefault(); e.stopPropagation(); $(this).addClass('is-dragover'); });
  $(document).on('dragleave drop', '.aafw-dropzone', function(e){ e.preventDefault(); e.stopPropagation(); $(this).removeClass('is-dragover'); });
  $(document).on('drop', '.aafw-dropzone', function(e){
    e.preventDefault(); e.stopPropagation();
    var files = e.originalEvent.dataTransfer ? e.originalEvent.dataTransfer.files : [];
    handleFiles($(this).closest('.aafw-uploader'), files);
  });
  $(document).on('click', '.aafw-remove', function(){
    var $wrap = $(this).closest('.aafw-uploader');
    var index = parseInt($(this).closest('.aafw-file').data('index'), 10);
    var files = getUploaded($wrap);
    var removed = files[index] || null;
    files.splice(index, 1);
    setUploaded($wrap, files);
    renderUploaded($wrap);
    if(removed && removed.file){
      $.post(aafwFrontend.ajaxUrl, { action:'aafw_remove_file', nonce:aafwFrontend.nonce, file:removed.file, name:removed.name });
    }
  });
  $(document).on('click', '.aafw-cart-remove', function(e){
    e.preventDefault();
    e.stopPropagation();
    var $btn = $(this);
    var $file = $btn.closest('.aafw-cart-file');
    $btn.prop('disabled', true).addClass('is-removing');
    $.post(aafwFrontend.ajaxUrl, {
      action: 'aafw_remove_cart_file',
      nonce: aafwFrontend.nonce,
      cart_key: $btn.data('cart-key'),
      file_id: $btn.data('file-id'),
      file: $btn.data('file')
    }).done(function(resp){
      if(resp && resp.success){
        $file.fadeOut(160, function(){
          var $wrap = $(this).closest('.aafw-upload-summary');
          $(this).remove();
          if(!$wrap.find('.aafw-cart-file').length){ $wrap.fadeOut(120, function(){ $(this).remove(); }); }
          $(document.body).trigger('wc_update_cart');
          $('body').trigger('update_checkout');
        });
      } else {
        $btn.prop('disabled', false).removeClass('is-removing');
      }
    }).fail(function(){
      $btn.prop('disabled', false).removeClass('is-removing');
    });
  });
  $(document).on('click', '.aafw-preview', function(){
    var url = $(this).data('url');
    var $modal = $('<div class="aafw-lightbox"><div><button type="button" class="aafw-lightbox-close">×</button><img src="'+ escapeHtml(url) +'" alt=""></div></div>');
    $('body').append($modal);
  });
  $(document).on('click', '.aafw-lightbox, .aafw-lightbox-close', function(e){ if(e.target === this){ $('.aafw-lightbox').remove(); } });
  $(document).on('click', 'a[data-aafw-lightbox=\"1\"]', function(e){
    if(aafwFrontend.imageLightbox !== 'yes'){ return; }
    e.preventDefault();
    var url = $(this).attr('href');
    var $modal = $('<div class=\"aafw-lightbox\"><div><button type=\"button\" class=\"aafw-lightbox-close\">×</button><img src=\"'+ escapeHtml(url) +'\" alt=\"\"></div></div>');
    $('body').append($modal);
  });
  $(document).on('submit', 'form.cart, form.checkout', function(e){
    var uploading = false;
    $(this).find('.aafw-uploader').each(function(){
      if(parseInt($(this).data('aafwUploading') || 0, 10) > 0){ uploading = true; }
    });
    if(uploading){
      e.preventDefault();
      alert(aafwFrontend.i18n.wait || 'Please wait until all files finish uploading.');
      return false;
    }
  });


  // Porto theme compatibility: Porto single-product AJAX add-to-cart builds its own
  // data object and does not serialize custom form fields. Inject our uploaded file
  // payload into that object before Porto sends the request.
  $(document.body).on('adding_to_cart', function(e, $button, data){
    if(!$button || !$button.length || !data){ return; }
    var $form = $button.closest('form.cart');
    if(!$form.length){ return; }
    var uploaded = $form.find('input[name="aafw_uploaded_files_product"]').val();
    if(uploaded){
      data.aafw_uploaded_files_product = uploaded;
    }
    var $fileInput = $form.find('input[name="aafw_uploads_product[]"]');
    if($fileInput.length && $fileInput[0].files && $fileInput[0].files.length && aafwFrontend.ajaxUploads !== 'yes'){
      // Non-AJAX file uploads cannot be sent through Porto's custom AJAX endpoint.
      // Stop theme AJAX by forcing the normal multipart form submit.
      $form.trigger('submit');
    }
  });

  $('form.cart, form.checkout').attr('enctype', 'multipart/form-data');
})(jQuery);
