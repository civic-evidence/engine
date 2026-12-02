# civic-evidence engine

Open, self-hostable toolkit that turns a citizen's photos of environmental damage into an **evidence dossier** for the **competent authority**.

It is the shared engine behind two civic services operated by Piantando Societa Benefit in Italy:

| Instance | Incident profile | URL |
|---|---|---|
| LINFA | Felling and topping of urban trees | https://linfa.piantando.it |
| Segnala PlasticPull | Illegal waste dumping | https://segnala.plasticpull.it |

> Status: **pre-release**. The code of the existing services is being consolidated into this repository. See [ROADMAP.md](ROADMAP.md).

## How it works today

1. A citizen takes photos on site; the form records position and time.
2. The application builds two PDF dossiers: a private one with the reporter's details and the legal references, and a public one without personal data.
3. The private dossier is emailed to the reporter, with a suggested text for a formal complaint.
4. On the reporter's request, the report is emailed to the municipality where the report was made, with the reporter in copy. The municipality is read from the coordinates and looked up in a table of authority contacts imported from public open data.
5. The public record (type, place, notes, photos) is shown on a map and on a public page, without the reporter's details. Name, tax code and email of the reporter are kept in the database and in the private dossier (see [docs/privacy.md](docs/privacy.md)).

Limits of the current applications:

- The message to the municipality is ordinary email, sent to its ordinary address only. Where the table has only a certified address (PEC), nothing is sent: the page shows the PEC address and a text that the reporter can send from their own certified mailbox.
- The municipality is matched on its official name and, when the name is not unique, on the province. When the match is uncertain, nothing is sent.
- PDF dossiers use the Latin-1 character set: characters outside it (emoji, non-Latin scripts) are replaced by `?`.
- The identity of the reporter is not verified and the email address is not confirmed: the tax code is checked for format and check character only.
- Personal data has no retention period yet: it stays until the operator deletes it.

## Planned

The parts below are not implemented yet; see [ROADMAP.md](ROADMAP.md).

- Validation of reports against the open [incident report specification](https://github.com/civic-evidence/incident-report-spec).
- Evidence package with hashes and RFC 3161 timestamps, and an offline verifier.
- Jurisdiction resolution through the open [authorities directory](https://github.com/civic-evidence/authorities-directory).
- Delivery adapters (certified email PEC, Open311) and an anonymised open data feed.

## Repository layout

| Path | Content |
|---|---|
| `apps/linfa` | LINFA application (legacy PHP), being consolidated into the shared engine |
| `apps/segnala-plasticpull` | Segnala PlasticPull application (legacy PHP), being consolidated into the shared engine |
| `packages/core` | Planned, placeholder only: data model, reporting flow, dossier generation |
| `packages/profiles` | Planned, placeholder only: incident profiles (`urban-trees`, `waste-dumping`) |
| `packages/evidence` | Planned, placeholder only: evidence package (hashing, RFC 3161 timestamps, C2PA) |
| `packages/verifier-cli` | Planned, placeholder only: offline dossier verifier |
| `packages/adapters` | Planned, placeholder only: delivery adapters (`pec`, `email`, `open311`) |
| `packages/i18n` | Planned, placeholder only: translations and per-jurisdiction legal reference templates |
| `instances` | Public configuration values of the two operated instances |
| `deploy` | Local test environment (Docker Compose) and release scripts |
| `docs` | Target architecture, self-hosting guide, privacy, database migrations, automated release, Architecture Decision Records |

The two operated instances run the code of `apps/`. They are updated by hand, so an instance can run an earlier commit of `main`.

## Self-hosting

Requirements of the current applications: PHP 8.1 or later with the `pdo_mysql`, `gd`, `exif`, `mbstring` and `fileinfo` extensions, MySQL or MariaDB, Composer, Apache with `mod_rewrite`.

```
cd apps/linfa                      # or apps/segnala-plasticpull
composer install --no-dev
cp .env.example .env               # set database, SMTP and captcha values
php database/migrate.php           # base schema and migrations, in order (docs/database-migrations.md)
```

Leave `ALTCHA_HMAC_KEY` empty to disable the anti-spam check. A local test environment with Docker Compose is in `deploy/` (see [deploy/README.md](deploy/README.md)). Never commit `.env`.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md), [GOVERNANCE.md](GOVERNANCE.md) and the [Code of Conduct](CODE_OF_CONDUCT.md). Security issues: [SECURITY.md](SECURITY.md).

## Use of generative AI

A large language model coding assistant was used in preparing this repository for publication (code, tests and documentation) and, in the original applications, to review errors. The maintainers are responsible for the result and review the changes.

Rules for new contributions are in [CONTRIBUTING.md](CONTRIBUTING.md#generative-ai).

## License

Code: [EUPL-1.2](LICENSE). Documentation and configuration: CC0-1.0, see `REUSE.toml`. The project is [REUSE](https://reuse.software/) compliant.

Instance names and logos are not covered by the code license, see [TRADEMARKS.md](TRADEMARKS.md).

---

## In italiano

**civic-evidence** è il motore aperto e installabile in proprio di LINFA (segnalazione di tagli e capitozzature di alberi) e Segnala PlasticPull (segnalazione di abbandono di rifiuti). Trasforma le foto di un cittadino in un dossier per l'autorità competente. I dati del segnalante restano nel database e nel dossier privato; la mappa e le pagine pubbliche non li mostrano. Pacchetto di prova verificabile offline, invio tramite PEC e Open311 e dati aperti sono in programma: vedi [ROADMAP.md](ROADMAP.md). Licenza EUPL-1.2.
