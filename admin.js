jQuery(document).ready(function($){

    /**
     * Tabs
     */
    $('.nav-tab-wrapper a').on('click', function(e){
        e.preventDefault();
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');

        $('.ycfs-tab-content').hide();
        $($(this).attr('href')).show();
    });

    /**
     * Sortable video list
     */
    $('#ycfs-video-list').sortable({
        handle: '.ycfs-drag',
        placeholder: 'ycfs-sort-placeholder'
    });

    /**
     * Add new video row
     */
    $('#ycfs-add-video').on('click', function(){
        $('#ycfs-video-list').append(
            '<div class="ycfs-video-item">'+
                '<span class="dashicons dashicons-move ycfs-drag"></span>'+
                '<input type="text" class="ycfs-title" placeholder="Video Title" />'+
                '<input type="text" class="ycfs-link" placeholder="YouTube URL" />'+
                '<input type="text" class="ycfs-poster" placeholder="Poster Image URL" />'+
                '<button class="ycfs-upload-poster button">Upload</button> '+
                '<button class="ycfs-remove-video button">Remove</button>'+
                '<div class="ycfs-preview"></div>'+
            '</div>'
        );
    });

    /**
     * Remove video row
     */
    $(document).on('click', '.ycfs-remove-video', function(){
        $(this).closest('.ycfs-video-item').remove();
    });

    /**
     * Upload poster via WP Media Library
     */
    $(document).on('click', '.ycfs-upload-poster', function(e){
        e.preventDefault();
        let button = $(this);
        let input = button.siblings('.ycfs-poster');

        let frame = wp.media({
            title: 'Select Poster Image',
            button: { text: 'Use this image' },
            multiple: false
        });

        frame.on('select', function(){
            let attachment = frame.state().get('selection').first().toJSON();
            input.val(attachment.url);
        });

        frame.open();
    });

    /**
     * Live YouTube preview when URL changes
     */
    $(document).on('input', '.ycfs-link', function(){
        let url = $(this).val();
        let preview = $(this).siblings('.ycfs-preview');
        let match = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))([^\&\?\/]+)/);
        if(match && match[1]){
            preview.html('<iframe width="200" height="120" src="https://www.youtube.com/embed/'+match[1]+'" frameborder="0" allowfullscreen></iframe>');
        } else {
            preview.empty();
        }
    });

    /**
     * Save videos via AJAX
     */
    $('#ycfs-save-videos').on('click', function(){
        let button = $(this);
        button.prop('disabled', true).after('<span class="spinner is-active" style="float:none;"></span>');

        let videos = [];
        $('#ycfs-video-list .ycfs-video-item').each(function(){
            videos.push({
                title: $(this).find('.ycfs-title').val(),
                link: $(this).find('.ycfs-link').val(),
                poster: $(this).find('.ycfs-poster').val()
            });
        });

        $.post(ycfs_ajax.ajax_url, {
            action: 'ycfs_save_videos',
            nonce: ycfs_ajax.nonce,
            videos: videos
        }, function(res){
            $('.spinner').remove();
            button.prop('disabled', false);
            if(res.success){
                $('#ycfs-save-msg').html(res.data.msg);
            } else {
                $('#ycfs-save-msg').html('<div class="notice notice-error"><p>Failed to save videos.</p></div>');
            }
        });
    });

    /**
     * Save slider options via AJAX
     */
    $('#ycfs-save-options').on('click', function(){
        let button = $(this);
        button.prop('disabled', true).after('<span class="spinner is-active" style="float:none;"></span>');

        const options = {
            slidesPerView: $('input[name="slidesPerView"]').val(),
            spaceBetween: $('input[name="spaceBetween"]').val(),
            loop: $('input[name="loop"]').is(':checked') ? 1 : 0,
            centeredSlides: $('input[name="centeredSlides"]').is(':checked') ? 1 : 0,
            coverflowRotate: $('input[name="coverflowRotate"]').val(),
            coverflowStretch: $('input[name="coverflowStretch"]').val(),
            coverflowDepth: $('input[name="coverflowDepth"]').val(),
            coverflowModifier: $('input[name="coverflowModifier"]').val(),
            slideShadows: $('input[name="slideShadows"]').is(':checked') ? 1 : 0
        };

        $.post(ycfs_ajax.ajax_url, {
            action: 'ycfs_save_options',
            nonce: ycfs_ajax.nonce,
            ...options
        }, function(res){
            $('.spinner').remove();
            button.prop('disabled', false);
            if(res.success){
                $('#ycfs-save-options-msg').html(res.data.msg);
            } else {
                $('#ycfs-save-options-msg').html('<div class="notice notice-error"><p>Failed to save options.</p></div>');
            }
        });
    });

    /**
     * Show live values for range sliders
     */
    $(document).on('input change', 'input[type="range"]', function(){
        $(this).next('span').text($(this).val());
    });

});
