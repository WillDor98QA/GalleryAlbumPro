jQuery(document).ready(function($) {
    var currentImages = [];
    var currentIndex = 0;

    $('.album-item').click(function() {
        var images = $(this).attr('data-images');
        try {
            currentImages = JSON.parse(images);
        } catch (e) {
            currentImages = [];
        }
        if (!currentImages || currentImages.length === 0) {
            alert('No images in this album');
            return;
        }
        currentIndex = 0;
        showLightbox();
    });

    function showLightbox() {
        $('#lightbox').addClass('active');
        updateLightboxImage();
        $('body').css('overflow', 'hidden');
    }

    function hideLightbox() {
        $('#lightbox').removeClass('active');
        $('body').css('overflow', '');
    }

    function updateLightboxImage() {
        $('.lightbox-image').attr('src', currentImages[currentIndex]);
        $('.lightbox-counter').text((currentIndex + 1) + ' / ' + currentImages.length);
    }

    $('.lightbox-close').click(function() {
        hideLightbox();
    });

    $('.lightbox-next').click(function() {
        currentIndex = (currentIndex + 1) % currentImages.length;
        updateLightboxImage();
    });

    $('.lightbox-prev').click(function() {
        currentIndex = (currentIndex - 1 + currentImages.length) % currentImages.length;
        updateLightboxImage();
    });

    $(document).keydown(function(e) {
        if (!$('#lightbox').hasClass('active')) return;

        if (e.key === 'Escape') {
            hideLightbox();
        } else if (e.key === 'ArrowRight') {
            $('.lightbox-next').click();
        } else if (e.key === 'ArrowLeft') {
            $('.lightbox-prev').click();
        }
    });

    $('#lightbox').click(function(e) {
        if (e.target.id === 'lightbox') {
            hideLightbox();
        }
    });
});
