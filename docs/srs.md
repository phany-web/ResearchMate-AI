# ResearchMate AI — requirements baseline

ResearchMate AI is an English/Khmer academic research workspace for university students and researchers. It helps organize documents, find real scholarly papers, ask evidence-backed questions, manage citations, and collaborate with supervisors. It will evaluate retrieval-augmented generation (RAG) rather than assuming that AI improves research quality.

## Scope and architecture

- Laravel owns authentication, authorization, transactions, API routes, queues and schema. Vue 3, TypeScript and Inertia provide a responsive interface. FastAPI is an authenticated internal processing service, not a public API or independent authority for access. PostgreSQL/pgvector stores application data and embeddings; Redis supports queues/cache. Private storage holds original documents.
- Roles: student/researcher, supervisor, university administrator and platform administrator; project membership grants owner/editor/viewer/supervisor rights. Admin role never grants automatic access to private documents. Enforce role and membership server-side.
- Local-first Windows development with Docker; optional Ollama inference without paid APIs. Cloud model calls require explicit project consent. Local-only mode must not silently fall back to cloud processing.

| ID | Requirement | Acceptance |
|---|---|---|
| FR01 | Auth, profile, dashboard, locale | Authorized access only; dashboard uses persisted real counts |
| FR02 | Projects and members | Private CRUD, invite at valid roles, revoke access; owners control cloud consent |
| FR03 | Documents | Validate upload, store privately, queue extraction, immutable versions with physical PDF page metadata; safe deletion and retry |
| FR04 | AI providers | One real configured response; accurate unavailable/unconfigured state; no secret exposure |
| FR05 | RAG | Page-preserving chunks, compatible embeddings, project-scoped retrieval; no unauthorized context |
| FR06 | Document chat | Cite verified retrieved evidence, open correct physical PDF page; admit insufficient/conflicting evidence |
| FR07 | Paper discovery | OpenAlex/Crossref/Semantic Scholar/arXiv metadata, real search/save; no fabricated DOI |
| FR08 | References | Reference CRUD, validated citation styles, bibliography, BibTeX/RIS |
| FR09 | Khmer/English | Accessible localization, tested multilingual retrieval, OCR and document export |
| FR10 | Writing studio | Evidence-linked literature matrix and gap suggestions, revision history and export |
| FR11 | Supervision | Submit immutable chapter version, feedback, revise and resubmit with scoped access |
| FR12 | Collaboration | Scoped invitations, discussions, tasks, notifications and edit conflict detection; revoked members denied |
| FR13 | Analytics and reports | Role-scoped student, supervisor and admin metrics and exports verified against real records |
| FR14 | Administration | Authorized institution/user/provider/usage/job settings and auditable privileged actions; no automatic private-document access |
| NFR01 | Privacy | Secure sessions, CSRF and rate limits, validation, sanitized output, encrypted stored credentials, private storage and audited privileged changes. Treat document text as untrusted; no secrets or private text in default logs. |
| NFR02 | Reliability | Bounded timeouts, background processing, health checks, documented clean install and restore |
| NFR03 | Quality | Automated tests, CI, permission/negative cases, accessible keyboard and responsive layouts |

## Evaluation

Use permitted synthetic or scholarly documents. Proposed—not measured—benchmark: at least 20 documents and 100 manually reviewed English, Khmer, cross-language, answerable, unanswerable and conflicting-evidence questions. Compare baseline model with RAG on answer correctness, retrieval relevance, citation support and time. Record dataset provenance, evaluation settings, failures and limitations; no invented results. Human-participant testing needs consent and any required university approval.

Targets to evaluate: Recall@5 ≥80%, citation precision ≥90%, zero unauthorized retrieval in the test suite and all critical user journeys passing. A wrong page or access leak blocks release irrespective of average scores.
