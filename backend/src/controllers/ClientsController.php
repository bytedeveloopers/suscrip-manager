<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../models/Client.php';
require_once __DIR__ . '/../config/session.php';

class ClientsController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getDbConnection();
    }

    // GET /api/clients - Listar clientes con búsqueda y paginación
    public function getAll(): void
    {
        $user = requireAuth();
        $model = new Client($this->pdo);

        $search = $_GET['buscar'] ?? $_GET['search'] ?? '';
        $page = max(1, (int)($_GET['pagina'] ?? $_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['por_pagina'] ?? $_GET['limit'] ?? 20))); // Entre 1 y 100

        try {
            $ownerId = getCurrentUserId();
            $result = $model->getAllByOwner($ownerId, $search, $page, $limit);
            Response::success($result);
        } catch (Exception $e) {
            error_log("Error en getAll clients: " . $e->getMessage());
            Response::error('Error al obtener clientes', 'DATABASE_ERROR', 500);
        }
    }

    // GET /api/clients/:id - Obtener cliente por ID
    public function getById(int $id): void
    {
        $user = requireAuth();
        $model = new Client($this->pdo);

        try {
            $ownerId = getCurrentUserId();
            $client = $model->getById($id, $ownerId);

            if (!$client) {
                Response::error('Cliente no encontrado', 'CLIENT_NOT_FOUND', 404);
                return;
            }

            Response::success(['client' => $client]);
        } catch (Exception $e) {
            error_log("Error en getById client: " . $e->getMessage());
            Response::error('Error al obtener cliente', 'DATABASE_ERROR', 500);
        }
    }

    // POST /api/clients - Crear nuevo cliente
    public function create(): void
    {
        $user = requireAuth();
        $model = new Client($this->pdo);

        // Obtener datos JSON
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (!$data) {
            Response::error('Datos JSON faltantes o inválidos', 'MISSING_DATA', 400);
            return;
        }

        try {
            $ownerId = getCurrentUserId();
            $data['owner_id'] = $ownerId;
            $client = $model->create($data);

            Response::success([
                'client' => $client,
                'message' => 'Cliente creado exitosamente'
            ], 201);
        } catch (Exception $e) {
            $this->handleException($e);
        }
    }

    // PATCH /api/clients/:id - Actualizar cliente
    public function update(int $id): void
    {
        $user = requireAuth();
        $model = new Client($this->pdo);

        // Obtener datos JSON
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (!$data) {
            Response::error('Datos JSON faltantes o inválidos', 'MISSING_DATA', 400);
            return;
        }

        try {
            $ownerId = getCurrentUserId();
            $client = $model->update($id, $ownerId, $data);

            Response::success([
                'client' => $client,
                'message' => 'Cliente actualizado exitosamente'
            ]);
        } catch (Exception $e) {
            $this->handleException($e);
        }
    }

    // DELETE /api/clients/:id - Eliminar cliente
    public function delete(int $id): void
    {
        $user = requireAuth();
        $model = new Client($this->pdo);

        try {
            $ownerId = getCurrentUserId();
            $deleted = $model->delete($id, $ownerId);

            if ($deleted) {
                Response::success([], 204);
            } else {
                Response::error('Cliente no encontrado', 'CLIENT_NOT_FOUND', 404);
            }
        } catch (Exception $e) {
            $this->handleException($e);
        }
    }

    // Manejo centralizado de excepciones
    private function handleException(Exception $e): void
    {
        $message = $e->getMessage();
        $code = $e->getCode();

        switch ($message) {
            case 'VALIDATION_ERROR':
                Response::error('Datos inválidos', 'VALIDATION_ERROR', 422, [
                    'errors' => $e->errors ?? []
                ]);
                break;

            case 'CLIENT_NOT_FOUND':
                Response::error('Cliente no encontrado', 'CLIENT_NOT_FOUND', 404);
                break;

            case 'CLIENT_HAS_SUBSCRIPTIONS':
                Response::error('No se puede eliminar cliente con suscripciones activas', 'CLIENT_HAS_SUBSCRIPTIONS', 409);
                break;

            default:
                error_log("Error no manejado en ClientsController: " . $message);
                Response::error('Error interno del servidor', 'INTERNAL_ERROR', 500);
        }
    }
}
