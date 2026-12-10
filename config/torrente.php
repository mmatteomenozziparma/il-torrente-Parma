<?php

return [
    'name' => 'Il Torrente',
    'tagline' => 'Notizie da Parma, Reggio Emilia e provincia',
    'publisher' => [
        'name' => 'Consorzio Mr. Wolf',
        'address' => 'Via Valenti 6/D, 43122 Parma (PR)',
        'email' => 'info@consorziomrwolf.com',
        'group_url' => env('TORRENTE_GROUP_URL', 'https://www.consorziomrwolf.com'),
    ],

    /*
     * Lingue dell'interfaccia. I contenuti sono in italiano; il modello dati
     * (langcode + translation_of) è pronto per le traduzioni degli articoli.
     */
    'locales' => [
        'it' => ['label' => 'Italiano', 'dir' => 'ltr'],
        'en' => ['label' => 'English', 'dir' => 'ltr'],
        'fr' => ['label' => 'Français', 'dir' => 'ltr'],
        'de' => ['label' => 'Deutsch', 'dir' => 'ltr'],
        'es' => ['label' => 'Español', 'dir' => 'ltr'],
        'zh' => ['label' => '中文', 'dir' => 'ltr'],
        'ja' => ['label' => '日本語', 'dir' => 'ltr'],
        'ar' => ['label' => 'العربية', 'dir' => 'rtl'],
    ],

    /* Provider di accesso per i commenti (attivi solo se configurati nel .env). */
    'social_providers' => [
        'google' => 'Google',
        'github' => 'GitHub',
    ],

    /* Commenti dei nuovi utenti in moderazione finché la redazione non ne approva uno. */
    'moderate_first_comment' => env('TORRENTE_MODERATE_FIRST_COMMENT', true),

    /* Host da cui è permesso caricare le immagini (CSP img-src), es. le miniature ancora su WordPress. */
    'extra_img_hosts' => array_filter(explode(',', (string) env('TORRENTE_EXTRA_IMG_HOSTS', 'https://prova3055.wordpress.com'))),

    /* Autenticazione a due fattori obbligatoria per il pannello /admin. */
    'admin_require_2fa' => env('ADMIN_REQUIRE_2FA', true),

    'wordpress' => [
        'site' => env('WORDPRESS_SITE', 'prova3055.wordpress.com'),
        'token' => env('WORDPRESS_TOKEN'),
    ],
];
