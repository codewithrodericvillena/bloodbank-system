<?php

namespace App\Support\Assistant;

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\User;
use App\Support\BloodCompatibility;
use App\Support\Eligibility;

/**
 * Answers that depend on live data: the donor's own record, the next drive, the stock.
 * Port of the matching branches of the original ai_engine/assistant.py (handle_chat).
 * Each method returns ['answer', 'suggestions', 'action' => [label, route name]?].
 */
final class PersonalAnswers
{
    /**
     * @return array{answer: string, suggestions: list<string>, action?: array{string, string}}|null null = not one of ours
     */
    public static function for(string $intent, string $message, ?User $donor): ?array
    {
        // These need the donor's own record: guests are asked to log in.
        $needsDonor = in_array($intent, ['eligibility', 'drive_eligibility', 'personal_record', 'my_appointment', 'frequency'], true);

        if ($needsDonor && ! $donor) {
            return self::needLogin();
        }

        return match ($intent) {
            'eligibility' => self::eligibility($donor),
            'drive_eligibility' => self::driveEligibility($donor),
            'personal_record' => self::personalRecord($donor, mb_strtolower($message)),
            'my_appointment' => self::myAppointment($donor),
            'frequency' => self::frequency($donor),
            'blood_drive' => self::bloodDrive(),
            'blood_shortage_need' => self::shortage($donor),
            'compatibility' => self::compatibility($message, $donor),
            'illness_medication' => self::illness($donor),
            'tattoo_piercing' => self::tattoo($donor),
            'travel' => self::travel($donor),
            'pregnancy' => self::pregnancy($donor),
            'health_factors' => self::healthFactors($donor),
            'navigation_help' => self::navigation(mb_strtolower($message)),
            'location_hours' => self::location(),
            default => null,
        };
    }

    private static function eligibility(User $donor): array
    {
        $result = $donor->eligibility();

        $extra = match (true) {
            $result->eligible === true => [
                'suggestions' => ['When is the next blood drive?', 'How should I prepare for donation?', 'What happens during donation?'],
                'action' => ['Book an Appointment', 'appointments.index'],
            ],
            $result->eligible === false && $result->nextEligibleDate !== null => [
                'suggestions' => ['Can I donate at the next blood drive?', 'Who can receive my blood type?', 'How often can I donate?'],
            ],
            default => [
                'suggestions' => ['What are the age and weight limits?', 'When is the next blood drive?', 'Can I donate if I have a tattoo?'],
                'action' => ['Update Health Profile', 'profile.edit'],
            ],
        };

        return ['answer' => $result->reason] + $extra;
    }

    /**
     * Would this donor be eligible on the day of the next drive (not today)?
     */
    private static function driveEligibility(User $donor): array
    {
        $drive = self::nextDrive();

        if (! $drive) {
            return self::noDrive();
        }

        $onDriveDay = Eligibility::check($donor, $drive->drive_date);
        $when = $drive->drive_date->format('F j, Y');

        if ($onDriveDay->eligible === true) {
            return [
                'answer' => "Yes! The next blood drive is \"{$drive->title}\" on {$when}. Based on your profile, you will meet all eligibility requirements on that date. We would love to have you book a slot!",
                'suggestions' => ['How should I prepare for donation?', 'What happens during donation?', 'Where is the Campus Clinic?'],
                'action' => ['Book a Slot', 'appointments.index'],
            ];
        }

        $reason = $onDriveDay->reason ?: 'You are currently in a deferral or rest period.';

        return [
            'answer' => "The next blood drive is \"{$drive->title}\" on {$when}. However, according to your records: {$reason} While you won't be able to donate at this specific drive, we encourage you to join upcoming drives once eligible!",
            'suggestions' => ['When can I donate again?', 'Who can receive my blood type?', 'What are clinic operating hours?'],
        ];
    }

