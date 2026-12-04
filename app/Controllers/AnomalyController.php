<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AnomalyRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\PosteRepository;
use App\Repositories\UserRepository;
use App\Repositories\VehicleRepository;

final class AnomalyController
{
    public function index(): void
    {
        $caserneId = $this->resolveManagerCaserneId();
        $anomalyRepository = new AnomalyRepository();
        $vehicleRepository = new VehicleRepository();
        $posteRepository = new PosteRepository();
        $userRepository = new UserRepository();
        $managerUser = $_SESSION['manager_user'] ?? null;
        $managerUserId = is_array($managerUser) && isset($managerUser['id']) ? (int) $managerUser['id'] : 0;

        $filters = [
            'statut' => array_key_exists('statut', $_GET) ? (string) $_GET['statut'] : 'actives',
            'priorite' => isset($_GET['priorite']) ? (string) $_GET['priorite'] : '',
            'vehicule_id' => isset($_GET['vehicule_id']) ? (string) $_GET['vehicule_id'] : '',
            'poste_id' => isset($_GET['poste_id']) ? (string) $_GET['poste_id'] : '',
            'date_from' => isset($_GET['date_from']) ? (string) $_GET['date_from'] : '',
            'date_to' => isset($_GET['date_to']) ? (string) $_GET['date_to'] : '',
            'assigne_a' => isset($_GET['assigne_a']) ? (string) $_GET['assigne_a'] : '',
        ];

        $anomalies = $anomalyRepository->findAll($filters, $caserneId);
        $occurrencesByAnomaly = $anomalyRepository->findOccurrencesByAnomalyIds(
            array_map(static fn (array $anomaly): int => (int) ($anomaly['id'] ?? 0), $anomalies),
            $caserneId
        );
        $anomaliesAvailable = $anomalyRepository->isAvailable();
        $treatmentHistoryAvailable = $anomalyRepository->isTreatmentHistoryAvailable();
        $treatmentsByAnomaly = $anomalyRepository->findTreatmentHistoryByAnomalyIds(
            array_column($anomalies, 'id'), $caserneId ?? 0
        );
        $vehicles = $vehicleRepository->findAllActive($caserneId);
        $postes = $posteRepository->findAll($caserneId);
        $assignableUsers = $userRepository->findAllActiveForCaserne($caserneId);
        $returnQuery = http_build_query(array_merge(
            ['controller' => 'anomalies', 'action' => 'index'],
            array_filter($filters, static fn ($value): bool => $value !== '')
        ));

        require dirname(__DIR__, 2) . '/public/views/anomalies_compact.php';
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/index.php?controller=anomalies&action=index');
        }

        $anomalyId = isset($_POST['anomaly_id']) ? (int) $_POST['anomaly_id'] : 0;
        $status = strtolower(trim((string) ($_POST['statut'] ?? '')));
        $priority = strtolower(trim((string) ($_POST['priorite'] ?? '')));
        $comment = trim((string) ($_POST['commentaire'] ?? ''));
        $assigneeRaw = (string) ($_POST['assigne_a'] ?? '');
        $assignToMe = isset($_POST['assign_to_me']) && (string) $_POST['assign_to_me'] === '1';
        $assignAndResolve = isset($_POST['assign_and_resolve']) && (string) $_POST['assign_and_resolve'] === '1';
        $managerUser = $_SESSION['manager_user'] ?? null;
        $caserneId = $this->resolveManagerCaserneId();
        $returnQuery = trim((string) ($_POST['return_query'] ?? ''));

        if ($assignAndResolve) {
            if ($caserneId === null || (int) ($managerUser['id'] ?? 0) <= 0) {
                $this->redirect('/index.php?controller=anomalies&action=index&error=invalid_assignee');
            }
            $assignToMe = true;
            $status = 'resolue';
        }

        $allowedStatuses = ['ouverte', 'en_cours', 'resolue', 'cloturee'];
        $allowedPriorities = ['basse', 'moyenne', 'haute', 'critique'];

