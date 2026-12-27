# Admin page content

The initial content-manager release supports editable text and image blocks on the About and Contact pages. Admin and super-admin accounts can add, edit, hide, delete, and reorder blocks. Text is rendered as escaped plain text; arbitrary HTML is not accepted. Uploaded JPEG, PNG, and WebP images are verified and re-encoded before storage.

Apply `bug-fix/migrations/019-site-page-content.sql` after taking and verifying a restorable database backup. The About page continues using its built-in copy if the migration is missing. The migration has not been applied to production.

Transactional behavior, permissions, checkout, and account/security workflows remain code-controlled. Additional public pages can be migrated to managed blocks in subsequent rollout steps.
