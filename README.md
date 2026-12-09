# Mizan

Cash-on-delivery settlement and last-mile delivery for Egyptian merchants.

A merchant books a parcel through the API, a courier moves it and collects cash at the door, and
the platform reconciles the courier's remittance file against its own ledger. Every pound that a
courier says it collected is matched to a waybill or flagged as short, over, duplicated or
unknown, and nothing is posted to the books until it matches.

- Laravel 13, PHP 8.3+, MySQL 8, Redis, queues, Reverb websockets
- Token-authenticated JSON API plus an operations console
- Double-entry COD ledger with a reconciliation workbench
- 59 tests covering the lifecycle, money invariants, webhook security and reconciliation

![Operations overview](docs/screenshots/01-dashboard.png)

## The problem it solves

Cash on delivery is the default payment method for most Egyptian e-commerce. The courier collects
the cash, deducts its fee, and remits the rest days later with a spreadsheet. Merchants lose money
in that gap because nothing ties a remitted line to a delivered waybill: short payments, double
lines and parcels that were never theirs all look like ordinary rows.

Mizan keeps a book per merchant, applies every carrier status event through one state machine, and
refuses to book a remittance line that does not tie out. Exceptions are worked one at a time and
closed with a written reason, so the settlement statement is defensible.

## What is in the box

| Area | What it does |
| --- | --- |
| Tenancy and access | Merchants as tenants, hashed scoped API keys with rotation and last-used tracking, role policies (owner, ops, finance, viewer), per-key rate limiting |
| Shipment lifecycle | Guarded state machine, append-only timeline, reason codes, delivery attempts, reschedule, cancel rules |
| Pricing | Zone and weight tariffs, COD percentage, insurance, price frozen onto the waybill at creation |
| Carrier integration | Signed webhooks with timestamp tolerance and replay protection, idempotent event storage, quarantine for anything that cannot be applied, transactional outbox to the carrier client |
| COD ledger | Double-entry postings on delivery and on remittance, trial balance, unbalanced journals refused |
| Reconciliation | Strict CSV import, automatic matching, exception classes, dispute and resolution workflow, statement export |
| Reporting | Nightly rollups per merchant per day, served through the API |
| Real time | Reverb websockets: live status timeline on a waybill, live matching on the reconciliation workbench |

## Architecture

```
app/
  Domain/
    Shipments/      state machine, creation, delivery posting
    Pricing/        tariffs and quotes
    Webhooks/       signature verification and event ingestion
    Reconciliation/ remittance import and matching
    Ledger/         double-entry postings and account resolution
    Reporting/      daily rollups
    Carriers/       carrier gateway interface and local stub
  Enums/            shipment status, roles, scopes, match status
  Http/             API controllers, console controllers, middleware, resources
  Models/           Eloquent models
  Events/           broadcast events
```

Domain rules live in `app/Domain`, not in controllers. Controllers validate, resolve the tenant and
call a domain service; the services own the invariants and write the audit trail.

### Shipment lifecycle

```
created -> pickup_scheduled -> picked_up -> in_transit -> out_for_delivery -> delivered
                                  |                             |
                                  |                             +-> failed -> out_for_delivery
                                  |                                     |
                                  +-> cancelled                         +-> returned (after 3 attempts)
```

Illegal edges throw. A parcel cannot be delivered before the carrier booked it, cannot be cancelled
after pickup, and cannot be returned before three failed attempts.

### Money

Money is stored as integer piastres. Two events move the books:

On delivery with COD of 250.00 and a fee of 50.00:

| Account | Direction | Amount |
| --- | --- | --- |
| platform:cod_cash | debit | 250.00 |
| merchant:{id}:payable | credit | 200.00 |
| platform:fee_revenue | credit | 50.00 |

On a matched remittance line of 200.00:

| Account | Direction | Amount |
| --- | --- | --- |
| merchant:{id}:payable | debit | 200.00 |
| platform:cod_cash | credit | 200.00 |

