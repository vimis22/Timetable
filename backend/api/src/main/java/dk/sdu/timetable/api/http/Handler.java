package dk.sdu.timetable.api.http;

/**
 * Handles one HTTP request.
 */
public interface Handler {
    Object handle(Request request) throws Exception;
}
