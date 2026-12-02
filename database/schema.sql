-- =====================================================================
--  SDU Timetable Management System - database schema (PostgreSQL)
--  Made from docs/er-diagram.puml.
--
--  - Every entity is a table with a primary key (<name>_id).
--  - A 1:N relationship is a foreign key (REFERENCES) on the N side.
--  - An M:N relationship is its own table with both foreign keys as primary key.
--
--  Run on an empty database:  psql -d <database> -f database/schema.sql
-- =====================================================================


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


-- ---------------------------------------------------------------- Courses and semesters
CREATE TABLE course (
    course_id   SERIAL PRIMARY KEY,
    code        VARCHAR(20) NOT NULL UNIQUE,
    name        VARCHAR(200) NOT NULL,
    department  VARCHAR(150),
    ects        NUMERIC(4, 1),
    admin_id    INTEGER REFERENCES admin (user_id)          -- Manages_Course
);

-- Lecture, exercise, experiment, ...
CREATE TABLE course_type (
    course_type_id  SERIAL PRIMARY KEY,
    name            VARCHAR(50) NOT NULL UNIQUE
);

-- Has_Type: Course M:N Course_Type
CREATE TABLE course_has_type (
    course_id       INTEGER REFERENCES course (course_id),
    course_type_id  INTEGER REFERENCES course_type (course_type_id),
    PRIMARY KEY (course_id, course_type_id)
);

CREATE TABLE semester (
    semester_id            SERIAL PRIMARY KEY,
    code                   VARCHAR(20) NOT NULL UNIQUE,    -- e.g. Autumn-F26
    term                   VARCHAR(10) NOT NULL,           -- Autumn / Winter
    year                   INTEGER NOT NULL,
    start_date             DATE,
    end_date               DATE,
    requirements_deadline  TIMESTAMP,
    schedule_status        VARCHAR(20) DEFAULT 'DRAFT',    -- DRAFT / PUBLISHED
    admin_id               INTEGER REFERENCES admin (user_id)   -- Manages_Semester
);

-- Course M:N Semester (Offered_As + Offered_In)
CREATE TABLE course_offering (
    offering_id    SERIAL PRIMARY KEY,
    course_id      INTEGER NOT NULL REFERENCES course (course_id),
    semester_id    INTEGER NOT NULL REFERENCES semester (semester_id),
    student_count  INTEGER,
    is_muted       BOOLEAN DEFAULT FALSE
);

-- Teaches: Teacher M:N Course_Offering
CREATE TABLE teaches (
    teacher_id   INTEGER REFERENCES teacher (user_id),
    offering_id  INTEGER REFERENCES course_offering (offering_id),
    PRIMARY KEY (teacher_id, offering_id)
);


-- ---------------------------------------------------------------- Buildings, classrooms, equipment
CREATE TABLE building (
    building_id  SERIAL PRIMARY KEY,
    name         VARCHAR(100) NOT NULL UNIQUE,
    campus       VARCHAR(100)
);

CREATE TABLE classroom (
    classroom_id  SERIAL PRIMARY KEY,
    building_id   INTEGER NOT NULL REFERENCES building (building_id),   -- Located_In
    room_number   VARCHAR(30) NOT NULL,
    floor         INTEGER,
    capacity      INTEGER,
    seat_columns  INTEGER,
    description   TEXT
);

CREATE TABLE room_type (
    room_type_id  SERIAL PRIMARY KEY,
    name          VARCHAR(50) NOT NULL UNIQUE
);

-- Classroom_Type: Classroom M:N Room_Type
CREATE TABLE classroom_room_type (
    classroom_id  INTEGER REFERENCES classroom (classroom_id),
    room_type_id  INTEGER REFERENCES room_type (room_type_id),
    PRIMARY KEY (classroom_id, room_type_id)
);

-- Suitable_Room: Course_Type M:N Room_Type (e.g. experiment -> laboratory)
CREATE TABLE suitable_room (
    course_type_id  INTEGER REFERENCES course_type (course_type_id),
    room_type_id    INTEGER REFERENCES room_type (room_type_id),
    PRIMARY KEY (course_type_id, room_type_id)
);

