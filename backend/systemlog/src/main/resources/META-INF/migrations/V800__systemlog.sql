CREATE TABLE log_entry (
    log_entry_id  SERIAL PRIMARY KEY,
    user_id       INTEGER REFERENCES app_user (user_id),   -- Performs
    action        VARCHAR(50) NOT NULL,
    entity_type   VARCHAR(50),
    entity_id     INTEGER,
    details       TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
