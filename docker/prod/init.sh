#!/bin/sh
# Creates .env.prod.local, the only file that holds production secrets.
set -eu

file=.env.prod.local
if [ -e "$file" ]; then
    echo "$file already exists, nothing was changed. Its database password must stay the same as the existing database."
    exit 1
fi

random() { od -An -N32 -tx1 /dev/urandom | tr -d ' \n'; }

printf 'Domain name of the website (for example events.example.com): '
read -r domain
case "$domain" in
    '' | *[!a-zA-Z0-9.-]*) echo 'Type only the domain name, without https:// or a slash.'; exit 1 ;;
esac

umask 077
cat > "$file" <<EOF
# Production settings and secrets. Keep a private copy, never commit this file.
DOMAIN=$domain
APP_SECRET=$(random)
DB_PASSWORD=$(random)
DB_ROOT_PASSWORD=$(random)

# Only if this server already has a proxy (nginx, Traefik...) that handles HTTPS: uncomment these lines
# and send the domain's traffic to port 8080. The proxy must set X-Forwarded-For and X-Forwarded-Proto.
#SITE_ADDRESS=:80
#HTTP_BIND=127.0.0.1:8080
#HTTPS_BIND=127.0.0.1:8443
#TRUSTED_PROXIES=private_ranges
EOF
echo "$file created. Next: make prod-deploy"
