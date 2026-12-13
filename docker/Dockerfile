FROM amazonlinux:2023.12.20261209.0

# 本番の EC2 にも同じものを入れる（README「本番の EC2 で入れるパッケージ」）
RUN dnf install -y \
      httpd-2.4.71-1.amzn2023.0.1 \
      httpd-tools-2.4.71-1.amzn2023.0.1 \
      php8.4-fpm-8.4.28-1.amzn2023.0.1 \
      php8.4-cli-8.4.28-1.amzn2023.0.1 \
    && dnf clean all

# ローカルの確認用だけ（本番には入れない）：pkill・ps
RUN dnf install -y procps-ng-3.3.17-1.amzn2023.0.2 && dnf clean all

COPY deploy/corp-tool.conf /etc/httpd/conf.d/corp-tool.conf
COPY deploy/90-corp-tool.ini /etc/php.d/90-corp-tool.ini

COPY public/ /var/www/corp-tool/public/
COPY src/ /var/www/corp-tool/src/
COPY bin/ /var/www/corp-tool/bin/

RUN mkdir -p /var/app/jobs /var/log/corp-tool /etc/corp-tool \
    && chown apache:apache /var/app/jobs /var/log/corp-tool \
    && chmod 0750 /var/app/jobs /var/log/corp-tool

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
