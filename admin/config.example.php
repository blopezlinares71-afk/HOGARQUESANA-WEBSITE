<?php
// Copia como config.php solo en el hosting. Nunca subas config.php al repo.
return [
    'admin_email' => 'hogarquesana@gmail.com',
    'install_token_hash' => '',
    'analytics_salt' => '',
    'newsletter_secret' => '',
    'data_dir' => __DIR__ . '/data',
    'uploads_dir' => __DIR__ . '/uploads',
    'uploads_url' => '/admin/uploads',
    'allowed_origins' => ['https://hogarquesana.com', 'https://www.hogarquesana.com'],
];
