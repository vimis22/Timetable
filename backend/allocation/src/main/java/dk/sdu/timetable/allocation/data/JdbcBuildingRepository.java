package dk.sdu.timetable.allocation.data;

import dk.sdu.timetable.allocation.domain.Building;
import dk.sdu.timetable.allocation.domain.BuildingInfo;
import dk.sdu.timetable.api.data.Database;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.Optional;

/**
 * BuildingRepository with plain SQL.
 */
public final class JdbcBuildingRepository implements BuildingRepository {

    private final Database db;

    public JdbcBuildingRepository(Database db) {
        this.db = db;
    }

    @Override
    public Building createBuilding(BuildingInfo info) {
        int id = db.inTransaction(tx -> tx.insert("INSERT INTO building (name, campus) VALUES (?, ?)", info.name(), info.campus()));
        return new Building(id, info.name(), info.campus());
    }

    @Override
    public Optional<Building> getBuildingById(int buildingId) {
        return db.read(tx -> tx.one("SELECT * FROM building WHERE building_id = ?", JdbcBuildingRepository::map, buildingId));
    }

    @Override
    public List<Building> getAllBuildings() {
        return db.read(tx -> tx.list("SELECT * FROM building ORDER BY name", JdbcBuildingRepository::map));
    }

    @Override
    public void updateBuildingById(int buildingId, BuildingInfo info) {
        db.inTransaction(tx -> tx.update("UPDATE building SET name = ?, campus = ? WHERE building_id = ?",
                info.name(), info.campus(), buildingId));
    }

    @Override
    public void deleteBuildingById(int buildingId) {
        db.inTransaction(tx -> tx.update("DELETE FROM building WHERE building_id = ?", buildingId));
    }

    private static Building map(ResultSet row) throws SQLException {
        return new Building(row.getInt("building_id"), row.getString("name"), row.getString("campus"));
    }
}
