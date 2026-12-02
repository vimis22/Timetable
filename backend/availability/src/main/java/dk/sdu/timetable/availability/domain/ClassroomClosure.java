package dk.sdu.timetable.availability.domain;

import java.time.LocalDateTime;

/**
 * A classroom closure on a specific date.
 */
public record ClassroomClosure(int id, int classroomId, LocalDateTime startAt, LocalDateTime endAt, String reason) {
}
