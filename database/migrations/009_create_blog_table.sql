CREATE TABLE IF NOT EXISTS blog_posts (
    id             UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    author_id      UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    title          VARCHAR(300) NOT NULL,
    slug           VARCHAR(350) NOT NULL UNIQUE,
    excerpt        TEXT,
    content        TEXT NOT NULL,
    cover_image    VARCHAR(500),
    category       VARCHAR(50),
    tags           TEXT[] DEFAULT '{}',
    status         VARCHAR(10) NOT NULL DEFAULT 'draft'
                   CHECK (status IN ('draft','published','archived')),
    is_featured    BOOLEAN NOT NULL DEFAULT FALSE,
    read_time_mins SMALLINT,
    views          INTEGER NOT NULL DEFAULT 0,
    published_at   TIMESTAMPTZ,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at     TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_blog_posts_slug      ON blog_posts(slug);
CREATE INDEX idx_blog_posts_status    ON blog_posts(status);
CREATE INDEX idx_blog_posts_category  ON blog_posts(category);
CREATE INDEX idx_blog_posts_tags      ON blog_posts USING GIN(tags);
