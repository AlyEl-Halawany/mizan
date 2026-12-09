# Domain notes

## Tenancy

A merchant is the tenant. Every console query and every API query is scoped to
`auth()->user()->merchant_id` or the API key's merchant; there is no global list of shipments in the
product surface. API keys belong to a merchant, carry explicit scopes and store only a hash of the
secret. Staff roles are coarse on purpose: owner and ops move parcels, finance works the money,
viewer reads, and only owner manages keys and tariffs.

## The waybill

A waybill is immutable in the parts that decide money. Weight, COD, declared value and the tariff
that priced it are written once, together with the computed breakdown and `price_locked_at`. Editing
a tariff later never changes an existing waybill, which is what makes a settlement statement
comparable with the price a merchant was quoted.

The status timeline is append-only. Each row records the previous status, the new status, who did it
(`user`, `api_key`, `carrier`, `system`), an optional reason and any metadata such as the carrier
event id that caused it. Nothing rewrites a timeline row.

## Money model

Accounts are per merchant (`merchant:{id}:payable`, `merchant:{id}:receivable`) or platform wide
(`platform:cod_cash`, `platform:fee_revenue`). Every posting is a set of entries sharing an
`entry_group`, and a set is written only when debits equal credits.

Two events post:

1. **Delivery.** The courier is holding cash, the platform earned its fee, and the merchant is owed
   the difference. With no COD the fee is billed to the merchant instead.
2. **Matched remittance.** The carrier paid the merchant, so the payable is cleared against the cash
   the courier was holding.

Posting is guarded: a waybill with entries is never posted again, and a remittance line already
posted for its shipment is skipped. This is what makes webhook replays and repeated matching runs
safe.

## Reconciliation

`RemittanceImporter` parses a CSV with the columns `shipment_reference, collected, fee, net`. It
accepts a few header aliases, validates every row (present reference, readable amounts, non-negative,
`net = collected - fee`) and rejects the whole file if a single row is wrong. Nothing is written in
that case.

`ReconciliationMatcher` classifies each line once:

- **matched** when `net` equals the waybill's COD minus the platform fee and the waybill is delivered;
- **short** or **over** by the variance against that figure;
- **duplicate** when the same waybill appears twice in one statement;
- **unmatched** when no waybill with that reference exists on the account, or the waybill is not
  delivered yet.

Only matched lines post to the ledger. Every other class waits for a person: the workbench shows the
variance and asks for a written reason before the line is resolved. A statement is `reconciled` when
no line is pending and no exception is unresolved.

## Carrier integration

Carrier calls sit behind `CarrierGateway`. Booking is never done inside the request that creates the
waybill: the creator writes an `outbox_messages` row in the same transaction, and `outbox:work`
dispatches it. A failed booking is retried with exponential backoff and keeps its last error, so a
carrier outage leaves a queue of work rather than a half-created shipment.

Inbound events are stored before they are interpreted. That means a quarantined event is still on
record with the payload the carrier sent, which is the difference between "the carrier says it
delivered" and "we can show what the carrier sent".

## Real time

`ShipmentStatusChanged` and `ReconciliationLineMatched` are broadcast on private channels scoped to
the merchant. The console listens on the waybill page and the workbench, so a carrier webhook moves
the timeline in front of an operator and a matching run fills the statement as it goes. Channel
authorisation refuses a merchant's user on another merchant's channel.

## Out of scope

The project deliberately stops short of: courier rate cards with per-carrier fee schedules,
multi-currency settlement, merchant invoicing for non-COD fees, and a driver mobile app. Each would
change the money model and deserves its own design.
