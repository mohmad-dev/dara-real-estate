<?php

namespace App\Domains\Owners\Enums;

enum OwnerRequestType: string
{
    case NewSubmission = 'new_submission';
    case PriceChange = 'price_change';
    case ReportSold = 'report_sold';
    case ReportRented = 'report_rented';
    case UpdateDetails = 'update_details';
    case RemoveListing = 'remove_listing';

    public function label(): string
    {
        return __('owners.enums.owner_request_type.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
