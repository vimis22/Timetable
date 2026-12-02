package dk.sdu.timetable.api.data;

import java.util.List;
import java.util.Optional;

/**
 * One unit of database work (query, update, insert).
 */
public interface Tx {
    <T> List<T> list(String sql, RowMapper<T> mapper, Object... params);
    <T> Optional<T> one(String sql, RowMapper<T> mapper, Object... params);
    int update(String sql, Object... params);
    int insert(String sql, Object... params);   // returns the new id
}
