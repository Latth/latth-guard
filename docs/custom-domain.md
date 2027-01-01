# Store domains

Every store page opens at `https://guard.example.com/my-store`. The store chooses the last part under **Settings > Page address**; the subdomain below changes with it. Two nicer addresses are possible:

- a subdomain: `https://my-store.guard.example.com`
- the store's own domain: `https://shop.example.net`

The application needs no extra setup for subdomains. The DNS record, the certificate and the web server do.

In the examples, `guard.example.com` is your main address and `203.0.113.10` your server.

## Subdomains for all stores

1. Add a DNS record: type `A`, name `*.guard`, value `203.0.113.10`.
2. Get a wildcard certificate. Let's Encrypt gives one only with a DNS check; with Cloudflare, for example:

   ```bash
   certbot certonly --dns-cloudflare \
     --dns-cloudflare-credentials /etc/letsencrypt/cloudflare.ini \
     -d guard.example.com -d '*.guard.example.com'
   ```

3. In the nginx block from [installation.md](installation.md#on-a-server), answer to both names:

   ```nginx
   server_name guard.example.com *.guard.example.com;
   ```

4. Check and reload: `nginx -t && systemctl reload nginx`.

The main address comes from `APP_URL`. If stores should use another one, set `MAIN_DOMAIN` in `.env`.

## A store's own domain

1. The store owner adds a DNS record: type `A`, name `shop`, value `203.0.113.10`.
2. Copy the nginx block, with `server_name shop.example.net;`, and get a certificate:

   ```bash
   certbot --nginx -d shop.example.net
   ```

3. In the panel, open **Super admin > Stores** and write `shop.example.net` next to the store.

## Good to know

- Only the store page and its game list change address. The panel and the other pages work on every address, but log in on the main one.
- Leave `SESSION_DOMAIN` unset. Each domain then has its own login.
- Behind Cloudflare, use the SSL mode **Full (strict)** and set [`TRUSTED_PROXIES`](configuration.md#domains-and-proxies).
- If a store domain shows the general home page, the domain in the panel differs from the one in the browser, or the proxy does not pass on the `Host` header.
