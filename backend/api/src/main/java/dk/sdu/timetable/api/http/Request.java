package dk.sdu.timetable.api.http;

import java.util.Optional;
import dk.sdu.timetable.api.security.CurrentUser;

/**
 * Read access to an incoming HTTP request.
 */
public interface Request {
    String pathParam(String name);
    Optional<String> query(String name);
    <T> T body(Class<T> type);
    CurrentUser user();
    Optional<CurrentUser> userIfPresent();
}
