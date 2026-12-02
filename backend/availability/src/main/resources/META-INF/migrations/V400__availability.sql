-- Tables owned by the availability module (copied from database/schema.sql).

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
