<?php
// TODO: Middleware para filtro multi-tenant
// - Agregar WHERE owner_id = ? a queries
// - Prevenir acceso a datos de otros usuarios
// - Aplicar automáticamente en controllers

class OwnerScope
{
    public static function apply(string $sql, int $userId): string
    {
        // TODO: Agregar filtro owner_id a query SQL
        return $sql . " AND owner_id = $userId";
    }
}
