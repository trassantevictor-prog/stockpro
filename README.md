# StockPro

Sistema demonstrativo de estoque e clientes em PHP 8+ e MySQL.

## Instalação local
1. Instale XAMPP (Apache, PHP e MySQL).
2. Copie a pasta `stockpro` para `htdocs`.
3. Inicie Apache e MySQL.
4. Abra `http://localhost/phpmyadmin`, importe `database/schema.sql`.
5. Ajuste usuário e senha em `config/database.php`.
6. Abra `http://localhost/stockpro/login.php`.
7. Execute `php database/criar_admin.php` para criar o usuário administrador inicial (a senha é solicitada no terminal e não fica registrada em arquivo).
