<?php
declare(strict_types=1); require_once __DIR__.'/database.php'; require_once __DIR__.'/seguranca.php'; require_once __DIR__.'/visitas.php';
date_default_timezone_set('America/Sao_Paulo');
if(PHP_SAPI!=='cli'&&session_status()===PHP_SESSION_NONE){ iniciar_seguranca(); registrar_entrada(); }
function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $u): never { header('Location: '.$u); exit; }
function flash(string $t,string $m): void { $_SESSION['flash'][]=['tipo'=>$t,'msg'=>$m]; }
function flashes(): array { $x=$_SESSION['flash']??[]; unset($_SESSION['flash']); return $x; }
function csrf_token(): string { return $_SESSION['csrf']??=bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'; }
function csrf_check(): void { if(empty($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],campo($_POST,'csrf'))){http_response_code(403);exit('Sessão expirada. Recarregue a página.');} }
function usuario(): ?array { return $_SESSION['usuario']??null; }
// Confere a conta no banco a cada página: conta excluída ou com perfil alterado perde o acesso na hora.
function exigir_login(): array {
    $u = usuario();
    if (!$u) redirect('login.php');
    $s = db()->prepare('SELECT id,nome,email,perfil FROM usuarios WHERE id=?');
    $s->execute([$u['id']]);
    $atual = $s->fetch();
    if (!$atual) { unset($_SESSION['usuario']); redirect('login.php'); }
    $atual['id'] = (int)$atual['id'];
    return $_SESSION['usuario'] = $atual;
}
function money(float $n): string { return 'R$ '.number_format($n,2,',','.'); }
function num(float $n,int $d=0): string { return number_format($n,$d,',','.'); }
function data_br(?string $s): string { return $s?date('d/m/Y H:i',strtotime($s)):'—'; }
function badge_estoque(int $n,int $min): array { return $n<=0?['Esgotado','bg-red-100 text-red-700']:($n<=$min?['Estoque baixo','bg-amber-100 text-amber-700']:['Em estoque','bg-green-100 text-green-700']); }
function paginar(int $total,int $por,int $pag): array { $paginas=max(1,(int)ceil($total/$por)); $pag=min(max(1,$pag),$paginas); return ['paginas'=>$paginas,'pagina'=>$pag,'offset'=>($pag-1)*$por,'inicio'=>$total?($pag-1)*$por+1:0,'fim'=>min($pag*$por,$total)]; }

function bloquear_escrita(): void {
    $u = usuario();
    if (($u['perfil'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Conta de demonstração: somente consulta. Não é permitido criar, editar ou excluir registros.');
    }
}
