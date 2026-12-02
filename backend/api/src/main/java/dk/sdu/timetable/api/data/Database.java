package dk.sdu.timetable.api.data;

import java.util.List;

/**
 * Runs database work, optionally in a transaction. Implemented by datamanager.
 */
public interface Database {
    <T> T inTransaction(TxWork<T> work);
    <T> T read(TxWork<T> work);
    void migrate(List<Migrations> migrations);   // runs scripts that have not run yet
}
