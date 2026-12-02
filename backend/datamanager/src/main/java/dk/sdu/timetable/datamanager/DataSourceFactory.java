package dk.sdu.timetable.datamanager;

import com.zaxxer.hikari.HikariConfig;
import com.zaxxer.hikari.HikariDataSource;
import javax.sql.DataSource;

/**
 * Creates the connection pool. Settings come from environment variables:
 * DB_URL, DB_USER and DB_PASSWORD.
 */
final class DataSourceFactory {

    private DataSourceFactory() {
    }

    static DataSource create() {
        HikariConfig config = new HikariConfig();
        config.setJdbcUrl(env("DB_URL", "jdbc:postgresql://localhost:5433/timetable"));
        config.setUsername(env("DB_USER", "postgres"));
        config.setPassword(env("DB_PASSWORD", ""));
        config.setMaximumPoolSize(10);
        return new HikariDataSource(config);
    }

    private static String env(String name, String fallback) {
        String value = System.getenv(name);
        return value == null || value.isBlank() ? fallback : value;
    }
}
