<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Person;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;

/** Internet voice calls between linked parent, teacher, and admin accounts. */
final class PortalCallController
{
    public function page(Request $request): void
    {
        $actor = $this->actor();
        if ($actor === null) {
            Toast::flash('Sign in with a parent, teacher, or administrator account to use calls.', 'error');
            header('Location: ' . Url::to('/portal'));
            exit;
        }
        [$iceServers, $turnConfigured] = $this->iceServers();
        View::render('portal/calls', [
            'layout' => 'portal',
            'title' => 'Voice calls',
            'portalMenu' => $this->menu((string) $actor['role']),
            'user' => $actor,
            'contacts' => $this->contacts($actor),
            'csrfToken' => Csrf::token(),
            'iceServers' => $iceServers,
            'turnConfigured' => $turnConfigured,
        ]);
    }

    public function start(Request $request): void
    {
        $actor = $this->requireActor($request);
        if ($actor === null) return;
        if (!Csrf::verify($request)) { $this->json(['error' => 'Your session expired. Refresh the page and try again.'], 419); }
        $recipientId = (int) $request->input('recipient_id', 0);
        $studentId = (int) $request->input('student_id', 0);
        $contact = null;
        foreach ($this->contacts($actor) as $candidate) {
            if ((int) $candidate['user_id'] === $recipientId && ($studentId <= 0 || (int) ($candidate['student_id'] ?? 0) === $studentId)) { $contact = $candidate; break; }
        }
        if ($contact === null || $recipientId === (int) $actor['id']) $this->json(['error' => 'That contact is not available for your account.'], 403);

        $db = Database::connection();
        $db->prepare("UPDATE portal_voice_calls SET status='missed', ended_at=NOW() WHERE branch_id=:branch AND status='ringing' AND created_at < DATE_SUB(NOW(), INTERVAL 90 SECOND)")
            ->execute(['branch' => BranchContext::id()]);
        $db->prepare("UPDATE portal_voice_calls SET status='ended', ended_at=NOW() WHERE branch_id=:branch AND status IN ('ringing','accepted') AND last_activity_at < DATE_SUB(NOW(), INTERVAL 3 MINUTE)")
            ->execute(['branch' => BranchContext::id()]);
        $busy = $db->prepare("SELECT id FROM portal_voice_calls WHERE branch_id=:branch AND status IN ('ringing','accepted') AND (caller_user_id=:caller_user_a OR recipient_user_id=:caller_user_b OR caller_user_id=:recipient_user_a OR recipient_user_id=:recipient_user_b) AND last_activity_at >= DATE_SUB(NOW(), INTERVAL 3 MINUTE) LIMIT 1");
        $busy->execute([
            'branch' => BranchContext::id(),
            'caller_user_a' => (int) $actor['id'],
            'caller_user_b' => (int) $actor['id'],
            'recipient_user_a' => $recipientId,
            'recipient_user_b' => $recipientId,
        ]);
        if ($busy->fetchColumn() !== false) $this->json(['error' => 'Finish your current call before starting another one.'], 409);
        $insert = $db->prepare("INSERT INTO portal_voice_calls (branch_id, caller_user_id, recipient_user_id, student_id, status, created_at, last_activity_at) VALUES (:branch, :caller, :recipient, :student, 'ringing', NOW(), NOW())");
        $insert->execute([
            'branch' => BranchContext::id(), 'caller' => (int) $actor['id'], 'recipient' => $recipientId,
            'student' => (int) ($contact['student_id'] ?? 0) ?: null,
        ]);
        $this->json(['call_id' => (int) $db->lastInsertId(), 'name' => (string) $contact['name']]);
    }

