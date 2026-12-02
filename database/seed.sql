-- =====================================================================
--  Test data for local development. Run once, after the application has
--  started and created the tables:  psql -d timetable -f database/seed.sql
--
--  Logins:  admin / Admin@12345        (Admin)
--           planner1 / Planner@123     (Planner)
--           lecturer1 / Lecturer@123   (Teacher - Anna Jensen)
--           lecturer2 / Lecturer@123   (Teacher - Peter Nielsen)
-- =====================================================================

-- ---------------------------------------------------------------- users
INSERT INTO app_user (username, password_hash, first_name, last_name, email, work_phone) VALUES
 ('admin',     'pbkdf2$120000$JP4JNMAevWssC6Z7uGq9yw==$/fMtBN7ylAVGDuGFd4Y9WA+EjdFAjUuaAD8+S8Apuzc=',   'System', 'Administrator', 'admin@sdu.dk', NULL),
 ('planner1',  'pbkdf2$120000$KZ0xLe8G1LB0oPpPiowbOA==$V46z+Cu+AjTfLAL4o+/h95U216/D8WQC1X1CIueBqIE=', 'Pia',    'Planner',       'pia@sdu.dk',   '+45 6550 1000'),
 ('lecturer1', 'pbkdf2$120000$q2fyOlmybHW+NdxfjsfG4Q==$hF/4mFpqJV43p3QlR4zCnjepkvugQn3cut0rIeNCwUg=', 'Anna',   'Jensen',        'anna@sdu.dk',  '+45 6550 1234'),
 ('lecturer2', 'pbkdf2$120000$q2fyOlmybHW+NdxfjsfG4Q==$hF/4mFpqJV43p3QlR4zCnjepkvugQn3cut0rIeNCwUg=', 'Peter',  'Nielsen',       'peter@sdu.dk', '+45 6550 5678');
INSERT INTO admin   (user_id) SELECT user_id FROM app_user WHERE username = 'admin';
INSERT INTO planner (user_id) SELECT user_id FROM app_user WHERE username = 'planner1';
INSERT INTO teacher (user_id) SELECT user_id FROM app_user WHERE username IN ('lecturer1', 'lecturer2');

-- ---------------------------------------------------------------- courses and semesters
INSERT INTO course_type (name) VALUES ('Lecture'), ('Exercise'), ('Experiment');

INSERT INTO course (code, name, department, ects, admin_id)
SELECT c.code, c.name, c.department, c.ects, (SELECT user_id FROM admin LIMIT 1)
FROM (VALUES ('DM803', 'Advanced Algorithms',      'Mathematics and Computer Science', 10),
             ('DM556', 'Databases',                'Mathematics and Computer Science', 5),
             ('SE501', 'Software Architecture',    'Software Engineering',             5),
             ('SE507', 'Distributed Systems',      'Software Engineering',             10),
             ('ST520', 'Statistics for Engineers', 'Mathematics and Computer Science', 5)) AS c(code, name, department, ects);

INSERT INTO course_has_type (course_id, course_type_id)
SELECT c.course_id, t.course_type_id FROM course c JOIN course_type t
  ON (c.code, t.name) IN (('DM803','Lecture'), ('DM803','Exercise'), ('DM556','Lecture'), ('SE501','Lecture'),
                          ('SE507','Lecture'), ('ST520','Lecture'));

INSERT INTO semester (code, term, year, start_date, end_date, requirements_deadline) VALUES
 ('Autumn-F26', 'Autumn', 2026, '2026-09-01', '2026-12-20', '2026-12-15 23:59'),
 ('Winter-E27', 'Winter', 2027, '2027-02-01', '2027-06-20', '2027-01-15 23:59');

