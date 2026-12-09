# Running Mizan in production

## Processes

| Process | Command | Why |
| --- | --- | --- |
| web | php-fpm + nginx | serves the API and the console |
| queue | `php artisan queue:work --tries=3` | broadcasting, outbox dispatch, reconciliation jobs |
| scheduler | `php artisan schedule:work` | `outbox:work` every minute, `metrics:rollup` nightly |
| sockets | `php artisan reverb:start --host=0.0.0.0 --port=8081` | live timeline and workbench |

All four are defined in `docker/supervisord.conf` and started by `docker compose up`. Without the
queue worker the console still works; live updates stop and the outbox stops draining.

## Environment

| Variable | Notes |
| --- | --- |
| `DB_CONNECTION=mysql` | MySQL 8.4; migrations are written to run on SQLite too |
| `QUEUE_CONNECTION` | `redis` in production, `database` locally |
| `BROADCAST_CONNECTION=reverb` | plus `REVERB_*` for the server and `VITE_REVERB_*` for the built assets |
| `CARRIER_DRIVER` | `stub` ships in the repo; a real carrier client implements `CarrierGateway` |
| `API_RATE_LIMIT` | requests per minute per API key |

`VITE_REVERB_*` is compiled into the JS bundle, so set the websocket host before `npm run build`,
not after.

## Carrier webhook secrets

Each carrier row carries a `webhook_secret` used for HMAC verification. To rotate, write the new
secret to the carrier row and have the carrier sign with it; events in flight during the swap are
quarantined rather than lost, and can be replayed once the secret matches.

## Deploy checklist

1. `composer install --no-dev --optimize-autoloader`
2. `npm ci && npm run build`
3. `php artisan migrate --force`
4. `php artisan config:cache route:cache view:cache`
5. restart the queue worker and Reverb, otherwise they keep running the old code

## Backups

Two tables carry the money: `ledger_entries` and `remittance_lines`. Back up the whole database, but
if you have to pick, those two plus `shipments` are the book of record. The audit log is append only
and the application never prunes it.

## Local development

```bash
php artisan serve --port=8101
php artisan queue:work
php artisan reverb:start
npm run dev
```

`php artisan migrate:fresh --seed` rebuilds the demo: two merchants, two carriers, about eighty
waybills across three weeks, one statement with four deliberate exceptions and one clean statement.
