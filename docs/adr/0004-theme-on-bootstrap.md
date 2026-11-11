# 0004. Visual theme on Bootstrap without third-party theme code

- Status: accepted
- Date: 2026-11-11

## Context

The production sites used a proprietary Bootstrap 5 theme whose license does not allow redistribution under an open source license.

## Decision

The appearance is reproduced with an original stylesheet, `assets/theme.css`, loaded after Bootstrap 5.3. Its values were derived from the computed styles of the rendered production pages (desktop 1440 px and mobile 390 px), comparing each element with the same page rendered on plain Bootstrap, and refined until the screenshots converged. No source code of the proprietary theme is used. Bootstrap and the fonts (Raleway, Libre Franklin, Manrope under OFL-1.1) are served from the application instead of third-party CDNs.

## Consequences

The visual result matches production closely; residual differences are mainly in font rasterisation and dynamic content. The stylesheet is generated, grouped by section with colour tokens; future design changes should be made on the tokens and component sections.
