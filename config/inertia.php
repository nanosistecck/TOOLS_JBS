<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Testes Inertia
    |--------------------------------------------------------------------------
    |
    | As páginas Vue deste projeto ficam em resources/PagesVuejs (ver
    | resources/js/config/app.js), e não no caminho padrão resources/js/Pages.
    |
    */
    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [
            resource_path('PagesVuejs'),
        ],
        'page_extensions' => ['js', 'jsx', 'ts', 'tsx', 'vue', 'svelte'],
    ],

];
