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

### Changed

- README and `publiccode.yml` describe what the applications do today and list the planned parts separately.
- Terms of both applications list the third-party services actually used (fallback geocoder, email delivery, Telegram notification to the operator).
- `docs/architecture.md` is marked as the target architecture.

### Fixed

- Report numbers: Segnala PlasticPull takes the next number from the highest number already issued, as LINFA does, instead of the highest row id; in both applications a database lock keeps two submissions sent at the same time from taking the same number.
- Photos and PDF files written by a submission that fails are removed.
- Time zone: PHP and the database session use the same zone, set with `APP_TIMEZONE` (default `Europe/Rome`).
- End-to-end tests no longer depend on the current year; a test sends two submissions at the same time.

### Security

- Public report pages: the address typed by the reporter is inserted in the map popup as text, and structured data (JSON-LD) is encoded so that it cannot close its script element.

### Removed

- Unused code: CSRF helpers for public forms (the admin ones stay) and `PPMailer::sendWithCc` with its sender and copy parameters.
- Hard-coded credentials, Google Analytics, Google Fonts and the proprietary CSS theme.
- References to Google Analytics and Google reCAPTCHA in the terms and cookie texts of both applications, and the unused analytics event calls in the LINFA form script.
- The CARTO entry in the third-party services of the LINFA terms: the default map tiles are served by OpenStreetMap.
- Real reports, uploaded photos and generated dossiers.
- Bundled copies of third-party libraries.
