-- Schema reconstructed from the SQL used in the PHP pages (Asif's implementation).
-- The original database dump was not in the repository, so column types are
-- inferred from how each column is used. Replace with a real pg_dump when available.

CREATE TABLE roles (
    role_id   SERIAL PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE users (
    user_id       SERIAL PRIMARY KEY,
    role_id       INT NOT NULL REFERENCES roles(role_id),
    username      VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(200),
    email         VARCHAR(200),
    is_active     BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE courses (
    course_id   SERIAL PRIMARY KEY,
    course_code VARCHAR(20)  NOT NULL UNIQUE,
    course_name VARCHAR(200) NOT NULL,
    department  VARCHAR(150),
    credits     INT
);

CREATE TABLE course_offerings (
    offering_id SERIAL PRIMARY KEY,
    course_id   INT NOT NULL REFERENCES courses(course_id),
    semester    VARCHAR(20) NOT NULL,
    is_muted    BOOLEAN NOT NULL DEFAULT FALSE,
    UNIQUE (course_id, semester)
);

CREATE TABLE lecturer_courses (
    user_id   INT NOT NULL REFERENCES users(user_id),
    course_id INT NOT NULL REFERENCES courses(course_id),
    semester  VARCHAR(20) NOT NULL,
    PRIMARY KEY (user_id, course_id, semester)
);

CREATE TABLE classrooms (
    classroom_id       SERIAL PRIMARY KEY,
    room_number        VARCHAR(30) NOT NULL,
    building_name      VARCHAR(100),
    capacity           INT,
    projector_count    INT DEFAULT 0,
    seat_distribution  VARCHAR(100),
    video_conferencing BOOLEAN DEFAULT FALSE,
    has_whiteboard     BOOLEAN DEFAULT FALSE,
    has_smartboard     BOOLEAN DEFAULT FALSE,
    has_blackboard     BOOLEAN DEFAULT FALSE
);

CREATE TABLE lecturer_classrooms (
    user_id      INT NOT NULL REFERENCES users(user_id),
    classroom_id INT NOT NULL REFERENCES classrooms(classroom_id),
    PRIMARY KEY (user_id, classroom_id)
);

CREATE TABLE course_requirements (
    requirement_id       SERIAL PRIMARY KEY,
    user_id              INT NOT NULL REFERENCES users(user_id),
    course_id            INT NOT NULL REFERENCES courses(course_id),
    semester             VARCHAR(20) NOT NULL,
    preferred_times      JSONB,
    classroom_type       VARCHAR(50),
    minimum_capacity     INT,
    required_equipment   JSONB,
    equipment_quantities JSONB,
    room_features        TEXT,
    preferred_building   VARCHAR(100),
    seat_columns         INT,
    special_requirements TEXT,
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, course_id, semester)
);

CREATE TABLE requirement_change_requests (
    request_id      SERIAL PRIMARY KEY,
    user_id         INT NOT NULL REFERENCES users(user_id),
    course_id       INT NOT NULL REFERENCES courses(course_id),
    semester        VARCHAR(20) NOT NULL,
    request_type    VARCHAR(50) NOT NULL,
    reason          TEXT,
    requested_times JSONB,
    status          VARCHAR(20) NOT NULL DEFAULT 'Pending',
    admin_response  TEXT,
    submitted_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at     TIMESTAMP
);
-- "You already have a pending request of this type" relies on a unique violation (23505).
CREATE UNIQUE INDEX one_pending_request_per_type
    ON requirement_change_requests (user_id, course_id, semester, request_type)
    WHERE status = 'Pending';

CREATE TABLE system_settings (
    setting_key   VARCHAR(100) PRIMARY KEY,
    setting_value TEXT
);
