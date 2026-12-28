# Development progress — 2026-12-28

## Verified
- PR #2: internal FastAPI service, authenticated readiness, 15 passing tests and independent QA; merged to main. Source confirmed.
- PR #3: web CI merged into the draft foundation branch; locked Composer/npm install, Vue production build and 25 Laravel tests (61 assertions) passed.
- PR #4: Laravel-to-FastAPI readiness command merged into the draft foundation branch after independent QA and 47 passing Laravel tests (128 assertions). Live connectivity was pending at that milestone.

- PR #6: verified session project API with UUIDs, active membership and owner-only cloud consent; bilingual create/list dashboard. Web CI: 70 tests, 322 assertions and Vue build passed; independent QA approved and merged into the draft foundation branch. Document routes were disabled at that milestone. Live browser CSRF and Windows/Docker startup were pending at that milestone.

- PR #8: private PDF-only upload, metadata/list and authorized attachment download; project/account data-retention guards, private storage failure compensation and bilingual document workspace. CI: 85 Laravel tests, 556 assertions and Vue production build passed. Independent QA approved; merged into draft foundation. Document deletion/extraction, live browser multipart, real concurrent PostgreSQL access and backups/restore remain outstanding.

- PR #10: tested AI and planning files synchronized from main into the draft foundation using a normal merge.
- PR #11: Windows-oriented local Compose stack merged into the draft foundation after independent QA and all checks green at commit e064d68. [Real Linux Compose CI](https://github.com/phany-web/ResearchMate-AI/actions/runs/52209791685) built the images, migrated PostgreSQL, verified pgvector operations, authenticated Redis and Laravel→FastAPI (wrong token rejected), web endpoints/3 local assets, 85 Laravel tests with 556 assertions on **each** isolated SQLite and PostgreSQL test database, and persistence of synthetic database/Redis/private-file data across recreation. Separate AI CI passed. Windows/WSL2 startup, actual browser interaction, concurrency stress and backup restore remain unverified.

## In progress
- PR #1: Laravel/Vue/Breeze foundation and initial research project/document models are on a draft branch; not merged into main. Project and private PDF flows have been added; safe document/account deletion workflow, actual PDF extraction, Windows startup and full browser/recovery verification remain. Linux full-stack integration has passed.
- Phase 1/2 requirements and architecture are drafts; no percentage claimed.

## Next
1. Verify the local stack on Windows 11, add actual browser login/project/PDF upload/download and privacy checks, and complete the draft foundation release review.
2. Implement bounded PDF extraction with reliable job/storage state, then embeddings and verified citations.
3. Complete safe document/account deletion, browser journeys and recovery gates before release.

No claims of complete RAG, OCR, bilingual quality, paper discovery or production readiness. Do not use old cloud workspace test results as evidence for current GitHub code.
