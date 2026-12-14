<?php
// Example ONLY. Copy into the actual local settings.php after contractual
// approval, provider/DNS setup and public-only proxy tests. Do not commit
// production settings or secrets. No provider request while approved is FALSE.
$settings['torrente_translation'] = [
  'approved' => FALSE,
  'origins' => [
    'it' => 'https://giornale.example.invalid',
    'en' => 'https://en.giornale.example.invalid',
    'fr' => 'https://fr.giornale.example.invalid',
    'de' => 'https://de.giornale.example.invalid',
    'es' => 'https://es.giornale.example.invalid',
    'pt' => 'https://pt.giornale.example.invalid',
    'ar' => 'https://ar.giornale.example.invalid',
    'zh' => 'https://zh.giornale.example.invalid',
  ],
  // Exact aliases only. Add after reviewing anonymous rendered content.
  // Never include account, forms, comments, admin, private media or API routes.
  'public_paths' => ['/giornale'],
];
