# WordPress, WP-CLI, and the firm's plugins, each at one exact version.
FROM wordpress:7.2.0-php8.3-apache@sha256:8d801e7fb2d029f6c8c98c64e342bd20aff3e35eb0f7a6bb9b7cb303d126bfa4

ADD --chmod=755 --checksum=sha256:9fa301a5a49818abc77f5a0c70656978487cefc53150c1abc3ac2562d733a161 \
    https://github.com/wp-cli/wp-cli/releases/download/v3.0.1/wp-cli-3.0.1.phar /usr/local/bin/wp

COPY plugins.lock install-plugins.sh /tmp/
RUN /tmp/install-plugins.sh /tmp/plugins.lock /usr/src/wordpress/wp-content/plugins \
    && rm -rf /usr/src/wordpress/wp-content/plugins/akismet /usr/src/wordpress/wp-content/plugins/hello.php
