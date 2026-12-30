FROM php:8.2-apache

ENV APACHE_DOCUMENT_ROOT /var/www/html
RUN sed -ri -e "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf \
 && sed -ri -e "s!/var/www/!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && a2enmod rewrite

RUN mkdir -p /var/www/html/storage/uploads \
 && chown -R www-data:www-data /var/www/html

# Render sets PORT at runtime; make Apache listen on it.
RUN printf '#!/bin/sh\nset -e\nsed -i "s/^Listen .*/Listen ${PORT:-80}/" /etc/apache2/ports.conf\nexec apache2-foreground\n' > /usr/local/bin/start.sh \
 && chmod +x /usr/local/bin/start.sh

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/storage

EXPOSE 80
CMD ["/usr/local/bin/start.sh"]
