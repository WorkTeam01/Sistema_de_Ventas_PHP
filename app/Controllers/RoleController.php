<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;

class RoleController extends Controller
{
    /**
     * Muestra el listado de todos los roles con modales para crear y editar.
     */
    public function index(): void
    {
        $roleModel = new Role();
        $roles_datos = $roleModel->all();

        $this->renderWithLayout('views/roles/index.php', array_merge(
            $this->sessionData(),
            [
                'roles_datos' => $roles_datos,
                'csrf_token'  => Auth::generateCsrfToken(),
                'pageScripts' => ['/js/modules/roles/roles-datatable.js', '/js/modules/roles/roles-modals.js'],
            ]
        ), true, ['datatable', 'validation']);
    }

    /**
     * Guarda un nuevo rol (AJAX).
     */
    public function store(): void
    {
        $this->validateCsrfOrFailJson();

        $rol = $this->postString('rol');

        if ($rol === '') {
            $this->json(['success' => false, 'message' => 'El nombre del rol es obligatorio.']);
            return;
        }

        $roleModel = new Role();

        if ($roleModel->nameExists($rol)) {
            $this->json(['success' => false, 'message' => 'Ya existe un rol con ese nombre.']);
            return;
        }

        $newId = $roleModel->create(['rol' => $rol]);

        if ($newId) {
            ActivityLog::record('create', 'role', (int)$newId, "Rol '{$rol}' creado");
            $this->json(['success' => true, 'message' => 'Rol creado exitosamente.']);
            return;
        }

        $this->json(['success' => false, 'message' => 'Error al crear el rol.']);
    }

    /**
     * Retorna los datos de un rol en JSON (AJAX — para pre-llenar el modal de edición).
     *
     * @param int|null $id
     */
    public function show(?int $id = null): void
    {
        $id = $id ?? (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            $this->json(['success' => false, 'message' => 'ID de rol inválido.']);
            return;
        }

        $roleModel = new Role();
        $role = $roleModel->find($id);

        if ($role) {
            $this->json(['success' => true, 'data' => $role]);
            return;
        }

        $this->json(['success' => false, 'message' => 'Rol no encontrado.']);
    }

    /**
     * Actualiza un rol existente (AJAX).
     *
     * @param int|null $id
     */
    public function update(?int $id = null): void
    {
        $this->validateCsrfOrFailJson();

        $id = $id ?? (int)($_POST['id'] ?? 0);
        $rol = $this->postString('rol');

        if ($id <= 0 || $rol === '') {
            $this->json(['success' => false, 'message' => 'Datos inválidos para actualizar el rol.']);
            return;
        }

        $roleModel = new Role();

        $previousRole = $roleModel->find($id);

        if (!$previousRole) {
            $this->json(['success' => false, 'message' => 'Rol no encontrado.']);
            return;
        }

        if ($roleModel->nameExists($rol, $id)) {
            $this->json(['success' => false, 'message' => 'Ya existe otro rol con ese nombre.']);
            return;
        }

        if ($roleModel->update($id, ['rol' => $rol])) {
            ActivityLog::record(
                'update',
                'role',
                $id,
                "Rol '{$previousRole['rol']}' renombrado a '{$rol}'",
                ['rol' => $previousRole['rol']],
                ['rol' => $rol]
            );
            $this->json(['success' => true, 'message' => 'Rol actualizado exitosamente.']);
            return;
        }

        $this->json(['success' => false, 'message' => 'Error al actualizar el rol.']);
    }

    /**
     * Verifica si el nombre del rol ya existe (AJAX — jQuery Validate remote).
     *
     * jQuery Validate espera:
     * - true  → validación pasa (nombre disponible)
     * - string → validación falla (mensaje de error)
     */
    public function checkNombre(): void
    {
        $rol = $this->postString('rol');
        $id = $this->input('id');

        if ($id === '' || $id === 'null') {
            $id = null;
        } elseif ($id !== null) {
            $id = (int)$id;
        }

        if ($rol === '') {
            echo json_encode(true);
            exit;
        }

        $roleModel = new Role();
        $exists = $roleModel->nameExists($rol, $id);

        echo json_encode($exists ? 'Ya existe un rol con este nombre.' : true);
        exit;
    }

    /**
     * Muestra la vista de asignación de permisos de un rol
     * (checkboxes agrupados por módulo).
     *
     * @param int|null $id
     */
    public function permisos(?int $id = null): void
    {
        $id = $id ?? (int)($_GET['id'] ?? 0);

        $roleModel = new Role();
        $role = $roleModel->find($id);

        if (!$role) {
            $this->flash('Rol no encontrado.', 'error');
            $this->redirect(BASE_URL . '/roles');
        }

        $permissionModel = new Permission();

        $this->renderWithLayout('views/roles/permisos.php', array_merge(
            $this->sessionData(),
            [
                'role'                => $role,
                'permisos_agrupados'  => $permissionModel->allGroupedByModulo(),
                'permisos_asignados'  => $roleModel->getAssignedPermissionIds($id),
                'csrf_token'          => Auth::generateCsrfToken(),
                'pageScripts'         => ['/js/modules/roles/roles-permisos.js'],
            ]
        ));
    }

    /**
     * Sincroniza el conjunto de permisos asignados a un rol (AJAX).
     * Incrementa permisos_version para invalidar la caché de sesión de otros usuarios
     * del rol; si el admin edita su propio rol, refresca sus permisos de inmediato.
     *
     * @param int|null $id
     */
    public function syncPermisos(?int $id = null): void
    {
        $this->validateCsrfOrFailJson();

        $id = $id ?? (int)($_POST['id'] ?? 0);

        $roleModel = new Role();

        $role = $roleModel->find($id);

        if ($id <= 0 || !$role) {
            $this->json(['success' => false, 'message' => 'Rol no encontrado.']);
        }

        $previousPermissionIds = $roleModel->getAssignedPermissionIds($id);
        $permisos = array_map('intval', (array)($_POST['permisos'] ?? []));

        $permissionModel = new Permission();

        // Solo un superusuario puede otorgar is_superadmin o tocar un rol que ya
        // lo tiene: con manage_roles bastaba para escalarse a superusuario.
        if (!Auth::isAdmin()
            && (in_array('is_superadmin', $permissionModel->findClavesByIds($permisos), true)
                || $roleModel->grantsSuperadmin($id))) {
            $this->json([
                'success' => false,
                'message' => 'Solo un superusuario puede gestionar los permisos de superusuario.',
            ]);
        }

        if ($roleModel->isLastSuperadminRole($id)
            && !in_array('is_superadmin', $permissionModel->findClavesByIds($permisos), true)) {
            $this->json([
                'success' => false,
                'message' => 'Este es el único rol con permiso de superusuario; no se le puede quitar.',
            ]);
        }

        if (!$roleModel->syncPermissions($id, $permisos)) {
            $this->json(['success' => false, 'message' => 'Error al actualizar los permisos del rol.']);
        }

        ActivityLog::record(
            'permission_change',
            'role',
            $id,
            "Permisos actualizados para el rol '{$role['rol']}'",
            ['permisos' => $permissionModel->findClavesByIds($previousPermissionIds)],
            ['permisos' => $permissionModel->findClavesByIds($permisos)]
        );

        $usuario = Auth::user();
        if ($usuario && (int)$usuario['id_rol'] === $id) {
            Auth::refreshPermissions();
        }

        $this->json(['success' => true, 'message' => 'Permisos actualizados exitosamente.']);
    }
}
