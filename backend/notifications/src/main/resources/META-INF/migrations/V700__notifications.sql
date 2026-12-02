-- Tables owned by the notifications module (copied from database/schema.sql).

-- ---------------------------------------------------------------- Notifications and log
CREATE TABLE notification (
    notification_id    SERIAL PRIMARY KEY,
    user_id            INTEGER NOT NULL REFERENCES app_user (user_id),                -- Receives
    change_request_id  INTEGER REFERENCES change_request (change_request_id) ON DELETE SET NULL,   -- About_Request
    session_id         INTEGER REFERENCES session (session_id) ON DELETE SET NULL,                 -- About_Session
    title              VARCHAR(200) NOT NULL,
    message            TEXT NOT NULL,
    type               VARCHAR(50),
    is_read            BOOLEAN DEFAULT FALSE,
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
