# StockPro

Sistema demonstrativo de estoque e clientes em PHP 8+ e MySQL.

## Instalação local
1. Instale XAMPP (Apache, PHP e MySQL).
2. Copie a pasta `stockpro` para `htdocs`.
3. Inicie Apache e MySQL.
4. Abra `http://localhost/phpmyadmin`, importe `database/schema.sql`.
5. Ajuste usuário e senha em `config/database.php`.
6. Abra `http://localhost/stockpro/login.php`.

O SQL cria a estrutura e categorias. Para cadastrar o primeiro acesso, gere hash da senha `admin123` com `password_hash('admin123', PASSWORD_DEFAULT)` em PHP e atualize a linha do usuário no banco. Não use credenciais de demonstração em produção.
