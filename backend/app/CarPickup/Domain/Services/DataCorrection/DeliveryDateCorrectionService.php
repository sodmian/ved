<?php

namespace App\CarPickup\Domain\Services\DataCorrection;

use App\CarPickup\Application\Models\ViewCarpickup;
use App\Order\Application\Models\Specs;

/**
 * Автоматизировано ставит статус "Доставлено" и ДПередачГр
 * Условия:
 * 1. у всех маршрутов проставлена дата прибытия
 * 2. все маршруты в статусе "Прибыл".
 */
class DeliveryDateCorrectionService
{
    public function execute(int $routeId): void
    {
        $specId = ViewCarpickup::find($routeId)->spec_id ?? null;

        if (null != $specId) {
            $routes = ViewCarpickup::where('spec_id', $specId)->get();

            $allArrived = $routes->every(
                fn ($route) => null != $route->route_arrive_date && 5 == $route->route_status_id
            );

            if ($allArrived) {
                // максимальную из этих дат указываем в спецификации в дату передачи груза
                $maxDate = $routes->max('route_arrive_date');

                Specs::where('f_id', $specId)->update([
                    'f_dttoclnt' => $maxDate,
                    'f_status' => 16, // Спец. Доставлено
                ]);
            }
        }
    }
}
