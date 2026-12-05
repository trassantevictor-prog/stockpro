<?php
require_once __DIR__.'/config/app.php';
require_once __DIR__.'/includes/layout.php';
$u = exigir_login();
$pdo = db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); bloquear_escrita();
    if (($_POST['acao'] ?? '') === 'perfil') {
        $nome  = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($nome && strlen($nome) <= 120 && strlen($email) <= 160 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $s = $pdo->prepare('SELECT id FROM usuarios WHERE email=? AND id<>?');
            $s->execute([$email, $u['id']]);
            if (!$s->fetch()) {
                $s = $pdo->prepare('UPDATE usuarios SET nome=?,email=? WHERE id=?');
                $s->execute([$nome, $email, $u['id']]);
                $_SESSION['usuario']['nome']  = $nome;
                $_SESSION['usuario']['email'] = $email;
                flash('sucesso', 'Perfil atualizado.');
                redirect('configuracoes.php');
            }
            $msg = 'Este e-mail já está em uso por outra conta.';
        } else {
            $msg = 'Confira nome e e-mail.';
        }
    } else {
        $s = $pdo->prepare('SELECT senha FROM usuarios WHERE id=?');
        $s->execute([$u['id']]);
        $hash  = $s->fetchColumn();
        $nova  = $_POST['nova'] ?? '';
        if (!password_verify($_POST['atual'] ?? '', $hash))
            $msg = 'Senha atual incorreta.';
        elseif (strlen($nova) < 8)
            $msg = 'A nova senha deve ter pelo menos 8 caracteres.';
        elseif ($nova !== ($_POST['confirmar'] ?? ''))
            $msg = 'As senhas não conferem.';
        else {
            $pdo->prepare('UPDATE usuarios SET senha=? WHERE id=?')
                ->execute([password_hash($nova, PASSWORD_DEFAULT), $u['id']]);
            flash('sucesso', 'Senha atualizada.');
            redirect('configuracoes.php');
        }
    }
}

$GLOBALS['ativo_mobile'] = '';
render_header('Configurações', 'configuracoes', 'Perfil e segurança');
?>

<div class="grid lg:grid-cols-2 gap-4 max-w-4xl">

  <!-- Perfil -->
  <form method="post" class="bg-white p-5 rounded-xl space-y-3">
    <?=csrf_field()?>
    <input type="hidden" name="acao" value="perfil">
    <h3 class="font-bold">Perfil</h3>
    <label class="block text-sm">Nome
      <input class="w-full p-3 bg-indigo-50 rounded mt-1" name="nome" value="<?=e($u['nome'])?>">
    </label>
    <label class="block text-sm">E-mail
      <input class="w-full p-3 bg-indigo-50 rounded mt-1" type="email" name="email" value="<?=e($u['email'])?>">
    </label>
    <button class="bg-indigo-600 text-white px-4 py-3 rounded-lg">Salvar perfil</button>
  </form>

  <!-- Alterar senha -->
  <form method="post" class="bg-white p-5 rounded-xl space-y-3">
    <?=csrf_field()?>
    <input type="hidden" name="acao" value="senha">
    <h3 class="font-bold">Alterar senha</h3>

    <?php if ($msg): ?>
      <p class="text-red-600 text-sm"><?=e($msg)?></p>
    <?php endif ?>

    <!-- Senha atual -->
    <label class="block text-sm">Senha atual
      <div class="relative mt-1">
        <input id="atual" type="password" name="atual"
               placeholder="Senha atual"
               class="w-full p-3 pr-12 bg-indigo-50 rounded-lg">
        <button type="button" onclick="toggleSenha('atual','icone_atual')"
                class="absolute inset-y-0 right-0 px-3 text-gray-500 hover:text-[#4F46E5]" aria-label="Mostrar senha">
          <?=iconeOlho('icone_atual')?>
        </button>
      </div>
    </label>

    <!-- Nova senha -->
    <label class="block text-sm">Nova senha
      <div class="relative mt-1">
        <input id="nova" type="password" name="nova"
               placeholder="Nova senha (mín. 8 caracteres)"
               class="w-full p-3 pr-12 bg-indigo-50 rounded-lg">
        <button type="button" onclick="toggleSenha('nova','icone_nova')"
                class="absolute inset-y-0 right-0 px-3 text-gray-500 hover:text-[#4F46E5]" aria-label="Mostrar senha">
          <?=iconeOlho('icone_nova')?>
        </button>
      </div>
    </label>

    <!-- Confirmar nova senha -->
    <label class="block text-sm">Confirmar nova senha
      <div class="relative mt-1">
        <input id="confirmar" type="password" name="confirmar"
               placeholder="Repita a nova senha"
               class="w-full p-3 pr-12 bg-indigo-50 rounded-lg">
        <button type="button" onclick="toggleSenha('confirmar','icone_confirmar')"
                class="absolute inset-y-0 right-0 px-3 text-gray-500 hover:text-[#4F46E5]" aria-label="Mostrar senha">
          <?=iconeOlho('icone_confirmar')?>
        </button>
      </div>
    </label>

    <button class="bg-indigo-100 text-indigo-700 px-4 py-3 rounded-lg font-semibold w-full">Atualizar senha</button>
  </form>
</div>

<?php
/* ── Helper: SVG olho aberto reutilizável ── */
function iconeOlho(string $id): string {
    return '<svg id="'.htmlspecialchars($id).'" xmlns="http://www.w3.org/2000/svg"
              class="w-5 h-5 pointer-events-none" fill="none" viewBox="0 0 24 24"
              stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7S2.5 12 2.5 12z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>';
}
?>

<script>
const OLHO_ABERTO  = '<path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>';
const OLHO_RISCADO = '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a3 3 0 004.2 4.2M9.9 5.2A9.9 9.9 0 0112 5c6 0 9.5 7 9.5 7a16 16 0 01-3.2 4M6.3 6.3A16 16 0 002.5 12S6 19 12 19a9.7 9.7 0 004-.9"/>';

function toggleSenha(campoId, iconeId) {
    const campo  = document.getElementById(campoId);
    const icone  = document.getElementById(iconeId);
    const mostrando = campo.type === 'password';
    campo.type   = mostrando ? 'text' : 'password';
    icone.innerHTML = mostrando ? OLHO_RISCADO : OLHO_ABERTO;
}
</script>

<?php render_footer(); ?>
