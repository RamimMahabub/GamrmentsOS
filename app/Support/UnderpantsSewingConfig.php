<?php

namespace App\Support;

use App\Models\Setting;

class UnderpantsSewingConfig
{
    public const DEFAULT_STEPS = [
        'over_lock' => [
            ['key' => 'ol_crotch', 'label' => 'Crotch Overlock', 'rate' => '10.00'],
            ['key' => 'ol_side', 'label' => 'Side Overlock', 'rate' => '10.00'],
        ],
        'lock' => [
            ['key' => 'lk_front', 'label' => 'Front Lock', 'rate' => '10.00'],
            ['key' => 'lk_hem', 'label' => 'Bottom Hem Lock', 'rate' => '10.00'],
            ['key' => 'el_waist', 'label' => 'Waist Elastic Join', 'rate' => '12.00'],
        ],
    ];

    /**
     * @return array{over_lock: array<int, array{key: string, label: string, rate?: string}>, lock: array<int, array{key: string, label: string, rate?: string}>}
     */
    public static function getGroups(): array
    {
        $raw = Setting::getValue('underpants_sewing_steps', self::DEFAULT_STEPS);
        $overLock = array_values($raw['over_lock'] ?? self::DEFAULT_STEPS['over_lock']);
        $lock = array_values($raw['lock'] ?? self::DEFAULT_STEPS['lock']);

        // Backwards compatibility: fold any legacy elastic_join items into lock
        if (! empty($raw['elastic_join']) && is_array($raw['elastic_join'])) {
            $existingLockKeys = array_column($lock, 'key');
            foreach ($raw['elastic_join'] as $item) {
                if (! in_array($item['key'] ?? '', $existingLockKeys, true)) {
                    $lock[] = $item;
                }
            }
        }

        return [
            'over_lock' => $overLock,
            'lock' => $lock,
        ];
    }

    /**
     * Return flattened ordered list of all underpants sub-steps.
     *
     * @return array<int, array{group: string, key: string, label: string, rate?: string}>
     */
    public static function allSubSteps(): array
    {
        $groups = self::getGroups();
        $flat = [];

        foreach (['over_lock', 'lock'] as $groupKey) {
            $items = $groups[$groupKey] ?? [];
            foreach ($items as $item) {
                $flat[] = [
                    'group' => $groupKey,
                    'key' => $item['key'],
                    'label' => $item['label'],
                    'rate' => (string) ($item['rate'] ?? '0'),
                ];
            }
        }

        return $flat;
    }

    /**
     * Save dynamic steps configuration with validation (up to 12 sub-steps per group).
     */
    public static function saveGroups(array $groups): void
    {
        // Fold legacy elastic_join submissions into lock if present
        if (! empty($groups['elastic_join']) && is_array($groups['elastic_join'])) {
            $groups['lock'] = array_merge($groups['lock'] ?? [], $groups['elastic_join']);
        }

        $sanitized = [];
        foreach (['over_lock', 'lock'] as $groupKey) {
            $items = $groups[$groupKey] ?? [];
            $validItems = [];
            foreach (array_slice($items, 0, 12) as $item) {
                $label = trim((string) ($item['label'] ?? ''));
                if ($label !== '') {
                    $key = ! empty($item['key']) ? preg_replace('/[^a-z0-9_]/', '', strtolower($item['key'])) : preg_replace('/[^a-z0-9_]/', '', strtolower($label));
                    $rate = isset($item['rate']) ? (string) $item['rate'] : '0';
                    $validItems[] = [
                        'key' => $key ?: 'step_'.uniqid(),
                        'label' => $label,
                        'rate' => $rate,
                    ];
                }
            }
            $sanitized[$groupKey] = $validItems;
        }

        Setting::putValue('underpants_sewing_steps', $sanitized);
    }
}
