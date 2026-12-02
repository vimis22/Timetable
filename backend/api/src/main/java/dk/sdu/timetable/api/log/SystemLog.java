package dk.sdu.timetable.api.log;

import dk.sdu.timetable.api.security.CurrentUser;

/**
 * Application, error and audit logging. Implemented by systemlog.
 */
public interface SystemLog {
    void info(String source, String message);
    void warn(String source, String message);
    void error(String source, String message, Throwable error);
    void audit(CurrentUser actor, String action, String entityType, int entityId, String details);
}
