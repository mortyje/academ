FROM php:8.4-fpm

RUN apt-get update

# Install composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Install unzip utility and libs needed by zip PHP extension
RUN apt-get update && apt-get install -y \
    zlib1g-dev \
    libzip-dev \
    unzip \
	librabbitmq-dev \
	libssh-dev \
	supervisor
RUN docker-php-ext-install \
	zip \
	bcmath \
	sockets

RUN pecl install amqp \
	&& docker-php-ext-enable amqp

# non-root user
RUN groupadd --gid 1000 user && \
	useradd --uid 1000 --gid 1000 -m user

# Install packages
RUN apt-get update && \
    apt-get install -y libpq-dev && \
    docker-php-ext-install pdo pdo_pgsql pgsql
	
# Supervisor + logs
RUN mkdir -p /etc/supervisor/conf.d /var/log/supervisor && \
    chmod -R 777 /var/log/supervisor

# Copy supervisor config
COPY .docker/authService/supervisor/supervisord.conf  /etc/supervisor/conf.d/supervisord.conf
	
RUN mkdir -p /var/www/html && chown -R user:user /var/www/html

USER user

WORKDIR /var/www/html
