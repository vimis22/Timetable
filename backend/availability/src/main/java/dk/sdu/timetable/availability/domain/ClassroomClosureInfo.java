package dk.sdu.timetable.availability.domain;

import java.time.LocalDateTime;

/**
 * Input for closing a classroom.
 */
public record ClassroomClosureInfo(int classroomId, LocalDateTime startAt, LocalDateTime endAt, String reason) {
}
