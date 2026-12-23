<?php
declare(strict_types=1);
// Contagem simples de visitas: uma "entrada" por sessão.
// Não guarda IP nem dados pessoais: o visitante vira um código que muda todo dia.

function tipo_dispositivo(string $ua): string {
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|curl|wget|python|go-http|headless|monitor/i', $ua)) {
        return 'robo';
    }
    return preg_match('/Mobi|Android|iPhone|iPad/i', $ua) ? 'celular' : 'computador';
}

// De onde a pessoa veio: ?origem=linkedin no link, ou o site anterior (referer).
function origem_visita(): string {
    $o = strtolower(campo($_GET, 'origem'));
    if (preg_match('/^[a-z0-9_-]{1,30}$/', $o)) {
        return $o;
    }
    $host = strtolower((string)parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST));
    if ($host === '') return 'direto';
    if ($host === strtolower((string)($_SERVER['HTTP_HOST'] ?? ''))) return 'interno';
    if ($host === 't.co') return 'x';
    foreach (['linkedin' => 'linkedin', 'lnkd.in' => 'linkedin', 'github' => 'github', 'google' => 'google',
              'bing' => 'bing', 'instagram' => 'instagram', 'facebook' => 'facebook', 'whatsapp' => 'whatsapp'] as $parte => $nome) {
        if (str_contains($host, $parte)) return $nome;
    }
    return substr((string)preg_replace('/^www\./', '', $host), 0, 60);
}

function codigo_visitante(): string {
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    return substr(hash_hmac('sha256', ip_cliente() . '|' . $ua . '|' . date('Y-m-d'), app_key() ?? 'stockpro'), 0, 16);
}

function criar_tabela_visitas(): void {
    db()->exec("CREATE TABLE IF NOT EXISTS visitas (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, evento VARCHAR(20) NOT NULL, pagina VARCHAR(60) NOT NULL, origem VARCHAR(60) NOT NULL, dispositivo VARCHAR(12) NOT NULL, visitante CHAR(16) NOT NULL, INDEX idx_vis_data(criado_em)) ENGINE=InnoDB");
}

// Grava um evento: entrada, login_demo ou login_admin. Nunca derruba a página.
function registrar_evento(string $evento): void {
    try {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $pagina = basename((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH)) ?: 'index.php';
        $dados = [$evento, substr($pagina, 0, 60), $_SESSION['origem'] ?? origem_visita(), tipo_dispositivo($ua), codigo_visitante()];
        $sql = 'INSERT INTO visitas (evento, pagina, origem, dispositivo, visitante) VALUES (?,?,?,?,?)';
        try {
            db()->prepare($sql)->execute($dados);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') throw $e; // tabela ainda não existe
            criar_tabela_visitas();
            db()->prepare($sql)->execute($dados);
        }
        if (random_int(1, 200) === 1) {
            db()->exec('DELETE FROM visitas WHERE criado_em < NOW() - INTERVAL 400 DAY');
        }
    } catch (Throwable $e) {
        error_log('StockPro visitas: ' . $e->getMessage());
    }
}

// Primeira página aberta na sessão = uma entrada. Os acessos do dono (admin) não contam.
function registrar_entrada(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || isset($_SESSION['entrada']) || isset($_COOKIE['stockpro_dono'])) {
        return;
    }
    $_SESSION['entrada'] = 1;
    $_SESSION['origem'] = origem_visita();
    registrar_evento('entrada');
}

// Chamado no login do admin: marca este navegador como do dono e apaga a visita de hoje dele.
function marcar_dono(): void {
    setcookie('stockpro_dono', '1', ['expires' => time() + 31536000, 'path' => '/', 'secure' => conexao_https(), 'httponly' => true, 'samesite' => 'Lax']);
    try {
        db()->prepare('DELETE FROM visitas WHERE visitante=?')->execute([codigo_visitante()]);
    } catch (Throwable $e) {
        // tabela ainda não existe: nada a apagar
    }
}