INSERT INTO course_offering (course_id, semester_id, student_count, is_muted)
SELECT c.course_id, s.semester_id, o.students, o.muted
FROM (VALUES ('DM803','Autumn-F26', 90, FALSE), ('DM556','Autumn-F26', 35, FALSE), ('SE501','Autumn-F26', 60, FALSE),
             ('SE507','Autumn-F26', 40, FALSE), ('ST520','Autumn-F26', 80, TRUE),
             ('DM556','Winter-E27', NULL, FALSE), ('SE507','Winter-E27', NULL, FALSE)) AS o(code, semester, students, muted)
JOIN course c ON c.code = o.code JOIN semester s ON s.code = o.semester;

INSERT INTO teaches (teacher_id, offering_id)
SELECT u.user_id, o.offering_id
FROM (VALUES ('lecturer1','DM803'), ('lecturer1','DM556'), ('lecturer2','SE501')) AS t(username, code)
JOIN app_user u ON u.username = t.username
JOIN course c ON c.code = t.code
JOIN course_offering o ON o.course_id = c.course_id AND o.semester_id = (SELECT semester_id FROM semester WHERE code = 'Autumn-F26');

-- ---------------------------------------------------------------- buildings, rooms, equipment
INSERT INTO building (name, campus) VALUES ('Main Building (Odense)', 'Odense'), ('TEK Building', 'Odense');

INSERT INTO room_type (name) VALUES ('Lecture Hall'), ('Lecture Room'), ('Seminar Room'), ('Computer Lab'), ('Laboratory');

INSERT INTO suitable_room (course_type_id, room_type_id)
SELECT t.course_type_id, r.room_type_id FROM course_type t JOIN room_type r
  ON (t.name, r.name) IN (('Lecture','Lecture Hall'), ('Lecture','Lecture Room'),
                          ('Exercise','Seminar Room'), ('Exercise','Lecture Room'), ('Exercise','Computer Lab'),
                          ('Experiment','Laboratory'));

INSERT INTO classroom (building_id, room_number, floor, capacity, seat_columns, description)
SELECT b.building_id, r.room, r.floor, r.capacity, r.columns, r.description
FROM (VALUES ('Main Building (Odense)', 'U1',   1, 120, 3, 'Large auditorium'),
             ('Main Building (Odense)', 'U45',  2,  40, 2, 'Teaching room'),
             ('TEK Building',           'O100', 0, 200, 3, 'Largest auditorium at TEK'),
             ('TEK Building',           'Ø18',  1,  30, 1, 'Small seminar room')) AS r(building, room, floor, capacity, columns, description)
JOIN building b ON b.name = r.building;

INSERT INTO classroom_room_type (classroom_id, room_type_id)
SELECT c.classroom_id, t.room_type_id FROM classroom c JOIN room_type t
  ON (c.room_number, t.name) IN (('U1','Lecture Hall'), ('U45','Lecture Room'), ('U45','Computer Lab'),
                                 ('O100','Lecture Hall'), ('Ø18','Seminar Room'));

INSERT INTO equipment_type (name) VALUES ('Visual'), ('Audio'), ('Board');
INSERT INTO equipment (name, description, equipment_type_id)
SELECT e.name, e.description, t.equipment_type_id
FROM (VALUES ('Projector', 'Ceiling projector', 'Visual'), ('Smartboard', 'Interactive board', 'Board'),
             ('Whiteboard', NULL, 'Board'), ('Blackboard', NULL, 'Board'),
             ('Video conferencing', 'Camera and microphones', 'Audio')) AS e(name, description, type)
JOIN equipment_type t ON t.name = e.type;

INSERT INTO classroom_equipment (classroom_id, equipment_id, quantity)
SELECT c.classroom_id, e.equipment_id, x.quantity
FROM (VALUES ('U1','Projector',2), ('U1','Whiteboard',1), ('U1','Video conferencing',1),
             ('U45','Projector',1), ('U45','Whiteboard',1), ('U45','Smartboard',1),
             ('O100','Projector',3), ('O100','Smartboard',1), ('O100','Blackboard',1), ('O100','Video conferencing',1),
             ('Ø18','Projector',1), ('Ø18','Whiteboard',1), ('Ø18','Blackboard',1)) AS x(room, equipment, quantity)
