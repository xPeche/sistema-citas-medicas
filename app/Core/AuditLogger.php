<?php

class AuditLogger
{
    public static function record(
        string $action,
        string $entity,
        ?int $entityId = null,
        ?array $actor = null
    ): void
    {
        $user = $actor ?? ($_SESSION['user'] ?? []);
        $actorId = isset($user['id']) && (int) $user['id'] > 0 ? (int) $user['id'] : null;
        $role = SessionManager::normalizeRole($user['role'] ?? 'anonymous');

        $stmt = Database::getConnection()->prepare(
            'INSERT INTO AuditLog (idUsuario, rol, accion, entidad, idEntidad)
             VALUES (:idUsuario, :rol, :accion, :entidad, :idEntidad)'
        );
        $stmt->execute([
            'idUsuario' => $actorId,
            'rol' => $role !== '' ? $role : 'anonymous',
            'accion' => $action,
            'entidad' => $entity,
            'idEntidad' => $entityId,
        ]);
    }
}
