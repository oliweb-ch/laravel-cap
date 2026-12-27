<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Endpoint de l'instance Cap
    |--------------------------------------------------------------------------
    |
    | L'URL complète de votre instance Cap auto-hébergée, incluant le site-key.
    | Exemple : https://cap.example.com/votre-site-key/
    |
    */
    'endpoint' => env('CAP_ENDPOINT'),

    /*
    |--------------------------------------------------------------------------
    | Clé secrète
    |--------------------------------------------------------------------------
    |
    | La clé secrète générée dans votre tableau de bord Cap.
    | Ne jamais exposer cette valeur côté client.
    |
    */
    'secret' => env('CAP_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Nom du champ token
    |--------------------------------------------------------------------------
    |
    | Le nom du champ hidden injecté automatiquement par le widget Cap
    | dans le formulaire parent. Modifiable via l'attribut data-cap-hidden-field-name.
    |
    */
    'token_field' => env('CAP_TOKEN_FIELD', 'cap-token'),

    /*
    |--------------------------------------------------------------------------
    | Timeout de vérification
    |--------------------------------------------------------------------------
    |
    | Délai (en secondes) avant abandon de la requête vers /siteverify.
    |
    */
    'timeout' => (int) env('CAP_TIMEOUT', 5),

    /*
    |--------------------------------------------------------------------------
    | Mode fail-open
    |--------------------------------------------------------------------------
    |
    | Quand true, toute erreur d'infrastructure vers l'instance Cap (réseau,
    | timeout, erreur serveur 5xx) laisse passer la requête plutôt que de la
    | bloquer. Les erreurs 4xx (token invalide/rejoué, secret incorrect) et les
    | réponses success: false sont toujours refusées, quel que soit ce paramètre.
    |
    | Recommandé en production si la disponibilité du service prime sur la
    | sécurité anti-spam.
    |
    */
    'fail_open' => (bool) env('CAP_FAIL_OPEN', false),

    /*
    |--------------------------------------------------------------------------
    | Route du widget iframe
    |--------------------------------------------------------------------------
    |
    | Chemin de la route servant le widget Cap en mode iframe (CSP permissive).
    | Utiliser @capFrame dans vos templates Blade pour intégrer ce mode.
    |
    */
    'frame_route' => env('CAP_FRAME_ROUTE', 'cap-frame'),

    /*
    |--------------------------------------------------------------------------
    | Isolation de l'instrumentation (mode iframe)
    |--------------------------------------------------------------------------
    |
    | Quand true (défaut), le script d'instrumentation envoyé par le serveur Cap
    | s'exécute dans un iframe sandboxé sans accès à la page. Les réglages
    | bloquants de Cap (navigateurs et saisies automatisés, comportement, agents
    | IA) refusent alors la vérification (instr_isolated).
    |
    | false autorise ces réglages, mais donne au script du serveur Cap l'accès à
    | l'origine de votre application.
    |
    */
    'isolate' => (bool) env('CAP_ISOLATE', true),

    /*
    |--------------------------------------------------------------------------
    | Alertes administrateur
    |--------------------------------------------------------------------------
    |
    | Adresse e-mail à notifier quand le serveur Cap est inaccessible ou mal
    | configuré. Laisser null (défaut) pour désactiver les notifications.
    |
    | throttle_minutes : intervalle minimum en minutes entre deux alertes du
    | même type (serveur inaccessible, mauvaise config).
    |
    */
    'alerts' => [
        'mail'             => env('CAP_ALERT_MAIL'),
        'throttle_minutes' => (int) env('CAP_ALERT_THROTTLE_MINUTES', 15),
    ],
];