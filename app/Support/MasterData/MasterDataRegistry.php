<?php

namespace App\Support\MasterData;

use App\Support\MasterData\Resources\AssetCategoryResource;
use App\Support\MasterData\Resources\AssetSubcategoryResource;
use App\Support\MasterData\Resources\BmdCodeResource;
use App\Support\MasterData\Resources\BrandResource;
use App\Support\MasterData\Resources\BuildingResource;
use App\Support\MasterData\Resources\ChecklistTemplateResource;
use App\Support\MasterData\Resources\FloorResource;
use App\Support\MasterData\Resources\FundingSourceResource;
use App\Support\MasterData\Resources\ReasonTemplateResource;
use App\Support\MasterData\Resources\RoomResource;
use App\Support\MasterData\Resources\UnitResource;
use App\Support\MasterData\Resources\VendorResource;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MasterDataRegistry
{
    /**
     * Master data types in menu order.
     *
     * @return list<class-string<MasterResource>>
     */
    public static function resourceClasses(): array
    {
        return [
            BuildingResource::class,
            FloorResource::class,
            UnitResource::class,
            RoomResource::class,
            AssetCategoryResource::class,
            AssetSubcategoryResource::class,
            BmdCodeResource::class,
            BrandResource::class,
            VendorResource::class,
            FundingSourceResource::class,
            ReasonTemplateResource::class,
            ChecklistTemplateResource::class,
        ];
    }

    /**
     * @return list<MasterResource>
     */
    public static function all(): array
    {
        return array_map(fn (string $class) => app($class), self::resourceClasses());
    }

    public static function find(string $key): MasterResource
    {
        foreach (self::all() as $resource) {
            if ($resource->key() === $key) {
                return $resource;
            }
        }

        throw new NotFoundHttpException("Master data [{$key}] tidak ditemukan.");
    }
}
