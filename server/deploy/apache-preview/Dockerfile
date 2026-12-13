FROM php:8.4-apache
ARG RUNNER_UID=1001
RUN usermod -u "$RUNNER_UID" www-data && a2enmod rewrite && php -m
