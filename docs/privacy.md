# Privacy

How the current applications (`apps/linfa`, `apps/segnala-plasticpull`) handle personal data. The text shown to users is in `apps/*/termini.php`.

## Data and where it goes

| Data | Stored in | Visible to |
|---|---|---|
| Name, surname and tax code of the reporter | `reports` table; private PDF dossier in `uploads/pdf_private/` | Admin area; the reporter; the municipality, when the reporter asks to send the dossier |
| Email of the reporter (optional) | `reports` table | Admin area; the municipality, as copy and reply address, when the reporter asks to send the dossier |
| Type, address, coordinates, notes, photos | `reports` table; `uploads/photos/`; public PDF | Everyone: map, report page, public PDF |
| Name, surname and tax code of a visitor who writes to the municipality from a report page | `email_log` table (name and tax code) | Admin area; the municipality |
| IP address | Rate limit counters in the temporary folder, as a hash in the file name, removed after one day | Nobody |
| IP address of a password reset request for the admin area (LINFA) | `admin_password_reset` table, with the hash of the link; rows are removed after seven days | Database only |

## Public output

- The map, the report pages, the municipality pages and the public PDF carry no name, tax code or email.
- Photos are decoded and written again when received, so their metadata (position, date, device) is not published. This needs the PHP `gd` extension.
- No third-party tracking or analytics. External requests from the pages: map tiles and geocoding.

## Third parties

| Service | What it receives |
|---|---|
| SMTP provider of the instance | The email messages, with the private dossier attached when the reporter sends it |
| Geocoder (Nominatim by default; Photon as fallback in the browser) | Coordinates or the address typed in the form |
| Map tile server (OpenStreetMap by default) | Requests for tiles from the visitor's browser |
| Telegram, when the operator enables the notification | Place, type, coordinates and notes of a new report; no name, tax code or email |

## Limits

- No retention period: personal data stays until the operator deletes it. Deleting a report in the admin area removes its row, photos, PDF files and email log.
- Rejecting a report hides it; its files stay on disk until the report is deleted.
- The identity of the reporter is not verified and the email address is not confirmed: the tax code is checked for format and check character only.
- An instance can keep an archive copy of every message sent to a municipality (`ARCHIVE_BCC_EMAIL`); when it is set, the terms page says so.
- A report is public as soon as it is sent unless `REPORT_INITIAL_STATUS=pending`; notes and photos can contain data about other people.
- Admin password reset (LINFA): the answer on screen is the same for every address, but the time it takes can differ when a message is sent; sessions already open stay valid after the password changes.
