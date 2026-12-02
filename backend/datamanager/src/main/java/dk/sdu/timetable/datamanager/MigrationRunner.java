package dk.sdu.timetable.datamanager;

import dk.sdu.timetable.api.data.DataAccessException;
import dk.sdu.timetable.api.data.Migrations;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;
import java.util.Comparator;
import java.util.HashSet;
import java.util.List;
import java.util.Set;

/**
 * Runs every module's SQL scripts once, in version order (V100 before V200 ...).
 * Applied scripts are remembered in the table schema_migration.
 */
final class MigrationRunner {

    private final PostgresDatabase database;

    MigrationRunner(PostgresDatabase database) {
        this.database = database;
    }

    void run(List<Migrations> migrations) {
        List<Migrations.Script> scripts = migrations.stream()
                .flatMap(m -> m.scripts().stream())
                .sorted(Comparator.comparingInt(MigrationRunner::version))
                .toList();
        try (Connection connection = database.connection()) {
            Set<String> applied = applied(connection);
            for (Migrations.Script script : scripts) {
                if (!applied.contains(script.name())) apply(connection, script);
            }
        } catch (SQLException e) {
            throw new DataAccessException("Migration failed: " + e.getMessage(), e);
        }
    }

    private Set<String> applied(Connection connection) throws SQLException {
        try (Statement statement = connection.createStatement()) {
            statement.execute("CREATE TABLE IF NOT EXISTS schema_migration ("
                    + "name VARCHAR(200) PRIMARY KEY, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
            Set<String> names = new HashSet<>();
            try (ResultSet rows = statement.executeQuery("SELECT name FROM schema_migration")) {
                while (rows.next()) names.add(rows.getString(1));
            }
            return names;
        }
    }

    private void apply(Connection connection, Migrations.Script script) throws SQLException {
        connection.setAutoCommit(false);
        try (Statement statement = connection.createStatement();
             PreparedStatement remember = connection.prepareStatement("INSERT INTO schema_migration (name) VALUES (?)")) {
            statement.execute(script.sql());
            remember.setString(1, script.name());
            remember.executeUpdate();
            connection.commit();
            System.out.println("[migration] applied " + script.name());
        } catch (SQLException e) {
            connection.rollback();
            throw new SQLException(script.name() + ": " + e.getMessage(), e);
        } finally {
            connection.setAutoCommit(true);
        }
    }

    private static int version(Migrations.Script script) {
        String name = script.name();
        return Integer.parseInt(name.substring(1, name.indexOf("__")));
    }
}
