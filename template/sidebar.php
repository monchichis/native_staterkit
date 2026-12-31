<?php
include_once 'connection/connection.php';

$id_user = (int)($_SESSION['user_id'] ?? 0);
$level = $_SESSION['level'] ?? '';
$role_id = (int)($_SESSION['role_id'] ?? 0);
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

$sidebarUser = null;
if ($conn instanceof mysqli && $id_user > 0) {
    $stmtUser = $conn->prepare('SELECT id_user, nama, level, image FROM mst_user WHERE id_user = ? LIMIT 1');
    if ($stmtUser) {
        $stmtUser->bind_param('i', $id_user);
        $stmtUser->execute();
        $resUser = $stmtUser->get_result();
        $sidebarUser = $resUser ? $resUser->fetch_assoc() : null;
        if ($resUser) $resUser->free();
        $stmtUser->close();
    }
}

$isSuperAdminSidebar = ($sidebarUser && $sidebarUser['level'] === 'SuperAdmin');

$userPermission = null;
if (class_exists('Permission') && ($conn instanceof mysqli) && $role_id > 0) {
    $userPermission = new Permission($conn, $role_id, $level);
}

$canViewRole = $isSuperAdminSidebar || ($userPermission && $userPermission->can('list_role', 'view'));
$canViewUser = $isSuperAdminSidebar || ($userPermission && $userPermission->can('user', 'view'));
$canViewMenu = $isSuperAdminSidebar || ($userPermission && $userPermission->can('menu_submenu', 'view'));
$canViewAccessMenu = $isSuperAdminSidebar || ($userPermission && $userPermission->can('access_menu', 'view'));

