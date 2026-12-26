
FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

# Install the PHP extensions required by Formly.
RUN install-php-extensions curl opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Add the web server configuration.
COPY Caddyfile /etc/caddy/Caddyfile

# Copy the application.
COPY . /app

# Vercel's container runtime uses port 80 by default.
EXPOSE 80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
