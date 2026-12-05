# StockPro

Sistema demonstrativo de estoque e clientes em PHP 8+ e MySQL.

## Acesso de demonstração

- Link: https://stockpro-q4gb.onrender.com/login.php
- E-mail: demo@exemplo.com
- Senha: SENHA_DEMO

Sistema demonstrativo com dados fictícios. O perfil de demonstração pode consultar clientes, mas não pode criar, editar nem excluir registros.

## Instalação local
1. Instale XAMPP (Apache, PHP e MySQL).
2. Copie a pasta `stockpro` para `htdocs`.
3. Inicie Apache e MySQL.
4. Abra `http://localhost/phpmyadmin`, importe `database/schema.sql`.
5. Ajuste usuário e senha em `config/database.php`.
6. Abra `http://localhost/stockpro/login.php`.
7. Execute `php database/criar_admin.php` para criar o usuário administrador inicial (a senha é solicitada no terminal e não fica registrada em arquivo).

## Backup e restauração
1. Gera `backups/backup_AAAA-MM-DD_HHMMSS.sql` com estrutura e dados, mantendo os 10 mais recentes: `php database/backup.php`
2. Restaura um backup (substitui os dados atuais; exige `--sim` para confirmar): `php database/restaurar.php backups/ARQUIVO.sql --sim`
3. Os backups ficam fora do Git (`.gitignore`). Guarde uma cópia fora do computador (nuvem ou HD externo).
4. Para testar a restauração sem risco, aponte temporariamente a configuração do banco para uma base de teste e rode o passo 2.
