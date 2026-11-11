# SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
# SPDX-License-Identifier: EUPL-1.2
FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 && sed -ri 's#AllowOverride None#AllowOverride All#g' /etc/apache2/apache2.conf
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'upload_max_filesize=16M\npost_max_size=20M\n' > "$PHP_INI_DIR/conf.d/uploads.ini"
