<?php
// Modelo para uso local. Copie para config/database.local.php e ajuste lá.
// O database.local.php está no .gitignore: nunca envie esse arquivo ao Git.
return [
    'DB_HOST' => 'localhost',
    'DB_PORT' => '3306',
    'DB_NAME' => 'stockpro',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    // Chave que criptografa CPF/CNPJ. Gere a sua com:
    // php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
    'APP_KEY' => '',
];
