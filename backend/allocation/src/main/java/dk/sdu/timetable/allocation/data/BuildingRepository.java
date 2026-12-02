package dk.sdu.timetable.allocation.data;

import java.util.List;
import java.util.Optional;
import dk.sdu.timetable.allocation.domain.Building;
import dk.sdu.timetable.allocation.domain.BuildingInfo;

/**
 * SQL for building.
 */
public interface BuildingRepository {
    Building createBuilding(BuildingInfo info);
    Optional<Building> getBuildingById(int buildingId);
    List<Building> getAllBuildings();
    void updateBuildingById(int buildingId, BuildingInfo info);
    void deleteBuildingById(int buildingId);
}
