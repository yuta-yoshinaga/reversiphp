FROM php:8.5-apache@sha256:482f5e761acf3dae9115046094165205ec33f6492de9d0f1fc714a634f2b2d5e

# The host chooses the port with PORT. Few workers fit the memory of a small instance.
# Page files keep their names across releases, so browsers must ask before reusing one.
# Apache adds -gzip to the ETag of a compressed file but does not recognize it when asked.
RUN set -eux; \
	sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf; \
	sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf; \
	{ \
		echo 'ServerName localhost'; \
		echo 'ServerTokens Prod'; \
		echo 'ServerSignature Off'; \
		echo '<IfModule mpm_prefork_module>'; \
		echo 'StartServers 2'; \
		echo 'MinSpareServers 2'; \
		echo 'MaxSpareServers 5'; \
		echo 'MaxRequestWorkers 20'; \
		echo '</IfModule>'; \
		echo 'Header setifempty Cache-Control no-cache'; \
		echo 'Header always set X-Content-Type-Options nosniff'; \
		echo 'Header always set Referrer-Policy same-origin'; \
		echo 'Alias /version /var/www/html/scripts/Controller/version_endpoint.php'; \
		echo '<Directory /var/www/html/scripts>'; \
		echo 'Require all denied'; \
		echo '</Directory>'; \
		echo '<Directory /var/www/html/scripts/Controller>'; \
		echo '<FilesMatch "^(index|version_endpoint)\.php$">'; \
		echo 'Require all granted'; \
		echo '</FilesMatch>'; \
		echo '</Directory>'; \
		echo 'RequestHeader edit* If-None-Match -gzip\" \"'; \
	} > /etc/apache2/conf-available/reversi.conf; \
	a2enmod -q headers; \
	a2enconf reversi; \
	mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
	{ \
		echo 'expose_php = Off'; \
		echo 'session.use_strict_mode = 1'; \
		echo 'session.cookie_httponly = 1'; \
		echo 'session.cookie_samesite = Lax'; \
	} > "$PHP_INI_DIR/conf.d/reversi.ini"

# Copy only what the page needs, so tests and repository files are never served.
WORKDIR /var/www/html
COPY index.html manifest.json ./
COPY css/ ./css/
COPY fonts/ ./fonts/
COPY images/ ./images/
COPY js/ ./js/
COPY scripts/Controller/ ./scripts/Controller/
COPY scripts/Model/ ./scripts/Model/

ENV PORT=8080
EXPOSE 8080
USER www-data
