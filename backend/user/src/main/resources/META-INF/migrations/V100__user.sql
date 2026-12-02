-- Tables owned by the user module (copied from database/schema.sql).

-- ---------------------------------------------------------------- Users
-- "user" is a reserved word in SQL, so the table is called app_user.
CREATE TABLE app_user (
    user_id        SERIAL PRIMARY KEY,
    username       VARCHAR(100) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    first_name     VARCHAR(100) NOT NULL,
    middle_name    VARCHAR(100),
    last_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(200),
    work_phone     VARCHAR(30),
    is_active      BOOLEAN DEFAULT TRUE
);

-- User => Admin / Planner / Teacher
CREATE TABLE admin (
    user_id  INTEGER PRIMARY KEY REFERENCES app_user (user_id)
);

CREATE TABLE planner (
    user_id  INTEGER PRIMARY KEY REFERENCES app_user (user_id)
);

CREATE TABLE teacher (
    user_id  INTEGER PRIMARY KEY REFERENCES app_user (user_id)
);
