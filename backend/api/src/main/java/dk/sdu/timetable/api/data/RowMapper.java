package dk.sdu.timetable.api.data;

import java.sql.ResultSet;
import java.sql.SQLException;

/**
 * Maps one result row to an object.
 */
public interface RowMapper<T> {
    T map(ResultSet row) throws SQLException;
}
