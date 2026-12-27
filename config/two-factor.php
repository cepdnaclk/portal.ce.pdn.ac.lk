<?php

// Only what differs from the package defaults. The merge is not recursive, so 'login' is complete.
return [
  'login' => [
    'view' => 'two-factor::login',
    'key' => '_2fa_login',
    // Keep a pending login when another page is opened before the code is sent.
    // LoginController clears an abandoned one.
    'flash' => false,
  ],
];
