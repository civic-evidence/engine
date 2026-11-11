-- SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
-- SPDX-License-Identifier: CC0-1.0
-- Synthetic authority used by the tests (addresses on the reserved example.test domain).
INSERT INTO linfa.enti_pec (nome_ente, tipo_ente, provincia, pec, email_ordinaria)
SELECT 'Comune di Milano', 'comune', 'MI', 'protocollo@example.test', 'protocollo.ordinaria@example.test'
WHERE NOT EXISTS (SELECT 1 FROM linfa.enti_pec WHERE nome_ente = 'Comune di Milano');
INSERT INTO segnala.enti_pec (nome_ente, tipo_ente, provincia, pec, email_ordinaria)
SELECT 'Comune di Milano', 'comune', 'MI', 'protocollo@example.test', 'protocollo.ordinaria@example.test'
WHERE NOT EXISTS (SELECT 1 FROM segnala.enti_pec WHERE nome_ente = 'Comune di Milano');
