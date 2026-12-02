<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\UserRepository;
use App\Validators\FormValidator;
use App\Validators\PasswordValidator;

final class UserController extends Controller
{
    private const USER_LABELS = [
        'username' => 'Usuario',
        'name' => 'Nombre',
        'email' => 'Correo',
        'role_id' => 'Rol',
        'password' => 'Contraseña',
        'password_confirmation' => 'Confirmación',
    ];

    public function __construct(
        private readonly Database $db,
        private readonly UserRepository $users,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->view('admin/users/index', [
            'title' => 'Administradores',
            'users' => $this->users->all(),
            'tempPassword' => $this->session()->getFlash('temp_password'),
        ]);
    }

    public function create(): Response
    {
        return $this->view('admin/users/form', [
            'title' => 'Nuevo administrador',
            'adminUser' => null,
            'roles' => $this->assignableRoles(),
            'policy' => (array) config('security.password'),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = FormValidator::validate($request->post(), [
            'username' => 'required|string|min:3|max:50',
            'name' => 'required|string|min:2|max:120',
            'email' => 'nullable|string|max:190',
            'role_id' => 'required|int|min:1',
        ], self::USER_LABELS);

        $username = mb_strtolower((string) $data['username']);
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            throw new ValidationException(
                ['username' => 'Use 3 a 50 caracteres: minúsculas, números, punto, guion o guion bajo.'],
                'Revisa los campos marcados.'
            );
        }
        if ($this->users->exists($username)) {
            throw new ValidationException(['username' => 'Ese nombre de usuario ya está en uso.'], 'Revisa los campos marcados.');
        }

        $email = $this->normalizeEmail($data['email'] ?? null);
        $this->assertEmailAvailable($email, null);

        $role = $this->findRole((int) $data['role_id']);
        if ($role === null) {
            throw new ValidationException(['role_id' => 'El rol seleccionado no existe.'], 'Revisa los campos marcados.');
        }

        $password = is_string($request->input('password')) ? (string) $request->input('password') : '';
        $confirmation = is_string($request->input('password_confirmation')) ? (string) $request->input('password_confirmation') : '';
        if ($password === '') {
            throw new ValidationException(['password' => 'La contraseña es obligatoria.'], 'Revisa los campos marcados.');
        }
        if ($password !== $confirmation) {
            throw new ValidationException(['password_confirmation' => 'La confirmación no coincide.'], 'Revisa los campos marcados.');
        }
        $pwdErrors = PasswordValidator::validate($password, $username);
        if ($pwdErrors !== []) {
            throw new ValidationException(['password' => implode(' ', $pwdErrors)], 'La contraseña no cumple la política.');
        }

        $id = $this->users->create([
            'username' => $username,
            'name' => (string) $data['name'],
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role_id' => (int) $role['id'],
            'is_active' => 1,
            'must_change_password' => 1,
            'created_by' => $this->user()['id'],
        ]);
        unset($password, $confirmation);

        $this->audit('user.created', 'user', $id, "Administrador creado: {$username}", ['role' => $role['slug']], $request);
        $this->flash('success', 'Administrador creado. Deberá cambiar la contraseña en el primer acceso.');
        return $this->redirect('/admin/usuarios');
    }

    public function edit(Request $request): Response
    {
        $adminUser = $this->findUser($request);
        return $this->view('admin/users/form', [
            'title' => 'Editar administrador',
            'adminUser' => $adminUser,
            'roles' => $this->assignableRoles(),
            'policy' => (array) config('security.password'),
        ]);
    }

    public function update(Request $request): Response
    {
        $adminUser = $this->findUser($request);
        $data = FormValidator::validate($request->post(), [
            'name' => 'required|string|min:2|max:120',
            'email' => 'nullable|string|max:190',
            'role_id' => 'required|int|min:1',
            'is_active' => 'bool',
        ], self::USER_LABELS);

        $email = $this->normalizeEmail($data['email'] ?? null);
        $this->assertEmailAvailable($email, (int) $adminUser['id']);

        $role = $this->findRole((int) $data['role_id']);
        if ($role === null) {
            throw new ValidationException(['role_id' => 'El rol seleccionado no existe.'], 'Revisa los campos marcados.');
        }

        $wasSuper = (int) $adminUser['is_super'] === 1 && (int) $adminUser['is_active'] === 1;
        $willBeSuper = (int) $role['is_super'] === 1;
        $willBeActive = (int) $data['is_active'] === 1;

        if ($wasSuper && (!$willBeSuper || !$willBeActive) && $this->users->countActiveSuperAdmins() <= 1) {
            throw new ValidationException(
                ['role_id' => 'No se puede desactivar ni degradar al último SuperAdministrador activo.'],
                'Acción no permitida.'
            );
        }

        if ((int) $adminUser['id'] === (int) $this->user()['id'] && !$willBeActive) {
            throw new ValidationException(
                ['is_active' => 'No puedes desactivar tu propia cuenta.'],
                'Acción no permitida.'
            );
        }

        $this->users->update((int) $adminUser['id'], [
            'name' => (string) $data['name'],
            'email' => $email,
            'role_id' => (int) $role['id'],
            'is_active' => $willBeActive ? 1 : 0,
        ]);

        $this->audit(
            'user.updated',
            'user',
            (int) $adminUser['id'],
            'Administrador actualizado: ' . $adminUser['username'],
            ['role' => $role['slug'], 'is_active' => $willBeActive],
            $request
        );
        $this->flash('success', 'Administrador actualizado.');
        return $this->redirect('/admin/usuarios');
    }

    public function resetPassword(Request $request): Response
    {
        $adminUser = $this->findUser($request);
        $password = is_string($request->input('password')) ? (string) $request->input('password') : '';
        $confirmation = is_string($request->input('password_confirmation')) ? (string) $request->input('password_confirmation') : '';

        if ($password === '') {
            throw new ValidationException(
                ['password' => 'Indica una contraseña temporal.'],
                'Revisa los campos marcados.'
            );
        }
        if ($password !== $confirmation) {
            throw new ValidationException(
                ['password_confirmation' => 'La confirmación no coincide.'],
                'Revisa los campos marcados.'
            );
        }
        $errors = PasswordValidator::validate($password, (string) $adminUser['username']);
        if ($errors !== []) {
            throw new ValidationException(['password' => implode(' ', $errors)], 'La contraseña no cumple la política.');
        }

        $this->users->update((int) $adminUser['id'], [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'must_change_password' => 1,
            'password_changed_at' => null,
        ]);
        unset($password, $confirmation);

        $this->audit(
            'user.password_reset',
            'user',
            (int) $adminUser['id'],
            'Contraseña restablecida: ' . $adminUser['username'],
            [],
            $request
        );
        $this->flash('success', 'Contraseña temporal asignada. El usuario deberá cambiarla al iniciar sesión. Comunícasela por un canal seguro.');
        return $this->redirect('/admin/usuarios/' . (int) $adminUser['id'] . '/editar');
    }

    public function toggle(Request $request): Response
    {
        $adminUser = $this->findUser($request);
        $activate = !(int) $adminUser['is_active'];

        if ((int) $adminUser['id'] === (int) $this->user()['id']) {
            $this->flash('error', 'No puedes desactivar tu propia cuenta.');
            return $this->redirect('/admin/usuarios');
        }

        if (!$activate && (int) $adminUser['is_super'] === 1 && $this->users->countActiveSuperAdmins() <= 1) {
            $this->flash('error', 'No se puede desactivar al último SuperAdministrador activo.');
            return $this->redirect('/admin/usuarios');
        }

        $this->users->update((int) $adminUser['id'], ['is_active' => $activate ? 1 : 0]);
        $this->audit(
            $activate ? 'user.activated' : 'user.deactivated',
            'user',
            (int) $adminUser['id'],
            ($activate ? 'Activado' : 'Desactivado') . ': ' . $adminUser['username'],
            [],
            $request
        );
        $this->flash('success', $activate ? 'Administrador activado.' : 'Administrador desactivado.');
        return $this->redirect('/admin/usuarios');
    }

    public function roles(Request $request): Response
    {
        $roles = $this->users->roles();
        $permissions = $this->db->fetchAll('SELECT * FROM permissions ORDER BY module, name');
        $matrix = [];
        foreach ($this->db->fetchAll('SELECT role_id, permission_id FROM role_permissions') as $row) {
            $matrix[(int) $row['role_id']][(int) $row['permission_id']] = true;
        }

        return $this->view('admin/users/roles', [
            'title' => 'Roles y permisos',
            'roles' => $roles,
            'permissions' => $permissions,
            'matrix' => $matrix,
            'editRole' => $request->int('editar') ? $this->findRole($request->int('editar')) : null,
        ]);
    }

    public function storeRole(Request $request): Response
    {
        $data = FormValidator::validate($request->post(), [
            'slug' => 'required|slug|max:50',
            'name' => 'required|string|min:2|max:100',
            'description' => 'nullable|string|max:255',
        ], ['slug' => 'Identificador', 'name' => 'Nombre', 'description' => 'Descripción']);

        if ($this->db->fetchValue('SELECT 1 FROM roles WHERE slug = ?', [$data['slug']])) {
            throw new ValidationException(['slug' => 'Ya existe un rol con ese identificador.'], 'Revisa los campos marcados.');
        }

        $permissionIds = $this->sanitizePermissionIds($request->input('permissions', []), false);
        $roleId = $this->db->transaction(function () use ($data, $permissionIds): int {
            $id = $this->db->insert('roles', [
                'slug' => $data['slug'],
                'name' => $data['name'],
                'description' => $data['description'],
                'is_system' => 0,
                'is_super' => 0,
            ]);
            $this->syncRolePermissions($id, $permissionIds);
            return $id;
        });

        $this->audit('role.created', 'role', $roleId, 'Rol creado: ' . $data['name'], ['slug' => $data['slug']], $request);
        $this->flash('success', 'Rol personalizado creado.');
        return $this->redirect('/admin/roles');
    }

    public function updateRole(Request $request): Response
    {
        $role = $this->findRole($this->routeId($request));
        if ($role === null) {
            $this->notFound('Rol no encontrado.');
        }

        $data = FormValidator::validate($request->post(), [
            'name' => 'required|string|min:2|max:100',
            'description' => 'nullable|string|max:255',
        ], ['name' => 'Nombre', 'description' => 'Descripción']);

        $isSuper = (int) $role['is_super'] === 1;
        $permissionIds = $isSuper
            ? $this->allPermissionIds()
            : $this->sanitizePermissionIds($request->input('permissions', []), false);

        $this->db->transaction(function () use ($role, $data, $permissionIds): void {
            $this->db->update('roles', [
                'name' => $data['name'],
                'description' => $data['description'],
            ], ['id' => (int) $role['id']]);
            $this->syncRolePermissions((int) $role['id'], $permissionIds);
        });

        $this->audit('role.updated', 'role', (int) $role['id'], 'Rol actualizado: ' . $data['name'], ['slug' => $role['slug']], $request);
        $this->flash('success', 'Rol actualizado.');
        return $this->redirect('/admin/roles');
    }

    /** @return array<int, array<string, mixed>> */
    private function assignableRoles(): array
    {
        return $this->users->roles();
    }

    /** @return array<string, mixed> */
    private function findUser(Request $request): array
    {
        $user = $this->users->find($this->routeId($request));
        if ($user === null) {
            $this->notFound('Administrador no encontrado.');
        }
        return $user;
    }

    /** @return array<string, mixed>|null */
    private function findRole(int $id): ?array
    {
        return $this->db->fetch('SELECT * FROM roles WHERE id = ?', [$id]);
    }

    private function normalizeEmail(mixed $email): ?string
    {
        if ($email === null || $email === '') {
            return null;
        }
        $email = mb_strtolower(trim((string) $email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException(['email' => 'El correo no es válido.'], 'Revisa los campos marcados.');
        }
        return mb_substr($email, 0, 190);
    }

    private function assertEmailAvailable(?string $email, ?int $exceptId): void
    {
        if ($email === null) {
            return;
        }
        $sql = 'SELECT id FROM users WHERE email = ? AND deleted_at IS NULL';
        $params = [$email];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        if ($this->db->fetchValue($sql, $params)) {
            throw new ValidationException(['email' => 'Ese correo ya está registrado.'], 'Revisa los campos marcados.');
        }
    }

    /**
     * @param mixed $raw
     * @return array<int, int>
     */
    private function sanitizePermissionIds(mixed $raw, bool $allowSensitive): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $value) {
            if (is_scalar($value) && ctype_digit((string) $value)) {
                $ids[] = (int) $value;
            }
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->fetchAll(
            "SELECT id, is_sensitive FROM permissions WHERE id IN ({$placeholders})",
            $ids
        );
        $valid = [];
        foreach ($rows as $row) {
            if (!$allowSensitive && (int) $row['is_sensitive'] === 1) {
                continue;
            }
            $valid[] = (int) $row['id'];
        }
        return $valid;
    }

    /** @return array<int, int> */
    private function allPermissionIds(): array
    {
        return array_map('intval', $this->db->fetchColumn('SELECT id FROM permissions'));
    }

    /** @param array<int, int> $permissionIds */
    private function syncRolePermissions(int $roleId, array $permissionIds): void
    {
        $this->db->execute('DELETE FROM role_permissions WHERE role_id = ?', [$roleId]);
        foreach ($permissionIds as $permissionId) {
            $this->db->insert('role_permissions', [
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ]);
        }
    }
}
