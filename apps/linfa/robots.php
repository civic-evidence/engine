<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2
require_once __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=utf-8');
?>
# LINFA — robots.txt
User-agent: *
Allow: /
Disallow: /admin/
Disallow: /api/
Disallow: /includes/
Disallow: /lib/
Disallow: /uploads/pdf_private/
Disallow: /database/

Sitemap: <?= BASE_URL ?>sitemap.xml