CREATE TABLE equipment_type (
    equipment_type_id  SERIAL PRIMARY KEY,
    name               VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE equipment (
    equipment_id       SERIAL PRIMARY KEY,
    name               VARCHAR(100) NOT NULL UNIQUE,
    description        TEXT,
    equipment_type_id  INTEGER NOT NULL REFERENCES equipment_type (equipment_type_id)   -- Of_Type
);

-- Contains: Classroom M:N Equipment, with quantity
CREATE TABLE classroom_equipment (
    classroom_id  INTEGER REFERENCES classroom (classroom_id),
    equipment_id  INTEGER REFERENCES equipment (equipment_id),
    quantity      INTEGER DEFAULT 1,
    PRIMARY KEY (classroom_id, equipment_id)
);


-- ---------------------------------------------------------------- Availability
-- weekday: 1 = Monday ... 7 = Sunday
CREATE TABLE teacher_availability (
    teacher_availability_id  SERIAL PRIMARY KEY,
    teacher_id               INTEGER NOT NULL REFERENCES teacher (user_id),   -- Teacher_Is_Available
    weekday                  INTEGER NOT NULL,
    start_time               TIME NOT NULL,
    end_time                 TIME NOT NULL
);

CREATE TABLE classroom_availability (
    classroom_availability_id  SERIAL PRIMARY KEY,
    classroom_id               INTEGER NOT NULL REFERENCES classroom (classroom_id),   -- Classroom_Is_Available
    weekday                    INTEGER NOT NULL,
    start_time                 TIME NOT NULL,
    end_time                   TIME NOT NULL
);

CREATE TABLE teacher_absence (
    teacher_absence_id  SERIAL PRIMARY KEY,
    teacher_id          INTEGER NOT NULL REFERENCES teacher (user_id),   -- Teacher_Is_Absent
    start_at            TIMESTAMP NOT NULL,
    end_at              TIMESTAMP NOT NULL,
    reason              TEXT
);

CREATE TABLE classroom_closure (
    classroom_closure_id  SERIAL PRIMARY KEY,
    classroom_id          INTEGER NOT NULL REFERENCES classroom (classroom_id),   -- Classroom_Is_Closed
    start_at              TIMESTAMP NOT NULL,
    end_at                TIMESTAMP NOT NULL,
    reason                TEXT
);


-- ---------------------------------------------------------------- Requirements and change requests
CREATE TABLE requirement (
    requirement_id        SERIAL PRIMARY KEY,
    teacher_id            INTEGER NOT NULL REFERENCES teacher (user_id),                -- Submits
    offering_id           INTEGER NOT NULL REFERENCES course_offering (offering_id),    -- Required_For
    course_type_id        INTEGER NOT NULL REFERENCES course_type (course_type_id),     -- Requirement_Type
    room_type_id          INTEGER REFERENCES room_type (room_type_id),                  -- Wants_Room_Type
    building_id           INTEGER REFERENCES building (building_id),                    -- Prefers_Building
    minimum_capacity      INTEGER,
    seat_columns          INTEGER,
    special_requirements  TEXT,
    submitted_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Preferred_Time_List: Requirement 1:N Preferred_Time
CREATE TABLE preferred_time (
    preferred_time_id  SERIAL PRIMARY KEY,
    requirement_id     INTEGER NOT NULL REFERENCES requirement (requirement_id),
    priority           INTEGER NOT NULL,        -- 1, 2 or 3
    weekday            INTEGER NOT NULL,
    start_time         TIME NOT NULL,
    end_time           TIME NOT NULL
);

-- Needs_Equipment: Requirement M:N Equipment, with quantity
CREATE TABLE requirement_equipment (
    requirement_id  INTEGER REFERENCES requirement (requirement_id),
    equipment_id    INTEGER REFERENCES equipment (equipment_id),
    quantity        INTEGER DEFAULT 1,
    PRIMARY KEY (requirement_id, equipment_id)
);

CREATE TABLE change_request (
    change_request_id  SERIAL PRIMARY KEY,
    requirement_id     INTEGER NOT NULL REFERENCES requirement (requirement_id),   -- Changes
    planner_id         INTEGER REFERENCES planner (user_id),                       -- Reviews
    request_type       VARCHAR(50) NOT NULL,
    reason             TEXT NOT NULL,
    status             VARCHAR(20) DEFAULT 'Pending',     -- Pending / Approved / Rejected
    admin_response     TEXT,
    submitted_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at        TIMESTAMP
);

-- Requested_Time_List: Change_Request 1:N Requested_Time
CREATE TABLE requested_time (
    requested_time_id  SERIAL PRIMARY KEY,
    change_request_id  INTEGER NOT NULL REFERENCES change_request (change_request_id),
    priority           INTEGER NOT NULL,
    weekday            INTEGER NOT NULL,
    start_time         TIME NOT NULL,
    end_time           TIME NOT NULL
);


-- ---------------------------------------------------------------- Scheduling
-- The weekly pattern the planner lays out for the semester.
CREATE TABLE session_series (
    series_id       SERIAL PRIMARY KEY,
    offering_id     INTEGER NOT NULL REFERENCES course_offering (offering_id),   -- Series_For
    course_type_id  INTEGER NOT NULL REFERENCES course_type (course_type_id),    -- Series_Type
    classroom_id    INTEGER NOT NULL REFERENCES classroom (classroom_id),        -- Series_Room
    teacher_id      INTEGER NOT NULL REFERENCES teacher (user_id),               -- Series_Teacher
    planner_id      INTEGER REFERENCES planner (user_id),                        -- Plans
    weekday         INTEGER NOT NULL,
    start_time      TIME NOT NULL,
    end_time        TIME NOT NULL,
    valid_from      DATE NOT NULL,
    valid_to        DATE NOT NULL
);

-- One concrete session (date + time), made from the series. Can be moved or cancelled on its own.
CREATE TABLE session (
    session_id     SERIAL PRIMARY KEY,
    series_id      INTEGER NOT NULL REFERENCES session_series (series_id),   -- Occurrence_Of
    classroom_id   INTEGER NOT NULL REFERENCES classroom (classroom_id),     -- Held_In
    teacher_id     INTEGER NOT NULL REFERENCES teacher (user_id),            -- Taught_By
    start_at       TIMESTAMP NOT NULL,
    end_at         TIMESTAMP NOT NULL,
    status         VARCHAR(20) DEFAULT 'SCHEDULED',    -- SCHEDULED / CANCELLED
    is_modified    BOOLEAN DEFAULT FALSE,
    change_reason  TEXT
);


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

CREATE TABLE log_entry (
    log_entry_id  SERIAL PRIMARY KEY,
    user_id       INTEGER REFERENCES app_user (user_id),   -- Performs
    action        VARCHAR(50) NOT NULL,
    entity_type   VARCHAR(50),
    entity_id     INTEGER,
    details       TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
