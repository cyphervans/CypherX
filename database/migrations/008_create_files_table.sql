CREATE TABLE IF NOT EXISTS files (
    id                UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    project_id        UUID REFERENCES projects(id) ON DELETE CASCADE,
    uploaded_by       UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    original_name     VARCHAR(255) NOT NULL,
    stored_name       VARCHAR(255) NOT NULL UNIQUE,
    file_path         VARCHAR(500) NOT NULL,
    mime_type         VARCHAR(100) NOT NULL,
    size_bytes        BIGINT NOT NULL,
    category          VARCHAR(30) NOT NULL DEFAULT 'document'
                      CHECK (category IN ('document','image','invoice','deliverable','other')),
    is_client_visible BOOLEAN NOT NULL DEFAULT TRUE,
    download_count    INTEGER NOT NULL DEFAULT 0,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_files_project_id  ON files(project_id);
CREATE INDEX idx_files_uploaded_by ON files(uploaded_by);
CREATE INDEX idx_files_category    ON files(category);
