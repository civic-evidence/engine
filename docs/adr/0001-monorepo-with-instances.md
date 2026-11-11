# 0001. One engine, instances as configuration

- Status: accepted
- Date: 2026-11-11

## Context

LINFA and Segnala PlasticPull share the same reporting flow and differ in incident type, legal references and branding.

## Decision

A single monorepo contains the shared engine. Each incident type is a profile in `packages/profiles`; each operated service is a configuration in `instances`.

## Consequences

Fixes and features reach both services at once. New incident types and new operators are added without forking.
