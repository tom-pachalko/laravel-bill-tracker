FROM php:8.5-fpm

# Base image already includes mbstring and Zend OPcache.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        curl \
        libzip-dev \
        libpng-dev \
        libicu-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure intl \
    && docker-php-ext-install pdo_mysql \
    && docker-php-ext-install zip \
    && docker-php-ext-install bcmath \
    && docker-php-ext-install pcntl \
    && docker-php-ext-install intl \
    && pecl install xdebug \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer \
    && apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/*

# Match host UID/GID (compose user: "1000:1000") so bind-mounted files stay writable.
RUN sed -i \
        -e 's/^user = www-data/user = 1000/' \
        -e 's/^group = www-data/group = 1000/' \
        -e 's/^;listen.owner = www-data/listen.owner = 1000/' \
        -e 's/^;listen.group = www-data/listen.group = 1000/' \
        /usr/local/etc/php-fpm.d/www.conf

# Disable pecl's default xdebug.ini. Project ini is loaded via PHP_INI_SCAN_DIR
# from the bind-mounted app tree (avoids fragile single-file mounts on Docker Desktop).
RUN echo "; project docker/php/conf.d/99-xdebug.ini is loaded via PHP_INI_SCAN_DIR" \
        > /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
    && printf '%s\n' '[www]' 'clear_env = no' > /usr/local/etc/php-fpm.d/zz-clear-env.conf

# Default scan dir + project conf.d (mounted at /var/www/html).
ENV PHP_INI_SCAN_DIR=/usr/local/etc/php/conf.d:/var/www/html/docker/php/conf.d

# Composer as uid 1000 cannot write to /.composer — use a dedicated home.
RUN mkdir -p /home/composer/cache \
    && chown -R 1000:1000 /home/composer
ENV COMPOSER_HOME=/home/composer
ENV COMPOSER_CACHE_DIR=/home/composer/cache

WORKDIR /var/www/html
