-- Tables owned by the scheduling module (copied from database/schema.sql).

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
