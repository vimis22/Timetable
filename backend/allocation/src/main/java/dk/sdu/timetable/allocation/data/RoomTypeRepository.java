package dk.sdu.timetable.allocation.data;

import dk.sdu.timetable.allocation.domain.RoomType;
import dk.sdu.timetable.allocation.domain.RoomTypeInfo;
import java.util.List;
import java.util.Set;

/**
 * SQL for room_type and suitable_room.
 */
public interface RoomTypeRepository {
    RoomType createRoomType(RoomTypeInfo info);
    List<RoomType> getAllRoomTypes();
    List<RoomType> getSuitableRoomByCourseTypeId(int courseTypeId);
    boolean existsSuitableRoomByRoomTypeIdAndCourseTypeId(int roomTypeId, int courseTypeId);
    void updateSuitableRoomByCourseTypeId(int courseTypeId, Set<Integer> roomTypeIds);
    void deleteRoomTypeById(int roomTypeId);
}
