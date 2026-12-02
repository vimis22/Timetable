/**
 * PostgreSQL access: connection pool, transactions and migrations.
 */
module dk.sdu.timetable.datamanager {
    requires dk.sdu.timetable.api;
    requires com.zaxxer.hikari;
    requires org.postgresql.jdbc;

    provides dk.sdu.timetable.api.data.Database with dk.sdu.timetable.datamanager.PostgresDatabase;
}
