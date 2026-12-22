// Scripts da interface. Ficam em arquivo próprio porque a política de segurança
// (Content-Security-Policy) bloqueia JavaScript escrito dentro do HTML.

// Pede confirmação antes de enviar formulários com data-confirmar
document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
  form.addEventListener('submit', function (ev) {
    if (!confirm(form.dataset.confirmar)) ev.preventDefault();
  });
});

// Botão de mostrar/ocultar senha: data-senha guarda o id do campo
document.querySelectorAll('button[data-senha]').forEach(function (botao) {
  botao.addEventListener('click', function () {
    var campo = document.getElementById(botao.dataset.senha);
    var mostrar = campo.type === 'password';
    campo.type = mostrar ? 'text' : 'password';
    botao.querySelector('.olho-aberto').classList.toggle('hidden', mostrar);
    botao.querySelector('.olho-fechado').classList.toggle('hidden', !mostrar);
    botao.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    botao.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
    campo.focus();
  });
});
