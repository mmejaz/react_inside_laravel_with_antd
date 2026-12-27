# Both portals run on this image. Their code is mounted, so a change shows without a new build.
# Alpine's own PHP packages need no compiler, so the build is quick and the image small.
FROM alpine:3.22

RUN apk add --no-cache \
        php83 php83-fpm php83-opcache \
        php83-ctype php83-curl php83-dom php83-fileinfo php83-gd php83-iconv php83-mbstring \
        php83-openssl php83-pcntl php83-pdo_mysql php83-pdo_sqlite php83-phar php83-posix \
        php83-session php83-simplexml php83-tokenizer php83-xml php83-xmlreader php83-xmlwriter \
    && ln -sf /usr/bin/php83 /usr/bin/php

COPY php.ini /etc/php83/conf.d/zz-app.ini
COPY fpm.conf /etc/php83/php-fpm.d/zz-app.conf

COPY --chmod=755 start.sh /usr/local/bin/start

EXPOSE 9000
STOPSIGNAL SIGQUIT
ENTRYPOINT ["start"]
CMD ["php-fpm83", "--nodaemonize"]
