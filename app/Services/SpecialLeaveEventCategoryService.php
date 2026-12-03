<?php

namespace App\Services;

use App\Models\LeaveType;
use Illuminate\Validation\ValidationException;

class SpecialLeaveEventCategoryService
{
    /**
     * HR-authorized exceptional circumstance. It is never offered in the ordinary
     * sex-specific dropdown and remains available only for an existing record.
     */
    public const HR_REVIEW_CATEGORY = 'other_for_hr_review';

    /** @var array<string, string> */
    public const CATEGORY_LABELS = [
        'expected_live_childbirth' => 'Expected Childbirth',
        'actual_live_childbirth' => 'Live Childbirth',
        'live_childbirth_solo_parent' => 'Live Childbirth — Qualified Solo Parent',
        'miscarriage_or_emergency_termination' => 'Miscarriage or Emergency Termination of Pregnancy',
        'paternity_qualifying_event' => "Spouse's Expected or Actual Delivery",
        self::HR_REVIEW_CATEGORY => 'Other circumstance for HR review',
    ];

    /** @var array<string, list<string>> */
    private const TYPE_CATEGORIES = [
        'MATERNITY' => [
            'expected_live_childbirth',
            'actual_live_childbirth',
            'live_childbirth_solo_parent',
            'miscarriage_or_emergency_termination',
        ],
        'PATERNITY' => [
            'paternity_qualifying_event',
        ],
    ];

    /**
     * The event categories supported by a special leave type.
     *
     * @return array<string, string>
     */
    public function categoriesForType(LeaveType $type): array
    {
        $categories = [];

        foreach (self::TYPE_CATEGORIES[$type->code] ?? [] as $category) {
            $categories[$category] = self::CATEGORY_LABELS[$category];
        }

        return $categories;
    }

    /**
     * The selectable options for a special leave type.
     *
     * @return list<array{value: string, label: string}>
     */
    public function optionsForType(LeaveType $type): array
    {
        $options = [];

        foreach ($this->categoriesForType($type) as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    public function label(string $category): string
    {
        return self::CATEGORY_LABELS[$category] ?? str_replace('_', ' ', $category);
    }

    /**
     * Reject an event category that does not belong to the selected special leave type.
     *
     * @throws ValidationException
     */
    public function assertApplicableTo(LeaveType $type, ?string $category, bool $allowHrReviewCategory = false): void
    {
        $allowed = array_keys($this->categoriesForType($type));

        if ($allowHrReviewCategory) {
            $allowed[] = self::HR_REVIEW_CATEGORY;
        }

        if ($category === null || ! in_array($category, $allowed, true)) {
            throw ValidationException::withMessages([
                'event_category' => 'The selected event category is not applicable to this leave type.',
            ]);
        }
    }
}
