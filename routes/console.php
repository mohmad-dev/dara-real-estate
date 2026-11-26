<?php

use App\Domains\Deals\Actions\ExpireReservationsAction;
use App\Domains\Notifications\Actions\SendFollowUpRemindersAction;
use App\Domains\Notifications\Actions\SendVerificationDueRemindersAction;
use App\Domains\Properties\Actions\AttachPropertyMediaAction;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('brokerage:expire-reservations', function (): int {
    $count = app(ExpireReservationsAction::class)->execute();
    $this->info("Expired reservations released: {$count}");

    return 0;
})->purpose('Release expired property reservations to pending verification');

Artisan::command('brokerage:send-follow-up-reminders', function (): int {
    $count = app(SendFollowUpRemindersAction::class)->execute();
    $this->info("Follow-up reminders sent: {$count}");

    return 0;
})->purpose('Send due customer follow-up reminders to assigned agents');

Artisan::command('brokerage:send-verification-reminders', function (): int {
    $count = app(SendVerificationDueRemindersAction::class)->execute();
    $this->info("Verification reminders sent: {$count}");

    return 0;
})->purpose('Send 30-day availability verification reminders without auto-hiding listings');

Artisan::command('brokerage:sync-demo-photos', function (): int {
    /** @var ?User $manager */
    $manager = User::query()->whereHas('roles', static fn ($q) => $q->where('name', UserRole::Manager->value))->first();
    if ($manager === null) {
        $this->error('Manager user not found.');

        return 1;
    }

    $map = [
        'BS-000001' => ['prop-zohour-apt.jpg', 'prop-interior-suite.jpg', 'prop-investment-apt.jpg'],
        'BS-000002' => ['prop-nile-gardens-villa.jpg', 'prop-newbs-compound.jpg', 'prop-interior-suite.jpg'],
        'BS-000003' => ['prop-newbs-compound.jpg', 'prop-interior-suite.jpg'],
        'BS-000004' => ['prop-corniche-furnished.jpg', 'prop-interior-suite.jpg'],
        'BS-000005' => ['prop-moqbel-shop.jpg'],
        'BS-000006' => ['prop-zohour-duplex.jpg', 'prop-interior-suite.jpg'],
        'BS-000007' => ['prop-investment-apt.jpg', 'prop-interior-suite.jpg'],
    ];

    $updated = 0;
    foreach ($map as $code => $files) {
        /** @var ?Property $property */
        $property = Property::query()->where('code', $code)->first();
        if ($property === null) {
            continue;
        }

        $property->clearMediaCollection(AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS);
        foreach ($files as $idx => $fileName) {
            $sourcePath = public_path('images/editorial/'.$fileName);
            if (! is_file($sourcePath)) {
                continue;
            }
            $tmpPath = storage_path("app/private/sync_{$code}_{$idx}.jpg");
            @copy($sourcePath, $tmpPath);
            app(AttachPropertyMediaAction::class)->execute(
                $property,
                $tmpPath,
                AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS,
                $manager,
            );
            @unlink($tmpPath);
        }
        $updated++;
    }

    $this->info("Synced editorial photos for {$updated} demo properties.");

    return 0;
})->purpose('Sync editorial architectural photography onto seeded demo properties');

Schedule::command('brokerage:expire-reservations')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::command('brokerage:send-follow-up-reminders')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('brokerage:send-verification-reminders')
    ->dailyAt('09:00')
    ->withoutOverlapping();

Schedule::command('backup:clean')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('backup:run')
    ->dailyAt('02:30')
    ->withoutOverlapping();

Schedule::command('backup:monitor')
    ->dailyAt('03:00')
    ->withoutOverlapping();
