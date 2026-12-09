# Merchant API

Base path `/api/v1`. Amounts are decimal strings in EGP on the way in and out; the database stores
integer piastres.

Authenticate with a scoped key issued in the console under **API keys**:

```
Authorization: Bearer mz_xxxxxxxx.yyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyy
```

Only a SHA-256 hash is stored, so a key is shown once at creation. Revoking it takes effect on the
next request. Every response carries `X-Request-Id`; errors are
`{"error": {"code": "...", "message": "..."}}` with `409` for an illegal lifecycle move and `422`
for a rule or validation failure.

| Scope | Grants |
| --- | --- |
| `shipments:read` | list and read waybills |
| `shipments:write` | quote, book, cancel, reschedule |
| `settlements:read` | statements and their lines |
| `reports:read` | daily rollups and the trial balance |

## Endpoints

### `POST /quotes`

Prices a parcel without booking it.

```json
{"zone_code": "CAI-NASR", "weight_g": 2500, "cod_amount": "250.00", "declared_value": "250.00", "insured": false}
```

```json
{"data": {"zone_code": "CAI-NASR", "currency": "EGP", "billable_kg": 3,
  "base_fee": "45.00", "weight_fee": "36.00", "cod_fee": "3.75", "insurance_fee": "0.00",
  "total": "84.75", "tariff": "Standard"}}
```

Billable weight rounds up to whole kilograms, with a floor of one.

### `POST /shipments`

```json
{"recipient_name": "Mona Abdelrahman", "recipient_phone": "01012345678",
 "address_line": "14 El Nasr Street, Apt 7", "city": "Cairo", "governorate": "Cairo",
 "zone_code": "CAI-NASR", "carrier_code": "NILE", "weight_g": 2500, "cod_amount": "250.00",
 "scheduled_pickup_date": "2026-12-12", "notes": "call before arrival"}
```

Returns `201` with the waybill, its frozen price breakdown and its first timeline entry. Booking also
enqueues a carrier booking through the outbox; the tracking number appears once it is pushed.

### `GET /shipments`

Filters: `status`, `governorate`, `from`, `to`, `per_page` (default 25). Paginated.

### `GET /shipments/{reference}`

Includes the full timeline. A reference is unique per merchant, so another merchant's waybill
returns `404`, never `403`.

### `POST /shipments/{reference}/cancel`

Allowed from `created` and `pickup_scheduled`. Cancelling an already cancelled waybill is a no-op
that returns `200`; cancelling a delivered one returns `409`.

### `POST /shipments/{reference}/reschedule`

```json
{"scheduled_pickup_date": "2026-12-15", "reason": "customer asked"}
```

### `GET /settlements` and `GET /settlements/{reference}`

Statements with their lines and match classes.

### `GET /reports/daily?days=14`

Rolled up shipments, delivered, failed, returned, COD collected and fee revenue per day.

### `GET /ledger/accounts`

Trial balance across the merchant's accounts and the platform accounts it touches.

## Carrier webhooks

`POST /webhooks/carriers/{carrier_code}` is not token authenticated. The carrier signs the request:

```
X-Mizan-Timestamp: 1765000000
X-Mizan-Signature: hex(hmac_sha256(secret, "{timestamp}.{raw_body}"))
```

- Signatures older or newer than 300 seconds are refused.
- `event_id` is unique per carrier; a replay returns `200` with `"duplicate": true` and is not applied twice.
- Events that cannot be applied (unknown shipment, unknown type, an illegal transition) are stored
  with status `quarantined` and an error message, and the endpoint still returns `202` so the carrier
  stops retrying. Quarantined events are visible on the waybill and reviewed from the console.

| Carrier type | Shipment status |
| --- | --- |
| `picked_up` | picked_up |
| `in_transit` | in_transit |
| `out_for_delivery` | out_for_delivery |
| `delivered` | delivered |
| `delivery_failed` | failed |
| `returned` | returned |
