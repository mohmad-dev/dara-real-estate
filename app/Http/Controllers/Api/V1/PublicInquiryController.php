<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Customers\Actions\CreateInquiryAction;
use App\Domains\Customers\Data\CreateInquiryData;
use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\InquiryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreatePublicInquiryApiRequest;
use App\Support\PublicFormRateLimiter;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class PublicInquiryController extends Controller
{
    public function store(CreatePublicInquiryApiRequest $request, CreateInquiryAction $action): JsonResponse
    {
        if (! PublicFormRateLimiter::attempt(
            'api_contact_callback',
            $request->ip(),
            (int) config('brokerage.public_form_rate_limit_per_minute', 5),
            60,
        )) {
            return response()->json(['message' => __('api.rate_limited')], 429);
        }

        $validated = $request->validated();
        $channelValue = is_string($validated['preferred_contact_channel'] ?? null)
            ? $validated['preferred_contact_channel']
            : ContactChannel::Phone->value;

        try {
            $inquiry = $action->execute(new CreateInquiryData(
                customerName: (string) $validated['customer_name'],
                customerPhone: (string) $validated['customer_phone'],
                inquiryType: InquiryType::CallbackRequest,
                message: filled($validated['message'] ?? null) ? (string) $validated['message'] : null,
                preferredContactChannel: ContactChannel::from($channelValue),
                source: CustomerSource::WebsiteCallback,
                captureConsents: true,
                contactConsentGranted: true,
                marketingConsentGranted: (bool) ($validated['marketing_consent_granted'] ?? false),
                privacyNoticeVersion: is_string($validated['privacy_notice_version'] ?? null)
                    ? $validated['privacy_notice_version']
                    : 'v1',
                sourceIp: $request->ip(),
            ));
        } catch (InvalidArgumentException) {
            return response()->json([
                'message' => __('api.invalid_phone'),
                'errors' => [
                    'customer_phone' => [__('api.invalid_phone')],
                ],
            ], 422);
        }

        return response()->json([
            'message' => __('api.inquiry_submitted'),
            'data' => [
                'inquiry_id' => $inquiry->id,
                'status' => $inquiry->status->value,
            ],
        ], 201);
    }
}
