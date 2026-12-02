-- Tables owned by the requests module (copied from database/schema.sql).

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
    request_type       VARCHAR(50) NOT NULL,              -- CLASSROOM_CHANGE / TIME_CHANGE / OTHER
    reason             TEXT NOT NULL,
    status             VARCHAR(20) DEFAULT 'PENDING',     -- PENDING / APPROVED / REJECTED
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