    public function poll(Request $request): void
    {
        $actor = $this->requireActor($request);
        if ($actor === null) return;
        if (!Csrf::verify($request)) $this->json(['error' => 'Your session expired. Refresh the page and try again.'], 419);
        $db = Database::connection();
        $db->prepare("UPDATE portal_voice_calls SET status='missed', ended_at=NOW() WHERE branch_id=:branch AND status='ringing' AND created_at < DATE_SUB(NOW(), INTERVAL 90 SECOND)")
            ->execute(['branch' => BranchContext::id()]);
        $userId = (int) $actor['id'];
        $incomingQuery = $db->prepare("SELECT c.id, c.caller_user_id, c.recipient_user_id, c.student_id, c.status, u.name AS caller_name, s.name AS student_name FROM portal_voice_calls c JOIN users u ON u.id=c.caller_user_id LEFT JOIN students s ON s.id=c.student_id AND s.branch_id=c.branch_id WHERE c.branch_id=:branch AND c.recipient_user_id=:user AND c.status='ringing' AND c.created_at >= DATE_SUB(NOW(), INTERVAL 90 SECOND) ORDER BY c.id DESC LIMIT 1");
        $incomingQuery->execute(['branch' => BranchContext::id(), 'user' => $userId]);
        $incoming = $incomingQuery->fetch() ?: null;
        $callId = (int) $request->input('call_id', 0);
        $call = null;
        $signals = [];
        if ($callId > 0) {
            $callQuery = $db->prepare('SELECT id, caller_user_id, recipient_user_id, student_id, status FROM portal_voice_calls WHERE id=:id AND branch_id=:branch AND (caller_user_id=:caller_user OR recipient_user_id=:recipient_user) LIMIT 1');
            $callQuery->execute(['id' => $callId, 'branch' => BranchContext::id(), 'caller_user' => $userId, 'recipient_user' => $userId]);
            $call = $callQuery->fetch() ?: null;
            if ($call !== null && in_array($call['status'], ['ringing', 'accepted'], true)) {
                $db->prepare('UPDATE portal_voice_calls SET last_activity_at=NOW() WHERE id=:id')->execute(['id' => $callId]);
                $afterId = max(0, (int) $request->input('after', 0));
                $signalQuery = $db->prepare('SELECT id, signal_type, payload FROM portal_voice_signals WHERE call_id=:call AND recipient_user_id=:user AND id>:after ORDER BY id ASC LIMIT 40');
                $signalQuery->execute(['call' => $callId, 'user' => $userId, 'after' => $afterId]);
                foreach ($signalQuery->fetchAll() as $signal) {
                    $payload = json_decode((string) $signal['payload'], true);
                    $signals[] = ['id' => (int) $signal['id'], 'type' => (string) $signal['signal_type'], 'payload' => is_array($payload) ? $payload : []];
                }
            } elseif ($call !== null) {
                $db->prepare('DELETE FROM portal_voice_signals WHERE call_id=:id')->execute(['id' => $callId]);
            }
        }
        $this->json(['incoming' => $incoming, 'call' => $call, 'signals' => $signals]);
    }

    public function action(Request $request): void
    {
        $actor = $this->requireActor($request);
        if ($actor === null) return;
        if (!Csrf::verify($request)) $this->json(['error' => 'Your session expired. Refresh the page and try again.'], 419);
        $callId = (int) $request->input('call_id', 0);
        $action = (string) $request->input('action', '');
        $db = Database::connection();
        $query = $db->prepare('SELECT id, caller_user_id, recipient_user_id, status FROM portal_voice_calls WHERE id=:id AND branch_id=:branch AND (caller_user_id=:caller_user OR recipient_user_id=:recipient_user) LIMIT 1');
        $query->execute(['id' => $callId, 'branch' => BranchContext::id(), 'caller_user' => (int) $actor['id'], 'recipient_user' => (int) $actor['id']]);
        $call = $query->fetch();
        if (!$call) $this->json(['error' => 'Call not found.'], 404);
        if ($action === 'accept' || $action === 'decline') {
            if ((int) $call['recipient_user_id'] !== (int) $actor['id'] || $call['status'] !== 'ringing') $this->json(['error' => 'This call is no longer waiting for an answer.'], 409);
            $status = $action === 'accept' ? 'accepted' : 'declined';
            $db->prepare('UPDATE portal_voice_calls SET status=:status, accepted_at=IF(:accepted_flag=1,NOW(),accepted_at), ended_at=IF(:declined_flag=1,NOW(),ended_at), last_activity_at=NOW() WHERE id=:id')
                ->execute(['status' => $status, 'accepted_flag' => $action === 'accept' ? 1 : 0, 'declined_flag' => $action === 'decline' ? 1 : 0, 'id' => $callId]);
            if ($action === 'decline') $db->prepare('DELETE FROM portal_voice_signals WHERE call_id=:id')->execute(['id' => $callId]);
        } elseif ($action === 'end') {
            if (!in_array($call['status'], ['ringing', 'accepted'], true)) $this->json(['status' => (string) $call['status']]);
            $db->prepare("UPDATE portal_voice_calls SET status='ended', ended_at=NOW(), last_activity_at=NOW() WHERE id=:id")->execute(['id' => $callId]);
            $db->prepare('DELETE FROM portal_voice_signals WHERE call_id=:id')->execute(['id' => $callId]);
        } else {
            $this->json(['error' => 'Unsupported call action.'], 400);
        }
        $this->json(['status' => $status ?? 'ended']);
    }

