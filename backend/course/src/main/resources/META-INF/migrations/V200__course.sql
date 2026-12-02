-- Tables owned by the course module (copied from database/schema.sql).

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
