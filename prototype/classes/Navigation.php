<?php
/**
 * Dashboard menus.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * The menu for each role. Each page still checks the role itself.
 */
final class Navigation
{
    /** Menu items for each role. */
    private const MENUS = [
        Role::MEMBER => [
            [
                'label'       => 'Book catalogue',
                'path'        => 'dashboard/member/catalogue.php',
                'description' => 'Search the catalogue and see which copies are available.',
                'planned'     => [
                    'Search books by title, author or category',
                    'See whether each copy is available',
                    'Reserve an available copy',
                ],
            ],
            [
                'label'       => 'My reservations',
                'path'        => 'dashboard/member/reservations.php',
                'description' => 'View and cancel your active reservations.',
                'planned'     => [
                    'List my active and past reservations',
                    'Cancel an active reservation',
                ],
            ],
            [
                'label'       => 'My loans',
                'path'        => 'dashboard/member/loans.php',
                'description' => 'See the books you have borrowed and when they are due.',
                'planned'     => [
                    'List my current loans with due dates',
                    'Highlight overdue books',
                    'See my loan history',
                ],
            ],
        ],
        Role::LIBRARIAN => [
            [
                'label'       => 'Manage catalogue',
                'path'        => 'dashboard/librarian/books.php',
                'description' => 'Add, edit and remove book copies.',
                'planned'     => [
                    'Add a new book copy',
                    'Edit book details',
                    'Remove a copy that has no loan history',
                ],
            ],
            [
                'label'       => 'Reservations',
                'path'        => 'dashboard/librarian/reservations.php',
                'description' => "View and process members' reservations.",
                'planned'     => [
                    'List all active reservations',
                    'Turn a reservation into a loan when the member collects the book',
                    'Cancel expired reservations',
                ],
            ],
            [
                'label'       => 'Loans & returns',
                'path'        => 'dashboard/librarian/loans.php',
                'description' => 'Record new loans and returned books.',
                'planned'     => [
                    'Lend a copy to a member with a due date',
                    'Record a returned copy',
                    'List overdue loans',
                ],
            ],
        ],
    ];

    /**
     * Menu items for a role.
     *
     * @param int $roleId Role ID.
     * @return array<int, array{label: string, path: string, description: string, planned: string[]}>
     */
    public static function forRole(int $roleId): array
    {
        return self::MENUS[$roleId] ?? [];
    }

    /**
     * Finds the menu item for a page.
     *
     * @param string $path Page path.
     * @return array{label: string, path: string, description: string, planned: string[]}|null
     */
    public static function find(string $path): ?array
    {
        foreach (self::MENUS as $entries) {
            foreach ($entries as $entry) {
                if ($entry['path'] === $path) {
                    return $entry;
                }
            }
        }

        return null;
    }

    /**
     * Is this the current page?
     *
     * @param string $path Page path.
     * @return bool
     */
    public static function isCurrent(string $path): bool
    {
        // Not case-sensitive (Windows paths).
        return strcasecmp($_SERVER['SCRIPT_NAME'] ?? '', url($path)) === 0;
    }
}
