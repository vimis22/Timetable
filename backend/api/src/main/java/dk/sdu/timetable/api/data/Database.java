package dk.sdu.timetable.api.data;

/**
 * Runs database work, optionally in a transaction. Implemented by datamanager.
 */
public interface Database {
    <T> T inTransaction(TxWork<T> work);
    <T> T read(TxWork<T> work);
}
