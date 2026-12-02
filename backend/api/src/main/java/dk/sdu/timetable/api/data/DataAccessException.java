package dk.sdu.timetable.api.data;

/**
 * Unchecked wrapper for database errors.
 */
public class DataAccessException extends RuntimeException {

    public DataAccessException(String message, Throwable cause) {
        super(message, cause);
    }
}
