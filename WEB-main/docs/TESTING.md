# Testing and reproduction

> Updated scope: landing-page booking, room listings and saved booking handoff have been removed at the user's request. Reservations run in the signed-in workspace. The earlier landing-process tests/results below document the previous implementation and are no longer current acceptance checks.

Tests run against an isolated Apache instance at `127.0.0.1:8088` and a newly initialized MariaDB instance at `127.0.0.1:3307`. The normal XAMPP database and its data are not used. `tests/run.py` recreates **only `resort360_test` on port 3307**. `tests/final_review.py` also recreates **only `resort360_test_setup` on that port**. Do not repoint these scripts to a live database.

## Automated checks

Guest extension and public review update: apply `php tools/migrate_stay_extensions.php` to existing installations (fresh database imports include migration 020). The local database has this migration applied. Guests can request from **My upcoming stay** or **My reservations**; reception reviews requests under **Guest requests** or **Reservations → Extend Stay**. Approved dates, extra nights and charges appear under the current stay, reservation details and Payment status. Requests keep original dates until approval. Run `node tests/guest_extensions_ui.test.js` for guest-facing controls and history, and `php tests/stay_extension.php` against the isolated server for the request/review flow plus public feedback projection and HTML escaping. Landing reviews show the latest six completed-stay reviews and an average over all completed-stay ratings, without guest identity or booking information.

Stay extensions: start the isolated services, then run `php tests/stay_extension.php`. This test creates and drops its own uniquely named database on port 3307. It verifies same-day incoming bookings, stale quotes, permissions, date validation, maintenance, payment preservation, pending e-payment protection, updated slips, and audit history. Existing installations need migration 020; run `php tools/migrate_stay_extensions.php` before deploying the updated code. In Reservations, reception/admin can choose **Extend Stay** on a checked-in booking, review the additional nights at the saved booking rate, record guest agreement, and confirm. A conflicting booking blocks extension; arrange a separate booking in an available room for the extra dates. Room transfers and hourly late check-out are not automated by this action.

Email password recovery: after importing a fresh schema or applying migration 007 to an isolated database whose name begins `resort360_test`, run `C:\xampp\php\php.exe tests\password_recovery.php`. It checks valid, invalid, expired and reused codes, password updates and session invalidation. SMTP delivery is not attempted by this database test; verify delivery separately with a test SMTP account and never put real SMTP credentials in test fixtures.

Phase 1 reservation checks: run `node tests/reservation_ui.test.js` for booking date validation, capacity allocation and recommendation behavior. After importing the schema or applying migration 006 to an isolated database whose name begins `resort360_test`, run `C:\xampp\php\php.exe tests\reservation_phase1.php`. It creates and removes uniquely named fixtures; it verifies groups above 20 units, combined totals, shared references, calendar access/contact-data privacy, overlap rollback and single-reservation compatibility. Do not run it against a live database.

Landing process regressions: run `python tests/landing_process.py` after the base suite. It writes only to `resort360_test` on port 3307, creates uniquely named test inventory/guests, and resets the generated test administrator's password. It tests stale-search invalidation, reordered responses, login return, preserved notes, price-change rejection, duplicate-click prevention, pending confirmation, guest ledger/cancellation, expired drafts and draft isolation on logout. Results are `docs/landing-process-results.json`; the mobile review capture is `docs/landing-review-mobile.png`. The updated `tests/landing_checks.py` tests registration through submission on the landing page.

Admin accuracy checks: after `tests/run.py`, run `python tests/admin_accuracy.py` against the same isolated services, then `node tests/admin_ui.test.js`. The admin suite adds uniquely named fixtures only to `resort360_test` on port 3307 and resets only generated test account passwords. It covers full report totals and printing, availability ownership, notification counts and ownership, independent sensor series, dashboard actions, refresh failure/recovery and mobile layout. The Node checks reproduce reordered responses, navigation during report loading and filter invalidation. Browser checks may require access to the installed Playwright package and Chrome. Results are in `docs/admin-accuracy-results.json`; screenshots are `docs/admin-updated-desktop.png` and `docs/admin-updated-mobile.png`.

