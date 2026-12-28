# Development progress — 2026-12-28

## Verified
- PR #2: internal FastAPI service, authenticated readiness, 15 passing tests and independent QA; merged to main. Source confirmed.
- PR #3: web CI merged into the draft foundation branch; locked Composer/npm install, Vue production build and 25 Laravel tests (61 assertions) passed.
- PR #4: Laravel-to-FastAPI readiness command merged into the draft foundation branch after independent QA and 47 passing Laravel tests (128 assertions). Live Windows/Docker connectivity is still unverified.

- PR #6: verified session project API with UUIDs, active membership and owner-only cloud consent; bilingual create/list dashboard. Web CI: 70 tests, 322 assertions and Vue build passed; independent QA approved and merged into the draft foundation branch. Document routes were disabled at that milestone. Live browser CSRF and Windows/Docker startup remain unverified.

- PR #8: private PDF-only upload, metadata/list and authorized attachment download; project/account data-retention guards, private storage failure compensation and bilingual document workspace. CI: 85 Laravel tests, 556 assertions and Vue production build passed. Independent QA approved; merged into draft foundation. Document deletion/extraction, live browser multipart, real PostgreSQL concurrency, backups/restore and Windows/Docker remain unverified or unimplemented.

## In progress
- PR #1: Laravel/Vue/Breeze foundation and initial research project/document models are on a draft branch; not merged into main. Project and private PDF flows have been added; safe document/account deletion workflow, full browser and infrastructure integration, and actual PDF extraction remain.
- Phase 1/2 requirements and architecture are drafts; no percentage claimed.

## Next
1. Sync main into the draft web foundation, add PostgreSQL/pgvector, Redis and private AI Compose, and test fresh migration/startup and live readiness.
2. Implement bounded PDF extraction with reliable job/storage state, then embeddings and verified citations.
3. Complete safe document/account deletion, browser journeys and recovery gates before release.

No claims of complete RAG, OCR, bilingual quality, paper discovery or production readiness. Do not use old cloud workspace test results as evidence for current GitHub code.
