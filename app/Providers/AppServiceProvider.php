<?php

namespace App\Providers;

use App\Domains\Customers\Events\InquiryReceived;
use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Customers\Policies\CustomerPolicy;
use App\Domains\Customers\Policies\InquiryPolicy;
use App\Domains\Deals\Events\DealCompleted;
use App\Domains\Deals\Events\DealCreated;
use App\Domains\Deals\Models\Deal;
use App\Domains\Deals\Models\Reservation;
use App\Domains\Deals\Policies\DealPolicy;
use App\Domains\Deals\Policies\ReservationPolicy;
use App\Domains\Finance\Actions\GenerateDealCommissionLedgerEntriesAction;
use App\Domains\Finance\Models\LedgerEntry;
use App\Domains\Finance\Policies\LedgerEntryPolicy;
use App\Domains\Notifications\Listeners\NotifyOnBuyerListingMatch;
use App\Domains\Notifications\Listeners\NotifyOnDealCreated;
use App\Domains\Notifications\Listeners\NotifyOnInquiryReceived;
use App\Domains\Notifications\Listeners\NotifyOnListingPriceUpdated;
use App\Domains\Notifications\Listeners\NotifyOnOwnerRequestSubmitted;
use App\Domains\Notifications\Listeners\NotifyOnViewingScheduled;
use App\Domains\Owners\Events\OwnerRequestSubmitted;
use App\Domains\Owners\Models\CommissionAgreement;
use App\Domains\Owners\Models\ExternalBroker;
use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Owners\Policies\CommissionAgreementPolicy;
use App\Domains\Owners\Policies\ExternalBrokerPolicy;
use App\Domains\Owners\Policies\OwnerPolicy;
use App\Domains\Owners\Policies\OwnerRequestPolicy;
use App\Domains\Properties\Events\ListingPriceUpdated;
use App\Domains\Properties\Events\ListingPublished;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Project;
use App\Domains\Properties\Models\Property;
use App\Domains\Properties\Policies\ListingPolicy;
use App\Domains\Properties\Policies\ProjectPolicy;
use App\Domains\Properties\Policies\PropertyPolicy;
use App\Domains\Reports\Models\AgentTarget;
use App\Domains\Reports\Policies\AgentTargetPolicy;
use App\Domains\Users\Policies\UserPolicy;
use App\Domains\Viewings\Events\ViewingScheduled;
use App\Domains\Viewings\Models\Viewing;
use App\Domains\Viewings\Policies\ViewingPolicy;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Property::class, PropertyPolicy::class);
        Gate::policy(Listing::class, ListingPolicy::class);
        Gate::policy(Owner::class, OwnerPolicy::class);
        Gate::policy(ExternalBroker::class, ExternalBrokerPolicy::class);
        Gate::policy(CommissionAgreement::class, CommissionAgreementPolicy::class);
        Gate::policy(OwnerRequest::class, OwnerRequestPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Inquiry::class, InquiryPolicy::class);
        Gate::policy(Viewing::class, ViewingPolicy::class);
        Gate::policy(Deal::class, DealPolicy::class);
        Gate::policy(Reservation::class, ReservationPolicy::class);
        Gate::policy(LedgerEntry::class, LedgerEntryPolicy::class);
        Gate::policy(AgentTarget::class, AgentTargetPolicy::class);

        Event::listen(DealCompleted::class, function (DealCompleted $event): void {
            $deal = Deal::query()->find($event->dealId);
            if ($deal !== null) {
                app(GenerateDealCommissionLedgerEntriesAction::class)->execute($deal);
            }
        });

        Event::listen(InquiryReceived::class, NotifyOnInquiryReceived::class);
        Event::listen(ViewingScheduled::class, NotifyOnViewingScheduled::class);
        Event::listen(DealCreated::class, NotifyOnDealCreated::class);
        Event::listen(ListingPriceUpdated::class, NotifyOnListingPriceUpdated::class);
        Event::listen(ListingPriceUpdated::class, [NotifyOnBuyerListingMatch::class, 'handleListingPriceUpdated']);
        Event::listen(ListingPublished::class, [NotifyOnBuyerListingMatch::class, 'handleListingPublished']);
        Event::listen(OwnerRequestSubmitted::class, NotifyOnOwnerRequestSubmitted::class);
    }
}
