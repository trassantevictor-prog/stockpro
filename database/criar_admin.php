<?php
// Cria o usuário administrador inicial após importar o schema.
// Uso: php database/criar_admin.php

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Somente via terminal.'); }

require __DIR__ . '/../config/database.php';

function ler_linha(string $rotulo): string {
    echo $rotulo;
    return trim(fgets(STDIN));
}

function ler_senha_oculta(): string {
    system('stty -echo');
    echo 'Nova senha (digitação oculta): ';
    $senha = trim(fgets(STDIN));
    system('stty echo');
    echo "\n";
    return $senha;
}

try {
    $existentes = db()->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'admin'")->fetchColumn();
    if ($existentes > 0) {
        echo "Aviso: já existe(m) {$existentes} admin(s) neste banco. Continuar? [s/N]: ";
        if (strtolower(trim(fgets(STDIN))) !== 's') {
            exit("Cancelado.\n");
        }
    }

    $nome = ler_linha('Nome do administrador [Administrador]: ');
    if ($nome === '') {
        $nome = 'Administrador';
    }

    $email = ler_linha('E-mail do admin: ');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        exit("E-mail inválido.\n");
    }

    $senha = ler_senha_oculta();
    if (strlen($senha) < 12) {
        exit("Use pelo menos 12 caracteres.\n");
    }

    $hash = password_hash($senha, PASSWORD_DEFAULT);

    $stmt = db()->prepare('INSERT INTO usuarios (nome, email, senha, perfil) VALUES (?, ?, ?, ?)');
    $stmt->execute([$nome, $email, $hash, 'admin']);

    echo "Admin criado com sucesso (id " . db()->lastInsertId() . ").\n";
} catch (Throwable $e) {
    exit('Erro: ' . $e->getMessage() . "\n");
}
