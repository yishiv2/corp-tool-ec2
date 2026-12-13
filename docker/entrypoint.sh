#!/bin/sh
set -eu

# ローカル専用のアカウント（本番の値ではない）
htpasswd -bcB /etc/httpd/corp-tool.htpasswd local local
chown root:apache /etc/httpd/corp-tool.htpasswd
chmod 0640 /etc/httpd/corp-tool.htpasswd

# systemd が無いので、FPM のソケットの置き場所は自分で作る
mkdir -p /run/php-fpm

php-fpm -D
exec httpd -DFOREGROUND