    public function signal(Request $request): void
    {
        $actor = $this->requireActor($request);
        if ($actor === null) return;
        if (!Csrf::verify($request)) $this->json(['error' => 'Your session expired. Refresh the page and try again.'], 419);
        $callId = (int) $request->input('call_id', 0);
        $type = (string) $request->input('type', '');
        $payloadRaw = (string) $request->input('payload', '');
        $payload = json_decode($payloadRaw, true);
        if (!in_array($type, ['offer', 'answer', 'ice'], true) || !is_array($payload) || strlen($payloadRaw) > 32768) $this->json(['error' => 'Invalid call signal.'], 400);
        $db = Database::connection();
        $query = $db->prepare('SELECT caller_user_id, recipient_user_id, status FROM portal_voice_calls WHERE id=:id AND branch_id=:branch AND (caller_user_id=:caller_user OR recipient_user_id=:recipient_user) LIMIT 1');
        $query->execute(['id' => $callId, 'branch' => BranchContext::id(), 'caller_user' => (int) $actor['id'], 'recipient_user' => (int) $actor['id']]);
        $call = $query->fetch();
        if (!$call || !in_array($call['status'], ['ringing', 'accepted'], true)) $this->json(['error' => 'This call is no longer active.'], 409);
        $caller = (int) $call['caller_user_id'] === (int) $actor['id'];
        if (($type === 'offer' && (!$caller || $call['status'] !== 'ringing')) || ($type === 'answer' && ($caller || $call['status'] !== 'accepted'))) {
            $this->json(['error' => 'That call signal is not allowed at this stage.'], 409);
        }
        $recipientId = $caller ? (int) $call['recipient_user_id'] : (int) $call['caller_user_id'];
        $db->prepare('INSERT INTO portal_voice_signals (call_id, sender_user_id, recipient_user_id, signal_type, payload, created_at) VALUES (:call,:sender,:recipient,:type,:payload,NOW())')
            ->execute(['call' => $callId, 'sender' => (int) $actor['id'], 'recipient' => $recipientId, 'type' => $type, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)]);
        $this->json(['ok' => true]);
    }

    /** @return array<string, mixed>|null */
    private function actor(): ?array
    {
        $user = Auth::user();
        if ($user === null) return null;
        $role = (string) ($user['role'] ?? '');
        if ($role === 'parent' && Person::guardian($user) !== null) return $user;
        if ($role === 'teacher' && Person::teacher($user) !== null) return $user;
        if (in_array($role, ['admin', 'superadmin'], true)) return $user;
        return null;
    }

    /** @return array<string, mixed>|null */
    private function requireActor(Request $request): ?array
    {
        $actor = $this->actor();
        if ($actor === null) $this->json(['error' => 'Sign in with an eligible portal account to use calls.'], 403);
        return $actor;
    }

    /** @return list<array{user_id:int,name:string,role:string,student_id:int,student_name:string,class_name:string}> */
    private function contacts(array $actor): array
    {
        $db = Database::connection();
        $branch = BranchContext::id();
        $role = (string) $actor['role'];
        if ($role === 'parent') {
            $person = Person::guardian($actor);
            if ($person === null) return [];
            $query = $db->prepare("SELECT DISTINCT u.id AS user_id,t.name, 'teacher' AS role,s.id AS student_id,s.name AS student_name,c.name AS class_name FROM student_guardian sg JOIN students s ON s.id=sg.student_id AND s.branch_id=:branch JOIN classes c ON c.id=s.class_id AND c.branch_id=s.branch_id JOIN teachers t ON t.branch_id=c.branch_id AND (t.id=c.class_teacher_id OR EXISTS (SELECT 1 FROM teacher_subject ts WHERE ts.teacher_id=t.id AND ts.class_id=c.id)) JOIN users u ON u.link_type='teacher' AND u.link_id=t.id AND u.role='teacher' AND u.is_active=1 WHERE sg.guardian_id=:guardian ORDER BY s.name,t.name");
            $query->execute(['guardian' => (int) $person['id'], 'branch' => $branch]);
        } elseif ($role === 'teacher') {
            $person = Person::teacher($actor);
            if ($person === null) return [];
            $query = $db->prepare("SELECT DISTINCT u.id AS user_id,g.name,'parent' AS role,s.id AS student_id,s.name AS student_name,c.name AS class_name FROM students s JOIN classes c ON c.id=s.class_id AND c.branch_id=s.branch_id JOIN student_guardian sg ON sg.student_id=s.id JOIN guardians g ON g.id=sg.guardian_id JOIN users u ON u.link_type='guardian' AND u.link_id=g.id AND u.role='parent' AND u.is_active=1 WHERE s.branch_id=:branch AND (c.class_teacher_id=:class_teacher OR EXISTS (SELECT 1 FROM teacher_subject ts WHERE ts.teacher_id=:subject_teacher AND ts.class_id=c.id)) ORDER BY s.name,g.name");
            $query->execute(['branch' => $branch, 'class_teacher' => (int) $person['id'], 'subject_teacher' => (int) $person['id']]);
        } else {
            $query = $db->prepare("SELECT DISTINCT u.id AS user_id,g.name,'parent' AS role,s.id AS student_id,s.name AS student_name,c.name AS class_name FROM students s JOIN classes c ON c.id=s.class_id AND c.branch_id=s.branch_id JOIN student_guardian sg ON sg.student_id=s.id JOIN guardians g ON g.id=sg.guardian_id JOIN users u ON u.link_type='guardian' AND u.link_id=g.id AND u.role='parent' AND u.is_active=1 WHERE s.branch_id=:branch ORDER BY g.name,s.name");
            $query->execute(['branch' => $branch]);
        }
        $contacts = [];
        foreach ($query->fetchAll() as $row) {
            $id = (int) $row['user_id'];
            $studentId = (int) ($row['student_id'] ?? 0);
            $key = $id . ':' . $studentId;
            $contacts[$key] = ['user_id' => $id, 'name' => (string) $row['name'], 'role' => (string) $row['role'], 'student_id' => $studentId, 'student_name' => (string) ($row['student_name'] ?? ''), 'class_name' => (string) ($row['class_name'] ?? '')];
        }
        return array_values($contacts);
    }

    private function menu(string $role): array
    {
        $menu = $role === 'teacher'
            ? [['title' => 'Home', 'href' => '/portal/teacher'], ['title' => 'Calls', 'href' => '/portal/calls'], ['title' => 'Administration', 'href' => '/dashboard']]
            : [['title' => 'Home', 'href' => '/portal/parent'], ['title' => 'Calls', 'href' => '/portal/calls']];
        return $menu;
    }

    /** @return array{0:array<int,array<string,mixed>>,1:bool} */
    private function iceServers(): array
    {
        $meteredApp = trim((string) (getenv('METERED_TURN_APP_NAME') ?: ''));
        $meteredApiKey = trim((string) (getenv('METERED_TURN_CREDENTIAL_API_KEY') ?: ''));
        if ($meteredApp !== '' && $meteredApiKey !== '' && preg_match('/^[A-Za-z0-9-]+$/', $meteredApp) === 1) {
            if (!function_exists('curl_init')) {
                error_log('Metered TURN credentials are configured, but PHP cURL is unavailable.');
            } else {
                $url = 'https://' . $meteredApp . '.metered.live/api/v1/turn/credentials?apiKey=' . rawurlencode($meteredApiKey);
                $curl = curl_init($url);
                curl_setopt_array($curl, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_HTTPHEADER => ['Accept: application/json'],
                ]);
                $response = curl_exec($curl);
                $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
                $curlError = curl_error($curl);
                curl_close($curl);
                $servers = is_string($response) ? json_decode($response, true) : null;
                if ($status >= 200 && $status < 300 && is_array($servers) && $servers !== [] && $this->hasTurnServer($servers)) {
                    return [$servers, true];
                }
                error_log('Metered TURN credential request failed (HTTP ' . $status . ')' . ($curlError !== '' ? ': ' . $curlError : '.'));
            }
        }

        $keyId = trim((string) (getenv('CLOUDFLARE_TURN_KEY_ID') ?: ''));
        $keySecret = trim((string) (getenv('CLOUDFLARE_TURN_KEY_SECRET') ?: ''));
        if ($keyId !== '' && $keySecret !== '') {
            if (!function_exists('curl_init')) {
                error_log('Cloudflare TURN credentials are configured, but PHP cURL is unavailable.');
            } else {
                $ttl = max(60, min(86400, (int) (getenv('CLOUDFLARE_TURN_CREDENTIAL_TTL') ?: 3600)));
                $url = 'https://rtc.live.cloudflare.com/v1/turn/keys/' . rawurlencode($keyId) . '/credentials/generate-ice-servers';
                $curl = curl_init($url);
                curl_setopt_array($curl, [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . $keySecret,
                        'Content-Type: application/json',
                        'Accept: application/json',
                    ],
                    CURLOPT_POSTFIELDS => json_encode(['ttl' => $ttl], JSON_THROW_ON_ERROR),
                ]);
                $response = curl_exec($curl);
                $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
                $curlError = curl_error($curl);
                curl_close($curl);
                $payload = is_string($response) ? json_decode($response, true) : null;
                $servers = is_array($payload) ? ($payload['iceServers'] ?? null) : null;
                if ($status >= 200 && $status < 300 && is_array($servers) && $servers !== []) {
                    return [$servers, $this->hasTurnServer($servers)];
                }
                error_log('Cloudflare TURN credential request failed (HTTP ' . $status . ')' . ($curlError !== '' ? ': ' . $curlError : '.'));
            }
        }

        $coturnSecret = trim((string) (getenv('COTURN_SHARED_SECRET') ?: ''));
        $coturnUrls = array_values(array_filter(array_map('trim', explode(',', (string) (getenv('COTURN_URLS') ?: ''))), static fn (string $url): bool => preg_match('/^turns?:/i', $url) === 1));
        if ($coturnSecret !== '' && $coturnUrls !== []) {
            $ttl = max(60, min(86400, (int) (getenv('COTURN_CREDENTIAL_TTL') ?: 3600)));
            $username = (string) (time() + $ttl) . ':wsit-school';
            $credential = base64_encode(hash_hmac('sha1', $username, $coturnSecret, true));
            return [[[
                'urls' => $coturnUrls,
                'username' => $username,
                'credential' => $credential,
            ]], true];
        }

        $configuredServers = json_decode((string) (getenv('RTC_ICE_SERVERS_JSON') ?: ''), true);
        $servers = is_array($configuredServers) && $configuredServers !== []
            ? $configuredServers
            : [['urls' => 'stun:stun.l.google.com:19302']];
        return [$servers, $this->hasTurnServer($servers)];
    }

    /** @param array<int,array<string,mixed>> $servers */
    private function hasTurnServer(array $servers): bool
    {
        foreach ($servers as $server) {
            $urls = $server['urls'] ?? [];
            foreach (is_array($urls) ? $urls : [$urls] as $url) {
                if (is_string($url) && preg_match('/^turns?:/i', $url) === 1) return true;
            }
        }
        return false;
    }

    private function json(array $body, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
