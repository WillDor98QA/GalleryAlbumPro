jQuery(document).ready(function($) {
    var mediaUploader;
    $('#upload_cover_button').on('click', function(e) {
        e.preventDefault();
        if (mediaUploader) {
            mediaUploader.open();
            return;
        }
        mediaUploader = wp.media({
            title: 'Choose Cover Photo',
            button: { text: 'Use this image' },
            multiple: false
        });
        mediaUploader.on('select', function() {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#album_cover').val(attachment.url);
            $('#album-cover-preview').html('<img src="' + attachment.url + '" style="max-width:200px;display:block;margin-bottom:10px;">');
            if (!$('#remove_cover_button').length) {
                $('#upload_cover_button').after(' <button type="button" class="button" id="remove_cover_button">Remove Cover Photo</button>');
            }
            $('#upload_cover_button').text('Change Cover Photo');
        });
        mediaUploader.open();
    });

    $(document).on('click', '#remove_cover_button', function(e) {
        e.preventDefault();
        $('#album_cover').val('');
        $('#album-cover-preview').html('');
        $('#upload_cover_button').text('Upload Cover Photo');
        $(this).remove();
    });

    var imageUploader;
    $('#add_album_images').on('click', function(e) {
        e.preventDefault();
        if (imageUploader) {
            imageUploader.open();
            return;
        }
        imageUploader = wp.media({
            title: 'Add Album Images',
            button: { text: 'Add to Album' },
            multiple: true
        });
        imageUploader.on('select', function() {
            var attachments = imageUploader.state().get('selection').toJSON();
            attachments.forEach(function(attachment) {
                var html = '<div class="album-image-item" style="position: relative; width: 150px;">' +
                    '<img src="' + attachment.url + '" style="width: 100%; height: 150px; object-fit: cover; border: 2px solid #ddd;">' +
                    '<button type="button" class="remove-image button" style="position: absolute; top: 5px; right: 5px;">×</button>' +
                    '<input type="hidden" name="album_images[]" value="' + attachment.url + '">' +
                    '</div>';
                $('#album-images-list').append(html);
            });
        });
        imageUploader.open();
    });

    $(document).on('click', '.remove-image', function(e) {
        e.preventDefault();
        $(this).closest('.album-image-item').remove();
    });
});
