FROM php:8.1-apache

# Instala dependencias de sistema necesarias para compilar pdo_pgsql
RUN apt-get update && apt-get install -y libpq-dev && rm -rf /var/lib/apt/lists/*

# Instala las extensiones de PHP para PostgreSQL
RUN docker-php-ext-install pdo pdo_pgsql

# Habilita el módulo de reescritura de Apache (necesario para el .htaccess)
RUN a2enmod rewrite

# Copia todo el código al directorio público
COPY . /var/www/html/

# Asegura permisos (opcional)
RUN chown -R www-data:www-data /var/www/html
