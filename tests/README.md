# tests

End-to-end checks against the local test environment in `deploy/` (see [deploy/README.md](../deploy/README.md)). Test data is synthetic.

| File | What it checks |
|---|---|
| `e2e/smoke.sh` | Public pages answer, private files are refused, two reports sent at the same time get different numbers, a solved anti-spam challenge is accepted once, the published photo carries no metadata, the dossier is emailed only with the key of the report and only to the ordinary address of its municipality; password reset of the LINFA admin area (same answer for unknown addresses, link built from the configured address, valid once, request limit, new password accepted) |
| `e2e/run.js` | Every page: HTTP status, PHP errors, console errors (refusals by the Content-Security-Policy included), accessibility with axe-core (WCAG 2.1 A and AA); admin login and tab buttons |
| `e2e/ui.js` | The report form in a browser, with an address that contains markup; the visitor form on the public page of the report |
| `e2e/altcha_solve.py` | Solves the anti-spam challenge for the scripted submissions |

Not covered: admin actions (approve, reject, delete, import of authorities), expiry of reports, rate limits, content of the PDF files. There are no unit tests and no static analysis; the CI also runs `composer validate` and `php -l`.
