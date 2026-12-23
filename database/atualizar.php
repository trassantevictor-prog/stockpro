<?php
// Atualiza um banco StockPro já existente. Pode rodar mais de uma vez sem problema.
// Uso: php database/atualizar.php   (faça um backup antes)

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Somente via terminal.'); }

require_once __DIR__ . '/../config/app.php';

try {
    if (!app_key()) {
        throw new RuntimeException('Defina APP_KEY antes de continuar (veja o README).');
    }
    $pdo = db();

    $pdo->exec('CREATE TABLE IF NOT EXISTS login_tentativas (email VARCHAR(160) NOT NULL, ip VARCHAR(45) NOT NULL, criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_lt_email(email,criado_em)) ENGINE=InnoDB');
    echo "Tabela login_tentativas: ok\n";

    criar_tabela_visitas();
    echo "Tabela visitas: ok\n";

    $pdo->exec('ALTER TABLE clientes MODIFY documento VARCHAR(255) NULL');
    echo "Coluna documento ampliada: ok\n";

    $lista = $pdo->query("SELECT id, documento FROM clientes WHERE documento IS NOT NULL AND documento <> '' AND documento NOT LIKE 'enc:%'")->fetchAll();
    $up = $pdo->prepare('UPDATE clientes SET documento=? WHERE id=?');
    foreach ($lista as $c) {
        $up->execute([cifrar($c['documento']), $c['id']]);
    }
    echo 'Documentos criptografados agora: ' . count($lista) . "\n";

    // A senha admin123 apareceu no histórico público do Git e não pode continuar valendo.
    foreach ($pdo->query('SELECT email, senha FROM usuarios') as $u) {
        if (password_verify('admin123', $u['senha'])) {
            echo "ATENÇÃO: {$u['email']} ainda usa a senha admin123. Troque agora em Configurações.\n";
        }
    }
    echo "Concluído.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . "\n");
    exit(1);
}
