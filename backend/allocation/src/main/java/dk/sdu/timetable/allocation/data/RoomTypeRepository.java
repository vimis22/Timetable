package dk.sdu.timetable.allocation.data;

import java.util.List;
import java.util.Set;
import dk.sdu.timetable.allocation.domain.RoomType;
import dk.sdu.timetable.allocation.domain.RoomTypeInfo;

/**
 * SQL for room_type and suitable_room.
 */
public interface RoomTypeRepository {
    RoomType createRoomType(RoomTypeInfo info);
    List<RoomType> getAllRoomTypes();
    boolean existsSuitableRoomByRoomTypeIdAndCourseTypeId(int roomTypeId, int courseTypeId);
    void updateSuitableRoomByCourseTypeId(int courseTypeId, Set<Integer> roomTypeIds);
    void deleteRoomTypeById(int roomTypeId);
}
