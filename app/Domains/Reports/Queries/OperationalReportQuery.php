<?php

namespace App\Domains\Reports\Queries;

use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Enums\ReservationStatus;
use App\Domains\Deals\Models\Deal;
use App\Domains\Deals\Models\Reservation;
use App\Domains\Owners\Enums\OwnerRequestStatus;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Property;
use App\Domains\Reports\Data\OperationalReportData;
use App\Domains\Reports\Data\ReportDateRangeData;
use App\Domains\Users\Enums\PermissionName;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final class OperationalReportQuery
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, ?ReportDateRangeData $range = null): OperationalReportData
    {
        if (! $actor->can(PermissionName::ReportsViewOperational->value)) {
            throw new AuthorizationException('Operational reports require reports.view_operational permission.');
        }

        $range ??= new ReportDateRangeData;

        $totalProperties = Property::query()->count();
        $availableProperties = Property::query()->where('availability_status', AvailabilityStatus::Available->value)->count();
        $reservedProperties = Property::query()->where('availability_status', AvailabilityStatus::Reserved->value)->count();
        $pendingVerificationProperties = Property::query()->where('availability_status', AvailabilityStatus::PendingVerification->value)->count();
        $verificationDueProperties = Property::query()->needsVerification()->count();
        $publishedListings = Listing::query()->where('publication_status', PublicationStatus::Published->value)->count();
        $activeReservations = Reservation::query()->where('status', ReservationStatus::Active->value)->count();

        $pendingOwnerRequestsQuery = OwnerRequest::query()->where('status', OwnerRequestStatus::Pending->value);
        $range->applyToQuery($pendingOwnerRequestsQuery);

        $openInquiriesQuery = Inquiry::query()->whereIn('status', [
            InquiryStatus::New->value,
            InquiryStatus::Assigned->value,
            InquiryStatus::Contacted->value,
        ]);
        $range->applyToQuery($openInquiriesQuery);

        $scheduledViewingsQuery = Viewing::query()->whereIn('status', [
            ViewingStatus::Scheduled->value,
            ViewingStatus::Confirmed->value,
        ]);
        $range->applyToQuery($scheduledViewingsQuery, 'scheduled_at');

        $completedViewingsQuery = Viewing::query()->where('status', ViewingStatus::Completed->value);
        $range->applyToQuery($completedViewingsQuery, 'scheduled_at');

        $openDealsQuery = Deal::query()->whereIn('pipeline_status', [
            DealStatus::New->value,
            DealStatus::Negotiating->value,
            DealStatus::Agreed->value,
        ]);
        $range->applyToQuery($openDealsQuery);

        $completedDealsQuery = Deal::query()->where('pipeline_status', DealStatus::Completed->value);
        $range->applyToQuery($completedDealsQuery, 'completed_at');

        $lostDealsQuery = Deal::query()->where('pipeline_status', DealStatus::Lost->value);
        $range->applyToQuery($lostDealsQuery, 'lost_at');

        return new OperationalReportData(
            totalProperties: $totalProperties,
            availableProperties: $availableProperties,
            reservedProperties: $reservedProperties,
            pendingVerificationProperties: $pendingVerificationProperties,
            verificationDueProperties: $verificationDueProperties,
            publishedListings: $publishedListings,
            pendingOwnerRequests: $pendingOwnerRequestsQuery->count(),
            openInquiries: $openInquiriesQuery->count(),
            scheduledViewings: $scheduledViewingsQuery->count(),
            completedViewings: $completedViewingsQuery->count(),
            activeReservations: $activeReservations,
            openDeals: $openDealsQuery->count(),
            completedDeals: $completedDealsQuery->count(),
            lostDeals: $lostDealsQuery->count(),
        );
    }
}
