package dk.sdu.timetable.api.model;

import java.time.LocalDateTime;

/**
 * A session that is about to be created or moved. sessionId is null for a new session.
 */
public record SessionCandidate(Integer sessionId, int courseOfferingId, int courseTypeId, int classroomId,
                               int teacherId, LocalDateTime startAt, LocalDateTime endAt) {
}
