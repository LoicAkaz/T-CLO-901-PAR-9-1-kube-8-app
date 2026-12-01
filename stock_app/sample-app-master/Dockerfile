# Étape 1 : dépendances PHP. git, unzip et Composer ne partent pas dans l'image finale.
FROM php:8.2.8-apache AS vendor

RUN apt-get update && apt-get install -y --no-install-recommends git unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2.8.12 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
# Laravel needs these writable directories (empty directories are not kept in the repo)
RUN mkdir -p bootstrap/cache storage/logs storage/framework/cache storage/framework/sessions storage/framework/views
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Étape 2 : image d'exécution, sans outils de build, en utilisateur non-root.
FROM php:8.2.8-apache

RUN docker-php-ext-install pdo_mysql

# Le code reste à root (lecture seule pour Apache) ; seuls storage et bootstrap/cache sont inscriptibles.
WORKDIR /var/www/html
COPY --from=vendor /var/www/html .
# l'image PHP livre ce dossier à www-data en écriture : on le rend à root
RUN chown root:root . && chmod 755 . && chown -R www-data:www-data storage bootstrap/cache

# Modifiez la configuration d'Apache pour pointer vers le répertoire public
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# public/.htaccess is not part of the project, so route every non-file URL to Laravel's front controller
RUN printf '<Directory ${APACHE_DOCUMENT_ROOT}>\n    FallbackResource /index.php\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# Activez le module Apache Rewrite
RUN a2enmod rewrite

# UID numérique : Kubernetes peut vérifier que l'image n'est pas root (33 = www-data)
USER 33:33

# Port 80 : Docker l'autorise sans root ; sous Kubernetes, le chart règle le sysctl nécessaire
EXPOSE 80
