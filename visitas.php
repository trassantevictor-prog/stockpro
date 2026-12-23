<?php
require_once __DIR__.'/config/app.php';
require_once __DIR__.'/includes/layout.php';
$u = exigir_login();
if ($u['perfil'] !== 'admin') { http_response_code(403); exit('Página restrita ao administrador.'); }
$pdo = db();

$dias = (int)campo($_GET, 'dias');
if (!in_array($dias, [7, 30, 90, 365], true)) $dias = 30;
$inicio = date('Y-m-d 00:00:00', strtotime("-$dias days"));

$resumo = ['unicos' => 0, 'entradas' => 0, 'demo' => 0]; $origens = $aparelhos = $porDia = $ultimas = []; $robos = 0;
try {
    $s = $pdo->prepare("SELECT COUNT(DISTINCT visitante) unicos, COALESCE(SUM(evento='entrada'),0) entradas, COALESCE(SUM(evento='login_demo'),0) demo FROM visitas WHERE dispositivo<>'robo' AND criado_em>=?");
    $s->execute([$inicio]); $resumo = $s->fetch();
    $s = $pdo->prepare("SELECT origem, COUNT(DISTINCT visitante) n FROM visitas WHERE evento='entrada' AND dispositivo<>'robo' AND criado_em>=? GROUP BY origem ORDER BY n DESC LIMIT 10");
    $s->execute([$inicio]); $origens = $s->fetchAll();
    $s = $pdo->prepare("SELECT dispositivo, COUNT(DISTINCT visitante) n FROM visitas WHERE evento='entrada' AND criado_em>=? GROUP BY dispositivo ORDER BY n DESC");
    $s->execute([$inicio]);
    foreach ($s->fetchAll() as $r) { if ($r['dispositivo'] === 'robo') $robos = (int)$r['n']; else $aparelhos[] = $r; }
    $s = $pdo->prepare("SELECT DATE(criado_em) dia, COUNT(DISTINCT visitante) n FROM visitas WHERE dispositivo<>'robo' AND criado_em>=? GROUP BY DATE(criado_em) ORDER BY dia DESC LIMIT 31");
    $s->execute([$inicio]); $porDia = $s->fetchAll();
    $ultimas = $pdo->query("SELECT criado_em, evento, origem, dispositivo FROM visitas WHERE dispositivo<>'robo' ORDER BY id DESC LIMIT 20")->fetchAll();
} catch (PDOException $e) {
    if ($e->getCode() !== '42S02') throw $e; // ainda não houve nenhuma visita
}

$nomes = ['entrada' => 'Abriu o site', 'login_demo' => 'Entrou na demo', 'login_admin' => 'Login admin'];
function barras(array $linhas, string $rotulo): void {
    $max = max(array_merge([1], array_map(fn($r) => (int)$r['n'], $linhas)));
    if (!$linhas) { echo '<p class="mt-2 text-sm text-slate-500">Sem dados no período.</p>'; return; }
    foreach ($linhas as $r) {
        echo '<div class="mt-2"><p class="text-sm flex justify-between"><span>'.e(ucfirst((string)$r[$rotulo])).'</span><b>'.num((float)$r['n']).'</b></p>'
           . '<meter class="w-full" min="0" max="'.$max.'" value="'.(int)$r['n'].'"></meter></div>';
    }
}

$GLOBALS['ativo_mobile'] = '';
render_header('Visitas', 'visitas', 'Quem abriu o StockPro e de onde veio');
?>
<div class="flex flex-wrap gap-2 mb-4"><?php foreach ([7, 30, 90, 365] as $d): ?><a class="px-3 py-2 rounded-full <?= $dias === $d ? 'bg-indigo-600 text-white' : 'bg-white' ?>" href="?dias=<?= $d ?>"><?= $d === 365 ? '12 meses' : $d.' dias' ?></a><?php endforeach ?></div>

<div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
  <?php foreach ([['Visitantes', $resumo['unicos']], ['Entradas no site', $resumo['entradas']], ['Logins na demo', $resumo['demo']], ['Robôs (não contam)', $robos]] as $k): ?>
  <div class="bg-white rounded-xl p-4 shadow-sm"><p class="text-sm text-slate-500"><?= e($k[0]) ?></p><b class="text-xl"><?= num((float)$k[1]) ?></b></div>
  <?php endforeach ?>
</div>

<div class="grid lg:grid-cols-3 gap-4 mt-4">
  <section class="bg-white p-4 rounded-xl"><b>De onde vieram</b><?php barras($origens, 'origem') ?></section>
  <section class="bg-white p-4 rounded-xl"><b>Aparelho</b><?php barras($aparelhos, 'dispositivo') ?></section>
  <section class="bg-white p-4 rounded-xl"><b>Visitantes por dia</b><?php foreach ($porDia as $d): ?><p class="py-1 border-b text-sm flex justify-between"><span><?= date('d/m', strtotime($d['dia'])) ?></span><b><?= num((float)$d['n']) ?></b></p><?php endforeach; if (!$porDia): ?><p class="mt-2 text-sm text-slate-500">Sem dados no período.</p><?php endif ?></section>
</div>

<section class="bg-white p-4 rounded-xl mt-4">
  <b>Últimos acessos</b>
  <?php foreach ($ultimas as $v): ?>
  <p class="py-2 border-b text-sm"><?= e($nomes[$v['evento']] ?? $v['evento']) ?> · <?= e($v['origem']) ?> · <?= e($v['dispositivo']) ?> <span class="text-slate-500"><?= data_br($v['criado_em']) ?></span></p>
  <?php endforeach; if (!$ultimas): ?><p class="mt-2 text-sm text-slate-500">Nenhum acesso registrado ainda.</p><?php endif ?>
  <p class="mt-3 text-xs text-slate-500">Seus próprios acessos não contam depois que você entra como admin neste navegador. Nenhum IP é guardado.</p>
</section>
<?php render_footer(); ?>
