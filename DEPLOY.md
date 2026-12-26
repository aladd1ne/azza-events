# Putting the website online

You need a Linux server with 2 GB of memory, [Docker](https://docs.docker.com/engine/install/) and `make`,
and a domain name whose DNS **A record** points to the server. Ports 80 and 443 must be open.

## First time

1. Copy the project to the server, from your computer:

   ```
   rsync -az --exclude var --exclude vendor --exclude backups --exclude 'public/uploads' --exclude '.env*.local' ./ user@SERVER:azza-events/
   ```

2. On the server, in `azza-events/`:

   ```
   make prod-init          # asks for the domain, generates the secrets
   make prod-deploy        # builds, starts, updates the database
   make prod-super-admin   # creates your account
   ```

3. Open `https://YOUR-DOMAIN`. The HTTPS certificate is requested automatically, which can take a minute.
   Send a test through the form, find it in `/admin`, then delete it.

Keep a private copy of `.env.prod.local`: it holds the database password and is never committed.

## The server already hosts other websites

Ports 80 and 443 are then taken by its own proxy. Before `make prod-deploy`, uncomment the last four settings of
`.env.prod.local`, and send the domain's traffic to port 8080. For nginx:

```
location / {
    proxy_pass http://127.0.0.1:8080;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    client_max_body_size 100M;
}
```

That proxy must provide HTTPS: the website redirects every plain HTTP visit.

## Updating

Run the `rsync` command again, then `make prod-deploy`. Contacts, events and photos are kept.

## Backups

`make prod-backup` saves the database and photos in `backups/` and keeps the last 14. To run it every night,
add this with `crontab -e`:

```
0 3 * * * cd ~/azza-events && make prod-backup
```

These files contain personal data. Copy them somewhere private outside the server, or they are lost with it.

To restore one:

```
alias prod='docker compose -f compose.prod.yaml --env-file .env.prod.local'
gunzip -c backups/azza-DATE.sql.gz | prod exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"'
prod exec -T php tar -C public/uploads -xzf - < backups/azza-DATE-photos.tar.gz
```

## When something is wrong

`make prod-logs` shows the logs. If HTTPS does not start, check that the domain points to this server and that
ports 80 and 443 are open.
