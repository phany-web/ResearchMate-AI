# ResearchMate AI — 16-phase roadmap

Progress is measured against verified acceptance gates, not an estimated percentage. The first technical milestone is an authorized upload → page extraction → embedding → question → verified citation workflow.

| Phase | Acceptance gate | Current status |
|---|---|---|
| 1. Analysis and planning | Requirements, priorities, risks, tasks and acceptance criteria reviewed | Draft |
| 2. System design and UI/UX | Reviewed architecture, ERD, API contracts, navigation and bilingual design | Draft |
| 3. Project initialization | Fresh Windows Docker setup, migrations, Laravel–FastAPI communication and CI | Partial: Linux Compose end-to-end infrastructure and persistence verified in PR #11; Windows 11 startup unverified |
| 4. Authentication and dashboard | Secure sign-in, reset, roles, database-backed dashboard | Partial: verified auth and project dashboard in draft foundation |
| 5. Research project management | Private CRUD, member roles, chapters and milestones | Partial: private project CRUD, create/list UI verified in PR #6; membership/chapters/milestones pending |
| 6. Document management | Authorized private upload, extraction, page preview, deletion and retries | Partial: private PDF upload/list/download tested in PR #8; extraction/deletion pending |
| 7. AI provider integration | Real configured provider, local-only default, honest provider states | Pending |
| 8. RAG and vector search | Expected passage retrieval with cross-project isolation | Pending |
| 9. AI chat with PDF and citations | Grounded answers open the correct physical PDF page | Pending |
| 10. Academic paper discovery | Search and save verifiable scholarly metadata | Pending |
| 11. Citations and references | Valid formatting, BibTeX/RIS and deduplication | Pending |
| 12. Writing studio | Evidence-linked literature matrix, revisions, export | Pending |
| 13. Collaboration and supervision | Authorized chapter submission, review and resubmission | Pending |
| 14. Khmer and OCR | Measured Khmer/English ingestion, retrieval and export | Pending |
| 15. QA/security/deployment | Critical tests, clean install, restore verification and no critical defects | Pending |
| 16. Graduation defense | End-to-end actual demonstration, documented evaluation, thesis and presentation | Pending |

Treat each phase as an epic. Give each leaf task one owner, dependencies, measurable criteria, and evidence; do not count unfinished work or the same task twice.
