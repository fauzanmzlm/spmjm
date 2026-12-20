<?php

declare(strict_types=1);

return [

    'title' => 'Log masuk',

    'heading' => 'Log Masuk',

    'actions' => [

        'register' => [
            'before' => 'atau',
            'label' => 'mendaftar akaun',
        ],

        'request_password_reset' => [
            'label' => 'Lupa Kata Laluan?',
        ],

    ],

    'form' => [

        'email' => [
            'label' => 'Emel',
        ],

        'password' => [
            'label' => 'Kata laluan',
        ],

        'remember' => [
            'label' => 'Ingat saya',
        ],

        'actions' => [

            'authenticate' => [
                'label' => 'Log Masuk',
            ],

        ],

    ],

    'multi_factor' => [

        'heading' => 'Sahkan identiti anda',

        'subheading' => 'Untuk meneruskan log masuk, anda perlu mengesahkan identiti anda.',

        'form' => [

            'provider' => [
                'label' => 'Bagaimana anda ingin mengesahkan?',
            ],

            'actions' => [

                'authenticate' => [
                    'label' => 'Sahkan Identiti',
                ],

            ],

        ],

    ],

    'messages' => [

        'failed' => 'Bukti kelayakan ini tidak sepadan dengan rekod kami.',

    ],

    'notifications' => [

        'throttled' => [
            'title' => 'Terlalu banyak percubaan log masuk',
            'body' => 'Sila cuba lagi dalam masa :seconds saat.',
        ],

    ],

];
