ALTER TABLE posts
ADD COLUMN published_at TIMESTAMP NULL DEFAULT NULL AFTER status,
ADD INDEX idx_published_at (published_at);