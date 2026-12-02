# Automated release

How an instance of `apps/linfa` or `apps/segnala-plasticpull` receives a new version from this repository without manual uploads. The workflow is `.github/workflows/release.yml`; the scripts are in `deploy/release/` and also run by hand.

## What a release does

| Step | Detail |
|---|---|
| Start | By hand, from the Actions tab, on the `main` branch: application, commit (empty for the latest commit of `main`) |
| Commit | Must be part of `main` and have successful `e2e` and `PHP checks` runs |
| Package | Files of `apps/<app>` at that commit, production dependencies (`composer install --no-dev`), `version.txt` with the commit |
| Approval | The job that reaches the server waits for a reviewer of the environment. A rejected release uploads nothing |
| Migrations | The release stops before the upload when the commit adds migration files and the operator has not confirmed that they are applied |
| Upload | SFTP, with the key of the server checked against the saved one. Folders are created and files written; `version.txt` is written last |
| Checks | `version.txt` on the site equals the commit; public pages answer 200; internal files answer 403 |

A release never writes `.env`, `uploads/` or `img/`, and never deletes or renames a file on the server. A file removed from the repository stays on the server until someone removes it by hand.

## Setup

Required reviewers for an environment are available on public repositories; on private repositories they depend on the plan.

1. On the server: a user for SFTP that can write only in the folder of the site. The instance must already be installed (see [self-hosting.md](self-hosting.md)): the upload refuses a folder without `.env` or with another application.
2. In the repository settings, one environment per instance, named `production-linfa` or `production-segnala-plasticpull`, with:
   - required reviewers: the people who approve a release;
   - deployment branches: `main` only;
   - the variable and the secrets below.
3. A first release with the option "migrations already applied", after checking that the database is up to date: the version on the server is not known until `version.txt` exists.

| Name | Kind | Value |
|---|---|---|
| `SITE_URL` | Variable | Public address of the instance, `https://...` |
| `SFTP_HOST` | Secret | Host name of the SFTP server |
| `SFTP_PORT` | Secret | Port; empty for 22 |
| `SFTP_USER` | Secret | User |
| `SFTP_PASSWORD` | Secret | Password |
| `SFTP_PATH` | Secret | Folder of the site on the server, absolute or relative to the folder where the session starts |
| `SFTP_KNOWN_HOSTS` | Secret | Public key lines of the server |

The key lines come from `ssh-keyscan -p <port> <host>`, run from a trusted network; compare the fingerprint with the one published by the hosting provider when there is one. The release fails when the server presents another key.

Until an environment has reviewers the job runs without approval: add them before the secrets.

## Database migrations

The release uploads files and does not touch the database. Apply the migrations before the release that needs them (see [database-migrations.md](database-migrations.md)), then start the release with the option "migrations already applied". Between the migration and the release the server runs the previous code on the new schema: check that the two are compatible before applying a migration.

## Return to a previous version

Start a release with the commit of the previous version. The database is not changed. Files added by the newer version stay on the server.

## By hand

```sh
deploy/release/build.sh linfa <commit> /tmp/package
export SFTP_HOST=... SFTP_USER=... SFTP_PASSWORD=... SFTP_PATH=... SFTP_KNOWN_HOSTS="$(ssh-keyscan <host>)"
deploy/release/check-migrations.sh linfa https://example.org <commit> false
deploy/release/upload.sh /tmp/package
deploy/release/verify.sh linfa https://example.org <commit>
```

Requirements: `git`, PHP with Composer, OpenSSH 8.4 or later, `curl`, Python 3.

## Limits

- The upload is not atomic: for the time it takes, the server holds files of two versions. An interrupted upload leaves `version.txt` unchanged; start the release again.
- The logs of a public repository are public. The scripts print a general reason for a failed connection, never the output of the SFTP client.
- The checks from the outside are read-only: they do not submit a report and do not log in.
- The package is built with PHP 8.3; the applications require PHP 8.1 or later on the server.
