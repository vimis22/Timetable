package dk.sdu.timetable.api.model;

import java.time.LocalDateTime;

/**
 * A classroom closure on a specific date, shared between modules.
 */
public record ClassroomClosureRef(int id, int classroomId, LocalDateTime startAt, LocalDateTime endAt, String reason) {
}
