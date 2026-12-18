<?php
/**
 * Library details.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * The library's address, contact info, map position and opening hours.
 * Used by the home page, footer and map.
 */
final class Library
{
    /** Library name. */
    public const NAME = 'Municipal Library';

    /** Slogan. */
    public const TAGLINE = 'Books, study spaces and community events, open to everyone.';

    /** Address. */
    public const ADDRESS = '1 Library Street, 105 57 Athens, Greece';

    /** Phone number. */
    public const PHONE = '+30 210 000 0000';

    /** Email. */
    public const EMAIL = 'info@library.example';

    /** Map latitude. */
    public const LATITUDE = 37.9755;

    /** Map longitude. */
    public const LONGITUDE = 23.7348;

    /** Map zoom level. */
    public const MAP_ZOOM = 16;

    /** Time zone for the "Open now" badge. */
    public const TIMEZONE = 'Europe/Athens';

    /** Opening hours (1 = Monday ... 7 = Sunday, null = closed). */
    public const OPENING_HOURS = [
        1 => ['09:00', '20:00'],
        2 => ['09:00', '20:00'],
        3 => ['09:00', '20:00'],
        4 => ['09:00', '20:00'],
        5 => ['09:00', '20:00'],
        6 => ['10:00', '15:00'],
        7 => null,
    ];

    /** Short day names. */
    private const DAY_NAMES = [
        1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu',
        5 => 'Fri', 6 => 'Sat', 7 => 'Sun',
    ];

    /**
     * Groups days with the same hours, e.g. "Mon – Fri".
     *
     * @return array<int, array{days: string, hours: string}>
     */
    public static function groupedOpeningHours(): array
    {
        $rows  = [];
        $start = null;
        $prev  = null;

        foreach (self::OPENING_HOURS as $day => $hours) {
            if ($start !== null && $hours === self::OPENING_HOURS[$prev]) {
                $prev = $day;
                continue;
            }

            if ($start !== null) {
                $rows[] = self::formatRow($start, $prev);
            }

            $start = $day;
            $prev  = $day;
        }

        $rows[] = self::formatRow($start, $prev);

        return $rows;
    }

    /**
     * Opening hours as JSON for the "Open now" badge.
     *
     * @return string
     */
    public static function openingHoursJson(): string
    {
        return json_encode(self::OPENING_HOURS, JSON_THROW_ON_ERROR);
    }

    /**
     * OpenStreetMap directions link.
     *
     * @return string
     */
    public static function directionsUrl(): string
    {
        return sprintf(
            'https://www.openstreetmap.org/directions?route=%%3B%F%%2C%F',
            self::LATITUDE,
            self::LONGITUDE
        );
    }

    /**
     * Makes one row of the hours table.
     *
     * @param int $firstDay First day.
     * @param int $lastDay  Last day.
     * @return array{days: string, hours: string}
     */
    private static function formatRow(int $firstDay, int $lastDay): array
    {
        $hours = self::OPENING_HOURS[$firstDay];

        return [
            'days'  => $firstDay === $lastDay
                ? self::DAY_NAMES[$firstDay]
                : self::DAY_NAMES[$firstDay] . ' – ' . self::DAY_NAMES[$lastDay],
            'hours' => $hours === null ? 'Closed' : $hours[0] . ' – ' . $hours[1],
        ];
    }
}
