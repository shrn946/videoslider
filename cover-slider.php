<?php
/*
Plugin Name: YouTube Coverflow Slider
Description: AJAX-based YouTube Coverflow Slider with captions, poster images, and playable videos.
Version: 3.2
Author: Hassan
*/

if (!defined('ABSPATH')) exit;

/**
 * FRONTEND SCRIPTS & SHORTCODE
 */
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('swiper-css', 'https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css');
    wp_enqueue_style('ycfs-style', plugin_dir_url(__FILE__) . 'style.css');
    wp_enqueue_script('swiper-js', 'https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js', [], null, true);
    wp_enqueue_script('youtube-slider-init', plugin_dir_url(__FILE__) . 'slider-init.js', ['swiper-js'], null, true);

    // Pass slider options to JS
    $options = get_option('ycfs_slider_options', [
        'slidesPerView' => 3,
        'spaceBetween' => 20,
        'loop' => 1,
        'centeredSlides' => 0,
        'coverflowRotate' => 50,
        'coverflowStretch' => 0,
        'coverflowDepth' => 100,
        'coverflowModifier' => 1,
        'slideShadows' => 1,
    ]);
    wp_localize_script('youtube-slider-init', 'ycfs_slider_opts', $options);
});

/**
 * SHORTCODE
 */
add_shortcode('youtube_coverflow_slider', function () {
    $videos = get_option('ycfs_youtube_links_array', []);
    if (empty($videos)) return '<p>No videos found. Add some in plugin settings.</p>';

    $output = '<div class="swiper ycfs-swiper"><div class="swiper-wrapper">';
    foreach ($videos as $video) {
        preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))([^\&\?\/]+)/', $video['link'], $matches);
        $video_id = $matches[1] ?? '';
        if (!$video_id) continue;

        $thumbnail = !empty($video['poster']) ? esc_url($video['poster']) : "https://img.youtube.com/vi/{$video_id}/hqdefault.jpg";
        $title = !empty($video['title']) ? esc_html($video['title']) : 'YouTube Video';

        $output .= '<div class="swiper-slide">
                        <div class="ycfs-slide-wrapper">
                            <div class="ycfs-thumbnail" data-video-id="'.$video_id.'">
                                <img src="'.$thumbnail.'" alt="'.$title.'">
                                <div class="ycfs-play-icon" aria-hidden="true">
                                    <svg width="60" height="60" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="50" cy="50" r="48" stroke="white" stroke-opacity="0.4" stroke-width="4"/>
                                        <polygon points="40,30 70,50 40,70" fill="white" fill-opacity="0.8"/>
                                    </svg>
                                </div>
                                <div class="ycfs-title-overlay">'.$title.'</div>
                            </div>
                        </div>
                    </div>';
    }
    $output .= '</div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>';

    return $output;
});

/**
 * ADMIN SETTINGS PAGE
 */
add_action('admin_menu', function () {
    add_options_page('YouTube Coverflow Slider', 'YouTube Slider', 'manage_options', 'ycfs-settings', 'ycfs_settings_page');
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'settings_page_ycfs-settings') return;
    wp_enqueue_media();
    wp_enqueue_script('jquery-ui-sortable');
    wp_enqueue_script('ycfs-admin-js', plugin_dir_url(__FILE__) . 'admin.js', ['jquery', 'jquery-ui-sortable'], null, true);
    wp_localize_script('ycfs-admin-js', 'ycfs_ajax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('ycfs_save_nonce')
    ]);
    wp_enqueue_style('ycfs-admin-css', plugin_dir_url(__FILE__) . 'admin.css');
});

