# Decisions

Short notes on choices that are easy to second guess later.

**Custom API keys instead of Sanctum tokens.** Merchant integrations are machine to machine, need
scopes, need revocation without a session, and should never carry a user identity. A `prefix.secret`
pair with a SHA-256 hash, a prefix index and an explicit scope list covers that in one table and
keeps `last_used_at` honest for support questions.

**Integer piastres, never floats.** Every amount in the database is an integer number of piastres and
every API amount is a decimal string. Floats in money are a defect waiting for a rounding bug, and
the reconciliation variance is exactly where such a bug would hide.

**Double entry instead of a balance column.** A balance column can be wrong in ways nobody notices.
A journal that must balance, with accounts per merchant, makes "where did this number come from" a
query rather than an investigation. The cost is a few more rows; the benefit is a statement that can
be defended line by line.

**Whole file rejection on import.** A statement that half imports leaves a merchant with numbers that
look complete and are not. Rejecting the file and listing every bad row is louder and safer.

**Quarantine instead of dropping carrier events.** An event that cannot be applied is data about the
carrier's behaviour. Storing it with the payload and an error keeps the option of replaying it after
a fix, and turns "the courier says it delivered" into evidence.

**Stub carrier gateway in the repo.** A real carrier client is a commercial integration and would
make the project unrunnable without credentials. The gateway interface is the seam; the stub books a
tracking number so the outbox, the retries and the webhooks are exercised end to end.

**SQLite in tests, MySQL in production.** The suite has to run in seconds on any machine, so
migrations avoid MySQL-only features and the Docker image runs the real database.

**Queued broadcasting.** Status events are broadcast through the queue so a slow socket server cannot
slow a webhook response. The trade is that the queue worker must be running for live updates, which
is in the deploy checklist.
