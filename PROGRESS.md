# Development progress — 2026-12-28

## Verified
- PR #2: internal FastAPI service, authenticated readiness, 15 passing tests and independent QA; merged to main. Source confirmed.
- PR #3: web CI merged into the draft foundation branch; locked Composer/npm install, Vue production build and 25 Laravel tests (61 assertions) passed.
- PR #4: Laravel-to-FastAPI readiness command merged into the draft foundation branch after independent QA and 47 passing Laravel tests (128 assertions). Live Windows/Docker connectivity is still unverified.

- PR #6: verified session project API with UUIDs, active membership and owner-only cloud consent; bilingual create/list dashboard. Web CI: 70 tests, 322 assertions and Vue build passed; independent QA approved and merged into the draft foundation branch. Document routes remain disabled. Live browser CSRF and Windows/Docker startup remain unverified.

## In progress
- PR #1: Laravel/Vue/Breeze foundation and initial research project/document models are on a draft branch; not merged into main. Project API has been added; document routing, document privacy and atomic storage/deletion, account deletion, and full UI flows remain.
- Phase 1/2 requirements and architecture are drafts; no percentage claimed.

## Next
1. Implement safe document upload/access and consistent account/project deletion; add permission and storage failure tests before approving the main foundation.
2. Add reproducible PostgreSQL/pgvector, Redis and private AI Compose configuration and test fresh migration/startup.
3. Implement the complete authorized PDF-to-citation workflow.

No claims of complete RAG, OCR, bilingual quality, paper discovery or production readiness. Do not use old cloud workspace test results as evidence for current GitHub code.
