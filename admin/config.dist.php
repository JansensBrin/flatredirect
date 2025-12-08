<?php
return [
    'redirect_file'        => __DIR__ . '/redirect.txt',
    'users_file'           => __DIR__ . '/users.json',
    'initial_redirect_url' => 'http://www.perdu.com',
    'response_code'        => 302,
    'initial_admin'        => [
        'username'      => 'admin',
        'password_hash' => '',
    ],
    'session_key'          => 'flatredirect_admin_user',
];