        if (
            $anomalyId <= 0 ||
            !in_array($status, $allowedStatuses, true) ||
            !in_array($priority, $allowedPriorities, true)
        ) {
            $this->redirect('/index.php?controller=anomalies&action=index&error=invalid');
        }

        if ($status === 'cloturee') {
            $status = 'resolue';
        }

        $assigneeId = null;
        if ($assignToMe && is_array($managerUser) && isset($managerUser['id'])) {
            $assigneeId = (int) $managerUser['id'];
        } elseif ($assigneeRaw !== '' && ctype_digit($assigneeRaw)) {
            $assigneeId = (int) $assigneeRaw;
        }

        if ($assigneeId !== null && $assigneeId > 0) {
            $userRepository = new UserRepository();
            $allowedAssigneeIds = [];
            foreach ($userRepository->findAllActiveForCaserne($caserneId) as $user) {
                $userId = (int) ($user['id'] ?? 0);
                if ($userId > 0) {
                    $allowedAssigneeIds[$userId] = true;
                }
            }
            if (!isset($allowedAssigneeIds[$assigneeId])) {
                $this->redirect('/index.php?controller=anomalies&action=index&error=invalid_assignee');
            }
        }

        $anomalyRepository = new AnomalyRepository();
        if ($assignAndResolve && $anomalyRepository->findAll(['id' => $anomalyId], $caserneId) === []) {
            $this->redirect('/index.php?controller=anomalies&action=index&error=invalid');
        }
        $actorId = is_array($managerUser) ? (int) ($managerUser['id'] ?? 0) : 0;
        $actorName = is_array($managerUser) ? trim((string) ($managerUser['prenom'] ?? '') . ' ' . (string) ($managerUser['nom'] ?? '')) : '';
        try {
            $updated = $anomalyRepository->updateStatus(
                $anomalyId,
                $status,
                $priority,
                $comment === '' ? null : $comment,
                $assigneeId,
                $caserneId,
                $actorId,
                $actorName
            );
        } catch (\Throwable) {
            $updated = false;
        }

        if (!$updated) {
            $this->redirect('/index.php?controller=anomalies&action=index&error=update_failed');
        }

        if ($caserneId !== null && $caserneId > 0) {
            $notificationRepository = new NotificationRepository();
            $statusLabel = str_replace('_', ' ', $status);
            $priorityLabel = $priority;
            $anomaly = $anomalyRepository->findAll(['id' => $anomalyId], $caserneId)[0] ?? [];
            $notificationRepository->createForCaserneEvent(
                $caserneId,
                'anomaly.updated',
                'Anomalie #' . $anomalyId . ' mise a jour',
                'Statut: ' . $statusLabel . ' / Priorite: ' . $priorityLabel,
                '/index.php?controller=anomalies&action=index',
                $actorId,
                $actorName,
                [
                    'notification_kind' => 'update',
                    'vehicle' => $anomaly['vehicule_nom'] ?? 'Engin non renseigne',
                    'poste' => $anomaly['poste_nom'] ?? 'Poste non renseigne',
                    'notifier' => $actorName !== '' ? $actorName : 'Non renseigne',
                    'status' => $statusLabel,
                    'priority' => $priorityLabel,
                    'assignee' => $anomaly['assigne_nom'] ?? '',
                    'anomalies' => [[
                        'label' => $anomaly['controle_libelle'] ?? ('Anomalie #' . $anomalyId),
                        'zone' => $anomaly['controle_zone'] ?? '',
                        'comment' => $comment,
                    ]],
                ],
                $assigneeId !== null && $assigneeId > 0 ? [$assigneeId] : []
            );
        }

        $location = '/index.php?controller=anomalies&action=index&updated=1';
        if ($returnQuery !== '') {
            $location = '/index.php?' . $returnQuery . '&updated=1';
        }

        $this->redirect($location);
    }

    private function redirect(string $location): void
    {
        header('Location: ' . $location);
        exit;
    }

    private function resolveManagerCaserneId(): ?int
    {
        $caserneId = isset($_SESSION['manager_user']['caserne_id']) ? (int) $_SESSION['manager_user']['caserne_id'] : 0;

        return $caserneId > 0 ? $caserneId : null;
    }
}
