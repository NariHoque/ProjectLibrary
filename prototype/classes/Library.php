<?php
/**
 * Public information about the library.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Holds the library's public details (address, contact, map position,
 * opening hours) in ONE place. The home page, the footer and the map all
 * read from here, so changing the address means editing a single line.
 *
 * The address, phone number and coordinates below are SAMPLE values:
 * replace them with the library location you want to show.
 */
final class Library
{
    /** Full name shown on the home page. */
    public const NAME = 'Municipal Library';

    /** Short slogan shown under the name. */
    public const TAGLINE = 'Books, study spaces and community events, open to everyone.';

    /** Street address (sample). */
    public const ADDRESS = '1 Library Street, 105 57 Athens, Greece';

    /** Contact phone number (sample). */
    public const PHONE = '+30 210 000 0000';

    /** Contact email (.example is a reserved, never-real domain). */
    public const EMAIL = 'info@library.example';

    /** Map marker latitude (sample: central Athens). */
    public const LATITUDE = 37.9755;

    /** Map marker longitude (sample: central Athens). */
    public const LONGITUDE = 23.7348;

    /** Initial map zoom level (1 = whole world, 19 = single building). */
    public const MAP_ZOOM = 16;

    /** Time zone used to decide whether the library is open now. */
    public const TIMEZONE = 'Europe/Athens';

    /**
     * Weekly opening hours, keyed by ISO day number (1 = Monday ... 7 = Sunday).
     * null means closed all day. Times are 24-hour "HH:MM".
     */
    public const OPENING_HOURS = [
        1 => ['09:00', '20:00'],
        2 => ['09:00', '20:00'],
        3 => ['09:00', '20:00'],
        4 => ['09:00', '20:00'],
        5 => ['09:00', '20:00'],
        6 => ['10:00', '15:00'],
        7 => null,
    ];

    /** Short English day names, keyed by ISO day number. */
    private const DAY_NAMES = [
        1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu',
        5 => 'Fri', 6 => 'Sat', 7 => 'Sun',
    ];

    /**
     * Group consecutive days that share the same hours, for display.
     * Example result: [['days' => 'Mon – Fri', 'hours' => '09:00 – 20:00'], ...]
     *
     * @return array<int, array{days: string, hours: string}> Rows for an hours table.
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
     * Opening hours as JSON, for the "Open now" badge in js/main.js.
     * Because the array keys start at 1 (not 0), json_encode() produces
     * a JSON object keyed by day number rather than a list.
     *
     * @return string JSON object such as {"1":["09:00","20:00"],...,"7":null}.
     */
    public static function openingHoursJson(): string
    {
        return json_encode(self::OPENING_HOURS, JSON_THROW_ON_ERROR);
    }

    /**
     * OpenStreetMap link that opens walking/driving directions to the library.
     *
     * @return string URL.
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
     * Build one display row for a range of days.
     *
     * @param int $firstDay ISO number of the first day in the range.
     * @param int $lastDay  ISO number of the last day in the range.
     * @return array{days: string, hours: string} One table row.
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
