# Architecture

This page describes the **target** architecture. Today the code is the two applications in `apps/linfa` and `apps/segnala-plasticpull`; `apps/web` and the `packages/*` components are planned (see [ROADMAP.md](../ROADMAP.md)).

```
citizen device ──> apps/web ──> packages/core ──> packages/profiles/<profile>
                                     │
                                     ├──> packages/evidence  ──> evidence package (+ verifier-cli)
                                     ├──> authorities-directory (jurisdiction resolution)
                                     ├──> packages/adapters/<channel> ──> competent authority
                                     └──> anonymised record ──> public map, open data feed
```

The incident report data model is defined in the separate `incident-report-spec` repository, so that other tools can produce and consume compatible reports.