    private static function personalRecord(User $donor, string $text): array
    {
        $type = $donor->blood_type !== 'Unknown' ? $donor->blood_type : null;
        $app = config('app.name');
        $count = $donor->donations()->count();
        $last = $donor->last_donation_date;

        if ($type && (str_contains($text, 'blood type') || str_contains($text, 'my type'))) {
            return [
                'answer' => "Your recorded blood type is **{$type}**. You can donate whole blood to: ".implode(', ', BloodCompatibility::recipientsOf($type)).'. '
                    .'You can receive from: '.implode(', ', BloodCompatibility::donorTypesFor($type)).'.',
                'suggestions' => ["Is {$type} needed right now?", 'Am I eligible to donate?', 'When is the next blood drive?'],
            ];
        }

        if (! $type && (str_contains($text, 'blood type') || str_contains($text, 'my type'))) {
            return [
                'answer' => 'Your blood type is currently recorded as Unknown in your profile. You can find out your confirmed blood type during your first donation screening at the clinic, or update it directly in your profile.',
                'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'How should I prepare?'],
                'action' => ['Update Profile', 'profile.edit'],
            ];
        }

        if ($last) {
            $ago = ' ('.(int) $last->diffInDays(today()).' days ago)';

            return [
                'answer' => $count > 0
                    ? "You have completed **{$count}** blood donation(s) with {$app}! Your last recorded donation was on **{$last->format('F j, Y')}**{$ago}. Thank you for being a committed life-saver."
                    : "Your last recorded donation on file was on **{$last->format('F j, Y')}**{$ago}.",
                'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'Who can receive my blood type?'],
                'action' => ['View Donation History', 'history'],
            ];
        }

        if ($count > 0) {
            return [
                'answer' => "According to your records, you have completed **{$count}** blood donation(s) with us. Thank you for making a difference!",
                'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?'],
                'action' => ['View Donation History', 'history'],
            ];
        }

