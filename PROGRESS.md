# Development progress — 2026-12-28

## Verified
- PR #2: internal FastAPI service, authenticated readiness, 15 passing tests and independent QA; merged to main. Source confirmed.
- PR #3: web CI merged into the draft foundation branch; locked Composer/npm install, Vue production build and 25 Laravel tests (61 assertions) passed.

## In progress
- PR #1: Laravel/Vue/Breeze foundation and initial research project/document models are on a draft branch; not merged into main. Missing routes, project authorization tests, controlled storage failure/deletion behavior and actual user flows remain.
- PR #4: Laravel-to-FastAPI readiness command and tests, currently under review/CI on a separate feature branch. Live Windows/Docker connectivity is still unverified.
- Phase 1/2 requirements and architecture are drafts; no percentage claimed.

## Next
1. Verify PR #4 and merge only after CI and independent review.
2. Fix project and document authorization, atomic storage and permission test gaps in separate branches before approving the main foundation.
3. Add reproducible PostgreSQL/pgvector, Redis and private AI Compose configuration and test fresh migration/startup.
4. Implement the complete authorized PDF-to-citation workflow.

No claims of complete RAG, OCR, bilingual quality, paper discovery or production readiness. Do not use old cloud workspace test results as evidence for current GitHub code.
