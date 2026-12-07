<?php

declare(strict_types=1);

namespace App\Core;

use App\Infrastructure\PdoDatabase;
use App\Module\Dashboard\DashboardController;
use App\Module\Municipalities\MunicipalitiesController;
use App\Module\Owners\OwnersController;
use App\Module\Parcels\ParcelsController;
use App\Repository\MunicipalityRepository;
use App\Repository\OwnerRepository;
use App\Repository\ParcelRepository;

final class Container
{
    public readonly PdoDatabase $db;

    public readonly OwnerRepository $owners;
    public readonly ParcelRepository $parcels;
    public readonly MunicipalityRepository $municipalities;

    public function __construct()
    {
        $this->db = new PdoDatabase();
        $this->owners = new OwnerRepository($this->db);
        $this->parcels = new ParcelRepository($this->db);
        $this->municipalities = new MunicipalityRepository($this->db);
    }

    public function dashboardController(): DashboardController
    {
        return new DashboardController($this->db);
    }

    public function ownersController(): OwnersController
    {
        return new OwnersController($this->db, $this->owners, $this->municipalities);
    }

    public function parcelsController(): ParcelsController
    {
        return new ParcelsController($this->db, $this->parcels);
    }

    public function municipalitiesController(): MunicipalitiesController
    {
        return new MunicipalitiesController($this->db, $this->municipalities);
    }
}