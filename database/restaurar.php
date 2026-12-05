<?php
// Restaura no banco configurado um backup gerado por database/backup.php.
// Uso: php database/restaurar.php backups/ARQUIVO.sql --sim
// ATENCAO: a restauracao substitui a estrutura e os dados atuais.

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Somente via terminal.'); }

require_once __DIR__.'/../config/app.php';

$arquivo  = $argv[1] ?? '';
$confirma = in_array('--sim', $argv, true);
if ($arquivo === '' || !is_file($arquivo)) { fwrite(STDERR, "Uso: php database/restaurar.php backups/ARQUIVO.sql --sim\n"); exit(1); }
if (!$confirma) { fwrite(STDERR, "ATENCAO: isto substitui os dados atuais do banco configurado.\nRode novamente com --sim no final para confirmar.\n"); exit(1); }

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$exec = 0;
foreach (file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linha) {
    $l = ltrim($linha);
    if ($l === '' || str_starts_with($l, '--')) continue;
    $pdo->exec($l);
    $exec++;
}
printf("Restauracao concluida: %d comandos executados a partir de %s\n", $exec, basename($arquivo));
