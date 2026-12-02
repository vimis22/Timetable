-- Tables owned by the allocation module (copied from database/schema.sql).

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
