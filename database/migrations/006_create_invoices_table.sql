CREATE TABLE IF NOT EXISTS invoices (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    project_id      UUID NOT NULL REFERENCES projects(id) ON DELETE RESTRICT,
    client_id       UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    invoice_number  VARCHAR(30) NOT NULL UNIQUE,
    status          VARCHAR(20) NOT NULL DEFAULT 'draft'
                    CHECK (status IN ('draft','sent','paid','overdue','cancelled')),
    subtotal_kes    NUMERIC(12,2) NOT NULL DEFAULT 0,
    tax_rate        NUMERIC(5,2) NOT NULL DEFAULT 16.00,
    tax_kes         NUMERIC(12,2) NOT NULL DEFAULT 0,
    total_kes       NUMERIC(12,2) NOT NULL DEFAULT 0,
    paid_kes        NUMERIC(12,2) NOT NULL DEFAULT 0,
    due_date        DATE NOT NULL,
    sent_at         TIMESTAMPTZ,
    paid_at         TIMESTAMPTZ,
    notes           TEXT,
    line_items      JSONB NOT NULL DEFAULT '[]',
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_invoices_project_id     ON invoices(project_id);
CREATE INDEX idx_invoices_client_id      ON invoices(client_id);
CREATE INDEX idx_invoices_status         ON invoices(status);
CREATE INDEX idx_invoices_invoice_number ON invoices(invoice_number);
CREATE INDEX idx_invoices_due_date       ON invoices(due_date);
