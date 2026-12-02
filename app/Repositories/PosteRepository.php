<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PosteRepository
{
    private ?bool $archiveSchema = null;

    public function hasArchiveSchema(): bool
    {
        if ($this->archiveSchema !== null) return $this->archiveSchema;
        $db = Database::getConnection();
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            return $this->archiveSchema = in_array('archive', $db->query('PRAGMA table_info(postes)')->fetchAll(PDO::FETCH_COLUMN, 1), true);
        }
        return $this->archiveSchema = $db->query("SHOW COLUMNS FROM postes LIKE 'archive'")->fetch() !== false;
    }

    private function activeFilter(): string
    {
        return $this->hasArchiveSchema() ? ' AND p.archive = 0' : '';
    }

    public function findAll(?int $caserneId = null, bool $includeArchived = false): array
    {
        $connection = Database::getConnection();

        $sql = '
            SELECT
                p.id,
                p.nom,
                p.code,
                p.caserne_id
            FROM postes p
            WHERE 1=1 ' . ($includeArchived ? '' : $this->activeFilter()) . '
            ' . ($caserneId !== null ? 'AND p.caserne_id = :caserne_id' : '') . '
            ORDER BY p.nom ASC
        ';

        $statement = $connection->prepare($sql);
        $statement->execute($caserneId !== null ? ['caserne_id' => $caserneId] : []);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findAllDetailed(?int $caserneId = null): array
    {
        $connection = Database::getConnection();

        $sql = '
            SELECT
                p.id,
                p.nom,
                p.code,
                p.type_vehicule_id,
                p.caserne_id,
                tv.nom AS type_vehicule
            FROM postes p
            INNER JOIN type_vehicules tv ON tv.id = p.type_vehicule_id
            WHERE 1=1 ' . $this->activeFilter() . '
            ' . ($caserneId !== null ? 'AND p.caserne_id = :caserne_id' : '') . '
            ORDER BY p.nom ASC
        ';

        $statement = $connection->prepare($sql);
        $statement->execute($caserneId !== null ? ['caserne_id' => $caserneId] : []);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByVehicleId(int $vehicleId, ?int $caserneId = null): array
    {
        $connection = Database::getConnection();

        $sql = '
            SELECT
                p.id,
                p.nom,
                p.code,
                p.caserne_id
            FROM postes p
            INNER JOIN vehicules v
                ON v.type_vehicule_id = p.type_vehicule_id
            WHERE v.id = :vehicle_id
              ' . $this->activeFilter() . '
              ' . ($caserneId !== null ? 'AND v.caserne_id = :caserne_id AND p.caserne_id = :caserne_id' : '') . '
            ORDER BY p.nom ASC
        ';

        $statement = $connection->prepare($sql);

        $params = ['vehicle_id' => $vehicleId];
        if ($caserneId !== null) {
            $params['caserne_id'] = $caserneId;
        }

        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByTypeIdDetailed(int $typeVehiculeId, ?int $caserneId = null, bool $includeArchived = false): array
    {
        $connection = Database::getConnection();

        $sql = '
            SELECT
                p.id,
                p.nom,
                p.code,
                p.type_vehicule_id,
                p.caserne_id,
                ' . ($this->hasArchiveSchema() ? 'p.archive' : '0 AS archive') . ',
                tv.nom AS type_vehicule
            FROM postes p
            INNER JOIN type_vehicules tv ON tv.id = p.type_vehicule_id
            WHERE p.type_vehicule_id = :type_vehicule_id
              ' . ($includeArchived ? '' : $this->activeFilter()) . '
              ' . ($caserneId !== null ? 'AND p.caserne_id = :caserne_id' : '') . '
            ORDER BY p.nom ASC
        ';

        $statement = $connection->prepare($sql);
        $params = ['type_vehicule_id' => $typeVehiculeId];
        if ($caserneId !== null) {
            $params['caserne_id'] = $caserneId;
        }
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id, ?int $caserneId = null): ?array
    {
        $connection = Database::getConnection();

        $sql = '
            SELECT
                p.id,
                p.nom,
                p.code,
                p.type_vehicule_id,
                p.caserne_id,
                ' . ($this->hasArchiveSchema() ? 'p.archive' : '0 AS archive') . ',
                tv.nom AS type_vehicule
            FROM postes p
            INNER JOIN type_vehicules tv
                ON tv.id = p.type_vehicule_id
            WHERE p.id = :id
              ' . ($caserneId !== null ? 'AND p.caserne_id = :caserne_id' : '') . '
        ';

        $statement = $connection->prepare($sql);

        $params = ['id' => $id];
        if ($caserneId !== null) {
            $params['caserne_id'] = $caserneId;
        }

        $statement->execute($params);

        $poste = $statement->fetch(PDO::FETCH_ASSOC);

        if ($poste === false) {
            return null;
        }

        return $poste;
    }

    public function findByIdForVehicle(int $posteId, int $vehicleId, ?int $caserneId = null): ?array
    {
        $connection = Database::getConnection();

        $sql = '
            SELECT
                p.id,
                p.nom,
                p.code,
                p.caserne_id,
                tv.nom AS type_vehicule
            FROM postes p
            INNER JOIN type_vehicules tv
                ON tv.id = p.type_vehicule_id
            INNER JOIN vehicules v
                ON v.type_vehicule_id = p.type_vehicule_id
            WHERE p.id = :poste_id
              ' . $this->activeFilter() . '
              AND v.id = :vehicle_id
              ' . ($caserneId !== null ? 'AND p.caserne_id = :caserne_id AND v.caserne_id = :caserne_id' : '') . '
        ';

        $statement = $connection->prepare($sql);

        $params = [
            'poste_id' => $posteId,
            'vehicle_id' => $vehicleId,
        ];

        if ($caserneId !== null) {
            $params['caserne_id'] = $caserneId;
        }

        $statement->execute($params);

        $poste = $statement->fetch(PDO::FETCH_ASSOC);

        if ($poste === false) {
            return null;
        }

        return $poste;
    }

    public function create(string $name, string $code, int $typeVehiculeId, int $caserneId): bool
    {
        $connection = Database::getConnection();

        $sql = '
            INSERT INTO postes (caserne_id, nom, code, type_vehicule_id)
            VALUES (:caserne_id, :nom, :code, :type_vehicule_id)
        ';

        $statement = $connection->prepare($sql);

        return $statement->execute([
            'caserne_id' => $caserneId,
            'nom' => $name,
            'code' => $code,
            'type_vehicule_id' => $typeVehiculeId,
        ]);
    }

    public function update(int $id, string $name, string $code, int $typeVehiculeId, int $caserneId): bool
    {
        $connection = Database::getConnection();

        $sql = '
            UPDATE postes
            SET nom = :nom,
                code = :code,
                type_vehicule_id = :type_vehicule_id
            WHERE id = :id
              AND caserne_id = :caserne_id
              ' . ($this->hasArchiveSchema() ? 'AND archive = 0' : '') . '
        ';

        $statement = $connection->prepare($sql);

        return $statement->execute([
            'id' => $id,
            'caserne_id' => $caserneId,
            'nom' => $name,
            'code' => $code,
            'type_vehicule_id' => $typeVehiculeId,
        ]);
    }

    public function setArchived(int $id, int $caserneId, bool $archived): bool
    {
        if (!$this->hasArchiveSchema()) return false;
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $lock = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $poste = $db->prepare('SELECT id FROM postes WHERE id = :id AND caserne_id = :caserne' . $lock);
            $poste->execute(['id' => $id, 'caserne' => $caserneId]);
            if ($poste->fetchColumn() === false) { $db->rollBack(); return false; }
            // Inactive controls also need their poste when reactivated or copied.
            $controls = $db->prepare('SELECT 1 FROM controles WHERE poste_id = :id LIMIT 1');
            $controls->execute(['id' => $id]);
            if ($archived && $controls->fetchColumn() !== false) { $db->rollBack(); return false; }
            $save = $db->prepare('UPDATE postes SET archive = :archive WHERE id = :id AND caserne_id = :caserne');
            $save->execute(['archive' => $archived ? 1 : 0, 'id' => $id, 'caserne' => $caserneId]);
            $db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }

    public function delete(int $id, int $caserneId): bool
    {
        $connection = Database::getConnection();
        $statement = $connection->prepare('DELETE FROM postes WHERE id = :id AND caserne_id = :caserne_id');

        return $statement->execute(['id' => $id, 'caserne_id' => $caserneId]);
    }
}
