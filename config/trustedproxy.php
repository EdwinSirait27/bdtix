<?php

return [

    // IP reverse proxy yang dipercaya, pisahkan dengan koma. Di produksi Nginx berada di
    // server yang sama dengan Octane (proxy_pass http://127.0.0.1:4400).
    // Jalankan `php artisan config:cache` dan `php artisan octane:reload` setelah mengubahnya.
    'proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1'),

];
