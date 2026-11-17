# 0003. Import of the existing applications

- Status: accepted
- Date: 2026-11-11

## Context

LINFA and Segnala PlasticPull were developed as separate PHP applications deployed by FTP, with credentials in source files, bundled libraries, a proprietary CSS theme and third-party analytics.

## Decision

The applications are imported as they run in production into `apps/linfa` and `apps/segnala-plasticpull`, with the following changes only:

- credentials and environment-specific values are read from environment variables (`includes/env.php`, `.env.example`);
- Google Analytics and Google Fonts are removed;
- the proprietary theme is replaced by Bootstrap 5 from a public CDN;
- PHPMailer and FPDF are installed with Composer instead of being bundled;
- real reports, photos, generated dossiers, local databases and marketing assets are excluded.

The history of the previous deployments is not imported.

## Consequences

The repository contains no credentials or personal data and can be made public. The visual appearance differs from production until the new interface is built. Duplicated code between the two applications is consolidated into the shared engine (ROADMAP M2).
