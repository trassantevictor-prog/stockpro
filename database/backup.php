<?php
// Rotina de backup do StockPro.
// Uso: php database/backup.php
// Gera backups/backup_AAAA-MM-DD_HHMMSS.sql (estrutura + dados) e mantem os 10 mais recentes.

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Somente via terminal.'); }

require_once __DIR__.'/../config/app.php';

$dir = __DIR__.'/../backups';
if (!is_dir($dir) && !mkdir($dir, 0770, true)) { fwrite(STDERR, "Nao foi possivel criar a pasta backups/\n"); exit(1); }

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$arquivo = $dir.'/backup_'.date('Y-m-d_His').'.sql';
$f = fopen($arquivo, 'w');
if (!$f) { fwrite(STDERR, "Nao foi possivel gravar o arquivo.\n"); exit(1); }
fwrite($f, "-- StockPro backup ".date('Y-m-d H:i:s')."\n");
fwrite($f, "SET FOREIGN_KEY_CHECKS=0;\n");

$tabelas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($tabelas as $t) {
    $create = $pdo->query('SHOW CREATE TABLE `'.$t.'`')->fetch(PDO::FETCH_NUM)[1];
    $create = str_replace("\n", ' ', $create);
    fwrite($f, "DROP TABLE IF EXISTS `".$t."`;\n");
    fwrite($f, $create.";\n");
    $st = $pdo->query('SELECT * FROM `'.$t.'`');
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $vals = [];
        foreach ($row as $v) { $vals[] = $v === null ? 'NULL' : $pdo->quote($v); }
        fwrite($f, "INSERT INTO `".$t."` (`".implode('`,`', array_keys($row))."`) VALUES (".implode(',', $vals).");\n");
    }
}
fwrite($f, "SET FOREIGN_KEY_CHECKS=1;\n");
fclose($f);

$bk = glob($dir.'/backup_*.sql'); sort($bk);
while (count($bk) > 10) { unlink(array_shift($bk)); }

printf("Backup criado: %s (%.1f KB), %d tabelas.\n", basename($arquivo), filesize($arquivo)/1024, count($tabelas));
printf("Pasta backups/: %d arquivo(s). Mantidos os 10 mais recentes.\n", count(glob($dir.'/backup_*.sql')));