        return [
            'answer' => 'You do not have any completed donations recorded on your profile yet. We would love to welcome you for your first donation at an upcoming blood drive!',
            'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'What happens during donation?'],
            'action' => ['Book Your First Donation', 'appointments.index'],
        ];
    }

    private static function myAppointment(User $donor): array
    {
        $next = $donor->appointments()->active()->with('drive')->get()
            ->filter(fn (Appointment $a) => $a->drive->status === 'upcoming' && $a->drive->drive_date->gte(today()))
            ->sortBy(fn (Appointment $a) => $a->drive->drive_date->toDateString().' '.$a->drive->start_time)
            ->first();

        if ($next) {
            $drive = $next->drive;

            return [
                'answer' => "You have an upcoming appointment for **{$drive->title}** scheduled on **{$drive->drive_date->format('F j, Y')}** from {$drive->timeRange()} at **{$drive->location}**. Status: **{$next->status}**.",
                'suggestions' => ['How should I prepare for donation?', 'What happens during donation?', 'Where is the Campus Clinic?'],
                'action' => ['View My Appointments', 'appointments.index'],
            ];
        }

        if ($drive = self::nextDrive()) {
            return [
                'answer' => "You do not have any upcoming appointments scheduled right now. The next blood drive is \"{$drive->title}\" on {$drive->drive_date->format('F j, Y')} at {$drive->location}. Would you like to reserve a slot?",
                'suggestions' => ['Am I eligible to donate?', 'Can I donate at the next blood drive?', 'Where is the Campus Clinic?'],
                'action' => ['Book Appointment', 'appointments.index'],
            ];
        }

        return [
            'answer' => 'You do not have any upcoming appointments scheduled right now. Check back soon for announcements on upcoming blood drives!',
            'suggestions' => ['When is the next blood drive?', 'Am I eligible to donate?', 'Where is the Campus Clinic?'],
        ];
    }

    /**
     * 90 days between donations, with the donor's own countdown when they have donated before.
     */
    private static function frequency(User $donor): array
    {
        $days = Eligibility::DAYS_BETWEEN_DONATIONS;
        $rule = "Whole blood donors should wait at least {$days} days between donations to allow the body to replenish red blood cells.";
        $last = $donor->last_donation_date;

        if (! $last) {
            return ['answer' => $rule, 'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'What happens during donation?']];
        }

        $since = (int) $last->diffInDays(today());

        if ($since < $days) {
            $left = $days - $since;

            return [
                'answer' => "{$rule} Your last recorded donation was on {$last->format('F j, Y')} ({$since} days ago). You have {$left} ".($left === 1 ? 'day' : 'days').' remaining and will be eligible again on '.$last->copy()->addDays($days)->format('F j, Y').'.',
                'suggestions' => ['When is the next blood drive?', 'Who can receive my blood type?', 'How should I prepare?'],
            ];
        }

        return [
            'answer' => "{$rule} Your last donation was on {$last->format('F j, Y')} ({$since} days ago), so you have completed your {$days}-day rest period and are ready to donate again!",
            'suggestions' => ['When is the next blood drive?', 'How should I prepare for donation?'],
            'action' => ['Book Donation', 'appointments.index'],
        ];
    }

    private static function bloodDrive(): array
    {
        if ($drive = self::nextDrive()) {
            return [
                'answer' => "The next blood drive is \"{$drive->title}\" on {$drive->drive_date->format('F j, Y')}, from {$drive->timeRange()} at {$drive->location}.",
                'suggestions' => ['Can I donate at the next blood drive?', 'How should I prepare for donation?', 'Where is the Campus Clinic?'],
                'action' => ['Book Appointment', 'appointments.index'],
            ];
        }

        return self::noDrive();
    }

    /**
     * Is the donor's type (or any type) in demand, from open requests and low stock?
     */
    private static function shortage(?User $donor): array
    {
        $own = $donor && $donor->blood_type !== 'Unknown' ? $donor->blood_type : null;

        $needed = BloodRequest::open()->pluck('requested_blood_type')
            ->merge(BloodUnit::stockSummary()->filter(fn (array $info) => in_array($info['level'], ['critical', 'low'], true))->keys())
            ->unique()->values()->all();

        if ($own && (in_array($own, $needed, true) || $own === 'O-')) {
            return [
                'answer' => "Yes! Your blood type (**{$own}**) is currently in high demand at the Campus Clinic. Donations of {$own} are urgently needed to maintain safe emergency reserves for patients in need.",
                'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'How should I prepare for donation?'],
                'action' => ['Book Donation', 'appointments.index'],
            ];
        }

        if ($needed !== []) {
            return [
                'answer' => 'The blood types currently in highest demand or low inventory are: **'.implode(', ', $needed).'**. However, donations of all blood types are always needed and appreciated to keep our hospital reserves safe.',
                'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'Who is the universal donor?'],
            ];
        }

        return [
            'answer' => 'Our clinic inventory is currently stable, but donations of all blood types are continually needed. Red blood cells have a shelf life of only '.BloodUnit::SHELF_LIFE_DAYS.' days and platelets just 5 days, so regular donations are vital to maintain emergency readiness.',
            'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'Who is the universal donor?'],
        ];
    }

    /**
     * "Can O+ give to A-?", "who can AB- receive from?", or just the donor's own type.
     */
    private static function compatibility(string $message, ?User $donor): array
    {
        $found = Nlu::extractBloodTypes($message);
        $own = $donor && $donor->blood_type !== 'Unknown' ? $donor->blood_type : null;

        if (count($found) >= 2) {
            [$from, $to] = $found;

            return [
                'answer' => $from.(BloodCompatibility::canDonate($from, $to) ? ' can donate to a ' : ' cannot donate to a ').$to.' recipient.',
                'suggestions' => ['Who is the universal donor?', 'What can my blood type receive from?', 'Am I eligible to donate?'],
            ];
        }

        if (count($found) === 1 && $own && $own !== $found[0]) {
            $other = $found[0];

            return [
                'answer' => "Your recorded blood type is {$own}. "
                    .(BloodCompatibility::canDonate($own, $other) ? "You can donate to {$other} donors. " : "You cannot donate to {$other} donors. ")
                    .(BloodCompatibility::canDonate($other, $own) ? "You can also receive from {$other} donors." : "You cannot receive from {$other} donors."),
                'suggestions' => ['Who is the universal donor?', "Is {$own} needed right now?", 'Am I eligible to donate?'],
            ];
        }

        if (count($found) === 1) {
            return [
                'answer' => $found[0].' can donate to: '.implode(', ', BloodCompatibility::recipientsOf($found[0])).'.',
                'suggestions' => ['Who is the universal recipient?', 'Who can donate to O-?', 'Am I eligible to donate?'],
            ];
        }

        if ($own) {
            return [
                'answer' => "Your recorded blood type is {$own}. You can donate to: ".implode(', ', BloodCompatibility::recipientsOf($own)).'. You can receive from: '.implode(', ', BloodCompatibility::donorTypesFor($own)).'.',
                'suggestions' => ['Who is the universal donor?', "Is {$own} needed right now?", 'Am I eligible to donate?'],
            ];
        }

        return [
            'answer' => 'Tell me the two blood types you want to compare, for instance ask if O positive can give to A negative. If you complete your blood type in your profile, I can also answer using your own type directly.',
            'suggestions' => ['Can O- give to AB+?', 'Who is the universal donor?', 'Am I eligible to donate?'],
            'action' => ['Complete Profile', 'profile.edit'],
        ];
    }

    private static function illness(?User $donor): array
    {
        $answer = 'If you currently have a fever, cold, flu, or other active illness, please wait until you have fully recovered before donating. Some medications also require a waiting period.';

        return [
            'answer' => $answer.($donor?->on_medication
                ? " Your profile shows you're currently on medication - mention this to clinic staff when you arrive, and they'll confirm whether it affects your eligibility that day."
                : " Mention any medication you're taking to clinic staff when you arrive, and they'll confirm whether it affects your eligibility that day."),
            'suggestions' => ['Am I eligible to donate?', 'Can I donate after dental work?', 'Where is the clinic?'],
        ];
    }

    private static function tattoo(?User $donor): array
    {
        $answer = 'A recent tattoo or piercing requires a 6 month waiting period before donating, to reduce infection risk.';
        $reply = ['suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'How often can I donate?']];

        if ($donor?->recent_tattoo_or_piercing) {
            return ['answer' => $answer." Your profile currently has this flagged, so you're not eligible to donate right now. Once 6 months have genuinely passed, update your profile to clear this and you'll be able to book again.", 'action' => ['Update Health Profile', 'profile.edit']] + $reply;
        }

        if ($donor) {
            return ['answer' => $answer." Your profile doesn't have this flagged, so this isn't currently affecting your eligibility.", 'action' => ['Check Eligibility', 'appointments.index']] + $reply;
        }

        return ['answer' => $answer.' Please check with clinic staff about your specific situation before booking.'] + $reply;
    }

    private static function travel(?User $donor): array
    {
        $answer = 'Recent travel outside the Philippines or to a malaria-risk area needs clinic staff clearance before donating.';
        $reply = ['suggestions' => ['Where is the Campus Clinic?', 'What are clinic hours?', 'Am I eligible to donate?']];

        if ($donor?->recent_travel) {
            return ['answer' => $answer." Your profile currently has this flagged, so you're not eligible to donate right now until clinic staff clear it in person. Please visit the clinic so they can review it with you.", 'action' => ['View Clinic Location', 'contact.create']] + $reply;
        }

        if ($donor) {
            return ['answer' => $answer." Your profile doesn't have this flagged, so this isn't currently affecting your eligibility.", 'action' => ['Book Donation', 'appointments.index']] + $reply;
        }

        return ['answer' => $answer.' Let clinic staff know where and when you traveled when you arrive.'] + $reply;
    }

    private static function pregnancy(?User $donor): array
    {
        $answer = 'Donors who are currently pregnant are not eligible to donate blood.';

        if ($donor?->is_pregnant) {
            $answer .= " Your profile currently has this flagged, so you're not eligible to donate right now. Update your profile once this changes.";
        } elseif ($donor) {
            $answer .= " Your profile doesn't have this flagged, so this isn't currently affecting your eligibility.";
        }

        return [
            'answer' => $answer.' Guidance on donating while breastfeeding can vary, so please check directly with clinic staff about your specific situation.',
            'suggestions' => ['Am I eligible to donate?', 'How often can I donate?', 'What is aftercare like?'],
        ];
    }

    private static function healthFactors(?User $donor): array
    {
        $answer = 'Conditions like anemia, uncontrolled blood pressure, or diabetes can affect eligibility depending on how well they are managed. Many donors with a well controlled condition are still able to donate.';

        return [
            'answer' => $answer.($donor?->chronic_conditions
                ? " Your profile has a chronic condition on file ({$donor->chronic_conditions}). Clinic staff will review it with you and check your vitals before you donate."
                : ' The safest approach is to mention it to clinic staff when you arrive, they will check your vitals and confirm whether it is safe for you that day.'),
            'suggestions' => ['How to boost iron levels?', 'Am I eligible to donate?', 'What happens during screening?'],
        ];
    }

    /**
     * Where to find things in this app.
     */
    private static function navigation(string $text): array
    {
        $has = fn (array $words) => collect($words)->contains(fn (string $w) => str_contains($text, $w));

        return match (true) {
            $has(['profile', 'update', 'weight', 'edit']) => [
                'answer' => 'You can update your personal information, weight, contact details, and medical questionnaire on your **Profile** page.',
                'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?'],
                'action' => ['Go to Profile', 'profile.edit'],
            ],
            $has(['history', 'past donation', 'record']) => [
                'answer' => 'You can view your full history of completed donations on your **Donation History** page.',
                'suggestions' => ['When can I donate again?', 'Who can receive my blood type?'],
                'action' => ['View Donation History', 'history'],
            ],
            $has(['appointment', 'booking', 'schedule']) => [
                'answer' => 'To view, cancel or reschedule your appointments, and to book a new slot, open the **Appointments** page.',
                'suggestions' => ['When is the next blood drive?', 'Am I eligible to donate?'],
                'action' => ['View Appointments', 'appointments.index'],
            ],
            default => [
                'answer' => "You can book an appointment on the **Appointments** page: choose an upcoming blood drive and click 'Book'.",
                'suggestions' => ['When is the next blood drive?', 'Am I eligible to donate?', 'How should I prepare?'],
                'action' => ['Book Appointment', 'appointments.index'],
            ],
        };
    }

    /**
     * The clinic's address and hours are not stored in the app, so point to the Contact page.
     */
    private static function location(): array
    {
        return [
            'answer' => 'For the clinic location, opening hours and phone number, please see the Contact page, or send us a message there and the blood bank team will reply.',
            'suggestions' => ['When is the next blood drive?', 'Can I walk in without an appointment?', 'Am I eligible to donate?'],
            'action' => ['View Contact Page', 'contact.create'],
        ];
    }

    private static function needLogin(): array
    {
        return [
            'answer' => 'I can answer that from your own donor record once you are logged in. Log in or register as a donor and ask me again.',
            'suggestions' => ['What are the age and weight limits?', 'When is the next blood drive?', 'How should I prepare?'],
            'action' => ['Log in', 'login'],
        ];
    }

    private static function nextDrive(): ?BloodDrive
    {
        return BloodDrive::upcoming()->orderBy('drive_date')->orderBy('start_time')->first();
    }

    private static function noDrive(): array
    {
        return [
            'answer' => 'There is no upcoming blood drive scheduled right now. Check back soon as new blood drives are announced regularly.',
            'suggestions' => ['Am I eligible to donate?', 'Where is the Campus Clinic?', 'How often can I donate?'],
        ];
    }
}
