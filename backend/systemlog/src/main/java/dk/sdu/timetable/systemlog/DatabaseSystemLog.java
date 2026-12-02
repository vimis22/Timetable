package dk.sdu.timetable.systemlog;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.log.SystemLog;
import dk.sdu.timetable.api.security.CurrentUser;
import dk.sdu.timetable.systemlog.data.JdbcLogEntryRepository;
import dk.sdu.timetable.systemlog.domain.LogEntryInfo;
import java.time.LocalTime;
import java.time.format.DateTimeFormatter;
import java.util.ServiceLoader;

/**
 * SystemLog that writes messages to the console and audit entries to the database.
 */
public final class DatabaseSystemLog implements SystemLog {

    private static final DateTimeFormatter TIME = DateTimeFormatter.ofPattern("HH:mm:ss");

    @Override
    public void info(String source, String message) {
        print("INFO ", source, message);
    }

    @Override
    public void warn(String source, String message) {
        print("WARN ", source, message);
    }

    @Override
    public void error(String source, String message, Throwable error) {
        print("ERROR", source, message);
        if (error != null) error.printStackTrace();
    }

    @Override
    public void audit(CurrentUser actor, String action, String entityType, int entityId, String details) {
        Database db = ServiceLoader.load(Database.class).findFirst()
                .orElseThrow(() -> new IllegalStateException("No Database module installed"));
        new JdbcLogEntryRepository(db).createLogEntry(
                new LogEntryInfo(actor == null ? null : actor.id(), action, entityType, entityId, details));
    }

    private static void print(String level, String source, String message) {
        System.out.printf("%s %s [%s] %s%n", LocalTime.now().format(TIME), level, source, message);
    }
}