function ycfs_settings_page() {
    $videos = get_option('ycfs_youtube_links_array', []);
    $opts   = get_option('ycfs_slider_options', [
        'slidesPerView' => 3,
        'spaceBetween' => 20,
        'loop' => 1,
        'centeredSlides' => 0,
        'coverflowRotate' => 50,
        'coverflowStretch' => 0,
        'coverflowDepth' => 100,
        'coverflowModifier' => 1,
        'slideShadows' => 1
    ]);
    ?>
    <div class="wrap">
        <h1>YouTube Coverflow Slider</h1>

        <h2 class="nav-tab-wrapper">
            <a href="#tab-videos" class="nav-tab nav-tab-active">Videos</a>
            <a href="#tab-options" class="nav-tab">Slider Options</a>
            <a href="#tab-help" class="nav-tab">How to Use</a>
        </h2>

        <!-- VIDEOS TAB -->
        <div id="tab-videos" class="ycfs-tab-content" style="display:block;">
            <h2>Video Slides</h2>
            <p>Drag to reorder videos. Add YouTube URL, title, and optional poster.</p>
            <div id="ycfs-video-list">
                <?php foreach ($videos as $video): ?>
                    <div class="ycfs-video-item">
                        <span class="dashicons dashicons-move ycfs-drag"></span>
                        <input type="text" class="ycfs-title" placeholder="Video Title" value="<?php echo esc_attr($video['title']); ?>" />
                        <input type="text" class="ycfs-link" placeholder="YouTube URL" value="<?php echo esc_attr($video['link']); ?>" />
                        <input type="text" class="ycfs-poster" placeholder="Poster Image URL" value="<?php echo esc_attr($video['poster'] ?? ''); ?>" />
                        <button class="ycfs-upload-poster button">Upload</button>
                        <button class="ycfs-remove-video button">Remove</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button id="ycfs-add-video" class="button">Add Video</button>
            <button id="ycfs-save-videos" class="button button-primary">Save Videos</button>
            <div id="ycfs-save-msg"></div>
        </div>

        <!-- SLIDER OPTIONS TAB -->
        <div id="tab-options" class="ycfs-tab-content" style="display:none;">
            <h2>Slider Options</h2>
            <table class="form-table">
                <tr>
                    <th>Slides Per View</th>
                    <td><input type="range" min="1" max="10" name="slidesPerView" value="<?php echo esc_attr($opts['slidesPerView']); ?>"> <span><?php echo $opts['slidesPerView']; ?></span></td>
                </tr>
                <tr>
                    <th>Space Between</th>
                    <td><input type="range" min="0" max="100" step="5" name="spaceBetween" value="<?php echo esc_attr($opts['spaceBetween']); ?>"> <span><?php echo $opts['spaceBetween']; ?>px</span></td>
                </tr>
                <tr>
                    <th>Loop</th>
                    <td><label><input type="checkbox" name="loop" <?php checked($opts['loop'], 1); ?>> Enable Loop</label></td>
                </tr>
                <tr>
                    <th>Centered Slides</th>
                    <td><label><input type="checkbox" name="centeredSlides" <?php checked($opts['centeredSlides'], 1); ?>> Enable Centered Slides</label></td>
                </tr>
                <tr>
                    <th>Coverflow Rotate</th>
                    <td><input type="range" min="0" max="180" step="5" name="coverflowRotate" value="<?php echo esc_attr($opts['coverflowRotate']); ?>"> <span><?php echo $opts['coverflowRotate']; ?>°</span></td>
                </tr>
                <tr>
                    <th>Coverflow Stretch</th>
                    <td><input type="range" min="0" max="200" step="5" name="coverflowStretch" value="<?php echo esc_attr($opts['coverflowStretch']); ?>"> <span><?php echo $opts['coverflowStretch']; ?></span></td>
                </tr>
                <tr>
                    <th>Coverflow Depth</th>
                    <td><input type="range" min="0" max="500" step="10" name="coverflowDepth" value="<?php echo esc_attr($opts['coverflowDepth']); ?>"> <span><?php echo $opts['coverflowDepth']; ?></span></td>
                </tr>
                <tr>
                    <th>Coverflow Modifier</th>
                    <td><input type="range" min="0" max="5" step="0.1" name="coverflowModifier" value="<?php echo esc_attr($opts['coverflowModifier']); ?>"> <span><?php echo $opts['coverflowModifier']; ?></span></td>
                </tr>
                <tr>
                    <th>Slide Shadows</th>
                    <td><label><input type="checkbox" name="slideShadows" <?php checked($opts['slideShadows'], 1); ?>> Enable Shadows</label></td>
                </tr>
            </table>
            <button id="ycfs-save-options" class="button button-primary">Save Options</button>
            <div id="ycfs-save-options-msg"></div>
        </div>

        <!-- HOW TO USE TAB -->
        <div id="tab-help" class="ycfs-tab-content" style="display:none;">
            <h2>How to Use</h2>
            <p>Place the shortcode below into any page or post where you want the slider to appear:</p>
            <pre>[youtube_coverflow_slider]</pre>
            <button class="button" onclick="navigator.clipboard.writeText('[youtube_coverflow_slider]')">Copy Shortcode</button>
        </div>
    </div>
    <?php
}

/**
 * AJAX SAVING
 */
add_action('wp_ajax_ycfs_save_videos', function () {
    check_ajax_referer('ycfs_save_nonce', 'nonce');
    $videos = $_POST['videos'] ?? [];
    $cleaned = [];
    foreach ($videos as $v) {
        $title  = sanitize_text_field($v['title'] ?? '');
        $link   = esc_url_raw($v['link'] ?? '');
        $poster = esc_url_raw($v['poster'] ?? '');
        if ($link) $cleaned[] = ['title'=>$title, 'link'=>$link, 'poster'=>$poster];
    }
    update_option('ycfs_youtube_links_array', $cleaned);
    wp_send_json_success(['msg'=>'<div class="notice notice-success is-dismissible"><p>Videos saved successfully!</p></div>']);
});

add_action('wp_ajax_ycfs_save_options', function () {
    check_ajax_referer('ycfs_save_nonce', 'nonce');
    $opts = [
        'slidesPerView' => intval($_POST['slidesPerView']),
        'spaceBetween' => intval($_POST['spaceBetween']),
        'loop' => isset($_POST['loop']) ? 1 : 0,
        'centeredSlides' => isset($_POST['centeredSlides']) ? 1 : 0,
        'coverflowRotate' => intval($_POST['coverflowRotate']),
        'coverflowStretch' => intval($_POST['coverflowStretch']),
        'coverflowDepth' => intval($_POST['coverflowDepth']),
        'coverflowModifier' => floatval($_POST['coverflowModifier']),
        'slideShadows' => isset($_POST['slideShadows']) ? 1 : 0,
    ];
    update_option('ycfs_slider_options', $opts);
    wp_send_json_success(['msg'=>'<div class="notice notice-success is-dismissible"><p>Slider options saved successfully!</p></div>']);
});
