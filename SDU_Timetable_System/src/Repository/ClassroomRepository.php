<?php

namespace App\Repository;

/**
 * Classrooms and buildings (classrooms).
 */
class ClassroomRepository extends Repository
{
    /**
     * Distinct non-empty building names, alphabetically.
     *
     * @return string[]
     */
    public function buildingNames(): array
    {
        return $this->fetchColumn("
            SELECT DISTINCT building_name
            FROM classrooms
            WHERE building_name IS NOT NULL
              AND trim(building_name) <> ''
            ORDER BY building_name
        ");
    }

    /**
     * Active classrooms ordered by building and room.
     */
    public function allActive(): array
    {
        return $this->fetchAll("SELECT classroom_id, room_number, building_name, campus, capacity
                         FROM classrooms
                         WHERE is_active = TRUE
                         ORDER BY building_name, room_number");
    }

    /**
     * Full rows of all active classrooms (used for requirement matching).
     */
    public function allActiveWithInventory(): array
    {
        return $this->fetchAll("SELECT * FROM public.classrooms WHERE is_active=TRUE ORDER BY building_name,room_number");
    }

    /**
     * Full row of an active classroom, or null.
     */
    public function findActive(int $classroomId): ?array
    {
        return $this->fetchOne("SELECT * FROM public.classrooms WHERE classroom_id=? AND is_active=TRUE", [$classroomId]);
    }
}
