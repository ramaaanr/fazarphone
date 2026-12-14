# Patch: Service repair E2E gaps

## Files in this overlay

- `app/config/servis.php`: shared lifecycle, transition, date, and CSRF helpers.
- `app/process/process_servis_tiket.php`: authenticated employee actor, CSRF-protected POST actions, transaction-safe ticket/diagnosis/sparepart/status operations, and consistent activity logging.
- `app/process/process_perbaikan.php`: legacy mutation endpoint made read-only so old GET actions cannot bypass the new lifecycle.
- `app/process/process_garansi.php` and `app/views/garansi/garansi.php`: warranty-generated service tickets now validate the real employee actor, use CSRF protection, and write the same status/activity logs.
- `app/views/transaksi/perbaikan.php`: intake form now posts to `process_servis_tiket.php`; listing and ticket search use the current ticket model.
- `app/views/transaksi/servis_detail.php`: editable ticket details before work starts, AJAX sparepart add/delete, lifecycle-based UI locking, status timeline, and activity log.
- `app/views/pelanggan/riwayat_perbaikan.php`: customer ticket history now displays the modern lifecycle, ticket number, and multi-sparepart totals.
- `app/migrations/008_m7_servis_activity_log.sql`: append-only service activity log table.
- `tests/servis_rules_test.php`: standalone assertions for lifecycle, transitions, and date validation.

## Apply

Extract this archive at the repository root, allowing the `app/`, `tests/`, and `docs/` directories to overlay the project. Then run the migration below before using the detail page:

```bash
mysql -u <user> -p <database> < app/migrations/008_m7_servis_activity_log.sql
php tests/servis_rules_test.php
php -l app/config/servis.php
php -l app/process/process_servis_tiket.php
php -l app/process/process_perbaikan.php
php -l app/process/process_garansi.php
php -l app/views/garansi/garansi.php
php -l app/views/pelanggan/riwayat_perbaikan.php
php -l app/views/transaksi/perbaikan.php
php -l app/views/transaksi/servis_detail.php
```

## Behavior and lifecycle

Sparepart add/delete and intake/diagnosis changes are permitted only in `diterima`, `diagnosis`, and `menunggu_persetujuan`, and only while `stok_terpotong = 0`. Once work reaches `proses` or stock has been deducted, backend and UI both reject those mutations. If a ticket is cancelled after stock deduction, the existing stock movement helper is used to return every inventory part to its recorded source warehouse in the same transaction as the status change. A part cannot be individually deleted after stock deduction because that would violate the lifecycle lock; cancel the ticket to reverse all consumed parts safely.

Sparepart add/delete requests use AJAX and update the list and totals in-place, so unsaved diagnosis text is not discarded by a navigation/reload. The endpoint also supports regular POST fallback for non-AJAX callers.

## Manual verification checklist

1. Run migration `008_m7_servis_activity_log.sql` once.
2. Login as an employee and create a ticket. Confirm its actor is the logged-in `$_SESSION['id']`, initial status is `diterima`, and both status timeline and activity log contain `ticket_created`.
3. Enter diagnosis text without saving it, add an inventory part and a manual/outside part. Confirm the page does not reload, diagnosis remains visible, and subtotals update.
4. Delete one sparepart before work starts. Confirm the list and estimate totals update and `sparepart_deleted` is logged.
5. Try direct POST calls with an invalid CSRF token, a nonexistent ticket/part, a negative quantity, an invalid warehouse, and an unavailable stock quantity. Each must fail without changing data.
6. Attempt `diterima -> proses` without moving through diagnosis/approval, and attempt `proses` before approval. Both must fail.
7. Approve at `menunggu_persetujuan`, move to `proses`, then `siap_diambil`. Confirm inventory stock is cut exactly once and `stok_terpotong = 1`.
8. After `proses`, confirm intake/diagnosis/sparepart controls are absent or disabled and direct POST attempts are rejected by the backend.
9. Cancel a stock-deducted ticket. Confirm the exact source warehouse stock is restored, the stock mutation is recorded, `stok_terpotong = 0`, and status/activity logs contain the cancellation.
10. Try the legacy `process_perbaikan.php?act=...` endpoint. It must not mutate a ticket.
11. Create a service ticket from a warranty claim using resolution `servis`. Confirm actor ID, initial status timeline, and `ticket_created` activity are recorded.
12. Check the activity log for ticket creation, ticket updates, diagnosis changes, sparepart add/delete, approval decisions, and every status transition.

## Validation limits

This bundle was prepared from the public `main` snapshot at commit `33f4cca4901371d16991edbde73f8df07741bbd9`. The code could be syntax-checked in a local PHP 8.4 environment, but it has not been run against the application's MySQL schema or through browser E2E. Apply the migration before testing; verify the source warehouse IDs against the running database before production use.
