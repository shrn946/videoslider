document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swiper !== 'undefined' && typeof ycfs_slider_opts !== 'undefined') {
        // Convert loop/centeredSlides/slideShadows to boolean
        const loop = ycfs_slider_opts.loop == 1;
        const centeredSlides = ycfs_slider_opts.centeredSlides == 1;
        const slideShadows = ycfs_slider_opts.slideShadows == 1;

        // Init Swiper
        const swiper = new Swiper('.ycfs-swiper', {
            effect: 'coverflow',
            grabCursor: true,
            centeredSlides: centeredSlides,
            slidesPerView: parseInt(ycfs_slider_opts.slidesPerView) || 3,
            spaceBetween: parseInt(ycfs_slider_opts.spaceBetween) || 20,
            loop: loop,
            coverflowEffect: {
                rotate: parseInt(ycfs_slider_opts.coverflowRotate) || 50,
                stretch: parseInt(ycfs_slider_opts.coverflowStretch) || 0,
                depth: parseInt(ycfs_slider_opts.coverflowDepth) || 100,
                modifier: parseFloat(ycfs_slider_opts.coverflowModifier) || 1,
                slideShadows: slideShadows
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev'
            },
            keyboard: {
                enabled: true,
                onlyInViewport: true
            },
            // ✅ Responsive breakpoints
            breakpoints: ycfs_slider_opts.breakpoints || {
                320: { slidesPerView: 1, spaceBetween: 10 },
                640: { slidesPerView: 2, spaceBetween: 15 },
                1024: { slidesPerView: parseInt(ycfs_slider_opts.slidesPerView) || 3, spaceBetween: parseInt(ycfs_slider_opts.spaceBetween) || 20 }
            },
            // ✅ Hide loader once Swiper is initialized
            on: {
                init: function () {
                    const loader = document.querySelector('.ycfs-loader');
                    if (loader) loader.remove();
                }
            }
        });

        // Handle video replacement
        const thumbnails = document.querySelectorAll('.ycfs-thumbnail');

        thumbnails.forEach(function (thumbnail) {
            thumbnail.addEventListener('click', function () {
                const videoId = thumbnail.dataset.videoId;
                if (!videoId) return;

                const iframe = document.createElement('iframe');
                iframe.width = "100%";

                // Match slide wrapper height
                const slideWrapper = thumbnail.closest('.ycfs-slide-wrapper');
                if (slideWrapper) {
                    iframe.height = slideWrapper.offsetHeight + 'px';
                } else {
                    iframe.height = "315";
                }

                iframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0`;
                iframe.title = "YouTube video player";
                iframe.frameBorder = "0";
                iframe.allow = "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture";
                iframe.allowFullscreen = true;

                // Replace thumbnail with iframe
                thumbnail.replaceWith(iframe);

                // Pause other videos if needed
                const allIframes = document.querySelectorAll('.ycfs-slide-wrapper iframe');
                allIframes.forEach(el => {
                    if (el !== iframe) {
                        el.src = el.src.replace("?autoplay=1", ""); // stop autoplay on others
                    }
                });
            });
        });

        // Stop videos when changing slides
        swiper.on('slideChange', function () {
            const allIframes = document.querySelectorAll('.ycfs-slide-wrapper iframe');
            allIframes.forEach(el => {
                el.src = el.src; // reloads iframe to stop playback
            });
        });
    }
});
