CREATE TABLE IF NOT EXISTS projects (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    client_id       UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    enquiry_id      UUID REFERENCES enquiries(id) ON DELETE SET NULL,
    title           VARCHAR(200) NOT NULL,
    description     TEXT,
    service_type    VARCHAR(100) NOT NULL,
    status          VARCHAR(30) NOT NULL DEFAULT 'scoping'
                    CHECK (status IN ('scoping','proposed','active','on_hold','review','completed','cancelled')),
    priority        VARCHAR(10) NOT NULL DEFAULT 'normal'
                    CHECK (priority IN ('low','normal','high','urgent')),
    budget_kes      NUMERIC(12,2),
    paid_kes        NUMERIC(12,2) NOT NULL DEFAULT 0,
    start_date      DATE,
    due_date        DATE,
    completed_at    TIMESTAMPTZ,
    progress        SMALLINT NOT NULL DEFAULT 0 CHECK (progress BETWEEN 0 AND 100),
    admin_notes     TEXT,
    client_visible  BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_projects_client_id ON projects(client_id);
CREATE INDEX idx_projects_status    ON projects(status);
CREATE INDEX idx_projects_due_date  ON projects(due_date);
