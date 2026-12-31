<?php

namespace App\Providers;

use App\Repositories\Contracts\AreaRepositoryInterface;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\EditionPdfSnapshotRepositoryInterface;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\FeatureSettingRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionEquipmentRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\GozaDayCheckinRepositoryInterface;
use App\Repositories\Contracts\GozaIncidentRepositoryInterface;
use App\Repositories\Contracts\GozaMasterRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\LocationScheduleRepositoryInterface;
use App\Repositories\Contracts\LocationTypeRepositoryInterface;
use App\Repositories\Contracts\OrganizationUnitRepositoryInterface;
use App\Repositories\Contracts\PdfReportMetricsRepositoryInterface;
use App\Repositories\Contracts\RentalBreakdownGroupRepositoryInterface;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use App\Repositories\Contracts\SiteBaseMapRepositoryInterface;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use App\Repositories\Contracts\SiteMapConeRepositoryInterface;
use App\Repositories\Contracts\SiteMapLogisticsRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Repositories\Contracts\StaffDayCheckinRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskGroupRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\VendorEvaluationRepositoryInterface;
use App\Repositories\Contracts\VendorRelationRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Repositories\Eloquent\AreaRepository;
use App\Repositories\Eloquent\BoothFacilityMasterRepository;
use App\Repositories\Eloquent\EditionPdfSnapshotRepository;
use App\Repositories\Eloquent\EditionSectionRepository;
use App\Repositories\Eloquent\EquipmentRepository;
use App\Repositories\Eloquent\FeatureSettingRepository;
use App\Repositories\Eloquent\FestivalEditionEquipmentRepository;
use App\Repositories\Eloquent\FestivalEditionRepository;
use App\Repositories\Eloquent\GozaApplicationRepository;
use App\Repositories\Eloquent\GozaDayCheckinRepository;
use App\Repositories\Eloquent\GozaIncidentRepository;
use App\Repositories\Eloquent\GozaMasterRepository;
use App\Repositories\Eloquent\LocationRepository;
use App\Repositories\Eloquent\LocationScheduleRepository;
use App\Repositories\Eloquent\LocationTypeRepository;
use App\Repositories\Eloquent\OrganizationUnitRepository;
use App\Repositories\Eloquent\PdfReportMetricsRepository;
use App\Repositories\Eloquent\RentalBreakdownGroupRepository;
use App\Repositories\Eloquent\RentalOrderRepository;
use App\Repositories\Eloquent\ScheduleRepository;
use App\Repositories\Eloquent\SectionDispatchRepository;
use App\Repositories\Eloquent\SectionRepository;
use App\Repositories\Eloquent\SectionRequestRepository;
use App\Repositories\Eloquent\SiteBaseMapRepository;
use App\Repositories\Eloquent\SiteMapCalloutRepository;
use App\Repositories\Eloquent\SiteMapConeRepository;
use App\Repositories\Eloquent\SiteMapLogisticsRepository;
use App\Repositories\Eloquent\SiteMapPlacementRepository;
use App\Repositories\Eloquent\SiteMapRepository;
use App\Repositories\Eloquent\StaffDayCheckinRepository;
use App\Repositories\Eloquent\StaffRepository;
use App\Repositories\Eloquent\TaskGroupRepository;
use App\Repositories\Eloquent\TaskRepository;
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
        SiteMapConeRepositoryInterface::class => SiteMapConeRepository::class,
        SiteMapLogisticsRepositoryInterface::class => SiteMapLogisticsRepository::class,
        StaffRepositoryInterface::class => StaffRepository::class,
        TimetableRepositoryInterface::class => TimetableRepository::class,
        EditionPdfSnapshotRepositoryInterface::class => EditionPdfSnapshotRepository::class,
        PdfReportMetricsRepositoryInterface::class => PdfReportMetricsRepository::class,
        EditionSectionRepositoryInterface::class => EditionSectionRepository::class,
        StaffDayCheckinRepositoryInterface::class => StaffDayCheckinRepository::class,
        TaskGroupRepositoryInterface::class => TaskGroupRepository::class,
        TaskRepositoryInterface::class => TaskRepository::class,
        FeatureSettingRepositoryInterface::class => FeatureSettingRepository::class,
        SectionRepositoryInterface::class => SectionRepository::class,
        LocationRepositoryInterface::class => LocationRepository::class,
        EquipmentRepositoryInterface::class => EquipmentRepository::class,
        FestivalEditionEquipmentRepositoryInterface::class => FestivalEditionEquipmentRepository::class,
        RentalOrderRepositoryInterface::class => RentalOrderRepository::class,
        RentalBreakdownGroupRepositoryInterface::class => RentalBreakdownGroupRepository::class,
        UserRepositoryInterface::class => UserRepository::class,
        SectionRequestRepositoryInterface::class => SectionRequestRepository::class,
        LocationTypeRepositoryInterface::class => LocationTypeRepository::class,
        LocationScheduleRepositoryInterface::class => LocationScheduleRepository::class,
        SectionDispatchRepositoryInterface::class => SectionDispatchRepository::class,
        OrganizationUnitRepositoryInterface::class => OrganizationUnitRepository::class,
        AreaRepositoryInterface::class => AreaRepository::class,
        BoothFacilityMasterRepositoryInterface::class => BoothFacilityMasterRepository::class,
        VendorRepositoryInterface::class => VendorRepository::class,
        VendorEvaluationRepositoryInterface::class => VendorEvaluationRepository::class,
        VendorRelationRepositoryInterface::class => VendorRelationRepository::class,
        FestivalEditionRepositoryInterface::class => FestivalEditionRepository::class,
        GozaApplicationRepositoryInterface::class => GozaApplicationRepository::class,
        GozaDayCheckinRepositoryInterface::class => GozaDayCheckinRepository::class,
        GozaIncidentRepositoryInterface::class => GozaIncidentRepository::class,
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
