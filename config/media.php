<?php

return [
    // Maximum upload sizes in kilobytes. NOTE: PHP's upload_max_filesize / post_max_size
    // (public/.user.ini), nginx client_max_body_size and any proxy in front (Cloudflare
    // free/pro accepts at most 100 MB per request) must allow these values. See README.
    'max_image_kb' => (int) env('MEDIA_MAX_IMAGE_KB', 102400),          // 100 MB: large, high-resolution photos
    // Hero slide background video (a bigger file makes the home page slower to start).
    'max_hero_video_kb' => (int) env('MEDIA_MAX_HERO_VIDEO_KB', 256000),
    'max_video_kb' => (int) env('MEDIA_MAX_VIDEO_KB', 2097152),         // 2 GB

    // Image types accepted everywhere in the admin (AVIF included; all current browsers show it).
    'image_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/jxl'],   // JPEG XL is converted to JPEG on upload (App\Support\JpegXl)
    'video_mimes' => ['video/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v'],

    // Upper bound (MB) PHP may use while resizing one image. Bigger images keep the original only.
    'max_processing_memory_mb' => (int) env('MEDIA_MAX_PROCESSING_MEMORY_MB', 1024),
];
