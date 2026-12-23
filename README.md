# StockPro

Sistema demonstrativo de estoque e clientes em PHP 8+ e MySQL.

## Acesso de demonstração

- Link: https://stockpro-q4gb.onrender.com/login.php?origem=github
- E-mail: `demo@exemplo.com`
- Senha: `SENHA_DEMO`

O primeiro acesso pode levar até 1 minuto: o servidor gratuito "dorme" quando fica parado.

Sistema demonstrativo com dados fictícios. A conta de demonstração pode consultar produtos, clientes, movimentações e relatórios, mas não pode criar, editar nem excluir registros.

## Visitas
O admin vê em **Visitas** (menu lateral ou link em Relatórios) quantas pessoas abriram o sistema, de onde vieram, se usaram celular ou computador e quantas entraram na demo. Robôs ficam de fora, os acessos do admin não contam e nenhum IP é guardado.

Para saber de onde vem cada visita, divulgue o link com `?origem=` no final:
- LinkedIn: `https://stockpro-q4gb.onrender.com/login.php?origem=linkedin`
- Currículo: `https://stockpro-q4gb.onrender.com/login.php?origem=curriculo`
- GitHub (já usado acima): `?origem=github`

## Instalação local
1. Instale XAMPP (Apache, PHP e MySQL).
2. Copie a pasta `stockpro` para `htdocs`.
3. Inicie Apache e MySQL.
4. Abra `http://localhost/phpmyadmin`, importe `database/schema.sql`.
5. Copie `config/database.example.php` para `config/database.local.php` e ajuste usuário, senha e `APP_KEY`. Esse arquivo fica fora do Git.
6. Execute `php database/criar_admin.php` para criar o usuário administrador inicial (a senha é solicitada no terminal e não fica registrada em arquivo).
7. Abra `http://localhost/stockpro/login.php`.

## Variáveis de ambiente (online)
| Variável | Para que serve |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Conexão com o banco |
| `APP_KEY` | Chave que criptografa CPF/CNPJ |
| `DB_SSL_CA` | Opcional: caminho do certificado raiz, se não for o padrão do Linux |

Gere a `APP_KEY` com `php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"` e guarde uma cópia fora do servidor: **sem ela, os documentos criptografados não podem ser lidos**. Use sempre a mesma chave para o mesmo banco.

## Atualizar um banco já existente
1. Faça um backup: `php database/backup.php`
2. Com a `APP_KEY` definida, rode: `php database/atualizar.php`

O script amplia a coluna de documento, criptografa os CPF/CNPJ já gravados e avisa se alguma conta ainda usa a senha `admin123`.

## Segurança
- Senhas com hash, limite de tentativas de login, campo armadilha contra robôs e sessão que expira após 30 minutos parada.
- Permissão conferida no servidor a cada página e proteção CSRF nos formulários.
- Consultas parametrizadas, validação das entradas e escape de tudo que vai para a tela.
- HTTPS forçado, headers de segurança e pastas internas bloqueadas no Apache (`.htaccess`).
- CPF/CNPJ criptografado no banco (AES-256-GCM).
- No banco online, prefira um usuário só com `SELECT, INSERT, UPDATE, DELETE` para o site e deixe o usuário principal para os scripts da pasta `database/`.

## Alterar o visual
O CSS é gerado pelo Tailwind. Se usar uma classe nova no PHP, gere o arquivo de novo:

`npx tailwindcss@3 -i assets/tailwind.css -o assets/app.css --content "./*.php,./includes/*.php,./config/*.php,./assets/app.js" --minify`

## Backup e restauração
1. Gera `backups/backup_AAAA-MM-DD_HHMMSS.sql` com estrutura e dados, mantendo os 10 mais recentes: `php database/backup.php`
2. Restaura um backup (substitui os dados atuais; exige `--sim` para confirmar): `php database/restaurar.php backups/ARQUIVO.sql --sim`
3. Os backups ficam fora do Git (`.gitignore`). Guarde uma cópia fora do computador (nuvem ou HD externo).
4. Para testar a restauração sem risco, aponte temporariamente a configuração do banco para uma base de teste e rode o passo 2.
