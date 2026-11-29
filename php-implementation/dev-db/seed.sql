-- Test data for local development only.
-- Logins:  admin / Admin@12345      lecturer1 / Lecturer@123      lecturer2 / Lecturer@123

INSERT INTO roles (role_id, role_name) VALUES (1, 'Admin'), (2, 'Lecturer'), (3, 'Planner');
SELECT setval('roles_role_id_seq', 3);

INSERT INTO users (role_id, username, password_hash, full_name, email) VALUES
 (1, 'admin',     '$2y$10$9D5OSw/wI9mP8AAAfQY6DO3JAuKqqKc3UPdp3r0FD5SgdvhlAYS9O', 'System Administrator', 'admin@sdu.dk'),
 (2, 'lecturer1', '$2y$10$DM7XviHwjjZROhc5Ns4nMOyfpMqwTD2LBgfTtos/APCsEJ63fsbi2', 'Anna Jensen',          'anna@sdu.dk'),
 (2, 'lecturer2', '$2y$10$DM7XviHwjjZROhc5Ns4nMOyfpMqwTD2LBgfTtos/APCsEJ63fsbi2', 'Peter Nielsen',        'peter@sdu.dk');

INSERT INTO courses (course_code, course_name, department, credits) VALUES
 ('DM803', 'Advanced Algorithms',        'Mathematics and Computer Science', 10),
 ('DM556', 'Databases',                  'Mathematics and Computer Science', 5),
 ('SE501', 'Software Architecture',      'Software Engineering',             5),
 ('SE507', 'Distributed Systems',        'Software Engineering',             10),
 ('ST520', 'Statistics for Engineers',   'Mathematics and Computer Science', 5);

INSERT INTO course_offerings (course_id, semester, is_muted)
SELECT course_id, 'Autumn-F26', course_code = 'ST520' FROM courses;
INSERT INTO course_offerings (course_id, semester)
SELECT course_id, 'Winter-E27' FROM courses WHERE course_code IN ('DM556', 'SE507');

INSERT INTO lecturer_courses (user_id, course_id, semester)
SELECT u.user_id, c.course_id, 'Autumn-F26'
FROM users u JOIN courses c ON (u.username, c.course_code) IN
  (('lecturer1','DM803'), ('lecturer1','DM556'), ('lecturer2','SE501'));

INSERT INTO classrooms (room_number, building_name, capacity, projector_count, seat_distribution,
                        video_conferencing, has_whiteboard, has_smartboard, has_blackboard) VALUES
 ('U1',    'Main Building (Odense)', 120, 2, '3 columns', TRUE,  TRUE,  FALSE, FALSE),
 ('U45',   'Main Building (Odense)',  40, 1, '2 columns', FALSE, TRUE,  TRUE,  FALSE),
 ('O100',  'TEK Building',           200, 3, '3 columns', TRUE,  FALSE, TRUE,  TRUE),
 ('Ø18',   'TEK Building',            30, 1, '1 column',  FALSE, TRUE,  FALSE, TRUE);

INSERT INTO lecturer_classrooms (user_id, classroom_id)
SELECT u.user_id, c.classroom_id FROM users u, classrooms c
WHERE u.username = 'lecturer1' AND c.room_number IN ('U1', 'U45');

-- One submitted requirement + one pending change request, so the admin queue is not empty.
INSERT INTO course_requirements (user_id, course_id, semester, preferred_times, classroom_type,
       minimum_capacity, required_equipment, equipment_quantities, room_features,
       preferred_building, seat_columns, special_requirements)
SELECT u.user_id, c.course_id, 'Autumn-F26',
       '[{"day":"Monday","slot":"morning"},{"day":"Wednesday","slot":"morning"},{"day":"Friday","slot":"afternoon"}]',
       'Lecture Hall', 100, '["Projector"]', '{"Projector":2}', '', 'Main Building (Odense)', 3, ''
FROM users u, courses c WHERE u.username = 'lecturer1' AND c.course_code = 'DM803';

INSERT INTO requirement_change_requests (user_id, course_id, semester, request_type, reason, requested_times)
SELECT u.user_id, c.course_id, 'Autumn-F26', 'Classroom change',
       'The room is too small for the expected number of students.', '[]'
FROM users u, courses c WHERE u.username = 'lecturer1' AND c.course_code = 'DM803';

INSERT INTO system_settings (setting_key, setting_value) VALUES ('requirements_deadline', '2026-12-15 23:59');
