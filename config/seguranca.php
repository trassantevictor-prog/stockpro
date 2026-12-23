<?php
declare(strict_types=1);
// Proteções aplicadas em toda página: erros, HTTPS, headers, sessão e criptografia.

function conexao_https(): bool {
    return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
}

function iniciar_seguranca(): void {
    // O detalhe do erro vai para o log do servidor; o visitante vê só uma mensagem genérica.
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    set_exception_handler(function (Throwable $e): void {
        error_log('StockPro: ' . $e);
        http_response_code(500);
        exit('Ocorreu um erro interno. Tente novamente em instantes.');
    });

    // Online, quem chega por HTTP é levado para HTTPS.
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'http') {
        $host = getenv('RENDER_EXTERNAL_HOSTNAME') ?: ($_SERVER['HTTP_HOST'] ?? '');
        header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }

    header_remove('X-Powered-By');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (conexao_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }

    // Cookie da sessão: fora do alcance do JavaScript e de outros sites.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('stockpro');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => conexao_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Sai sozinho depois de 30 minutos parado.
    if (isset($_SESSION['usuario']) && time() - ($_SESSION['ultimo_uso'] ?? 0) > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['ultimo_uso'] = time();
}

// Lê um campo de formulário ou da URL sempre como texto (ignora arrays forjados).
function campo(array $origem, string $nome): string {
    $v = $origem[$nome] ?? '';
    return is_string($v) ? trim($v) : '';
}

// Corta o texto em até $max caracteres sem depender da extensão mbstring.
// Texto com codificação inválida vira vazio.
function limitar(string $texto, int $max): string {
    return preg_match('/^.{0,' . $max . '}/us', $texto, $m) ? $m[0] : '';
}

// IP do visitante. No Render, o IP real chega pelo header da Cloudflare; sem ele, retorna vazio.
function ip_cliente(): string {
    $ip = getenv('RENDER') ? ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '') : ($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

function app_key(): ?string {
    $k = base64_decode(config_valor('APP_KEY'), true);
    return is_string($k) && strlen($k) === 32 ? $k : null;
}

// CPF/CNPJ é gravado criptografado (AES-256-GCM).
function cifrar(string $texto): string {
    $k = app_key() ?? throw new RuntimeException('APP_KEY ausente ou inválida.');
    $iv = random_bytes(12);
    $c = openssl_encrypt($texto, 'aes-256-gcm', $k, OPENSSL_RAW_DATA, $iv, $tag);
    return 'enc:' . base64_encode($iv . $tag . $c);
}

function decifrar(?string $valor): string {
    if ($valor === null || !str_starts_with($valor, 'enc:')) {
        return (string)$valor; // registro antigo, ainda sem criptografia
    }
    $k = app_key() ?? throw new RuntimeException('APP_KEY ausente ou inválida.');
    $b = (string)base64_decode(substr($valor, 4), true);
    $t = openssl_decrypt(substr($b, 28), 'aes-256-gcm', $k, OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
    return $t === false ? throw new RuntimeException('APP_KEY não corresponde aos dados gravados.') : $t;
}
