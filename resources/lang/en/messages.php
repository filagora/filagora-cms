<?php

declare(strict_types=1);

return [
    'navigation_groups' => [
        'cms' => 'Content',
    ],

    'pages' => [
        'navigation_label' => 'Pages',
        'model_label' => 'page',
        'plural_model_label' => 'pages',
    ],

    'blocks' => [
        'navigation_label' => 'Reusable blocks',
        'model_label' => 'reusable block',
        'plural_model_label' => 'reusable blocks',
    ],

    'navigations' => [
        'navigation_label' => 'Menus',
        'model_label' => 'menu',
        'plural_model_label' => 'menus',
    ],

    'tags' => [
        'navigation_label' => 'Tags',
        'model_label' => 'tag',
        'plural_model_label' => 'tags',
    ],

    'media' => [
        'navigation_label' => 'Media',
        'model_label' => 'media asset',
        'plural_model_label' => 'media assets',
        'refused_type' => ':file is not a type the media library takes. Accepted: :types.',
    ],

    'shares' => [
        'navigation_label' => 'Preview links',
        'model_label' => 'preview link',
        'plural_model_label' => 'preview links',
    ],

    'preview' => [
        'menu_label' => ':name menu',
    ],
];
