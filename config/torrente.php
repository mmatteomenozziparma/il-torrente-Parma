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
        'ro' => ['label' => 'Română', 'dir' => 'ltr'],
        'sq' => ['label' => 'Shqip', 'dir' => 'ltr'],
        'sr' => ['label' => 'Српски', 'dir' => 'ltr', 'date' => 'sr_Cyrl'],
        'sr-Latn' => ['label' => 'Srpski (latinica)', 'dir' => 'ltr'],
    ],

    /* Provider di accesso per i commenti (attivi solo se configurati nel .env). */
    'social_providers' => [
        'google' => 'Google',
        'github' => 'GitHub',
        'apple' => 'Apple',
        'microsoft' => 'Microsoft',
        'disqus' => 'Disqus',
    ],

    /*
     * Traduzione automatica dei contenuti con DeepL (https://www.deepl.com/pro-api, il piano
     * Free basta: 500.000 caratteri al mese). Con la chiave, ogni articolo salvato in redazione
     * viene tradotto in tutte le lingue e quelli senza traduzione si traducono alla prima visita.
     */
    'deepl' => [
        'key' => env('DEEPL_API_KEY'),
        'timeout' => (int) env('DEEPL_TIMEOUT', 20),
        // Quante traduzioni mancanti fare al massimo in una sola pagina di elenco.
        'per_request' => (int) env('DEEPL_PER_REQUEST', 3),
        // Nomi propri, luoghi e sigle da lasciare in originale.
        'keep' => ['Il Torrente', 'Street Tutor', 'Street Tutors', 'street tutor', 'Lavagetto', 'Francesco Lavagetto', 'AISS',
            'Oltretorrente', 'Consorzio Mr. Wolf', 'Confesercenti', 'Fratelli d’Italia', 'Roggero', 'Serena Brandini', 'Alfonso Fedi',
            'Piazza Ghiaia', 'piazza Ghiaia', 'via Mazzini', 'via Verdi', 'via Cavour', 'via Vicedomini', 'Imola Corre', 'Felino', 'Fidenza'],
    ],

    /* Registrazione e accesso dei lettori con email e password. */
    'email_login' => env('TORRENTE_EMAIL_LOGIN', true),

    /*
     * Chi si registra con l'email deve confermarla prima di commentare.
     * Richiede l'invio di email (MAIL_MAILER=smtp): finché la posta non è configurata
     * lasciare false, i primi commenti restano comunque in moderazione.
     */
    'require_verified_email' => env('TORRENTE_REQUIRE_VERIFIED_EMAIL', true),

    /* Commenti dei nuovi utenti in moderazione finché la redazione non ne approva uno. */
    'moderate_first_comment' => env('TORRENTE_MODERATE_FIRST_COMMENT', true),

    /* Host da cui è permesso caricare le immagini (CSP img-src), es. le miniature ancora su WordPress. */
    'extra_img_hosts' => array_filter(explode(',', (string) env('TORRENTE_EXTRA_IMG_HOSTS', ''))),

    /* Autenticazione a due fattori obbligatoria per il pannello /admin. */
    'admin_require_2fa' => env('ADMIN_REQUIRE_2FA', true),

    'wordpress' => [
        'site' => env('WORDPRESS_SITE', 'prova3055.wordpress.com'),
        'token' => env('WORDPRESS_TOKEN'),
    ],
];
