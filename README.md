# civic-evidence engine

Open, self-hostable toolkit that turns a citizen's photo of environmental damage into a **verifiable evidence dossier** and delivers it to the **competent authority**.

It is the shared engine behind two civic services operated by Piantando Societa Benefit in Italy:

| Instance | Incident profile | URL |
|---|---|---|
| LINFA | Felling and topping of urban trees | https://linfa.piantando.it |
| Segnala PlasticPull | Illegal waste dumping | https://segnala.plasticpull.it |

> Status: **pre-release**. The code of the existing services is being consolidated into this repository. See [ROADMAP.md](ROADMAP.md).

## How it works

1. A citizen takes up to three photos; the device records position and time.
2. The report is validated against an open [incident report specification](https://github.com/civic-evidence/incident-report-spec).
3. Photos and metadata are hashed and timestamped into a tamper-evident **evidence package**, which can be verified offline.
4. The competent authorities for that location are resolved from an open [authorities directory](https://github.com/civic-evidence/authorities-directory).
5. The dossier is delivered through an adapter (certified email PEC in Italy, signed email, Open311).
6. An anonymised record is published on a public map and in an open data feed. Personal data never leaves the private dossier.

## Repository layout

| Path | Content |
|---|---|
| `apps/linfa` | LINFA application as currently in production (legacy PHP), being consolidated into the shared engine |
| `apps/segnala-plasticpull` | Segnala PlasticPull application as currently in production (legacy PHP), being consolidated into the shared engine |
| `packages/core` | Data model, reporting flow, dossier generation |
| `packages/profiles` | Incident profiles (`urban-trees`, `waste-dumping`) |
| `packages/evidence` | Evidence package (hashing, RFC 3161 timestamps, C2PA) |
| `packages/verifier-cli` | Offline dossier verifier |
| `packages/adapters` | Delivery adapters (`pec`, `email`, `open311`) |
| `packages/i18n` | Translations and per-jurisdiction legal reference templates |
| `instances` | Configuration and branding of the operated instances |
| `deploy` | Container image and self-hosting setup |
| `docs` | Architecture, self-hosting guide, Architecture Decision Records |

## Self-hosting

Requirements of the current applications: PHP 8.1 or later, MySQL or MariaDB, Composer, Apache with `mod_rewrite`.

```
cd apps/linfa                      # or apps/segnala-plasticpull
composer install --no-dev
cp .env.example .env               # set database, SMTP and captcha values
mysql < database/schema.sql        # LINFA schema and migrations in database/
```

Leave `RECAPTCHA_SECRET_KEY` empty to disable the captcha check. A container image and a `compose.yml` will be provided in `deploy/`. Never commit `.env`.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md), [GOVERNANCE.md](GOVERNANCE.md) and the [Code of Conduct](CODE_OF_CONDUCT.md). Security issues: [SECURITY.md](SECURITY.md).

## Use of generative AI

In November 2026, before publication, a large language model coding assistant (Claude by Anthropic, through Claude Code) was used extensively in this repository to prepare the existing LINFA and Segnala PlasticPull code for publication: security audit and removal of secrets, replacement of a commercial theme with Bootstrap, accessibility fixes, the test environment and end-to-end tests, continuous integration, the database migration runner and most of the English documentation. The original applications were written by Piantando; generative AI was used there to review errors. The maintainers are responsible for the result and review the changes.

Rules for new contributions are in [CONTRIBUTING.md](CONTRIBUTING.md#generative-ai).

## License

Code: [EUPL-1.2](LICENSE). Documentation and configuration: CC0-1.0, see `REUSE.toml`. The project is [REUSE](https://reuse.software/) compliant.

Instance names and logos are not covered by the code license, see [TRADEMARKS.md](TRADEMARKS.md).

---

## In italiano

**civic-evidence** è il motore aperto e installabile in proprio di LINFA (segnalazione di tagli e capitozzature di alberi) e Segnala PlasticPull (segnalazione di abbandono di rifiuti). Trasforma la foto di un cittadino in un dossier di prova verificabile e lo invia, via PEC o altri canali, all'autorità competente. I dati personali restano nel dossier privato; la mappa pubblica e i dati aperti sono anonimi. Licenza EUPL-1.2.
