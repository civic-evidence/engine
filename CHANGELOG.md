# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- Repository structure, governance and licensing files.
- Import of the LINFA and Segnala PlasticPull applications (`apps/linfa`, `apps/segnala-plasticpull`).
- Configuration from environment variables with a `.env` loader and `.env.example` per application.
- Composer manifests for PHPMailer and FPDF.
- CI: PHP syntax check and secret scanning.
- Visual theme on top of Bootstrap 5.3 (`assets/theme.css`) reproducing the production appearance, with self-hosted Bootstrap and fonts (Raleway, Libre Franklin, Manrope, OFL-1.1).
- LINFA: password reset for the admin area. The link is sent by email, is valid for one hour and can be used once; the database keeps only the hash of the link (migration v10).
- Release workflow: one application is packaged from a commit of `main`, approved by a reviewer of its environment and uploaded over SFTP, with checks before and after (`docs/automated-release.md`).

### Changed

- README and `publiccode.yml` describe what the applications do today and list the planned parts separately.
- Terms of both applications list the third-party services actually used (fallback geocoder, email delivery, Telegram notification to the operator).
- `docs/architecture.md` is marked as the target architecture.
- README lists the limits of the current applications (ordinary email only, municipality matching, PDF character set).
- Terms of both applications describe the data actually collected and kept: tax code, data of visitors who write to the municipality, no retention period, the archive copy of messages when the instance enables it, the Telegram notification.
- `docs/privacy.md` and the README describe where personal data is stored; `docs/self-hosting.md` and `tests/README.md` are written; planned components and the two instances have a short description instead of a placeholder.
- `publiccode.yml`: user interface in Italian only.
- Comments in the code describe the behaviour, without dates and operating history.
- Configuration defaults no longer carry the operator, contacts and archive copy address of the Piantando instances; set them in `.env`.

### Fixed

- Photos are decoded and written again when received, so metadata (position, date, device) never reaches the public files.
- Deleting a report from the admin area also removes its photos, its PDF files and its email log.
- Segnala PlasticPull: default map tiles from OpenStreetMap (the previous provider now requires a key).
- `REPORT_INITIAL_STATUS` sets whether a new report is published at once (`approved`, default) or after approval in the admin area (`pending`).
- The report form warns that notes and photos are public.
- Report numbers: Segnala PlasticPull takes the next number from the highest number already issued, as LINFA does, instead of the highest row id; in both applications a database lock keeps two submissions sent at the same time from taking the same number.
- Photos and PDF files written by a submission that fails are removed.
- Time zone: PHP and the database session use the same zone, set with `APP_TIMEZONE` (default `Europe/Rome`).
- End-to-end tests no longer depend on the current year; a test sends two submissions at the same time.
- Municipality of a report: read once from the coordinates and stored with the report (new columns in Segnala PlasticPull, `migration_v3_luogo.sql`), instead of a geocoding request at every page view. The entry in the authorities list is matched on the official name and, when needed, on the province; partial name matches are gone, and an uncertain match sends nothing. One function per application (`includes/enti.php`) replaces four copies of the lookup.
- Email to the municipality: sent to the ordinary address of the municipality of the report only; certified addresses (PEC) and addresses chosen by the browser are refused.

### Security

- Content-Security-Policy: inline scripts run only with a per-response nonce and inline event attributes are refused; the pages use declarative attributes handled by `assets/actions.js`. Inline styles are still allowed.
- LINFA no longer writes recipient addresses and subjects of outgoing email to the PHP log.
- Admin area: the session cookie settings now apply to admin pages; the authorities import page of LINFA has no separate password form and checks the CSRF token; failed logins are limited per address in both applications and successful ones are not counted; Segnala PlasticPull no longer accepts a password stored in clear text.
- A solved anti-spam challenge is accepted once.
- Rate limit counters are written under a file lock and old counter files are removed.
- Form values: tax code check character, coordinate ranges and maximum lengths are checked on the server.
- Public report pages: the address typed by the reporter is inserted in the map popup as text, and structured data (JSON-LD) is encoded so that it cannot close its script element.
- LINFA: files whose name starts with a dot, `.env.example` included, are no longer served.

### Removed

- Unused code: CSRF helpers for public forms (the admin ones stay) and `PPMailer::sendWithCc` with its sender and copy parameters.
- Hard-coded credentials, Google Analytics, Google Fonts and the proprietary CSS theme.
- `.env.example` in the repository root, which listed variables no code reads; the valid files are `apps/*/.env.example`.
- References to Google Analytics and Google reCAPTCHA in the terms and cookie texts of both applications, and the unused analytics event calls in the LINFA form script.
- The CARTO entry in the third-party services of the LINFA terms: the default map tiles are served by OpenStreetMap.
- Real reports, uploaded photos and generated dossiers.
- Bundled copies of third-party libraries.
