<?php
/**
 * User roles.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Role IDs from the roles table, plus role helpers.
 */
final class Role
{
    /** Member role ID. */
    public const MEMBER = 1;

    /** Librarian role ID. */
    public const LIBRARIAN = 2;

    /**
     * Is this a valid role ID?
     *
     * @param int $roleId Role ID.
     * @return bool
     */
    public static function isValid(int $roleId): bool
    {
        return in_array($roleId, [self::MEMBER, self::LIBRARIAN], true);
    }

    /**
     * Role name for display.
     *
     * @param int $roleId Role ID.
     * @return string "Member", "Librarian" or "Unknown".
     */
    public static function label(int $roleId): string
    {
        return match ($roleId) {
            self::MEMBER    => 'Member',
            self::LIBRARIAN => 'Librarian',
            default         => 'Unknown',
        };
    }

    /**
     * Checks the registration code for the chosen role.
     *
     * @param int    $roleId Chosen role.
     * @param string $code   Code typed by the user.
     * @return bool True if the code is right for that role.
     */
    public static function registrationCodeMatches(int $roleId, string $code): bool
    {
        $expected = REGISTRATION_CODES[$roleId] ?? null;

        return $expected !== null && hash_equals($expected, $code);
    }
}
