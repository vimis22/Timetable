-- Extra classroom equipment that lecturers can request and rooms are matched against.
-- (Projector, whiteboard, smartboard, blackboard and video conferencing already exist.)
-- All new columns start as FALSE; the planner ticks what each room has under
-- All Classrooms -> click a room -> Classroom equipment. Safe to run more than once.
ALTER TABLE classrooms ADD COLUMN IF NOT EXISTS has_microphone           BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE classrooms ADD COLUMN IF NOT EXISTS has_document_camera      BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE classrooms ADD COLUMN IF NOT EXISTS has_lecture_recording    BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE classrooms ADD COLUMN IF NOT EXISTS has_windows              BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE classrooms ADD COLUMN IF NOT EXISTS is_wheelchair_accessible BOOLEAN NOT NULL DEFAULT FALSE;
