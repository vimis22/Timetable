/**
 * PostgreSQL access: connection pool, transactions and migrations.
 */
module dk.sdu.timetable.datamanager {
    requires dk.sdu.timetable.api;
    requires com.zaxxer.hikari;
    requires org.postgresql.jdbc;

    // Enable each line below when its class is implemented (it is abstract until then):
    // provides dk.sdu.timetable.api.data.Database with dk.sdu.timetable.datamanager.PostgresDatabase;
}
