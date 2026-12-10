<?php

return [
    // Paste the public key printed by make-keys.php. This is not secret.
    // 'public_key' => 'zAKEc5HGFE3S7Yr3LabWlDE7cuggHGA7WfTzPa9moMg=',
    'public_key' => 'gRYS0jM0egS9uisHaDe8B6hpGsOybGjBEJ4ZDgBYKfM=',

    // Never change this after you have issued licenses
    'salt' => 'glamour-stitch-v1',

    // Shown on the "not activated" screen
    'contact' => 'Shariq, 0319-2724688',

    'path' => env('LICENSE_PATH', storage_path('app/license.key')),
];