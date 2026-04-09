CREATE TABLE IF NOT EXISTS enquiries (
    id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    phone       VARCHAR(20),
    company     VARCHAR(100),
    service     VARCHAR(100),
    budget      VARCHAR(50),
    timeline    VARCHAR(50),
    message     TEXT NOT NULL,
    status      VARCHAR(20) NOT NULL DEFAULT 'new'
                CHECK (status IN ('new','read','replied','converted','archived')),
    admin_notes TEXT,
    replied_at  TIMESTAMPTZ,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_enquiries_status     ON enquiries(status);
CREATE INDEX idx_enquiries_email      ON enquiries(email);
CREATE INDEX idx_enquiries_created_at ON enquiries(created_at DESC);
