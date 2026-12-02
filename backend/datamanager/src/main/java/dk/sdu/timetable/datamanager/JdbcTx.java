package dk.sdu.timetable.datamanager;

import dk.sdu.timetable.api.data.DataAccessException;
import dk.sdu.timetable.api.data.RowMapper;
import dk.sdu.timetable.api.data.Tx;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;
import java.util.ArrayList;
import java.util.List;
import java.util.Optional;

/**
 * Tx implementation over one JDBC connection. Parameters are bound in order to the ? placeholders.
 */
final class JdbcTx implements Tx {

    private final Connection connection;

    JdbcTx(Connection connection) {
        this.connection = connection;
    }

    @Override
    public <T> List<T> list(String sql, RowMapper<T> mapper, Object... params) {
        try (PreparedStatement statement = prepare(sql, false, params); ResultSet rows = statement.executeQuery()) {
            List<T> result = new ArrayList<>();
            while (rows.next()) result.add(mapper.map(rows));
            return result;
        } catch (SQLException e) {
            throw error(sql, e);
        }
    }

    @Override
    public <T> Optional<T> one(String sql, RowMapper<T> mapper, Object... params) {
        return list(sql, mapper, params).stream().findFirst();
    }

    @Override
    public int update(String sql, Object... params) {
        try (PreparedStatement statement = prepare(sql, false, params)) {
            return statement.executeUpdate();
        } catch (SQLException e) {
            throw error(sql, e);
        }
    }

    @Override
    public int insert(String sql, Object... params) {
        try (PreparedStatement statement = prepare(sql, true, params)) {
            statement.executeUpdate();
            try (ResultSet keys = statement.getGeneratedKeys()) {
                return keys.next() ? keys.getInt(1) : 0;   // the id is the first column of every table
            }
        } catch (SQLException e) {
            throw error(sql, e);
        }
    }

    private PreparedStatement prepare(String sql, boolean returnKeys, Object... params) throws SQLException {
        PreparedStatement statement = returnKeys
                ? connection.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS)
                : connection.prepareStatement(sql);
        for (int i = 0; i < params.length; i++) {
            Object value = params[i] instanceof Enum<?> e ? e.name() : params[i];
            statement.setObject(i + 1, value);
        }
        return statement;
    }

    private static DataAccessException error(String sql, SQLException e) {
        return new DataAccessException(e.getMessage() + " [SQL: " + sql + "]", e);
    }
}
