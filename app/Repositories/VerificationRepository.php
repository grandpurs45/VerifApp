<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use PDOException;
use Throwable;

final class VerificationRepository
{
    private ?bool $anomaliesTableExists = null;
    private ?bool $usersTableExists = null;
    private ?bool $utilisateurColumnExists = null;
    private ?bool $valeurSaisieColumnExists = null;
    private ?bool $zoneOrderColumnExists = null;
    private ?bool $guardDurationColumnExists = null;
    private ?bool $guardSlotSchema = null;
    private ?bool $anomalyOccurrencesTableExists = null;
    private array $lastAnomalyReports = [];
    private ?bool $submissionSchema = null;
    private bool $submissionReplayed = false;

    public function wasSubmissionReplayed(): bool
    {
        return $this->submissionReplayed;
    }

    /**
     * @return array<int, array{anomaly_id:int,controle_id:int,is_new:bool,occurrence_count:int,first_report_at:string}>
     */
    public function getLastAnomalyReports(): array
    {
        return $this->lastAnomalyReports;
    }

    public function createWithLines(
        int $caserneId,
        int $vehicleId,
        int $posteId,
        ?int $utilisateurId,
        string $agent,
        int $guardDurationHours,
        ?string $globalComment,
        array $lines,
        ?string $submissionKey = null,
        ?string $guardSlot = null
    ): int {
        $connection = Database::getConnection();
        if ($guardSlot !== null && (!in_array($guardSlot, ['jour','nuit'], true) || $guardDurationHours !== 12)) throw new \InvalidArgumentException('Garde invalide.');
        if ($guardSlot !== null && !$this->hasGuardSlotSchema()) throw new \RuntimeException('Migration 048 requise pour le choix jour/nuit.');
        $hasNok = false;
        $this->lastAnomalyReports = [];
        $this->submissionReplayed = false;
        $submissionHash = null;
        if ($submissionKey !== null) {
            if (preg_match('/^[a-f0-9]{64}$/D', $submissionKey) !== 1) throw new \InvalidArgumentException('Cle de soumission invalide.');
            if (!$this->hasSubmissionSchema()) throw new \RuntimeException('Migration 045 requise pour enregistrer les verifications.');
            $sortedLines = $lines;
            usort($sortedLines, static fn(array $a, array $b): int => (int)$a['controle_id'] <=> (int)$b['controle_id']);
            $payload = [$caserneId, $vehicleId, $posteId, $utilisateurId, $agent, $guardDurationHours === 24 ? 24 : 12, $globalComment, $sortedLines];
            if ($guardSlot !== null) $payload[] = $guardSlot;
            $submissionHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
        }

        foreach ($lines as $line) {
            if (($line['resultat'] ?? '') === 'nok') {
                $hasNok = true;
                break;
            }
        }

        $status = $hasNok ? 'non_conforme' : 'conforme';
        $guardDurationHours = $guardDurationHours === 24 ? 24 : 12;

        try {
            $connection->beginTransaction();
            if ($submissionKey !== null) {
                $existing = $this->findSubmission($submissionKey, (string)$submissionHash);
                if ($existing !== null) {
                    $connection->commit();
                    $this->submissionReplayed = true;
                    return $existing;
                }
            }

            if ($this->hasUtilisateurColumn()) {
                $columns = 'caserne_id, vehicule_id, poste_id, utilisateur_id, agent';
                $values = ':caserne_id, :vehicule_id, :poste_id, :utilisateur_id, :agent';
                $params = [
                    'caserne_id' => $caserneId,
                    'vehicule_id' => $vehicleId,
                    'poste_id' => $posteId,
                    'utilisateur_id' => $utilisateurId,
                    'agent' => $agent,
                    'statut_global' => $status,
                    'commentaire_global' => $globalComment,
                ];
            } else {
                $columns = 'caserne_id, vehicule_id, poste_id, agent';
                $values = ':caserne_id, :vehicule_id, :poste_id, :agent';
                $params = [
                    'caserne_id' => $caserneId,
                    'vehicule_id' => $vehicleId,
                    'poste_id' => $posteId,
                    'agent' => $agent,
                    'statut_global' => $status,
                    'commentaire_global' => $globalComment,
                ];
            }

            if ($this->hasGuardDurationColumn()) {
                $columns .= ', garde_duree_heures';
                $values .= ', :garde_duree_heures';
                $params['garde_duree_heures'] = $guardDurationHours;
            }
            if ($guardSlot !== null) {
                $columns .= ', garde_creneau'; $values .= ', :garde_creneau'; $params['garde_creneau'] = $guardSlot;
            }

            $verificationStatement = $connection->prepare(
                '
                INSERT INTO verifications (' . $columns . ', date_heure, statut_global, commentaire_global' . ($submissionKey !== null ? ', submission_key, submission_hash' : '') . ')
                VALUES (' . $values . ', NOW(), :statut_global, :commentaire_global' . ($submissionKey !== null ? ', :submission_key, :submission_hash' : '') . ')
                '
            );
            if ($submissionKey !== null) {
                $params['submission_key'] = $submissionKey;
                $params['submission_hash'] = $submissionHash;
            }
            $verificationStatement->execute($params);

            $verificationId = (int) $connection->lastInsertId();

            if ($this->hasValeurSaisieColumn()) {
                $lineStatement = $connection->prepare(
                    '
                    INSERT INTO verification_lignes (verification_id, controle_id, resultat, valeur_saisie, commentaire, photo)
                    VALUES (:verification_id, :controle_id, :resultat, :valeur_saisie, :commentaire, NULL)
                    '
                );
            } else {
                $lineStatement = $connection->prepare(
                    '
                    INSERT INTO verification_lignes (verification_id, controle_id, resultat, commentaire, photo)
                    VALUES (:verification_id, :controle_id, :resultat, :commentaire, NULL)
                    '
                );
            }

            $anomalyStatement = null;
            $activeAnomalyStatement = null;
            $occurrenceStatement = null;
            $controlLockStatement = null;
            $anomalySummaryStatement = null;
            if ($this->hasAnomaliesTable()) {
                $anomalyStatement = $connection->prepare(
                    '
                    INSERT INTO anomalies (verification_ligne_id, statut, priorite, commentaire, date_creation, date_resolution)
                    VALUES (:verification_ligne_id, :statut, :priorite, :commentaire, NOW(), NULL)
                    '
                );
                if ($this->hasAnomalyOccurrencesTable()) {
                    $controlLockStatement = $connection->prepare(
                        'SELECT id FROM controles WHERE id = :controle_id FOR UPDATE'
                    );
                    $activeAnomalyStatement = $connection->prepare('
                        SELECT a.id, a.date_creation
                        FROM anomalies a
                        INNER JOIN anomaly_occurrences ao ON ao.anomalie_id = a.id
                        INNER JOIN verification_lignes previous_line ON previous_line.id = ao.verification_ligne_id
                        INNER JOIN verifications previous_verification ON previous_verification.id = previous_line.verification_id
                        WHERE previous_verification.caserne_id = :caserne_id
                          AND previous_verification.vehicule_id = :vehicule_id
                          AND previous_verification.poste_id = :poste_id
                          AND previous_line.controle_id = :controle_id
                          AND a.statut IN (\'ouverte\', \'en_cours\')
                        ORDER BY a.date_creation DESC, a.id DESC
                        LIMIT 1
                        FOR UPDATE
                    ');
                    $occurrenceStatement = $connection->prepare('
                        INSERT INTO anomaly_occurrences (anomalie_id, verification_ligne_id, date_remontee)
                        VALUES (:anomalie_id, :verification_ligne_id, NOW())
                    ');
                    $anomalySummaryStatement = $connection->prepare('
                        SELECT
                            a.date_creation,
                            COUNT(ao.id) AS occurrence_count
                        FROM anomalies a
                        LEFT JOIN anomaly_occurrences ao ON ao.anomalie_id = a.id
                        WHERE a.id = :anomalie_id
                        GROUP BY a.id, a.date_creation
                    ');
                }
            }

            foreach ($lines as $line) {
                $lineParams = [
                    'verification_id' => $verificationId,
                    'controle_id' => (int) $line['controle_id'],
                    'resultat' => $line['resultat'],
                    'commentaire' => $line['commentaire'],
                ];

                if ($this->hasValeurSaisieColumn()) {
                    $lineParams['valeur_saisie'] = $line['valeur_saisie'] ?? null;
                }

                $lineStatement->execute($lineParams);

                $verificationLineId = (int) $connection->lastInsertId();

                if ($line['resultat'] === 'nok' && $anomalyStatement !== null) {
                    $anomalyId = 0;
                    $isNewAnomaly = false;
                    if ($activeAnomalyStatement !== null) {
                        $controlLockStatement?->execute(['controle_id' => (int) $line['controle_id']]);
                        $activeAnomalyStatement->execute([
                            'caserne_id' => $caserneId,
                            'vehicule_id' => $vehicleId,
                            'poste_id' => $posteId,
                            'controle_id' => (int) $line['controle_id'],
                        ]);
                        $activeAnomaly = $activeAnomalyStatement->fetch(PDO::FETCH_ASSOC);
                        $anomalyId = is_array($activeAnomaly) ? (int) ($activeAnomaly['id'] ?? 0) : 0;
                    }
                    if ($anomalyId <= 0) {
                        $anomalyStatement->execute([
                            'verification_ligne_id' => $verificationLineId,
                            'statut' => 'ouverte',
                            'priorite' => 'moyenne',
                            'commentaire' => $line['commentaire'],
                        ]);
                        $anomalyId = (int) $connection->lastInsertId();
                        $isNewAnomaly = true;
                    }
                    if ($occurrenceStatement !== null && $anomalyId > 0) {
                        $occurrenceStatement->execute([
                            'anomalie_id' => $anomalyId,
                            'verification_ligne_id' => $verificationLineId,
                        ]);
                        $anomalySummaryStatement?->execute(['anomalie_id' => $anomalyId]);
                        $summary = $anomalySummaryStatement?->fetch(PDO::FETCH_ASSOC);
                        $summary = is_array($summary) ? $summary : [];
                        $this->lastAnomalyReports[] = [
                            'anomaly_id' => $anomalyId,
                            'controle_id' => (int) $line['controle_id'],
                            'is_new' => $isNewAnomaly,
                            'occurrence_count' => max(1, (int) ($summary['occurrence_count'] ?? 1)),
                            'first_report_at' => (string) ($summary['date_creation'] ?? ''),
                        ];
                    } elseif ($anomalyId > 0) {
                        $this->lastAnomalyReports[] = [
                            'anomaly_id' => $anomalyId,
                            'controle_id' => (int) $line['controle_id'],
                            'is_new' => true,
                            'occurrence_count' => 1,
                            'first_report_at' => date('Y-m-d H:i:s'),
                        ];
                    }
                }
            }

            $connection->commit();

            return $verificationId;
        } catch (Throwable $throwable) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            // A concurrent retry may have won the unique-key insert while this request waited.
            if ($submissionKey !== null && $throwable instanceof PDOException && (string)$throwable->getCode() === '23000') {
                $existing = $this->findSubmission($submissionKey, (string)$submissionHash);
                if ($existing !== null) {
                    $this->lastAnomalyReports = [];
                    $this->submissionReplayed = true;
                    return $existing;
                }
            }

            throw $throwable;
        }
    }

    private function hasSubmissionSchema(): bool
    {
        if ($this->submissionSchema !== null) return $this->submissionSchema;
        try {
            $statement = Database::getConnection()->query("SHOW COLUMNS FROM verifications LIKE 'submission_%'");
            $columns = $statement !== false ? $statement->fetchAll(PDO::FETCH_COLUMN) : [];
            return $this->submissionSchema = count(array_intersect(['submission_key', 'submission_hash'], $columns)) === 2;
        } catch (PDOException) {
            return $this->submissionSchema = false;
        }
    }

    private function findSubmission(string $key, string $hash): ?int
    {
        $statement = Database::getConnection()->prepare('SELECT id, submission_hash FROM verifications WHERE submission_key = :submission_key');
        $statement->execute(['submission_key' => $key]);
        $existing = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$existing) return null;
        if (!hash_equals((string)$existing['submission_hash'], $hash)) throw new \DomainException('Cette soumission est deja enregistree avec des donnees differentes.');
        return (int)$existing['id'];
    }

    public function findHistory(array $filters, ?int $caserneId = null): array
    {
        $connection = Database::getConnection();
        $hasAnomalies = $this->hasAnomaliesTable();
        $withUser = $this->hasUtilisateurColumn() && $this->hasUsersTable();

        $where = [];
        $params = [];

        if ($caserneId !== null) {
            $where[] = 'v.caserne_id = :caserne_id';
            $params['caserne_id'] = $caserneId;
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
            $where[] = 'DATE(v.date_heure) >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }

        if (($filters['date_to'] ?? '') !== '') {
            $where[] = 'DATE(v.date_heure) <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        if (($filters['statut_global'] ?? '') !== '') {
            $where[] = 'v.statut_global = :statut_global';
            $params['statut_global'] = $filters['statut_global'];
        }

        if (($filters['with_anomalies'] ?? '') === '1') {
            if ($hasAnomalies) {
                $where[] = '
                    EXISTS (
                        SELECT 1
                        FROM verification_lignes vl2
                        LEFT JOIN anomalies a2 ON a2.verification_ligne_id = vl2.id
                        WHERE vl2.verification_id = v.id
                          AND (vl2.resultat = \'nok\' OR a2.id IS NOT NULL)
                    )
                ';
            } else {
                $where[] = '
                    EXISTS (
                        SELECT 1
                        FROM verification_lignes vl2
                        WHERE vl2.verification_id = v.id
                          AND vl2.resultat = \'nok\'
                    )
                ';
            }
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $anomalySelect = $hasAnomalies
            ? 'SUM(CASE WHEN a.statut IN (\'ouverte\', \'en_cours\') THEN 1 ELSE 0 END) AS anomalies_ouvertes'
            : '0 AS anomalies_ouvertes';
        $anomalyJoin = $hasAnomalies
            ? ($this->hasAnomalyOccurrencesTable()
                ? 'LEFT JOIN anomaly_occurrences ao ON ao.verification_ligne_id = vl.id LEFT JOIN anomalies a ON a.id = ao.anomalie_id'
                : 'LEFT JOIN anomalies a ON a.verification_ligne_id = vl.id')
            : '';
        $agentSelect = $withUser ? 'COALESCE(u.nom, v.agent) AS agent' : 'v.agent AS agent';
        $userJoin = $withUser ? 'LEFT JOIN utilisateurs u ON u.id = v.utilisateur_id' : '';
        $guardDurationSelect = $this->hasGuardDurationColumn()
            ? 'v.garde_duree_heures'
            : '12 AS garde_duree_heures';
        $guardDurationGroup = $this->hasGuardDurationColumn() ? ', v.garde_duree_heures' : '';
        $guardSlotSelect = $this->hasGuardSlotSchema() ? 'v.garde_creneau' : 'NULL AS garde_creneau';
        $guardSlotGroup = $this->hasGuardSlotSchema() ? ', v.garde_creneau' : '';

        $sql = '
            SELECT
                v.id,
                v.date_heure,
                ' . $agentSelect . ',
                ' . $guardDurationSelect . ',
                ' . $guardSlotSelect . ',
                v.statut_global,
                v.commentaire_global,
                veh.nom AS vehicule_nom,
                p.nom AS poste_nom,
                COUNT(vl.id) AS total_controles,
                SUM(CASE WHEN vl.resultat = \'nok\' THEN 1 ELSE 0 END) AS total_nok,
                ' . $anomalySelect . '
            FROM verifications v
            INNER JOIN vehicules veh ON veh.id = v.vehicule_id
            INNER JOIN postes p ON p.id = v.poste_id
            LEFT JOIN verification_lignes vl ON vl.verification_id = v.id
            ' . $userJoin . '
            ' . $anomalyJoin . '
            ' . $whereSql . '
            GROUP BY
                v.id,
                v.date_heure,
                ' . ($withUser ? 'COALESCE(u.nom, v.agent)' : 'v.agent') . '
                ' . $guardDurationGroup . $guardSlotGroup . ',
                v.statut_global,
                v.commentaire_global,
                veh.nom,
                p.nom
            ORDER BY v.date_heure DESC, v.id DESC
            LIMIT 200
        ';

        $statement = $connection->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $verificationId, ?int $caserneId = null): ?array
    {
        $connection = Database::getConnection();
        $withUser = $this->hasUtilisateurColumn() && $this->hasUsersTable();
        $agentSelect = $withUser ? 'COALESCE(u.nom, v.agent) AS agent' : 'v.agent AS agent';
        $userSelect = $withUser ? ', v.utilisateur_id' : ', NULL AS utilisateur_id';
        $userJoin = $withUser ? 'LEFT JOIN utilisateurs u ON u.id = v.utilisateur_id' : '';
        $guardDurationSelect = $this->hasGuardDurationColumn()
            ? 'v.garde_duree_heures'
            : '12 AS garde_duree_heures';

        $sql = '
            SELECT
                v.id,
                v.caserne_id,
                v.vehicule_id,
                v.poste_id
                ' . $userSelect . ',
                v.date_heure,
                ' . $agentSelect . ',
                ' . $guardDurationSelect . ',
                ' . ($this->hasGuardSlotSchema() ? 'v.garde_creneau' : 'NULL AS garde_creneau') . ',
                ' . ($this->hasSubmissionSchema() ? 'v.submission_key' : 'NULL AS submission_key') . ',
                v.statut_global,
                v.commentaire_global,
                veh.nom AS vehicule_nom,
                p.nom AS poste_nom
            FROM verifications v
            INNER JOIN vehicules veh ON veh.id = v.vehicule_id
            INNER JOIN postes p ON p.id = v.poste_id
            ' . $userJoin . '
            WHERE v.id = :id
              ' . ($caserneId !== null ? 'AND v.caserne_id = :caserne_id' : '') . '
        ';

        $statement = $connection->prepare($sql);
        $params = ['id' => $verificationId];
        if ($caserneId !== null) {
            $params['caserne_id'] = $caserneId;
        }
        $statement->execute($params);

        $verification = $statement->fetch(PDO::FETCH_ASSOC);

        if ($verification === false) {
            return null;
        }

        return $verification;
    }

    public function deleteById(int $verificationId, ?int $caserneId = null): bool
    {
        if ($verificationId <= 0) {
            return false;
        }

        $connection = Database::getConnection();

        $lookupSql = '
            SELECT id
            FROM verifications
            WHERE id = :id
              ' . ($caserneId !== null ? 'AND caserne_id = :caserne_id' : '') . '
            LIMIT 1
        ';
        $lookupParams = ['id' => $verificationId];
        if ($caserneId !== null) {
            $lookupParams['caserne_id'] = $caserneId;
        }

        $lookupStatement = $connection->prepare($lookupSql);
        $lookupStatement->execute($lookupParams);
        if ($lookupStatement->fetchColumn() === false) {
            return false;
        }

        try {
            $connection->beginTransaction();

            if ($this->hasAnomaliesTable()) {
                if ($this->hasAnomalyOccurrencesTable()) {
                    $reassignAnomalies = $connection->prepare('
                        UPDATE anomalies a
                        INNER JOIN verification_lignes original_line ON original_line.id = a.verification_ligne_id
                        SET a.verification_ligne_id = (
                            SELECT ao.verification_ligne_id
                            FROM anomaly_occurrences ao
                            INNER JOIN verification_lignes replacement_line ON replacement_line.id = ao.verification_ligne_id
                            WHERE ao.anomalie_id = a.id
                              AND replacement_line.verification_id <> :verification_id
                            ORDER BY ao.date_remontee ASC, ao.id ASC
                            LIMIT 1
                        )
                        WHERE original_line.verification_id = :verification_id
                          AND EXISTS (
                              SELECT 1
                              FROM anomaly_occurrences ao2
                              INNER JOIN verification_lignes replacement_line2 ON replacement_line2.id = ao2.verification_ligne_id
                              WHERE ao2.anomalie_id = a.id
                                AND replacement_line2.verification_id <> :verification_id
                          )
                    ');
                    $reassignAnomalies->execute(['verification_id' => $verificationId]);
                }
                $deleteAnomalies = $connection->prepare(
                    '
                    DELETE a
                    FROM anomalies a
                    INNER JOIN verification_lignes vl ON vl.id = a.verification_ligne_id
                    WHERE vl.verification_id = :verification_id
                    '
                );
                $deleteAnomalies->execute(['verification_id' => $verificationId]);
            }

            $deleteLines = $connection->prepare('DELETE FROM verification_lignes WHERE verification_id = :verification_id');
            $deleteLines->execute(['verification_id' => $verificationId]);

            $deleteVerificationSql = '
                DELETE FROM verifications
                WHERE id = :id
                  ' . ($caserneId !== null ? 'AND caserne_id = :caserne_id' : '') . '
            ';
            $deleteVerificationParams = ['id' => $verificationId];
            if ($caserneId !== null) {
                $deleteVerificationParams['caserne_id'] = $caserneId;
            }

            $deleteVerification = $connection->prepare($deleteVerificationSql);
            $deleteVerification->execute($deleteVerificationParams);
            $deleted = $deleteVerification->rowCount() > 0;

            $connection->commit();

            return $deleted;
        } catch (Throwable $throwable) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $throwable;
        }
    }

    public function getDashboardStats(?int $caserneId = null, int $eveningStartHour = 18): array
    {
        $connection = Database::getConnection();

        if ($eveningStartHour < 0 || $eveningStartHour > 23) {
            $eveningStartHour = 18;
        }

        $sql = '
            SELECT
                COUNT(*) AS total_all,
                SUM(CASE WHEN DATE(date_heure) = CURDATE() THEN 1 ELSE 0 END) AS total_today,
                SUM(CASE WHEN DATE(date_heure) = CURDATE() AND statut_global = \'conforme\' THEN 1 ELSE 0 END) AS conformes_today,
                SUM(CASE WHEN DATE(date_heure) = CURDATE() AND statut_global = \'non_conforme\' THEN 1 ELSE 0 END) AS non_conformes_today
            FROM verifications
            ' . ($caserneId !== null ? 'WHERE caserne_id = :caserne_id' : '') . '
        ';

        $statement = $connection->prepare($sql);
        $params = [];
        if ($caserneId !== null) {
            $params['caserne_id'] = $caserneId;
        }
        $statement->execute($params);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return [
                'total_all' => 0,
                'total_today' => 0,
                'conformes_today' => 0,
                'non_conformes_today' => 0,
                'month_slots_done' => 0,
                'month_slots_expected' => 0,
                'month_coverage_rate' => 0,
            ];
        }

        $monthStart = new \DateTimeImmutable('first day of this month');
        $today = new \DateTimeImmutable('today');
        $daysElapsed = (int) $monthStart->diff($today)->days;
        $monthSlotsExpected = max(0, $daysElapsed * 2);
        $guardDurationSql = $this->hasGuardDurationColumn() ? 'v.garde_duree_heures' : '12';
        $guardSlotSql = $this->hasGuardSlotSchema() ? 'v.garde_creneau' : 'NULL';
        $coverageSql = '
            SELECT COUNT(DISTINCT CONCAT(DATE(v.date_heure), \'|\', slots.creneau))
            FROM verifications v
            INNER JOIN (
                SELECT \'matin\' AS creneau
                UNION ALL
                SELECT \'soir\' AS creneau
            ) slots
                ON ' . $guardDurationSql . ' = 24
                OR slots.creneau = CASE
                    WHEN ' . $guardSlotSql . ' = \'jour\' THEN \'matin\'
                    WHEN ' . $guardSlotSql . ' = \'nuit\' THEN \'soir\'
                    WHEN HOUR(v.date_heure) < :coverage_evening_start_hour THEN \'matin\'
                    ELSE \'soir\'
                END
            WHERE DATE(v.date_heure) >= DATE_FORMAT(CURDATE(), \'%Y-%m-01\')
              AND DATE(v.date_heure) < CURDATE()
              ' . ($caserneId !== null ? 'AND v.caserne_id = :coverage_caserne_id' : '') . '
        ';
        $coverageStatement = $connection->prepare($coverageSql);
        $coverageParams = ['coverage_evening_start_hour' => $eveningStartHour];
        if ($caserneId !== null) {
            $coverageParams['coverage_caserne_id'] = $caserneId;
        }
        $coverageStatement->execute($coverageParams);
        $monthSlotsDone = (int) ($coverageStatement->fetchColumn() ?: 0);
        $monthCoverageRate = $monthSlotsExpected > 0
            ? (int) round(($monthSlotsDone / $monthSlotsExpected) * 100)
            : 0;

        return [
            'total_all' => (int) ($row['total_all'] ?? 0),
            'total_today' => (int) ($row['total_today'] ?? 0),
            'conformes_today' => (int) ($row['conformes_today'] ?? 0),
            'non_conformes_today' => (int) ($row['non_conformes_today'] ?? 0),
            'month_slots_done' => $monthSlotsDone,
            'month_slots_expected' => $monthSlotsExpected,
            'month_coverage_rate' => $monthCoverageRate,
        ];
    }

    public function findMonthlyDaySlotStats(
        int $year,
        int $month,
        int $eveningStartHour = 18,
        ?int $caserneId = null,
        ?int $vehicleId = null
    ): array
    {
        $connection = Database::getConnection();

        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-d', strtotime($start . ' +1 month'));

        $where = [
            'v.date_heure >= :start_date',
            'v.date_heure < :end_date',
        ];
        $params = [
            'start_date' => $start . ' 00:00:00',
            'end_date' => $end . ' 00:00:00',
            'evening_start_hour_a' => $eveningStartHour,
        ];

        if ($caserneId !== null) {
            $where[] = 'v.caserne_id = :caserne_id';
            $params['caserne_id'] = $caserneId;
        }

        if ($vehicleId !== null && $vehicleId > 0) {
            $where[] = 'v.vehicule_id = :vehicule_id';
            $params['vehicule_id'] = $vehicleId;
        }

        $guardDurationSql = $this->hasGuardDurationColumn() ? 'v.garde_duree_heures' : '12';
        $guardSlotSql = $this->hasGuardSlotSchema() ? 'v.garde_creneau' : 'NULL';
        $sql = '
            SELECT
                monthly_stats.jour,
                monthly_stats.creneau,
                COUNT(*) AS total_verifs,
                SUM(CASE WHEN monthly_stats.statut_global = \'conforme\' THEN 1 ELSE 0 END) AS conformes,
                SUM(CASE WHEN monthly_stats.statut_global = \'non_conforme\' THEN 1 ELSE 0 END) AS non_conformes
            FROM (
                SELECT
                    DATE(v.date_heure) AS jour,
                    slots.creneau,
                    v.statut_global
                FROM verifications v
                INNER JOIN (
                    SELECT \'matin\' AS creneau
                    UNION ALL
                    SELECT \'soir\' AS creneau
                ) slots
                    ON ' . $guardDurationSql . ' = 24
                    OR slots.creneau = CASE
                        WHEN ' . $guardSlotSql . ' = \'jour\' THEN \'matin\'
                        WHEN ' . $guardSlotSql . ' = \'nuit\' THEN \'soir\'
                        WHEN HOUR(v.date_heure) < :evening_start_hour_a THEN \'matin\'
                        ELSE \'soir\'
                    END
                WHERE ' . implode(' AND ', $where) . '
            ) monthly_stats
            GROUP BY monthly_stats.jour, monthly_stats.creneau
            ORDER BY monthly_stats.jour ASC, monthly_stats.creneau ASC
        ';

        $statement = $connection->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findMonthlyDailyPosteStats(
        int $year,
        int $month,
        ?int $caserneId = null,
        ?int $vehicleId = null,
        int $eveningStartHour = 18
    ): array
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        return $this->findDailyPosteStats($start, date('Y-m-d', strtotime($start . ' +1 month')), $caserneId, $vehicleId, $eveningStartHour);
    }

    public function findAnnualDailyPosteStats(int $year, int $caserneId, ?int $vehicleId = null, int $eveningStartHour = 18): array
    {
        return $this->findDailyPosteStats(sprintf('%04d-01-01', $year), sprintf('%04d-01-01', $year + 1), $caserneId, $vehicleId, $eveningStartHour);
    }

    public function findAvailableCoverageYears(int $caserneId, ?int $vehicleId = null): array
    {
        $sql = 'SELECT DISTINCT YEAR(date_heure) AS annee FROM verifications WHERE caserne_id = :caserne_id';
        $params = ['caserne_id'=>$caserneId];
        if ($vehicleId !== null && $vehicleId > 0) {
            $sql .= ' AND vehicule_id = :vehicle_id';
            $params['vehicle_id'] = $vehicleId;
        }
        $statement = Database::getConnection()->prepare($sql . ' ORDER BY annee DESC');
        $statement->execute($params);
        return array_values(array_filter(array_map('intval',$statement->fetchAll(PDO::FETCH_COLUMN)),static fn(int $year): bool => $year >= 2000 && $year <= 2100));
    }

    private function findDailyPosteStats(string $start, string $end, ?int $caserneId, ?int $vehicleId, int $eveningStartHour): array
    {
        $connection = Database::getConnection();
        if ($eveningStartHour < 0 || $eveningStartHour > 23) {
            $eveningStartHour = 18;
        }

        $where = [
            'v.date_heure >= :start_date',
            'v.date_heure < :end_date',
        ];
        $params = [
            'start_date' => $start . ' 00:00:00',
            'end_date' => $end . ' 00:00:00',
            'evening_start_hour_morning' => $eveningStartHour,
            'evening_start_hour_evening' => $eveningStartHour,
        ];

        if ($caserneId !== null) {
            $where[] = 'v.caserne_id = :caserne_id';
            $params['caserne_id'] = $caserneId;
        }

        if ($vehicleId !== null && $vehicleId > 0) {
            $where[] = 'v.vehicule_id = :vehicule_id';
            $params['vehicule_id'] = $vehicleId;
        }

        $guardDurationSql = $this->hasGuardDurationColumn() ? 'v.garde_duree_heures' : '12';
        $guardSlotSql = $this->hasGuardSlotSchema() ? 'v.garde_creneau' : 'NULL';
        // Control IDs survive vehicle type changes; resolve only an unambiguous current poste.
        $sql = '
            SELECT
                DATE(coverage.date_heure) AS jour,
                coverage.vehicule_id,
                coverage.poste_id,
                coverage.historical_poste_id,
                COUNT(*) AS total_verifs,
                SUM(CASE WHEN coverage.statut_global = \'conforme\' THEN 1 ELSE 0 END) AS conformes,
                SUM(CASE WHEN coverage.statut_global = \'non_conforme\' THEN 1 ELSE 0 END) AS non_conformes,
                MAX(CASE
                    WHEN coverage.garde_duree_heures = 24
                      OR coverage.garde_creneau = \'jour\'
                      OR (coverage.garde_creneau IS NULL AND HOUR(coverage.date_heure) < :evening_start_hour_morning)
                    THEN 1 ELSE 0
                END) AS morning_covered,
                MAX(CASE
                    WHEN coverage.garde_duree_heures = 24
                      OR coverage.garde_creneau = \'nuit\'
                      OR (coverage.garde_creneau IS NULL AND HOUR(coverage.date_heure) >= :evening_start_hour_evening)
                    THEN 1 ELSE 0
                END) AS evening_covered
            FROM (
                SELECT v.date_heure, v.vehicule_id, v.statut_global, v.poste_id AS historical_poste_id,
                    ' . $guardDurationSql . ' AS garde_duree_heures,
                    ' . $guardSlotSql . ' AS garde_creneau,
                    COALESCE((
                        SELECT CASE WHEN COUNT(DISTINCT current_poste.id) = 1 THEN MIN(current_poste.id) ELSE NULL END
                        FROM verification_lignes vl
                        INNER JOIN controles c ON c.id = vl.controle_id
                        INNER JOIN vehicules current_vehicle ON current_vehicle.id = c.vehicule_id
                            AND current_vehicle.caserne_id = c.caserne_id
                        INNER JOIN postes current_poste ON current_poste.id = c.poste_id
                            AND current_poste.caserne_id = c.caserne_id
                            AND current_poste.type_vehicule_id = current_vehicle.type_vehicule_id
                        WHERE vl.verification_id = v.id
                            AND c.vehicule_id = v.vehicule_id AND c.caserne_id = v.caserne_id
                    ), v.poste_id) AS poste_id
                FROM verifications v
                WHERE ' . implode(' AND ', $where) . '
            ) coverage
            GROUP BY DATE(coverage.date_heure), coverage.vehicule_id, coverage.poste_id, coverage.historical_poste_id
            ORDER BY DATE(coverage.date_heure) ASC, coverage.vehicule_id ASC, coverage.poste_id ASC
        ';

        $statement = $connection->prepare($sql);
        $statement->execute($params);

        return $this->resolveCoveragePostes($statement->fetchAll(PDO::FETCH_ASSOC), $caserneId);
    }

    private function resolveCoveragePostes(array $rows, ?int $caserneId): array
    {
        if ($rows === []) return [];
        $db = Database::getConnection();
        $hasArchive = (new PosteRepository())->hasArchiveSchema();
        $query = $db->prepare('SELECT id, caserne_id, type_vehicule_id, code FROM postes' . ($caserneId !== null ? ' WHERE caserne_id = :caserne' : ''));
        $query->execute($caserneId !== null ? ['caserne' => $caserneId] : []);
        $postes = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $poste) $postes[(int) $poste['id']] = $poste;
        $vehicleIds = array_values(array_unique(array_map('intval', array_column($rows, 'vehicule_id'))));
        $params = []; $placeholders = [];
        foreach ($vehicleIds as $index => $id) { $placeholders[] = ':vehicle'.$index; $params['vehicle'.$index] = $id; }
        if ($caserneId !== null) $params['caserne'] = $caserneId;
        $query = $db->prepare('SELECT DISTINCT v.id AS vehicule_id, p.id AS poste_id
            FROM vehicules v INNER JOIN controles c ON c.vehicule_id = v.id AND c.caserne_id = v.caserne_id
            INNER JOIN postes p ON p.id = c.poste_id AND p.caserne_id = v.caserne_id AND p.type_vehicule_id = v.type_vehicule_id
            WHERE v.id IN ('.implode(',', $placeholders).') AND c.actif = 1'
            . ($hasArchive ? ' AND p.archive = 0' : '')
            . ($caserneId !== null ? ' AND v.caserne_id = :caserne' : ''));
        $query->execute($params);
        $current = []; $origins = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $vehicle = (int) $row['vehicule_id']; $target = (int) $row['poste_id'];
            $current[$vehicle][$target] = true;
            $origin = $postes[$target] ?? null; $visited = [];
            // Generated P<type>_<source> codes retain the origin even after controls move.
            while ($origin !== null && !isset($visited[(int) $origin['id']])
                && preg_match('/^P'.(int) $origin['type_vehicule_id'].'_(\d+)(?:_\d+)?$/D', (string) $origin['code'], $match)) {
                $visited[(int) $origin['id']] = true;
                $parent = $postes[(int) $match[1]] ?? null;
                if ($parent === null || (int) $parent['caserne_id'] !== (int) $origin['caserne_id']) break;
                $origins[$vehicle][(int) $parent['id']][$target] = true;
                $origin = $parent;
            }
        }
        $roleNames = null;
        $resolved = [];
        foreach ($rows as $row) {
            $vehicle = (int) $row['vehicule_id']; $historical = (int) $row['historical_poste_id'];
            $candidates = array_keys($origins[$vehicle][$historical] ?? []);
            $target = isset($current[$vehicle][$historical]) ? $historical
                : (count($candidates) === 1 ? $candidates[0] : (int) $row['poste_id']);
            // Recover only unresolved legacy postes; current IDs, copy lineage and material matches stay authoritative.
            if (!isset($current[$vehicle][$target]) && $candidates === [] && isset($postes[$historical])) {
                if ($roleNames === null) {
                    $scope = $caserneId !== null ? ' WHERE caserne_id = :caserne' : '';
                    $scopeParams = $caserneId !== null ? ['caserne'=>$caserneId] : [];
                    $types = $db->prepare('SELECT caserne_id, nom FROM type_vehicules'.$scope);
                    $types->execute($scopeParams);
                    $typeNames = [];
                    foreach ($types->fetchAll(PDO::FETCH_ASSOC) as $type) {
                        $name = trim((string) $type['nom']);
                        if ($name !== '') $typeNames[(int) $type['caserne_id']][] = $name;
                    }
                    $patterns = [];
                    foreach ($typeNames as $station => $names) {
                        usort($names, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
                        $patterns[$station] = '/\s+(?:'.implode('|', array_map(static fn(string $name): string => preg_quote($name, '/'), $names)).')$/iu';
                    }
                    $names = $db->prepare('SELECT id, caserne_id, nom FROM postes'.$scope);
                    $names->execute($scopeParams);
                    $roleNames = [];
                    foreach ($names->fetchAll(PDO::FETCH_ASSOC) as $poste) {
                        $station = (int) $poste['caserne_id'];
                        $name = trim(preg_replace('/\s+/u', ' ', (string) $poste['nom']) ?? '');
                        $role = isset($patterns[$station]) ? preg_replace($patterns[$station], '', $name) : $name;
                        if ($role !== null && trim($role) !== '') $roleNames[(int) $poste['id']] = $station.'|'.mb_strtolower(trim($role), 'UTF-8');
                    }
                }
                $role = $roleNames[$historical] ?? null;
                $matches = $role === null ? [] : array_values(array_filter(array_keys($current[$vehicle] ?? []),
                    static fn(int $id): bool => ($roleNames[$id] ?? null) === $role));
                if (count($matches) === 1) $target = $matches[0];
            }
            $key = $row['jour'].'|'.$vehicle.'|'.$target;
            if (!isset($resolved[$key])) {
                $resolved[$key] = ['jour'=>$row['jour'], 'vehicule_id'=>$vehicle, 'poste_id'=>$target,
                    'total_verifs'=>0, 'conformes'=>0, 'non_conformes'=>0, 'morning_covered'=>0, 'evening_covered'=>0];
            }
            foreach (['total_verifs','conformes','non_conformes'] as $field) $resolved[$key][$field] += (int) $row[$field];
            foreach (['morning_covered','evening_covered'] as $field) $resolved[$key][$field] = max($resolved[$key][$field], (int) $row[$field]);
        }
        $resolved = array_values($resolved);
        usort($resolved, static fn(array $a, array $b): int => strcmp($a['jour'], $b['jour']) ?: ($a['vehicule_id'] <=> $b['vehicule_id']) ?: ($a['poste_id'] <=> $b['poste_id']));
        return $resolved;
    }

    public function findLinesByVerificationId(int $verificationId, ?int $caserneId = null): array
    {
        $connection = Database::getConnection();
        $hasAnomalies = $this->hasAnomaliesTable();
        $hasZoneOrder = $this->hasZoneOrderColumn();
        $zoneOrderJoin = $hasZoneOrder ? 'LEFT JOIN zones zsort ON zsort.id = c.zone_id' : '';
        $zoneOrderSql = $hasZoneOrder ? 'COALESCE(zsort.ordre, 0) ASC,' : '';

        $anomalySelect = $hasAnomalies
            ? '
                a.id AS anomalie_id,
                a.statut AS anomalie_statut,
                a.priorite AS anomalie_priorite,
                a.commentaire AS anomalie_commentaire,
                a.date_creation AS anomalie_date_creation,
                a.date_resolution AS anomalie_date_resolution
            '
            : '
                NULL AS anomalie_id,
                NULL AS anomalie_statut,
                NULL AS anomalie_priorite,
                NULL AS anomalie_commentaire,
                NULL AS anomalie_date_creation,
                NULL AS anomalie_date_resolution
            ';
        $anomalyJoin = $hasAnomalies
            ? ($this->hasAnomalyOccurrencesTable()
                ? 'LEFT JOIN anomaly_occurrences ao ON ao.verification_ligne_id = vl.id LEFT JOIN anomalies a ON a.id = ao.anomalie_id'
                : 'LEFT JOIN anomalies a ON a.verification_ligne_id = vl.id')
            : '';

        $sql = '
            SELECT
                vl.id,
                vl.controle_id,
                vl.resultat,
                ' . ($this->hasValeurSaisieColumn() ? 'vl.valeur_saisie,' : 'NULL AS valeur_saisie,') . '
                vl.commentaire,
                c.zone_id,
                c.zone,
                c.ordre,
                c.libelle,
                ' . ($this->hasControleInputSchema() ? 'c.type_saisie,' : '\'statut\' AS type_saisie,') . '
                ' . ($this->hasControleInputSchema() ? 'c.valeur_attendue,' : 'NULL AS valeur_attendue,') . '
                ' . ($this->hasControleInputSchema() ? 'c.unite,' : 'NULL AS unite,') . '
                ' . ($this->hasControleInputSchema() ? 'c.seuil_min,' : 'NULL AS seuil_min,') . '
                ' . ($this->hasControleInputSchema() ? 'c.seuil_max,' : 'NULL AS seuil_max,') . '
                ' . $anomalySelect . '
            FROM verification_lignes vl
            INNER JOIN verifications v ON v.id = vl.verification_id
            INNER JOIN controles c ON c.id = vl.controle_id
            ' . $anomalyJoin . '
            ' . $zoneOrderJoin . '
            WHERE vl.verification_id = :verification_id
              ' . ($caserneId !== null ? 'AND v.caserne_id = :caserne_id' : '') . '
            ORDER BY ' . $zoneOrderSql . ' c.zone ASC, c.ordre ASC, c.libelle ASC
        ';

        $statement = $connection->prepare($sql);
        $params = ['verification_id' => $verificationId];
        if ($caserneId !== null) {
            $params['caserne_id'] = $caserneId;
        }
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function hasAnomaliesTable(): bool
    {
        if ($this->anomaliesTableExists !== null) {
            return $this->anomaliesTableExists;
        }

        $connection = Database::getConnection();

        try {
            $statement = $connection->query("SHOW TABLES LIKE 'anomalies'");
            $this->anomaliesTableExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            $this->anomaliesTableExists = false;
        }

        return $this->anomaliesTableExists;
    }

    private function hasAnomalyOccurrencesTable(): bool
    {
        if ($this->anomalyOccurrencesTableExists !== null) {
            return $this->anomalyOccurrencesTableExists;
        }

        try {
            $statement = Database::getConnection()->query("SHOW TABLES LIKE 'anomaly_occurrences'");
            $this->anomalyOccurrencesTableExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException) {
            $this->anomalyOccurrencesTableExists = false;
        }

        return $this->anomalyOccurrencesTableExists;
    }

    private function hasZoneOrderColumn(): bool
    {
        if ($this->zoneOrderColumnExists !== null) {
            return $this->zoneOrderColumnExists;
        }

        $connection = Database::getConnection();

        try {
            $statement = $connection->query("SHOW COLUMNS FROM zones LIKE 'ordre'");
            $this->zoneOrderColumnExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            $this->zoneOrderColumnExists = false;
        }

        return $this->zoneOrderColumnExists;
    }

    private function hasUsersTable(): bool
    {
        if ($this->usersTableExists !== null) {
            return $this->usersTableExists;
        }

        $connection = Database::getConnection();

        try {
            $statement = $connection->query("SHOW TABLES LIKE 'utilisateurs'");
            $this->usersTableExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            $this->usersTableExists = false;
        }

        return $this->usersTableExists;
    }

    private function hasUtilisateurColumn(): bool
    {
        if ($this->utilisateurColumnExists !== null) {
            return $this->utilisateurColumnExists;
        }

        $connection = Database::getConnection();

        try {
            $statement = $connection->query("SHOW COLUMNS FROM verifications LIKE 'utilisateur_id'");
            $this->utilisateurColumnExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            $this->utilisateurColumnExists = false;
        }

        return $this->utilisateurColumnExists;
    }

    private function hasValeurSaisieColumn(): bool
    {
        if ($this->valeurSaisieColumnExists !== null) {
            return $this->valeurSaisieColumnExists;
        }

        $connection = Database::getConnection();

        try {
            $statement = $connection->query("SHOW COLUMNS FROM verification_lignes LIKE 'valeur_saisie'");
            $this->valeurSaisieColumnExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            $this->valeurSaisieColumnExists = false;
        }

        return $this->valeurSaisieColumnExists;
    }

    private function hasGuardDurationColumn(): bool
    {
        if ($this->guardDurationColumnExists !== null) {
            return $this->guardDurationColumnExists;
        }

        $connection = Database::getConnection();

        try {
            $statement = $connection->query("SHOW COLUMNS FROM verifications LIKE 'garde_duree_heures'");
            $this->guardDurationColumnExists = $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            $this->guardDurationColumnExists = false;
        }

        return $this->guardDurationColumnExists;
    }

    private function hasGuardSlotSchema(): bool
    {
        if ($this->guardSlotSchema !== null) return $this->guardSlotSchema;
        $db = Database::getConnection();
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            return $this->guardSlotSchema = in_array('garde_creneau', $db->query('PRAGMA table_info(verifications)')->fetchAll(PDO::FETCH_COLUMN, 1), true);
        }
        return $this->guardSlotSchema = $db->query("SHOW COLUMNS FROM verifications LIKE 'garde_creneau'")->fetchColumn() !== false;
    }

    private function hasControleInputSchema(): bool
    {
        $connection = Database::getConnection();

        try {
            $statement = $connection->query("SHOW COLUMNS FROM controles LIKE 'type_saisie'");
            return $statement !== false && $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            return false;
        }
    }
}
