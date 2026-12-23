<?php
declare(strict_types=1);

// Nenhuma senha fica neste arquivo.
// Online (Render): os valores vêm das variáveis de ambiente.
// Local (XAMPP): copie database.example.php para database.local.php (fora do Git).
function config_valor(string $chave, string $padrao = ''): string {
    static $local = null;
    if ($local === null) {
        $arquivo = __DIR__ . '/database.local.php';
        $local = is_file($arquivo) ? require $arquivo : [];
    }
    $env = getenv($chave);
    if ($env !== false && $env !== '') {
        return $env;
    }
    return (string)($local[$chave] ?? $padrao);
}

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $host  = config_valor('DB_HOST', 'localhost');
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        // XAMPP usa a porta 3306; o TiDB Cloud usa a 4000.
        $porta = config_valor('DB_PORT', $local ? '3306' : '4000');
        $dsn = 'mysql:host=' . $host . ';port=' . $porta . ';dbname=' . config_valor('DB_NAME', 'stockpro') . ';charset=utf8mb4';

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (!$local) {
            // Banco online: conexão criptografada e certificado do servidor conferido.
            // PHP 8.4+ usa Pdo\Mysql::ATTR_*; versões antigas (XAMPP) usam PDO::MYSQL_ATTR_*.
            $nova = class_exists('Pdo\\Mysql');
            $options[$nova ? constant('Pdo\\Mysql::ATTR_SSL_CA') : PDO::MYSQL_ATTR_SSL_CA] = config_valor('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
            $options[$nova ? constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $pdo = new PDO($dsn, config_valor('DB_USER', 'root'), config_valor('DB_PASS'), $options);
        // Datas e horas no horário de Brasília
        $pdo->exec("SET time_zone = '-03:00'");
    }
    return $pdo;
}
