package dk.sdu.timetable.api.http;

/**
 * Registers HTTP routes for a feature, scoped to /api/{feature-id}.
 */
public interface Router {
    void get(String path, Access access, Handler handler);
    void post(String path, Access access, Handler handler);
    void put(String path, Access access, Handler handler);
    void delete(String path, Access access, Handler handler);
}
