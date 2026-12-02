package dk.sdu.timetable.api.data;

/**
 * Work executed inside a transaction.
 */
public interface TxWork<T> {
    T run(Tx tx) throws Exception;
}
