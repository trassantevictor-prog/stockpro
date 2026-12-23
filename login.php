<?php
require_once __DIR__.'/config/app.php';
if(usuario()) redirect('index.php'); $erro=''; $email='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check();
    $email=limitar(campo($_POST,'email'),160); $senha=is_string($_POST['senha']??null)?$_POST['senha']:''; $ip=ip_cliente(); $pdo=db();
    // Limite de tentativas em 10 minutos: 5 por e-mail e 20 por IP
    $t=$pdo->prepare('SELECT COALESCE(SUM(email=?),0) por_email, COALESCE(SUM(ip=? AND ip<>\'\'),0) por_ip FROM login_tentativas WHERE criado_em>NOW() - INTERVAL 10 MINUTE');
    $t->execute([$email,$ip]); $n=$t->fetch();
    if(campo($_POST,'confirmacao_site')!==''){
        $erro='E-mail ou senha inválidos.'; // campo invisível preenchido: é um robô
    }elseif((int)$n['por_email']>=5||(int)$n['por_ip']>=20){
        $erro='Muitas tentativas. Aguarde alguns minutos e tente de novo.';
    }else{
        $s=$pdo->prepare('SELECT id,nome,email,senha,perfil FROM usuarios WHERE email=? LIMIT 1'); $s->execute([$email]); $x=$s->fetch();
        // Confere uma senha mesmo sem conta, para o tempo de resposta não revelar quais e-mails existem
        $ok=password_verify($senha,$x['senha']??'$2y$10$C0FG/bQofWfktOqy1tJ0JOmqpFm/ocE1qtIrR8Eal1aodYd0ViSd.');
        if($x&&$ok){
            if(password_needs_rehash($x['senha'],PASSWORD_DEFAULT)) $pdo->prepare('UPDATE usuarios SET senha=? WHERE id=?')->execute([password_hash($senha,PASSWORD_DEFAULT),$x['id']]);
            $pdo->prepare('DELETE FROM login_tentativas WHERE email=? OR criado_em<NOW() - INTERVAL 1 DAY')->execute([$email]);
            session_regenerate_id(true); unset($_SESSION['csrf']);
            $_SESSION['usuario']=['id'=>(int)$x['id'],'nome'=>$x['nome'],'email'=>$x['email'],'perfil'=>$x['perfil']];
            if($x['perfil']==='admin') marcar_dono(); elseif(!isset($_COOKIE['stockpro_dono'])) registrar_evento('login_demo');
            redirect('index.php');
        }
        $pdo->prepare('INSERT INTO login_tentativas(email,ip) VALUES(?,?)')->execute([$email,$ip]);
        $erro='E-mail ou senha inválidos.';
    }
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Entrar · StockPro</title><link href="assets/app.css" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet"></head><body class="min-h-screen bg-indigo-50 flex items-center justify-center p-4"><form method="post" class="bg-white p-7 rounded-2xl shadow-xl w-full max-w-sm space-y-4"><h1 class="text-2xl font-bold text-center">Stock<span class="text-indigo-600">Pro</span></h1><p class="text-center text-gray-500">Acesse o painel de gestão</p><?=csrf_field()?><div class="hidden" aria-hidden="true"><input type="text" name="confirmacao_site" tabindex="-1" autocomplete="off"></div><?php if($erro):?><p class="text-red-600 text-sm"><?=e($erro)?></p><?php endif?><label class="block text-sm">E-mail<input class="mt-1 w-full p-3 bg-indigo-50 rounded-lg" name="email" type="email" value="<?=e($email)?>" required></label><div><label for="senha" class="block text-sm">Senha</label><div class="relative mt-1"><input id="senha" class="w-full p-3 pr-12 bg-indigo-50 rounded-lg" name="senha" type="password" required><button type="button" data-senha="senha" class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 hover:text-indigo-600" aria-label="Mostrar senha" aria-pressed="false"><svg class="olho-aberto" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg><svg class="olho-fechado hidden" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg></button></div></div><button class="w-full p-3 bg-indigo-600 text-white rounded-lg font-semibold">Entrar</button></form><script src="assets/app.js"></script></body></html>
