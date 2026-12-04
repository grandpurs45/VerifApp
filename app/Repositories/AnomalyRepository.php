<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use PDOException;

final class AnomalyRepository
{
    private ?bool $tableExists = null;
    private ?bool $assigneeColumnExists = null;
    private ?bool $occurrencesTableExists = null;
    private ?bool $treatmentHistoryTableExists = null;

    public function isAvailable(): bool
    {
        return $this->hasTable();
    }

    public function findAll(array $filters, ?int $caserneId = null): array
    {
        if (!$this->hasTable()) {
            return [];
        }

        $connection = Database::getConnection();
        $where = [];
        $params = [];

        if (isset($filters['id'])) {
            $where[] = 'a.id = :anomaly_id';
            $params['anomaly_id'] = (int) $filters['id'];
        }

        if ($caserneId !== null) {
            $where[] = 'v.caserne_id = :caserne_id';
            $params['caserne_id'] = $caserneId;
        }

        if (($filters['statut'] ?? '') !== '') {
            if (($filters['statut'] ?? '') === 'actives') {
                $where[] = "a.statut IN ('ouverte', 'en_cours')";
            } else {
                $where[] = 'a.statut = :statut';
                $params['statut'] = $filters['statut'];
            }
        }

        if (($filters['priorite'] ?? '') !== '') {
            $where[] = 'a.priorite = :priorite';
            $params['priorite'] = $filters['priorite'];
        }

        if (($filters['vehicule_id'] ?? '') !== '') {
            $where[] = 'v.vehicule_id = :vehicule_id';
            $params['vehicule_id'] = (int) $filters['vehicule_id'];
        }

        if (($filters['poste_id'] ?? '') !== '') {
            $where[] = 'v.poste_id = :poste_id';
            $params['poste_id'] = (int) $filters['poste_id'];
        }

        if (($filters['date_from'] ?? '') !== '') {
            $where[] = 'DATE(a.date_creation) >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }

        if (($filters['date_to'] ?? '') !== '') {
            $where[] = 'DATE(a.date_creation) <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        if (($filters['assigne_a'] ?? '') !== '') {
            if (($filters['assigne_a'] ?? '') === 'none') {
                $where[] = 'a.assigne_a IS NULL';
            } elseif (ctype_digit((string) $filters['assigne_a'])) {
                $where[] = 'a.assigne_a = :assigne_a';
                $params['assigne_a'] = (int) $filters['assigne_a'];
            }
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $assigneeSelect = $this->hasAssigneeColumn()
            ? 'a.assigne_a, COALESCE(ua.nom, ua.email) AS assigne_nom'
            : 'NULL AS assigne_a, NULL AS assigne_nom';
        $assigneeJoin = $this->hasAssigneeColumn() ? 'LEFT JOIN utilisateurs ua ON ua.id = a.assigne_a' : '';
        $occurrenceSelect = $this->hasOccurrencesTable()
            ? '(SELECT COUNT(*) FROM anomaly_occurrences aoc WHERE aoc.anomalie_id = a.id) AS occurrence_count,
               (SELECT MAX(aol.date_remontee) FROM anomaly_occurrences aol WHERE aol.anomalie_id = a.id) AS last_report_at'
            : '1 AS occurrence_count, a.date_creation AS last_report_at';

        $sql = '
            SELECT
                a.id,
                a.verification_ligne_id,
                a.statut,
                a.priorite,
                ' . $assigneeSelect . ',
                a.commentaire,
                a.date_creation,
                a.date_resolution,
                ' . $occurrenceSelect . ',
                v.id AS verification_id,
                v.date_heure AS verification_date,
                v.agent AS verification_agent,
                veh.nom AS vehicule_nom,
                p.nom AS poste_nom,
                c.zone AS controle_zone,
                c.libelle AS controle_libelle
            FROM anomalies a
            INNER JOIN verification_lignes vl ON vl.id = a.verification_ligne_id
            INNER JOIN verifications v ON v.id = vl.verification_id
            INNER JOIN vehicules veh ON veh.id = v.vehicule_id
            INNER JOIN postes p ON p.id = v.poste_id
            INNER JOIN controles c ON c.id = vl.controle_id
            ' . $assigneeJoin . '
            ' . $whereSql . '
            ORDER BY
                CASE a.statut
                    WHEN \'ouverte\' THEN 1
                    WHEN \'en_cours\' THEN 2
                    WHEN \'resolue\' THEN 3
                    WHEN \'cloturee\' THEN 4
                    ELSE 5
                END ASC,
                a.date_creation DESC,
                a.id DESC
            LIMIT 300
        ';

        $statement = $connection->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findOccurrencesByAnomalyIds(array $anomalyIds, ?int $caserneId = null): array
    {
        $anomalyIds = array_values(array_unique(array_filter(array_map('intval', $anomalyIds))));
        if (!$this->hasOccurrencesTable() || $anomalyIds === []) {
            return [];
        }

        $params = [];
        $placeholders = [];
        foreach ($anomalyIds as $index => $anomalyId) {
            $key = 'anomaly_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $anomalyId;
        }
        if ($caserneId !== null) {
            $params['caserne_id'] = $caserneId;
        }

        $statement = Database::getConnection()->prepare('
            SELECT
                ao.anomalie_id,
                ao.date_remontee,
                v.id AS verification_id,
                v.agent,
                vl.commentaire,
                vl.valeur_saisie,
                vl.resultat
            FROM anomaly_occurrences ao
            INNER JOIN verification_lignes vl ON vl.id = ao.verification_ligne_id
            INNER JOIN verifications v ON v.id = vl.verification_id
            WHERE ao.anomalie_id IN (' . implode(',', $placeholders) . ')
              ' . ($caserneId !== null ? 'AND v.caserne_id = :caserne_id' : '') . '
            ORDER BY ao.date_remontee DESC, ao.id DESC
        ');
        $statement->execute($params);

        $grouped = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $grouped[(int) $row['anomalie_id']][] = $row;
        }

        return $grouped;
    }

    public function isTreatmentHistoryAvailable(): bool
    {
        if ($this->treatmentHistoryTableExists !== null) return $this->treatmentHistoryTableExists;
        $db = Database::getConnection();
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            return $this->treatmentHistoryTableExists = $db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='anomaly_treatment_history'")->fetchColumn() !== false;
        }
        return $this->treatmentHistoryTableExists = $db->query("SHOW TABLES LIKE 'anomaly_treatment_history'")->fetchColumn() !== false;
    }

    public function findTreatmentHistoryByAnomalyIds(array $ids, int $caserneId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if ($caserneId <= 0 || $ids === [] || !$this->isTreatmentHistoryAvailable()) return [];
        $params = ['caserne' => $caserneId, 'verification_caserne' => $caserneId]; $placeholders = [];
        foreach ($ids as $index => $id) { $placeholders[] = ':id'.$index; $params['id'.$index] = $id; }
        $statement = Database::getConnection()->prepare('SELECT h.* FROM anomaly_treatment_history h
            INNER JOIN anomalies a ON a.id = h.anomalie_id
            INNER JOIN verification_lignes vl ON vl.id = a.verification_ligne_id
            INNER JOIN verifications v ON v.id = vl.verification_id
            WHERE h.caserne_id = :caserne AND v.caserne_id = :verification_caserne
                AND h.anomalie_id IN ('.implode(',', $placeholders).')
            ORDER BY h.created_at DESC, h.id DESC');
        $statement->execute($params); $grouped = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) $grouped[(int) $row['anomalie_id']][] = $row;
        return $grouped;
    }

    public function updateStatus(int $anomalyId, string $status, string $priority, ?string $comment, ?int $assigneeId, ?int $caserneId = null, ?int $actorId = null, string $actorName = ''): bool
    {
        if (!$this->hasTable() || ($caserneId ?? 0) <= 0 || ($actorId ?? 0) <= 0 || !$this->isTreatmentHistoryAvailable()) return false;
        $db = Database::getConnection();
        $hasAssignee = $this->hasAssigneeColumn();
        $db->beginTransaction();
        try {
            $lock = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $query = $db->prepare('SELECT a.* FROM anomalies a
                INNER JOIN verification_lignes vl ON vl.id = a.verification_ligne_id
                INNER JOIN verifications v ON v.id = vl.verification_id
                WHERE a.id = :id AND v.caserne_id = :caserne'.$lock);
            $query->execute(['id'=>$anomalyId, 'caserne'=>$caserneId]);
            $before = $query->fetch(PDO::FETCH_ASSOC);
            if ($before === false) { $db->rollBack(); return false; }
            $isResolved = in_array($status, ['resolue', 'cloturee'], true);
            $assigneeId = $hasAssignee && ($assigneeId ?? 0) > 0 ? $assigneeId : null;
            $oldAssignee = (int) ($before['assigne_a'] ?? 0) ?: null;
            $changed = $before['statut'] !== $status || $before['priorite'] !== $priority
                || ($before['commentaire'] ?? null) !== $comment || $oldAssignee !== $assigneeId;
            if (!$changed) { $db->commit(); return true; }
            $recordedAt = (string) $db->query('SELECT NOW()')->fetchColumn();
            $params = ['id'=>$anomalyId, 'status'=>$status, 'priority'=>$priority, 'comment'=>$comment];
            if ($isResolved) $params['resolved_at'] = $recordedAt;
            if ($hasAssignee) $params['assignee'] = $assigneeId;
            $update = $db->prepare('UPDATE anomalies SET statut = :status, priorite = :priority, commentaire = :comment,
                date_resolution = '.($isResolved ? 'COALESCE(date_resolution, :resolved_at)' : 'NULL')
                .($hasAssignee ? ', assigne_a = :assignee' : '').' WHERE id = :id');
            $update->execute($params);
            $assigneeName = null;
            if ($assigneeId !== null) {
                $query = $db->prepare('SELECT COALESCE(nom, email) FROM utilisateurs WHERE id = :id');
                $query->execute(['id'=>$assigneeId]); $assigneeName = $query->fetchColumn() ?: null;
            }
            // Write the audit entry in the same transaction as the treatment.
            $audit = $db->prepare('INSERT INTO anomaly_treatment_history
                (anomalie_id, caserne_id, actor_user_id, actor_name, old_status, new_status, old_priority, new_priority,
                    old_assignee_id, new_assignee_id, new_assignee_name, commentaire, created_at)
                VALUES (:anomaly, :caserne, :actor, :actor_name, :old_status, :new_status, :old_priority, :new_priority,
                    :old_assignee, :new_assignee, :assignee_name, :comment, :created_at)');
            $audit->execute(['anomaly'=>$anomalyId, 'caserne'=>$caserneId, 'actor'=>$actorId,
                'actor_name'=>trim($actorName) !== '' ? trim($actorName) : 'Utilisateur #'.$actorId,
                'old_status'=>$before['statut'], 'new_status'=>$status, 'old_priority'=>$before['priorite'], 'new_priority'=>$priority,
                'old_assignee'=>$oldAssignee, 'new_assignee'=>$assigneeId, 'assignee_name'=>$assigneeName, 'comment'=>$comment, 'created_at'=>$recordedAt]);
            $db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }

    public function getPublicStatistics(int $caserneId, string $start, string $end, ?int $vehicleId = null): array
    {
        if ($caserneId <= 0) throw new \InvalidArgumentException('Caserne obligatoire.');
        $empty = ['new'=>0,'resolved'=>0,'waiting'=>0,'in_progress'=>0,'urgent'=>0,'reports'=>0];
        if (!$this->hasTable()) return $empty;
        $db = Database::getConnection();
        $vehicleFilter = $vehicleId !== null && $vehicleId > 0 ? ' AND v.vehicule_id = :vehicle_id' : '';
        $params = ['caserne'=>$caserneId,'start_new'=>$start,'end_new'=>$end,'start_resolved'=>$start,'end_resolved'=>$end];
        if ($vehicleFilter !== '') $params['vehicle_id'] = $vehicleId;
        $statement = $db->prepare("SELECT
            SUM(CASE WHEN a.date_creation >= :start_new AND a.date_creation < :end_new THEN 1 ELSE 0 END) AS new_count,
            SUM(CASE WHEN a.statut IN ('resolue','cloturee') AND a.date_resolution >= :start_resolved AND a.date_resolution < :end_resolved THEN 1 ELSE 0 END) AS resolved_count,
            SUM(CASE WHEN a.statut = 'ouverte' THEN 1 ELSE 0 END) AS waiting_count,
            SUM(CASE WHEN a.statut = 'en_cours' THEN 1 ELSE 0 END) AS progress_count,
            SUM(CASE WHEN a.statut IN ('ouverte','en_cours') AND a.priorite IN ('haute','critique') THEN 1 ELSE 0 END) AS urgent_count
            FROM anomalies a
            INNER JOIN verification_lignes vl ON vl.id = a.verification_ligne_id
            INNER JOIN verifications v ON v.id = vl.verification_id
            WHERE v.caserne_id = :caserne".$vehicleFilter);
        $statement->execute($params); $row = $statement->fetch(\PDO::FETCH_ASSOC) ?: [];
        $reports = $db->prepare("SELECT COUNT(*) FROM verification_lignes vl INNER JOIN verifications v ON v.id = vl.verification_id
            WHERE v.caserne_id = :caserne AND v.date_heure >= :start_date AND v.date_heure < :end_date AND vl.resultat = 'nok'".$vehicleFilter);
        $params = ['caserne'=>$caserneId,'start_date'=>$start,'end_date'=>$end];
        if ($vehicleFilter !== '') $params['vehicle_id'] = $vehicleId;
        $reports->execute($params);
        return ['new'=>(int)($row['new_count'] ?? 0),'resolved'=>(int)($row['resolved_count'] ?? 0),
            'waiting'=>(int)($row['waiting_count'] ?? 0),'in_progress'=>(int)($row['progress_count'] ?? 0),
            'urgent'=>(int)($row['urgent_count'] ?? 0),'reports'=>(int)$reports->fetchColumn()];
    }

    public function getStatusStats(?int $caserneId = null): array
    {
        if (!$this->hasTable()) {
            return [
                'ouverte' => 0,
                'en_cours' => 0,
                'resolue' => 0,
                'cloturee' => 0,
            ];
        }

        $connection = Database::getConnection();
        $sql = '
            SELECT
                a.statut,
                COUNT(*) AS total
            FROM anomalies a
            INNER JOIN verification_lignes vl ON vl.id = a.verification_ligne_id
            INNER JOIN verifications v ON v.id = vl.verification_id
            ' . ($caserneId !== null ? 'WHERE v.caserne_id = :caserne_id' : '') . '
            GROUP BY a.statut
        ';

        $statement = $connection->prepare($sql);
        $statement->execute($caserneId !== null ? ['caserne_id' => $caserneId] : []);

        $stats = [
            'ouverte' => 0,
            'en_cours' => 0,
            'resolue' => 0,
            'cloturee' => 0,
        ];

        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $status = (string) ($row['statut'] ?? '');
            if ($status === 'cloturee') {
                $stats['resolue'] += (int) ($row['total'] ?? 0);
            } elseif (array_key_exists($status, $stats)) {
                $stats[$status] = (int) ($row['total'] ?? 0);
            }
        }

        return $stats;
    }

    public function getAssignmentStats(?int $userId, ?int $caserneId = null): array
    {
        if (!$this->hasTable() || !$this->hasAssigneeColumn()) {
            return [
                'non_assignees' => 0,
                'mes_anomalies' => 0,
            ];
        }

        $connection = Database::getConnection();
        $sql = '
            SELECT
                SUM(CASE WHEN a.assigne_a IS NULL AND a.statut IN (\'ouverte\', \'en_cours\') THEN 1 ELSE 0 END) AS non_assignees,
                SUM(CASE WHEN :user_id > 0 AND a.assigne_a = :user_id AND a.statut IN (\'ouverte\', \'en_cours\') THEN 1 ELSE 0 END) AS mes_anomalies
            FROM anomalies a
            INNER JOIN verification_lignes vl ON vl.id = a.verification_ligne_id
            INNER JOIN verifications v ON v.id = vl.verification_id
            ' . ($caserneId !== null ? 'WHERE v.caserne_id = :caserne_id' : '') . '
        ';
        $statement = $connection->prepare($sql);

        $params = ['user_id' => $userId ?? 0];
        if ($caserneId !== null) {
            $params['caserne_id'] = $caserneId;
        }

        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return [
                'non_assignees' => 0,
                'mes_anomalies' => 0,
            ];
        }

        return [
            'non_assignees' => (int) ($row['non_assignees'] ?? 0),
            'mes_anomalies' => (int) ($row['mes_anomalies'] ?? 0),
        ];
    }

    private function hasTable(): bool
    {
        if ($this->tableExists !== null) {
            return $this->tableExists;
        }

        $connection = Database::getConnection();

        try {
            $statement = $connection->query("SHOW TABLES LIKE 'anomalies'");
            $this->tableExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            $this->tableExists = false;
        }

        return $this->tableExists;
    }

    private function hasAssigneeColumn(): bool
    {
        if ($this->assigneeColumnExists !== null) {
            return $this->assigneeColumnExists;
        }

        if (!$this->hasTable()) {
            $this->assigneeColumnExists = false;
            return false;
        }

        $connection = Database::getConnection();

        try {
            $statement = $connection->query("SHOW COLUMNS FROM anomalies LIKE 'assigne_a'");
            $this->assigneeColumnExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            $this->assigneeColumnExists = false;
        }

        return $this->assigneeColumnExists;
    }

    private function hasOccurrencesTable(): bool
    {
        if ($this->occurrencesTableExists !== null) {
            return $this->occurrencesTableExists;
        }

        try {
            $statement = Database::getConnection()->query("SHOW TABLES LIKE 'anomaly_occurrences'");
            $this->occurrencesTableExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException) {
            $this->occurrencesTableExists = false;
        }

        return $this->occurrencesTableExists;
    }
}
