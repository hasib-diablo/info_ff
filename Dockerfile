FROM php:8.3-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install curl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY --chown=www-data:www-data api/ /app/api/
COPY --chown=www-data:www-data index.php /app/index.php

ENV PORT=10000
EXPOSE 10000

USER www-data
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-10000} index.php"]
