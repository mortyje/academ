FROM php:8.4-fpm

RUN apt-get update

# Install composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Install libraries
RUN apt-get update && apt-get install -y \
    zlib1g-dev \
    libzip-dev \
    unzip \
    librabbitmq-dev \
    libssh-dev \
    supervisor

# Install PHP extensions
RUN docker-php-ext-install \
    zip \
    bcmath \
    sockets

# MongoDB extension
RUN pecl install mongodb \
    && docker-php-ext-enable mongodb

# Redis extension
RUN pecl install redis \
    && docker-php-ext-enable redis

# AMQP (RabbitMQ)
RUN pecl install amqp \
    && docker-php-ext-enable amqp

# Copy custom PHP configuration
COPY ./.docker/learningService/php-fpm/php.ini /usr/local/etc/php/conf.d/custom.ini

# non-root user
RUN groupadd --gid 1000 user && \
    useradd --uid 1000 --gid 1000 -m user

# Supervisor logs
RUN mkdir -p /etc/supervisor/conf.d /var/log/supervisor && \
    chmod -R 777 /var/log/supervisor

# Supervisor config
COPY ./.docker/learningService/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Prepare directory
RUN mkdir -p /var/www/html && chown -R user:user /var/www/html

USER user

WORKDIR /var/www/html