$genPages = ['generator_table.php', 'generator_table_create.php', 'generator_table_structure.php', 'generator_crud.php'];
$isGenActive = in_array($currentPage, $genPages, true);
?>
<?php if ($sidebarUser): ?>
<nav class="navbar-default navbar-static-side" role="navigation">
    <div class="sidebar-collapse">
        <ul class="nav metismenu" id="side-menu">
            <li class="nav-header">
                <div class="dropdown profile-element">
                    <img alt="image" class="rounded-circle" src="core/<?= e($sidebarUser['image']) ?>" width="80" height="80" />
                    <a data-toggle="dropdown" class="dropdown-toggle" href="#">
                        <span class="block m-t-xs font-bold"><?= e($sidebarUser['nama']) ?></span>
                        <span class="text-muted text-xs block"><?= e($sidebarUser['level']) ?> <b class="caret"></b></span>
                    </a>
                    <ul class="dropdown-menu animated fadeInRight m-t-xs">
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="confirmLogout()">Logout</a></li>
                    </ul>
                </div>
                <div class="logo-element">
                    IN+
                </div>
            </li>
            <li class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php"><i class="fa fa-dashboard"></i> <span class="nav-label">Dashboards</span></a>
            </li>

            <?php if ($canViewRole): ?>
            <li class="<?= $currentPage === 'list_role.php' ? 'active' : '' ?>">
                <a href="list_role.php"><i class="fa fa-users"></i> <span class="nav-label">Role</span></a>
            </li>
            <?php endif; ?>

            <?php if ($isSuperAdminSidebar): ?>
            <li class="<?= $currentPage === 'role_permissions.php' ? 'active' : '' ?>">
                <a href="role_permissions.php"><i class="fa fa-shield"></i> <span class="nav-label">Role Permissions</span></a>
            </li>
            <?php endif; ?>

            <?php if ($canViewUser): ?>
            <li class="<?= $currentPage === 'user.php' ? 'active' : '' ?>">
                <a href="user.php"><i class="fa fa-user"></i> <span class="nav-label">User</span></a>
            </li>
            <?php endif; ?>

            <?php if ($canViewMenu): ?>
            <li class="<?= $currentPage === 'menu-submenu.php' ? 'active' : '' ?>">
                <a href="menu-submenu.php"><i class="fa fa-bars"></i> <span class="nav-label">Menu</span></a>
            </li>
            <?php endif; ?>

            <?php if ($canViewAccessMenu): ?>
            <li class="<?= $currentPage === 'access_menu.php' ? 'active' : '' ?>">
                <a href="access_menu.php"><i class="fa fa-lock"></i> <span class="nav-label">Access Menu</span></a>
            </li>
            <?php endif; ?>

            <?php if ($isSuperAdminSidebar): ?>
            <li class="<?= $isGenActive ? 'active' : '' ?>">
                <a href="#"><i class="fa fa-cogs"></i> <span class="nav-label">Generators</span><span class="fa arrow"></span></a>
                <ul class="nav nav-second-level collapse <?= $isGenActive ? 'in' : '' ?>">
                    <li class="<?= in_array($currentPage, ['generator_table.php', 'generator_table_create.php', 'generator_table_structure.php'], true) ? 'active' : '' ?>"><a href="generator_table.php"><i class="fa fa-database"></i> Table Manager</a></li>
                    <li class="<?= $currentPage === 'generator_crud.php' ? 'active' : '' ?>"><a href="generator_crud.php"><i class="fa fa-code"></i> CRUD Generator</a></li>
                </ul>
            </li>
            <?php endif; ?>

            <!-- Dynamic menus & submenus (shown only for non-SuperAdmin roles) -->
            <?php
            $menus = [];
            $renderedSlugs = [];

            if (!$isSuperAdminSidebar && ($conn instanceof mysqli)) {
                $query = "SELECT
                            um.id AS menu_id,
                            um.menu,
                            um.icon,
                            usm.id AS submenu_id,
                            usm.title AS submenu_title
                          FROM user_menu um
                          LEFT JOIN user_sub_menu usm ON usm.menu_id = um.id AND usm.is_active = 1
                          ORDER BY um.menu, usm.title";

                $result = $conn->query($query);
                if ($result) {
                    while ($row = $result->fetch_assoc()) {
                        $menuName = $row['menu'];
                        $submenuTitle = $row['submenu_title'];

                        if (!empty($submenuTitle)) {
                            $slug = normalizeModuleName($submenuTitle);
                            $allowed = ($userPermission && $userPermission->can($slug, 'view'));
                            if ($allowed) {
                                $renderedSlugs[$slug] = true;
                                if (!isset($menus[$menuName])) {
                                    $menus[$menuName] = [
                                        'icon' => $row['icon'] ?: 'fa fa-folder',
                                        'submenus' => [],
                                    ];
                                }
                                $menus[$menuName]['submenus'][] = [
                                    'title' => $submenuTitle,
                                    'url' => $slug . '.php',
                                ];
                            }
                        } else {
                            $slug = normalizeModuleName($menuName);
                            $allowed = ($userPermission && $userPermission->can($slug, 'view'));
                            if ($allowed) {
                                $renderedSlugs[$slug] = true;
                                if (!isset($menus[$menuName])) {
                                    $menus[$menuName] = [
                                        'icon' => $row['icon'] ?: 'fa fa-folder',
                                        'submenus' => [],
                                    ];
                                }
                            }
                        }
                    }
                    $result->free();
                }

                // Also show CRUD modules from crud_history not yet placed in user_menu / user_sub_menu
                try {
                    $chkCrud = @$conn->query("SHOW TABLES LIKE 'crud_history'");
                    if ($chkCrud instanceof mysqli_result && $chkCrud->num_rows > 0) {
                        $chkCrud->free();
                        $resCrud = $conn->query('SELECT file_name, module_title FROM crud_history ORDER BY module_title');
                        if ($resCrud) {
                            while ($cm = $resCrud->fetch_assoc()) {
                                $slug = normalizeModuleName($cm['file_name']);
                                if ($slug === '' || isset($renderedSlugs[$slug])) {
                                    continue;
                                }
                                $allowed = ($userPermission && $userPermission->can($slug, 'view'));
                                if ($allowed) {
                                    $renderedSlugs[$slug] = true;
                                    $menus[$cm['module_title']] = [
                                        'icon' => 'fa fa-table',
                                        'slug' => $slug,
                                        'submenus' => [],
                                    ];
                                }
                            }
                            $resCrud->free();
                        }
                    }
                } catch (Throwable $e) {
                    // Ignore if crud_history does not exist yet
                }
            }
            ?>

            <?php foreach ($menus as $menuName => $menuData): ?>
                <?php if (empty($menuData['submenus'])): ?>
                    <?php
                    $menuSlug = $menuData['slug'] ?? normalizeModuleName($menuName);
                    $menuUrl = $menuSlug . '.php';
                    ?>
                    <li class="<?= $currentPage === $menuUrl ? 'active' : '' ?>">
                        <a href="<?= e($menuUrl) ?>">
                            <i class="<?= e($menuData['icon']) ?>"></i>
                            <span class="nav-label"><?= e($menuName) ?></span>
                        </a>
                    </li>
                <?php else: ?>
                    <?php
                    $subActive = false;
                    foreach ($menuData['submenus'] as $sm) {
                        if ($sm['url'] === $currentPage) {
                            $subActive = true;
                            break;
                        }
                    }
                    ?>
                    <li class="<?= $subActive ? 'active' : '' ?>">
                        <a href="#">
                            <i class="<?= e($menuData['icon']) ?>"></i>
                            <span class="nav-label"><?= e($menuName) ?></span>
                            <span class="fa arrow"></span>
                        </a>
                        <ul class="nav nav-second-level collapse <?= $subActive ? 'in' : '' ?>">
                            <?php foreach ($menuData['submenus'] as $submenu): ?>
                                <li class="<?= $currentPage === $submenu['url'] ? 'active' : '' ?>">
                                    <a href="<?= e($submenu['url']) ?>"><?= e($submenu['title']) ?></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </div>
</nav>
<?php endif; ?>
