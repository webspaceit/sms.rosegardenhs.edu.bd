<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Url;
use App\Core\View;
use App\Services\HikvisionAgent;

/**
 * Receives attendance events from a sync agent running on a school PC.
 *
 * The production server cannot reach the school LAN, so a PC there reads the
 * terminal and posts the events here. The agent authenticates with the
 * X-Agent-Key header (the HIKVISION_AGENT_KEY value from .env); no user
 * session is involved, and the endpoint is not linked from the UI.
 */
final class HikvisionAgentController
{
    /** POST /api/hikvision/events — body: {device_key, branch_id, events:[...]} */
    public function ingest(Request $request): void
    {
        header('Content-Type: application/json');
        $provided = trim((string) ($_SERVER['HTTP_X_AGENT_KEY'] ?? ''));
        if (!HikvisionAgent::isConfigured()) {
            http_response_code(503);
            echo json_encode(['ok' => false, 'error' => 'Agent ingest is not enabled on this server. Set HIKVISION_AGENT_KEY in .env.']);
            return;
        }
        if (!HikvisionAgent::keyMatches($provided)) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Invalid agent key.']);
            return;
        }

        $raw = file_get_contents('php://input');
        $payload = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Body must be JSON.']);
            return;
        }
        $deviceKey = trim((string) ($payload['device_key'] ?? ''));
        $branchId = (int) ($payload['branch_id'] ?? 0);
        $events = $payload['events'] ?? null;
        if ($deviceKey === '' || $branchId <= 0 || !is_array($events)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'device_key, branch_id and events are required.']);
            return;
        }
        if (count($events) > 5000) {
            http_response_code(413);
            echo json_encode(['ok' => false, 'error' => 'Too many events in one request (max 5000).']);
            return;
        }

        $clean = [];
        foreach ($events as $event) {
            if (!is_array($event)) {
                continue;
            }
            $clean[] = [
                'employeeNo' => trim((string) ($event['employeeNo'] ?? '')),
                'name' => mb_substr(trim((string) ($event['name'] ?? '')), 0, 120),
                'local_time' => trim((string) ($event['local_time'] ?? '')),
                'direction' => in_array($event['direction'] ?? null, ['check_in', 'check_out'], true) ? $event['direction'] : null,
                'raw_status' => mb_substr(trim((string) ($event['raw_status'] ?? '')), 0, 32),
            ];
        }

        try {
            $result = HikvisionAgent::ingest($clean, $deviceKey, $branchId);
            echo json_encode(['ok' => true, 'result' => $result]);
        } catch (\Throwable $error) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => $error->getMessage()]);
        }
    }
}
