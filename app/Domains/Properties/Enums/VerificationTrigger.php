<?php

namespace App\Domains\Properties\Enums;

enum VerificationTrigger: string
{
    case InitialReview = 'initial_review';
    case Scheduled30Day = 'scheduled_30_day';
    case PostReservationRelease = 'post_reservation_release';
    case ManualCheck = 'manual_check';
    case OwnerRequest = 'owner_request';

    public function label(): string
    {
        return __('properties.enums.verification_trigger.'.$this->value);
    }
}
