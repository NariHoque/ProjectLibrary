<?php
/**
 * User role definitions.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Named constants for the rows of the `roles` table, plus role helpers.
 *
 * Writing Role::LIBRARIAN instead of the "magic number" 2 makes code
 * self-explanatory and means the number lives in exactly one place.
 */
final class Role
{
    /** role_id of the Member role (see roles table). */
    public const MEMBER = 1;

    /** role_id of the Librarian role (see roles table). */
    public const LIBRARIAN = 2;

    /**
     * Check whether a role_id is one the application supports.
     *
     * @param int $roleId Role ID to check.
     * @return bool True for Member or Librarian.
     */
    public static function isValid(int $roleId): bool
    {
        return in_array($roleId, [self::MEMBER, self::LIBRARIAN], true);
    }

    /**
     * Human-readable name of a role.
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
     * Check a special registration code against the chosen role.
     *
     * MEMB2026 only works for Member and LIBR2026 only for Librarian,
     * so someone cannot register as a Librarian with the Member code.
     *
     * @param int    $roleId Role the user selected.
     * @param string $code   Code the user typed.
     * @return bool True if the code is correct for that role.
     */
    public static function registrationCodeMatches(int $roleId, string $code): bool
    {
        $expected = REGISTRATION_CODES[$roleId] ?? null;

        return $expected !== null && hash_equals($expected, $code);
    }
}