JOIN classroom c ON c.room_number = x.room JOIN equipment e ON e.name = x.equipment;

-- ---------------------------------------------------------------- availability
-- Peter is away on Tuesday 8 December (gives a TEACHER_ABSENT conflict).
INSERT INTO teacher_absence (teacher_id, start_at, end_at, reason)
SELECT user_id, '2026-12-08 00:00', '2026-12-08 23:59', 'Conference in Copenhagen' FROM app_user WHERE username = 'lecturer2';

-- ---------------------------------------------------------------- requirements and change requests
INSERT INTO requirement (teacher_id, offering_id, course_type_id, room_type_id, building_id, minimum_capacity, seat_columns, special_requirements)
SELECT u.user_id, o.offering_id, t.course_type_id, r.room_type_id, b.building_id, 100, 3, ''
FROM app_user u, course c, course_offering o, course_type t, room_type r, building b
WHERE u.username = 'lecturer1' AND c.code = 'DM803' AND o.course_id = c.course_id
  AND o.semester_id = (SELECT semester_id FROM semester WHERE code = 'Autumn-F26')
  AND t.name = 'Lecture' AND r.name = 'Lecture Hall' AND b.name = 'Main Building (Odense)';

INSERT INTO preferred_time (requirement_id, priority, weekday, start_time, end_time)
SELECT (SELECT max(requirement_id) FROM requirement), p.priority, p.weekday, p.start_time::time, p.end_time::time
FROM (VALUES (1, 1, '08:00', '12:00'), (2, 3, '08:00', '12:00'), (3, 5, '12:00', '16:00')) AS p(priority, weekday, start_time, end_time);

INSERT INTO requirement_equipment (requirement_id, equipment_id, quantity)
SELECT (SELECT max(requirement_id) FROM requirement), equipment_id, 2 FROM equipment WHERE name = 'Projector';

INSERT INTO change_request (requirement_id, request_type, reason)
SELECT max(requirement_id), 'CLASSROOM_CHANGE', 'The room is too small for the expected number of students.' FROM requirement;

-- ---------------------------------------------------------------- schedule (Autumn-F26)
-- Anna: DM803 lectures every Tuesday 10:15-12:00 in U1.
-- Peter: SE501 lectures every Tuesday 11:00-12:30, also in U1 -> ROOM_DOUBLE_BOOKED conflicts for the planner to solve.
INSERT INTO session_series (offering_id, course_type_id, classroom_id, teacher_id, planner_id, weekday, start_time, end_time, valid_from, valid_to)
SELECT o.offering_id, t.course_type_id, r.classroom_id, u.user_id, (SELECT user_id FROM planner LIMIT 1),
       2, s.start_time::time, s.end_time::time, '2026-09-01', '2026-12-20'
FROM (VALUES ('DM803', 'lecturer1', 'U1', '10:15', '12:00'),
             ('SE501', 'lecturer2', 'U1', '11:00', '12:30')) AS s(code, username, room, start_time, end_time)
JOIN course c ON c.code = s.code
JOIN course_offering o ON o.course_id = c.course_id AND o.semester_id = (SELECT semester_id FROM semester WHERE code = 'Autumn-F26')
JOIN course_type t ON t.name = 'Lecture'
JOIN classroom r ON r.room_number = s.room
JOIN app_user u ON u.username = s.username;

-- One session per week, the same way the application generates them.
INSERT INTO session (series_id, classroom_id, teacher_id, start_at, end_at)
SELECT ss.series_id, ss.classroom_id, ss.teacher_id, day + ss.start_time, day + ss.end_time
FROM session_series ss
CROSS JOIN LATERAL generate_series(ss.valid_from::timestamp, ss.valid_to::timestamp, interval '1 day') AS day
WHERE extract(isodow FROM day) = ss.weekday;
