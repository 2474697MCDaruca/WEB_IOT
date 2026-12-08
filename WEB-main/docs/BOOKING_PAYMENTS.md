# Booking payment and notification updates

- Existing installations: run `php tools/migrate_guest_portal.php` to add guest requests, feedback and announcement tables. Existing reservations and payments are retained.

- Run `php tools/migrate_epayment_options.php`, `php tools/migrate_booking_communication.php`, and `php tools/migrate_account_welcome_emails.php` on an existing installation. The changes retain existing bookings and payments.
- Run `php tools/migrate_cancellation_settlements.php` to enable guest-cancellation review and separate refund records. Existing bookings and payment rows are retained; historical guest cancellations are backfilled into settlement review when the migration runs.
- Run `powershell -ExecutionPolicy Bypass -File tools/start_reservation_email_worker.ps1` while the demo is running. Emails are queued after guest registration, admin confirmation, cancellation, check-in, and check-out, and retried every five minutes on SMTP failure. The worker polls every ten seconds. A sent status means SMTP accepted the message, not that it reached the inbox. Restart the worker after a computer restart. A crash after SMTP accepts but before the database records success can cause a repeated email on retry.
- The worker uses a file lock to avoid duplicate processing. Start it again after a computer restart or if it stops.
- Put the actual resort QR image files at `assets/img/payments/gcash.png`, `assets/img/payments/bank.png`, and `assets/img/payments/maya.png`. The configured paths are in `config/payment_options.php`; do not use generated or placeholder QRs. The demo remains active until all three real QR files are present, then the checkout uses the real static QRs and waits for reception to verify each transfer.
- Guests choose Cash, or E-payment with GCash/Maya, and full outstanding balance or the amount needed to reach 50% of the booking total. Once 50% is paid, the next slip is for the remaining balance. E-payment remains pending until staff verifies the funds and transaction reference.
- A guest cancellation always notifies admin and reception. If money was recorded, the reservation detail shows a settlement review. Half of the recorded payments at cancellation is refundable and half is retained. Reception sends the refund manually, then records it in the settlement panel; refund records are separate from payments. The application never transfers a refund or collects an additional amount. Resort cancellations use a separate notice and require a reason.
- Reschedules are requested by the guest, quoted by the administrator, then accepted by the guest. Original dates are retained until acceptance, availability is rechecked, prior payments remain credited, and each accepted additional fee is included in the total.
- Regression checks: `php tests/confirmed_payment.php`. This creates a uniquely named isolated test database, uses a mock email transport and removes only that test database afterward.

## Unique demo QR payments

The current demo uses `config/demo_payments.php` with `enabled=true`. This is a simulation, not a wallet/gateway integration. A guest's Cash/GCash/Maya selection creates a unique 15-minute payment session; amounts are computed on the server from full/50% choice. A new session replaces previous unpaid sessions for the same slip. The QR encodes the local demo checkout URL with an opaque token in the URL fragment. Use a phone camera, not a wallet app. No money or wallet credentials are collected.

Completing the demo automatically records an `is_demo=1` ledger entry and marks the slip received. Replay is idempotent. Paid receipts clearly say DEMO / NO REAL MONEY RECEIVED. Paid entries credit the booking balance for the demonstration. Admin payment details are read-only and show a print button only after payment. The existing separate Payment records module can still record real cash manually if needed; do not represent simulation entries as real revenue.

For existing installations run `php tools/migrate_demo_payments.php`. Real unique wallet QR and automatic confirmation require a gateway integration; static merchant QR configuration does not implement that. With the static QRs configured, guests scan the merchant QR, enter the amount shown, and submit their transfer reference for manual verification by reception.

QR generator: Kazuhiko Arase's MIT-licensed qrcode-generator, vendored in `assets/vendor/qrcode.js`; license in `assets/vendor/qrcode-LICENSE.txt`. No booking data is sent to a third-party QR image service.
