package dk.sdu.timetable.datamanager;

import dk.sdu.timetable.api.data.DataAccessException;
import dk.sdu.timetable.api.data.Database;
import dk.sdu.timetable.api.data.Migrations;
import dk.sdu.timetable.api.data.TxWork;
import java.sql.Connection;
import java.sql.SQLException;
import java.util.List;
import javax.sql.DataSource;

/**
 * Database implementation backed by PostgreSQL.
 * There is one shared instance (and one connection pool) for the whole application.
 */
public final class PostgresDatabase implements Database {

    private static final PostgresDatabase INSTANCE = new PostgresDatabase();

    private DataSource dataSource;

    private PostgresDatabase() {
    }

    /** Called by ServiceLoader, so every module gets the same instance. */
    public static PostgresDatabase provider() {
        return INSTANCE;
    }

    @Override
    public <T> T inTransaction(TxWork<T> work) {
        return run(work, true);
    }

    @Override
    public <T> T read(TxWork<T> work) {
        return run(work, false);
    }

    @Override
    public void migrate(List<Migrations> migrations) {
        new MigrationRunner(this).run(migrations);
    }

    Connection connection() throws SQLException {
        return dataSource().getConnection();
    }

    private <T> T run(TxWork<T> work, boolean transaction) {
        try (Connection connection = connection()) {
            connection.setAutoCommit(!transaction);
            try {
                T result = work.run(new JdbcTx(connection));
                if (transaction) connection.commit();
                return result;
            } catch (Exception e) {
                if (transaction) connection.rollback();
                throw e instanceof RuntimeException runtime ? runtime : new DataAccessException("Database error", e);
            }
        } catch (SQLException e) {
            throw new DataAccessException("Database error: " + e.getMessage(), e);
        }
    }

    private synchronized DataSource dataSource() {
        if (dataSource == null) dataSource = DataSourceFactory.create();
        return dataSource;
    }
}
