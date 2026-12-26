<?php
declare(strict_types=1);

namespace App\Models;

/**
 * The notice board.
 */
final class Notice
{
    /** Audience matching for queries using notices alias n. */
    public static function audienceCondition(): string
    {
        return " AND (n.audience_scope = 'everyone' OR (n.audience_scope = 'restricted' AND ("
            . 'EXISTS (SELECT 1 FROM notice_roles nr WHERE nr.notice_id = n.id AND nr.role = :audience_role)'
            . ' OR EXISTS (SELECT 1 FROM notice_recipients nu WHERE nu.notice_id = n.id AND nu.user_id = :audience_user))))';
    }

    /** Active accounts available for individual delivery in the current campus. */
    public static function recipientOptions(): array
    {
        $query = \App\Core\Database::connection()->prepare('SELECT id, name, email, role FROM users WHERE branch_id = :branch AND is_active = 1 ORDER BY name, id');
        $query->execute(['branch' => \App\Core\BranchContext::id()]);
        $options = [];
        foreach ($query->fetchAll() as $user) {
            $options[(string) $user['id']] = $user['name'] . ' · ' . (Permission::ROLES[$user['role']] ?? $user['role']) . ' · ' . $user['email'];
        }
        return $options;
    }

    public static function module(): array
    {
        return [
            'table' => 'notices',
            'route' => '/notices',
            'title' => 'Notice Board',
            'singular' => 'notice',
            'permission' => 'notices.view',
            'managePermission' => 'notices.create',
            'columns' => [
                ['name' => 'title', 'label' => 'Title'],
                ['name' => 'type', 'label' => 'Type', 'format' => 'badge'],
                ['name' => 'published_date', 'label' => 'Published'],
                ['name' => 'expires_date', 'label' => 'Expires'],
                ['name' => 'is_published', 'label' => 'Status', 'format' => 'bool', 'on' => 'Published', 'off' => 'Draft'],
            ],
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 255],
                ['name' => 'content', 'label' => 'Content', 'type' => 'textarea', 'required' => true, 'rows' => 6],
                ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'default' => 'general', 'options' => [
                    'general' => 'General',
                    'academic' => 'Academic',
                    'event' => 'Event',
                    'exam' => 'Examination',
                    'urgent' => 'Urgent',
                ]],
                ['name' => 'target_roles', 'label' => 'Audience roles', 'type' => 'multiselect', 'virtual' => true, 'twoColumns' => true, 'options' => Permission::ROLES, 'hint' => 'Select roles to include all accounts with those roles. Leave both audience fields empty for everyone.'],
                ['name' => 'target_user_id', 'label' => 'Individual recipient', 'type' => 'select', 'virtual' => true, 'options' => [self::class, 'recipientOptions'], 'hint' => 'Choose one account by name and email. If roles are also selected, both audiences receive the notice.'],
                ['name' => 'published_date', 'label' => 'Published date', 'type' => 'date', 'required' => true],
                ['name' => 'expires_date', 'label' => 'Expires on', 'type' => 'date'],
                ['name' => 'is_published', 'label' => 'Published', 'type' => 'checkbox', 'checkboxLabel' => 'Show this notice on the board', 'default' => 1],
            ],
            'search' => ['title', 'content'],
            'order' => 'published_date DESC, id DESC',
            'recordForEdit' => static function (array $record): array {
                $rows = \App\Core\Database::connection()->query(
                    'SELECT role FROM notice_roles WHERE notice_id = ' . (int) $record['id'] . ' ORDER BY role'
                )->fetchAll();
                $record['target_roles'] = implode(',', array_column($rows, 'role'));
                $recipient = \App\Core\Database::connection()->prepare('SELECT user_id FROM notice_recipients WHERE notice_id = :id ORDER BY user_id LIMIT 1');
                $recipient->execute(['id' => (int) $record['id']]);
                $record['target_user_id'] = (string) ($recipient->fetchColumn() ?: '');
                return $record;
            },
            'beforeSave' => static function (array $data, ?array $existing, \App\Core\Request $request): array {
                $roles = $request->input('target_roles', []);
                if (!is_array($roles) || array_filter($roles, static fn ($role) => !is_string($role) || !isset(Permission::ROLES[$role])) !== []) {
                    throw new \RuntimeException('Select valid audience roles.');
                }
                $recipient = $request->input('target_user_id', '');
                if (!is_scalar($recipient) || ((string) $recipient !== '' && !array_key_exists((string) $recipient, self::recipientOptions()))) {
                    throw new \RuntimeException('Select an active recipient from this campus.');
                }
                $data['audience_scope'] = ($roles !== [] || (string) $recipient !== '') ? 'restricted' : 'everyone';
                return $data;
            },
            'afterSave' => static function (int $id, array $data, \App\Core\Request $request): void {
                $db = \App\Core\Database::connection();
                $db->prepare('DELETE FROM notice_roles WHERE notice_id = :id')->execute(['id' => $id]);
                $roles = $request->input('target_roles', []);
                $roles = is_array($roles) ? array_unique(array_values($roles)) : [];
                $insert = $db->prepare('INSERT INTO notice_roles (notice_id, role) VALUES (:notice_id, :role)');
                foreach ($roles as $role) {
                    $insert->execute(['notice_id' => $id, 'role' => (string) $role]);
                }
                $db->prepare('DELETE FROM notice_recipients WHERE notice_id = :id')->execute(['id' => $id]);
                $recipient = (string) $request->input('target_user_id', '');
                if ($recipient !== '') {
                    $db->prepare('INSERT INTO notice_recipients (notice_id, user_id) VALUES (:notice, :user)')->execute(['notice' => $id, 'user' => (int) $recipient]);
                }
            },
            'insertDefaults' => static function (): array {
                return ['created_by' => (int) (\App\Core\Auth::user()['id'] ?? 0)];
            },
        ];
    }
}
