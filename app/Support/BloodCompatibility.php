<?php

namespace App\Support;

/**
 * Whole blood compatibility: which donor types can give to which patients.
 * Same rules as the original system (ai_engine/compatibility.py).
 */
final class BloodCompatibility
{
    /** Donor type => the patient types they can give to. */
    private const CAN_GIVE_TO = [
        'O-' => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
        'O+' => ['O+', 'A+', 'B+', 'AB+'],
        'A-' => ['A-', 'A+', 'AB-', 'AB+'],
        'A+' => ['A+', 'AB+'],
        'B-' => ['B-', 'B+', 'AB-', 'AB+'],
        'B+' => ['B+', 'AB+'],
        'AB-' => ['AB-', 'AB+'],
        'AB+' => ['AB+'],
    ];

    /**
     * Patient types a donor of this type can give to (none for an unknown type).
     *
     * @return list<string>
     */
    public static function recipientsOf(string $donorType): array
    {
        return self::CAN_GIVE_TO[$donorType] ?? [];
    }

    /**
     * Donor types whose blood a patient of this type can receive, the patient's own type first.
     *
     * @return list<string>
     */
    public static function donorTypesFor(string $patientType): array
    {
        $types = array_keys(array_filter(
            self::CAN_GIVE_TO,
            fn (array $recipients) => in_array($patientType, $recipients, true),
        ));

        // Own type first, then the rest in their usual order.
        usort($types, fn (string $a, string $b) => ($b === $patientType) <=> ($a === $patientType));

        return $types;
    }

    public static function canDonate(string $donorType, string $patientType): bool
    {
        return in_array($patientType, self::recipientsOf($donorType), true);
    }
}
