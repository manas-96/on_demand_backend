<?php

namespace App\Services;

/**
 * Picks a customer portal icon (x-customer.icon name) for a service category from keywords in its
 * name, mirroring the customer app's category icon mapping. Categories have no icon of their own.
 */
class ServiceCategoryIcon
{
    /**
     * Checked in order; the first keyword found wins.
     *
     * @var array<string, list<string>>
     */
    private const KEYWORDS = [
        'hvac' => ['refrigeration', 'cooling', 'heating', 'furnace', 'hvac', ' ac ', 'air condition'],
        'plumbing' => ['plumb', 'pipe', 'drain'],
        'locksmith' => ['locksmith', 'lock'],
        'appliance' => ['appliance'],
        'garage' => ['garage'],
        'electrical' => ['electric', 'wiring', 'lighting'],
        'cleaning' => ['clean', 'dust', 'organiz', 'carpet'],
        'moving' => ['moving', 'mover', 'junk', 'removal', 'packing'],
        'painting' => ['paint'],
        'carpentry' => ['carpent', 'floor', 'cabinet'],
        'garden' => ['landscap', 'lawn', 'garden', 'tree', ' sod ', 'outdoor'],
        'bug' => ['pest', 'termite', 'rodent'],
        'building' => ['renovation', 'remodel', 'upgrade', 'exterior', 'roof', 'siding'],
        'handyman' => ['install', 'assembl', 'mount', 'handyman'],
        'trending' => ['trending', 'popular'],
        // Broad words last, so "Appliance Repairs" gets the appliance icon.
        'house' => ['interior', 'repair', 'maintenance'],
    ];

    public static function for(string $name): string
    {
        $haystack = ' '.mb_strtolower($name).' ';

        foreach (self::KEYWORDS as $icon => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return $icon;
                }
            }
        }

        return 'handyman';
    }
}
