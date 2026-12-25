<?php

namespace App\Services\SiteMap;

use App\Enums\SiteMapType;
use App\Services\SiteMap\Contracts\SiteMapTypeHandlerInterface;
use App\Services\SiteMap\Handlers\BoothFacilityMapHandler;
use App\Services\SiteMap\Handlers\LogisticsRouteMapHandler;
use App\Services\SiteMap\Handlers\SiteMapConeHandler;
use InvalidArgumentException;

class SiteMapTypeRegistry
{
    /**
     * @var array<string, SiteMapTypeHandlerInterface>
     */
    private array $handlers = [];

    public function __construct(
        BoothFacilityMapHandler $boothFacilityHandler,
        SiteMapConeHandler $coneHandler,
        LogisticsRouteMapHandler $logisticsRouteHandler,
    ) {
        $this->register($boothFacilityHandler);
        $this->register($coneHandler);
        $this->register($logisticsRouteHandler);
    }

    public function register(SiteMapTypeHandlerInterface $handler): void
    {
        $this->handlers[$handler->type()->value] = $handler;
    }

    public function resolve(SiteMapType|string $type): SiteMapTypeHandlerInterface
    {
        $key = $type instanceof SiteMapType ? $type->value : $type;
        if (! isset($this->handlers[$key])) {
            throw new InvalidArgumentException("Unsupported site map type: {$key}");
        }

        return $this->handlers[$key];
    }
}