Journals are written as a set and rejected if debits do not equal credits. Posting is idempotent per
waybill and per remittance line, so a replayed webhook or a re-run reconciliation cannot double the
book.

### Reconciliation rules

Each remittance line is classified once:

| Class | Rule |
| --- | --- |
| matched | net equals COD minus the platform fee, shipment delivered |
| short | net is below that figure |
| over | net is above it |
| duplicate | the same waybill appears twice in one statement |
| unmatched | no such waybill on the account, or the shipment is not delivered yet |

A statement with any malformed row is rejected whole, so a statement never half lands. Exceptions
block the statement until someone resolves them with a note.

## API

```bash
# quote
curl -s -X POST http://localhost:8101/api/v1/quotes \
  -H "Authorization: Bearer $KEY" -H "Content-Type: application/json" \
  -d '{"zone_code":"CAI-NASR","weight_g":2500,"cod_amount":"250.00"}'

# book a shipment
curl -s -X POST http://localhost:8101/api/v1/shipments \
  -H "Authorization: Bearer $KEY" -H "Content-Type: application/json" \
  -d '{"recipient_name":"Mona Abdelrahman","recipient_phone":"01012345678",
       "address_line":"14 El Nasr Street","city":"Cairo","governorate":"Cairo",
       "zone_code":"CAI-NASR","carrier_code":"NILE","weight_g":2500,"cod_amount":"250.00"}'

# carrier webhook (signed, not token authenticated)
TIMESTAMP=$(date +%s)
SIGNATURE=$(printf '%s.%s' "$TIMESTAMP" "$BODY" | openssl dgst -sha256 -hmac "$CARRIER_SECRET" -r | cut -d' ' -f1)
curl -s -X POST http://localhost:8101/api/v1/webhooks/carriers/NILE \
  -H "X-Mizan-Timestamp: $TIMESTAMP" -H "X-Mizan-Signature: $SIGNATURE" \
  -H "Content-Type: application/json" -d "$BODY"
```

Full endpoint list, scopes and the webhook contract are in [docs/api.md](docs/api.md). Domain rules
and the money model are written up in [docs/domain.md](docs/domain.md).

## Screens

| | |
| --- | --- |
| ![Shipments](docs/screenshots/02-shipments.png) | ![Waybill](docs/screenshots/03-shipment-detail.png) |
| ![Reconciliation](docs/screenshots/05-statement.png) | ![Ledger](docs/screenshots/07-ledger.png) |

The waybill timeline and the reconciliation workbench update over Reverb while a carrier event or a
matching run is in flight, so an operator watching a statement sees lines classify as they are
processed rather than refreshing a page.

## Running it

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve --port=8101
php artisan queue:work          # broadcasting, outbox, reconciliation jobs
php artisan reverb:start        # websockets on 8080
```

The seeder builds two merchants, two carriers, seven zones, tariffs, staff accounts, about eighty
waybills across three weeks, one statement with deliberate exceptions and one clean statement.

Demo accounts (password `password`): `hoda@zahrahome.test` (owner), `mahmoud@zahrahome.test` (ops),
`nour@zahrahome.test` (finance), `sara@zahrahome.test` (viewer).

With Docker:

```bash
docker compose up --build
```

That brings up MySQL, Redis, the app, a queue worker, the scheduler and Reverb.

## Tests

```bash
php artisan test
```

The suite runs on SQLite in memory and covers the lifecycle guards, tariff resolution, money
invariants, webhook signature and replay behaviour, every reconciliation class, tenant isolation and
the API contract. `php artisan test --filter=Reconciliation` is a fast way to see the money rules.

## Scheduled work

| Command | Cadence | Purpose |
| --- | --- | --- |
| `outbox:work` | every minute | pushes queued carrier bookings |
| `metrics:rollup` | 01:10 daily | recomputes yesterday's per-merchant metrics |
| `queue:work` | continuous | broadcasting and background jobs |

## Licence

MIT.
