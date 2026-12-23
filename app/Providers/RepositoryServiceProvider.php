<?php

namespace App\Providers;

use App\Repositories\Contracts\AreaRepositoryInterface;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\ConeMapRepositoryInterface;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\EditionTaskGroupStaffRepositoryInterface;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\FeatureSettingRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionEquipmentRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\GozaDayCheckinRepositoryInterface;
use App\Repositories\Contracts\GozaMasterRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\LocationScheduleRepositoryInterface;
use App\Repositories\Contracts\LocationTypeRepositoryInterface;
use App\Repositories\Contracts\LogisticsOperationRepositoryInterface;
use App\Repositories\Contracts\OrganizationUnitRepositoryInterface;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use App\Repositories\Contracts\SiteBaseMapRepositoryInterface;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use App\Repositories\Contracts\SiteMapLogisticsRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskGroupRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\TimetableCloneRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\VendorEvaluationRepositoryInterface;
use App\Repositories\Contracts\VendorRelationRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Repositories\Eloquent\AreaRepository;
use App\Repositories\Eloquent\BoothFacilityMasterRepository;
use App\Repositories\Eloquent\ConeMapRepository;
use App\Repositories\Eloquent\EditionSectionRepository;
use App\Repositories\Eloquent\EditionTaskGroupStaffRepository;
use App\Repositories\Eloquent\EquipmentRepository;
use App\Repositories\Eloquent\FeatureSettingRepository;
use App\Repositories\Eloquent\FestivalEditionEquipmentRepository;
use App\Repositories\Eloquent\FestivalEditionRepository;
use App\Repositories\Eloquent\GozaApplicationRepository;
use App\Repositories\Eloquent\GozaDayCheckinRepository;
use App\Repositories\Eloquent\GozaMasterRepository;
use App\Repositories\Eloquent\LocationRepository;
use App\Repositories\Eloquent\LocationScheduleRepository;
use App\Repositories\Eloquent\LocationTypeRepository;
use App\Repositories\Eloquent\LogisticsOperationRepository;
use App\Repositories\Eloquent\OrganizationUnitRepository;
use App\Repositories\Eloquent\RentalOrderRepository;
use App\Repositories\Eloquent\ScheduleRepository;
use App\Repositories\Eloquent\SectionDispatchRepository;
use App\Repositories\Eloquent\SectionRepository;
use App\Repositories\Eloquent\SectionRequestRepository;
use App\Repositories\Eloquent\SiteBaseMapRepository;
use App\Repositories\Eloquent\SiteMapCalloutRepository;
use App\Repositories\Eloquent\SiteMapLogisticsRepository;
use App\Repositories\Eloquent\SiteMapPlacementRepository;
use App\Repositories\Eloquent\SiteMapRepository;
use App\Repositories\Eloquent\StaffRepository;
use App\Repositories\Eloquent\TaskGroupRepository;
use App\Repositories\Eloquent\TaskRepository;
use App\Repositories\Eloquent\TimetableCloneRepository;
use App\Repositories\Eloquent\TimetableRepository;
use App\Repositories\Eloquent\UserRepository;
use App\Repositories\Eloquent\VendorEvaluationRepository;
use App\Repositories\Eloquent\VendorRelationRepository;
use App\Repositories\Eloquent\VendorRepository;
use App\Repositories\Eloquent\VisitorMapRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * リポジトリ Contract と Eloquent 実装の対応表
     *
     * @var array<class-string, class-string>
     */
    private const array BINDINGS = [
        ScheduleRepositoryInterface::class => ScheduleRepository::class,
        SiteBaseMapRepositoryInterface::class => SiteBaseMapRepository::class,
        SiteMapCalloutRepositoryInterface::class => SiteMapCalloutRepository::class,
        SiteMapRepositoryInterface::class => SiteMapRepository::class,
        SiteMapPlacementRepositoryInterface::class => SiteMapPlacementRepository::class,
        ConeMapRepositoryInterface::class => ConeMapRepository::class,
        SiteMapLogisticsRepositoryInterface::class => SiteMapLogisticsRepository::class,
        StaffRepositoryInterface::class => StaffRepository::class,
        TimetableRepositoryInterface::class => TimetableRepository::class,
        EditionSectionRepositoryInterface::class => EditionSectionRepository::class,
        EditionTaskGroupStaffRepositoryInterface::class => EditionTaskGroupStaffRepository::class,
        TaskGroupRepositoryInterface::class => TaskGroupRepository::class,
        TaskRepositoryInterface::class => TaskRepository::class,
        FeatureSettingRepositoryInterface::class => FeatureSettingRepository::class,
        SectionRepositoryInterface::class => SectionRepository::class,
        LocationRepositoryInterface::class => LocationRepository::class,
        EquipmentRepositoryInterface::class => EquipmentRepository::class,
        FestivalEditionEquipmentRepositoryInterface::class => FestivalEditionEquipmentRepository::class,
        LogisticsOperationRepositoryInterface::class => LogisticsOperationRepository::class,
        RentalOrderRepositoryInterface::class => RentalOrderRepository::class,
        UserRepositoryInterface::class => UserRepository::class,
        SectionRequestRepositoryInterface::class => SectionRequestRepository::class,
        LocationTypeRepositoryInterface::class => LocationTypeRepository::class,
        LocationScheduleRepositoryInterface::class => LocationScheduleRepository::class,
        SectionDispatchRepositoryInterface::class => SectionDispatchRepository::class,
        OrganizationUnitRepositoryInterface::class => OrganizationUnitRepository::class,
        TimetableCloneRepositoryInterface::class => TimetableCloneRepository::class,
        AreaRepositoryInterface::class => AreaRepository::class,
        BoothFacilityMasterRepositoryInterface::class => BoothFacilityMasterRepository::class,
        VendorRepositoryInterface::class => VendorRepository::class,
        VendorEvaluationRepositoryInterface::class => VendorEvaluationRepository::class,
        VendorRelationRepositoryInterface::class => VendorRelationRepository::class,
        FestivalEditionRepositoryInterface::class => FestivalEditionRepository::class,
        GozaApplicationRepositoryInterface::class => GozaApplicationRepository::class,
        GozaDayCheckinRepositoryInterface::class => GozaDayCheckinRepository::class,
        GozaMasterRepositoryInterface::class => GozaMasterRepository::class,
        VisitorMapRepositoryInterface::class => VisitorMapRepository::class,
    ];

    /**
     * リポジトリバインディングの登録
     */
    public function register(): void
    {
        foreach (self::BINDINGS as $contract => $implementation) {
            $this->app->bind($contract, $implementation);
        }
    }
}
