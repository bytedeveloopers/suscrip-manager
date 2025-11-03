<?php
// TODO: Modelo de Usuario
// - Campos: id, email, password_hash, name, created_at
// - Métodos: authenticate, create, findById
// - Validaciones de email único

class User
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // TODO: Autenticar usuario por email/password
    public function authenticate(string $email, string $password): ?array
    {
        // TODO: Buscar usuario y verificar password hash
        return null;
    }

    // TODO: Crear nuevo usuario
    public function create(array $data): int
    {
        // TODO: Hash password, insertar en BD
        return 0;
    }

    // TODO: Buscar usuario por ID
    public function findById(int $id): ?array
    {
        // TODO: SELECT user by id
        return null;
    }
}
