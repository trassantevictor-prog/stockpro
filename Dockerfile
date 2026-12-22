FROM php:8.4-apache

RUN docker-php-ext-install pdo pdo_mysql

# Configuração de produção: sem erros na tela, sem versão exposta, sem upload de arquivos
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'expose_php=Off\ndisplay_errors=Off\nlog_errors=On\nfile_uploads=Off\n' > "$PHP_INI_DIR/conf.d/stockpro.ini" \
 && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/stockpro.conf \
 && a2enconf stockpro

# O código fica como somente leitura para o servidor web
COPY . /var/www/html/

EXPOSE 80
