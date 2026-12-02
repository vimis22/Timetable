package dk.sdu.timetable.scheduling.domain;

import java.time.LocalDateTime;

/**
 * New time and classroom for one session, with the reason.
 */
public record SessionMoveInfo(LocalDateTime startAt, LocalDateTime endAt, int classroomId, String reason) {
}
