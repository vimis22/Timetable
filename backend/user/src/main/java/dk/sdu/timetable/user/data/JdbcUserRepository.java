package dk.sdu.timetable.user.data;

import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.security.Role;
import dk.sdu.timetable.user.domain.User;
import dk.sdu.timetable.user.domain.UserInfo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.Optional;

/**
 * UserRepository with plain SQL. The role is the subtype table the user is in.
 */
public final class JdbcUserRepository implements UserRepository {

    private static final String SELECT = """
            SELECT * FROM (
                SELECT u.*, CASE WHEN a.user_id IS NOT NULL THEN 'ADMIN'
                                 WHEN p.user_id IS NOT NULL THEN 'PLANNER'
                                 WHEN t.user_id IS NOT NULL THEN 'TEACHER' END AS role
                FROM app_user u
                LEFT JOIN admin a ON a.user_id = u.user_id
                LEFT JOIN planner p ON p.user_id = u.user_id
                LEFT JOIN teacher t ON t.user_id = u.user_id
            ) users
            """;

    private final Database db;

    public JdbcUserRepository(Database db) {
        this.db = db;
    }

    @Override
    public User createUser(UserInfo info, String passwordHash) {
        int id = db.inTransaction(tx -> tx.insert(
                "INSERT INTO app_user (username, password_hash, first_name, middle_name, last_name, email, work_phone) "
                        + "VALUES (?, ?, ?, ?, ?, ?, ?)",
                info.username(), passwordHash, info.firstName(), info.middleName(), info.lastName(),
                info.email(), info.workPhone()));
        return getUserById(id).orElseThrow();
    }

    @Override
    public Optional<User> getUserById(int userId) {
        return db.read(tx -> tx.one(SELECT + "WHERE user_id = ?", JdbcUserRepository::map, userId));
    }

    @Override
    public Optional<User> getUserByUsername(String username) {
        return db.read(tx -> tx.one(SELECT + "WHERE username = ?", JdbcUserRepository::map, username));
    }

    @Override
    public List<User> getUserByRole(Role role) {
        return db.read(tx -> tx.list(SELECT + "WHERE role = ? ORDER BY first_name, last_name",
                JdbcUserRepository::map, role));
    }

    @Override
    public void updateUserById(int userId, UserInfo info) {
        db.inTransaction(tx -> tx.update(
                "UPDATE app_user SET username = ?, first_name = ?, middle_name = ?, last_name = ?, email = ?, work_phone = ? "
                        + "WHERE user_id = ?",
                info.username(), info.firstName(), info.middleName(), info.lastName(), info.email(),
                info.workPhone(), userId));
    }

    @Override
    public void updateUserPasswordHashById(int userId, String passwordHash) {
        db.inTransaction(tx -> tx.update("UPDATE app_user SET password_hash = ? WHERE user_id = ?", passwordHash, userId));
    }

    @Override
    public void updateUserIsActiveById(int userId, boolean isActive) {
        db.inTransaction(tx -> tx.update("UPDATE app_user SET is_active = ? WHERE user_id = ?", isActive, userId));
    }

    @Override
    public void updateUserRoleById(int userId, Role role) {
        db.inTransaction(tx -> {
            tx.update("DELETE FROM admin WHERE user_id = ?", userId);
            tx.update("DELETE FROM planner WHERE user_id = ?", userId);
            tx.update("DELETE FROM teacher WHERE user_id = ?", userId);
            return tx.update("INSERT INTO " + role.name().toLowerCase() + " (user_id) VALUES (?)", userId);
        });
    }

    private static User map(ResultSet row) throws SQLException {
        String role = row.getString("role");
        return new User(row.getInt("user_id"), row.getString("username"), row.getString("password_hash"),
                row.getString("first_name"), row.getString("middle_name"), row.getString("last_name"),
                row.getString("email"), row.getString("work_phone"), row.getBoolean("is_active"),
                role == null ? null : Role.valueOf(role));
    }
}
