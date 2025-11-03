<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../models/AppAccount.php';
require_once __DIR__ . '/../config/session.php';

class AccountsController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getDbConnection();
    }

    // GET /api/accounts - Listar cuentas del owner
    public function getAll(): void
    {
        $user = requireAuth();
        $model = new AppAccount($this->pdo);

        $page = (int)($_GET['page'] ?? 1);
        $limit = min((int)($_GET['limit'] ?? 20), 100); // Max 100 por página

        try {
            $result = $model->getAllByOwner($user['user_id'], $page, $limit);
            Response::success($result);
        } catch (Exception $e) {
            Response::error('Error al obtener cuentas', 'DATABASE_ERROR', 500);
        }
    }

    // POST /api/accounts - Crear nueva cuenta
    public function create(): void
    {
        $user = requireAuth();
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data) {
            Response::error('Datos requeridos', 'MISSING_DATA', 400);
        }

        // Agregar owner_id del usuario autenticado
        $data['owner_id'] = $user['user_id'];

        try {
            $model = new AppAccount($this->pdo);
            $account = $model->create($data);

            Response::success([
                'account' => $account,
                'message' => 'Cuenta creada exitosamente'
            ], 201);
        } catch (Exception $e) {
            $message = $e->getMessage();
            $code = 'VALIDATION_ERROR';

            // Mapear códigos de error específicos
            if (str_contains($message, 'DUPLICATE_EMAIL')) {
                $code = 'ACCOUNT_DUPLICATE_EMAIL';
                $message = 'Ya existe una cuenta con este correo para esta app';
            } elseif (str_contains($message, 'INVALID_CAPACITY')) {
                $code = 'INVALID_CAPACITY';
                $message = 'La capacidad debe ser mínimo 1 usuario';
            } elseif (str_contains($message, 'INVALID_CYCLE')) {
                $code = 'INVALID_CYCLE';
                $message = 'El ciclo debe ser mensual o anual';
            } elseif (str_contains($message, 'Campo requerido')) {
                $code = 'MISSING_FIELDS';
            }

            Response::error($message, $code, $e->getCode() ?: 400);
        }
    }

    // PATCH /api/accounts/:id - Actualizar cuenta
    public function update(int $id): void
    {
        $user = requireAuth();
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data) {
            Response::error('Datos requeridos', 'MISSING_DATA', 400);
        }

        try {
            $model = new AppAccount($this->pdo);
            $account = $model->update($id, $user['user_id'], $data);

            Response::success([
                'account' => $account,
                'message' => 'Cuenta actualizada exitosamente'
            ]);
        } catch (Exception $e) {
            $message = $e->getMessage();
            $code = 'VALIDATION_ERROR';

            if ($message === 'NOT_FOUND') {
                $code = 'NOT_FOUND';
                $message = 'Cuenta no encontrada';
            } elseif (str_contains($message, 'DUPLICATE_EMAIL')) {
                $code = 'ACCOUNT_DUPLICATE_EMAIL';
                $message = 'Ya existe una cuenta con este correo para esta app';
            } elseif (str_contains($message, 'INVALID_CAPACITY')) {
                $code = 'INVALID_CAPACITY';
                $message = 'La capacidad debe ser mínimo 1 usuario';
            } elseif (str_contains($message, 'INVALID_CYCLE')) {
                $code = 'INVALID_CYCLE';
                $message = 'El ciclo debe ser mensual o anual';
            }

            Response::error($message, $code, $e->getCode() ?: 400);
        }
    }

    // DELETE /api/accounts/:id - Eliminar cuenta
    public function delete(int $id): void
    {
        $user = requireAuth();

        try {
            $model = new AppAccount($this->pdo);
            $deleted = $model->delete($id, $user['user_id']);

            if (!$deleted) {
                Response::error('Cuenta no encontrada', 'NOT_FOUND', 404);
            }

            Response::noContent();
        } catch (Exception $e) {
            Response::error('Error al eliminar cuenta', 'DATABASE_ERROR', 500);
        }
    }

    // GET /api/accounts/:id - Obtener cuenta específica
    public function getById(int $id): void
    {
        $user = requireAuth();

        try {
            $model = new AppAccount($this->pdo);
            $account = $model->getById($id, $user['user_id']);

            if (!$account) {
                Response::error('Cuenta no encontrada', 'NOT_FOUND', 404);
            }

            Response::success(['account' => $account]);
        } catch (Exception $e) {
            Response::error('Error al obtener cuenta', 'DATABASE_ERROR', 500);
        }
    }
}
