<?php
/**
 * Layout for dashboard pages (sidebar menu + content).
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

/**
 * Prints the header and the sidebar.
 *
 * @param string $title Page title.
 * @return void
 */
function dashboard_start(string $title): void
{
    $pageTitle = $title;                          // used by header.php
    $roleId    = (int) Auth::roleId();
    $menu      = Navigation::forRole($roleId);

    require APP_ROOT . '/includes/header.php';
    ?>
    <section class="section dashboard">
        <div class="container">
            <div class="columns">
                <!-- Sidebar menu for the user's role -->
                <aside class="column is-3-desktop is-4-tablet">
                    <nav class="menu box" aria-label="<?= e(Role::label($roleId)) ?> menu">
                        <p class="menu-label">Dashboard</p>
                        <ul class="menu-list">
                            <li>
                                <a href="<?= e(url('dashboard/index.php')) ?>"
                                   class="<?= Navigation::isCurrent('dashboard/index.php') ? 'is-active' : '' ?>">
                                    Overview
                                </a>
                            </li>
                        </ul>

                        <p class="menu-label"><?= e(Role::label($roleId)) ?> menu</p>
                        <ul class="menu-list">
                            <?php foreach ($menu as $item): ?>
                                <li>
                                    <a href="<?= e(url($item['path'])) ?>"
                                       class="<?= Navigation::isCurrent($item['path']) ? 'is-active' : '' ?>"
                                       <?= Navigation::isCurrent($item['path']) ? 'aria-current="page"' : '' ?>>
                                        <?= e($item['label']) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                </aside>

                <div class="column">
    <?php
}

/**
 * Closes the layout and prints the footer.
 *
 * @return void
 */
function dashboard_end(): void
{
    ?>
                </div>
            </div>
        </div>
    </section>
    <?php
    require APP_ROOT . '/includes/footer.php';
}

/**
 * Shows a placeholder page for a Part B feature.
 *
 * @param string $path Page path.
 * @return void
 */
function render_placeholder_page(string $path): void
{
    $page = Navigation::find($path) ?? [
        'label' => 'Coming soon', 'description' => '', 'planned' => [],
    ];

    dashboard_start($page['label']);
    ?>
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <ul>
            <li><a href="<?= e(url('dashboard/index.php')) ?>">Dashboard</a></li>
            <li class="is-active"><a href="#" aria-current="page"><?= e($page['label']) ?></a></li>
        </ul>
    </nav>

    <h1 class="title is-3"><?= e($page['label']) ?></h1>
    <p class="subtitle is-6"><?= e($page['description']) ?></p>

    <div class="notification is-info is-light">
        This page is a placeholder. Its features will be built in <strong>Part B</strong> of the project.
    </div>

    <?php if ($page['planned'] !== []): ?>
        <div class="box">
            <h2 class="title is-5">Planned features</h2>
            <ul class="planned-list">
                <?php foreach ($page['planned'] as $feature): ?>
                    <li><?= e($feature) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?php
    dashboard_end();
}
