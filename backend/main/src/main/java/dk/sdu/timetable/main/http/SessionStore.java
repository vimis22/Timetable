package dk.sdu.timetable.main.http;

import java.security.SecureRandom;
import java.util.HexFormat;
import java.util.Map;
import java.util.Optional;
import java.util.concurrent.ConcurrentHashMap;

/**
 * Logged-in sessions, kept in memory. A session id maps to the user id and a CSRF token.
 */
public final class SessionStore {

    public record Session(int userId, String csrfToken) {
    }

    private static final SecureRandom RANDOM = new SecureRandom();
    private final Map<String, Session> sessions = new ConcurrentHashMap<>();

    public String create(int userId) {
        String id = randomToken();
        sessions.put(id, new Session(userId, randomToken()));
        return id;
    }

    public Optional<Session> find(String sessionId) {
        return sessionId == null ? Optional.empty() : Optional.ofNullable(sessions.get(sessionId));
    }

    public void delete(String sessionId) {
        if (sessionId != null) sessions.remove(sessionId);
    }

    private static String randomToken() {
        byte[] bytes = new byte[32];
        RANDOM.nextBytes(bytes);
        return HexFormat.of().formatHex(bytes);
    }
}
