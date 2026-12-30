# Packaged PHP and PCOV: nothing to compile. Used only to measure coverage.
FROM alpine:3.25
RUN apk add --no-cache php85 php85-ctype php85-dom php85-mbstring php85-openssl php85-pecl-pcov php85-phar php85-session php85-tokenizer php85-xml php85-xmlwriter \
	&& { command -v php || ln -s "$(command -v php85)" /usr/local/bin/php; } \
	&& php -m | grep -qx pcov
