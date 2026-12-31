<?php
/**
 * Permission Helper Class
 * Handles role-based permission checks for modules using default-deny (fail-closed).
 */
class Permission
{
    private $conn;
    private $roleId;
    private $userLevel;
    private $permissions = [];
    private $hasAnyPermissions = false;

    public function __construct($conn, $roleId, $userLevel = null)
    {
        $this->conn = $conn;
        $this->roleId = (int)$roleId;
        $this->userLevel = $userLevel;
        $this->loadPermissions();
    }

    private function normalize($module)
    {
        if (function_exists('normalizeModuleName')) {
            return normalizeModuleName($module);
        }
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim((string)$module)));
        return trim($slug, '_');
    }

    /**
     * Load all permissions for the current role
     */
    private function loadPermissions()
    {
        if (!$this->roleId || !($this->conn instanceof mysqli)) {
            return;
        }

        $stmt = $this->conn->prepare("SELECT module_name, can_view, can_create, can_update, can_delete FROM role_permissions WHERE role_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $this->roleId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $this->hasAnyPermissions = true;
                    $moduleKey = $this->normalize($row['module_name']);
                    if ($moduleKey === '') {
                        continue;
                    }
                    $this->permissions[$moduleKey] = [
                        'view' => (bool)$row['can_view'],
                        'create' => (bool)$row['can_create'],
                        'update' => (bool)$row['can_update'],
                        'delete' => (bool)$row['can_delete']
                    ];
                }
                $result->free();
            }
            $stmt->close();
        }
    }

    public function hasPermissionsConfigured()
    {
        return $this->hasAnyPermissions;
    }

    /**
     * SuperAdmin always has full access.
     * All other roles follow fail-closed (default-deny).
     */
    public function hasPermission($module, $action)
    {
        if ($this->userLevel === 'SuperAdmin') {
            return true;
        }

        $module = $this->normalize($module);
        $action = strtolower(trim((string)$action));

        return !empty($this->permissions[$module][$action]);
    }

    public function can($module, $action)
    {
        return $this->hasPermission($module, $action);
    }

    public function canAny($module, $actions)
    {
        foreach ($actions as $action) {
            if ($this->hasPermission($module, $action)) {
                return true;
            }
        }
        return false;
    }

    public function canAll($module, $actions)
    {
        foreach ($actions as $action) {
            if (!$this->hasPermission($module, $action)) {
                return false;
            }
        }
        return true;
    }

    public function getAllPermissions()
    {
        return $this->permissions;
    }

    /**
     * Static method to get available modules from database
     */
    public static function getAvailableModules($conn)
    {
        $modules = [];
        $normalize = function ($name) {
            if (function_exists('normalizeModuleName')) {
                return normalizeModuleName($name);
            }
            return trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim((string)$name))), '_');
        };

        $result = $conn->query("SELECT DISTINCT title FROM user_sub_menu WHERE is_active = 1 ORDER BY title");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $key = $normalize($row['title']);
                if ($key !== '') {
                    $modules[$key] = $row['title'];
                }
            }
            $result->free();
        }

        $result = $conn->query("SELECT menu FROM user_menu um WHERE NOT EXISTS (SELECT 1 FROM user_sub_menu usm WHERE usm.menu_id = um.id AND usm.is_active = 1) ORDER BY menu");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $key = $normalize($row['menu']);
                if ($key !== '' && !isset($modules[$key])) {
                    $modules[$key] = $row['menu'];
                }
            }
            $result->free();
        }

        return $modules;
    }
}