`tests/run.py` imports the delivered SQL, creates generated test accounts, makes real cookie-authenticated HTTP requests to Apache/PHP, runs concurrent booking requests in separate sessions, and drives installed Chrome through Playwright. Test passwords are randomly generated in process memory; none are packaged. It writes `docs/test-results.json` and browser screenshots.

`tests/final_review.py` verifies the actual first-administrator CLI, refusal of repeated bootstrapping and CLI recovery. It also verifies chart canvas pixels on a mobile viewport and opens every writable module's Bootstrap form. It writes `docs/review-results.json`.

`tests/landing_checks.py` adds landing/catalog/availability checks, registration and sign-in with a preserved selection, a real test reservation, mobile navigation, FAQ behavior, invitation and reset links, and the installer's non-overwrite guard. Its destructive setup is restricted to `resort360_test_invite` on port 3307; its browser visits to `http://localhost/webngakingbaby/` are read-only. It writes `docs/landing-results.json`. Run it after the other two suites.

The final test report is generated from those JSON files. Earlier failures are not counted as final passes. The report describes the fixes discovered during execution and the external limitations.

## Reproduce on this workstation

1. Start the isolated services with `powershell -ExecutionPolicy Bypass -File tests/start.ps1`. It creates its data/log/config files below `tests/runtime`. Default binaries are under `C:\xampp`; pass `-XamppRoot` if different. Apache uses the XAMPP PHP session directory, which must be writable.
2. Install optional **test-only** tooling: `python -m pip install --target tests/runtime/python playwright`. Chrome must be installed at the path specified in the test scripts. These tools are not needed to run the delivered application.
3. Run `python tests/run.py`, then `python tests/final_review.py`. In a restricted agent environment, Chrome/session-file access may require execution approval.
4. Run PHP syntax checks (`C:\xampp\php\php.exe -l <file>`) and, if Node is available as a test utility, `node --check assets/js/app.js`, `common.js`, and `auth.js`. Node is not used by the application.
5. Stop the two isolated services using the PIDs returned by `tests/start.ps1`; verify they still refer to those test instances. For MariaDB, `C:\xampp\mysql\bin\mysqladmin.exe --host=127.0.0.1 --port=3307 --user=root shutdown` shuts down only the test instance. Do not stop your normal XAMPP services by mistake.

The scripts assume localhost ports 3307/8088 are free, PHP 8.2-compatible XAMPP paths, and no `config/local.php` overriding their test environment variables. Use a clean checkout for reproduction if you have configured a live local.php.

## Manual acceptance checklist

- Import into an empty database using phpMyAdmin; securely create initial admin; replace demo inventory/rates.
- Sign in under all four roles and compare visible and API permissions with REQUIREMENTS.md.
- Book adjacent dates, attempt overlap/capacity errors, cancel requests, verify occupied counts and guest history.
- Record/void partial and full payments, reconcile balances, check out, review paid-cancellation notifications.
- Assign/complete maintenance, block and restore inventory, verify active-booking archive safeguards.
- Confirm search, sort, filter, pagination, details, status confirmations and modal errors on desktop and mobile.
- Review generated CSV/XLS/PDF content with the resort's own approved sample records; verify date meanings and preview limits.
- Connect actual ESP32 hardware; verify reading accuracy, power cycling, disconnect/stale behavior and key rotation.
- Configure and test backups/restore and deployment permissions appropriate to the actual environment.

## Limits

The tests cover representative valid and invalid workflows, not every possible input combination. No production load benchmark, external penetration test or real resort user-acceptance session was performed. Hardware and Arduino compilation were not available. PDF export uses a core Latin font and transliterates unsupported text; CSV/XLS retain Unicode. The SQL sample inventory is synthetic and the screenshots contain disposable QA records, including intentionally hostile text used to verify escaping.
