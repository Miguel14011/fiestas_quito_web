<?php

namespace App\Services\Core;

/**
 * Historial de asistencia y de gusto de un usuario, agrupado por categoría.
 * Objeto de valor usado por el RecommendationEngine.
 */
final class UserHistory
{
    public readonly int $totalCheckins;

    /**
     * @param  array<int,int>  $checkinsByCategory  category_id => check-ins
     * @param  array<int,float>  $avgRatingByCategory  category_id => calificación promedio (1–5)
     */
    public function __construct(
        public readonly array $checkinsByCategory = [],
        public readonly array $avgRatingByCategory = [],
    ) {
        $this->totalCheckins = array_sum($checkinsByCategory);
    }

    public function checkinsInCategory(int $categoryId): int
    {
        return $this->checkinsByCategory[$categoryId] ?? 0;
    }

    public function averageRatingInCategory(int $categoryId): ?float
    {
        return $this->avgRatingByCategory[$categoryId] ?? null;
    }
}
