# Private PDF library

This milestone permits verified project owners and accepted editors to upload one PDF. Accepted reader roles can list, view safe metadata and download the original as a private attachment. Files are immutable and stored only on Laravel's private disk. No document deletion, extraction, OCR, preview, embeddings, model requests or citation generation is implemented. The uploaded status does not imply successful parsing.

## Native Windows PHP

Use `php --ini` to identify the loaded configuration. Set `file_uploads=On`, `upload_max_filesize=26M`, `post_max_size=32M`, `memory_limit=256M` and restart the PHP development server. Keep the PHP temp directory and private storage writable to the PHP process and never expose the private directory with a public symlink. The application cap is 25 MiB, lower if configured. Test actual 25 MiB multipart requests after setup; synthetic PHPUnit tests do not prove PHP/proxy upload limits.

## Verification

Run `php artisan test --filter=PrivateDocumentApiTest` and `php artisan test --filter=PrivateResearchAccountDeletionTest`. Use synthetic documents only. MIME/signature checks establish preliminary PDF type rather than structural validity or ability to parse safely. The future parser must run with limits and treat text/instructions as untrusted.

Private storage and database backups need a consistent restore procedure. Failed writes attempt compensating cleanup of only their own path, and uncertain commit/cleanup is retained for reconciliation. Real PostgreSQL concurrency, filesystem failure recovery, browser CSRF and Windows container smoke remain release gates.
