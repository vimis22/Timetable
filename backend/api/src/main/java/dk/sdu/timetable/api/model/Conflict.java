package dk.sdu.timetable.api.model;

/**
 * A scheduling conflict. otherSessionId is set when two sessions collide.
 */
public record Conflict(String type, String message, Integer sessionId, Integer otherSessionId) {
}
