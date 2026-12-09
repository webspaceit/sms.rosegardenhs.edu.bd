<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BranchContext;
use App\Core\Database;

/**
 * The kinds of fee a school charges.
 */
final class FeeHead
{
    public static function module(): array
    {
        return [
            'table' => 'fee_heads',
            'route' => '/fee-heads',
            'title' => 'Fee Heads',
            'singular' => 'fee head',
            'permission' => 'fees.manage',
            'managePermission' => 'fees.manage',
            'columns' => [
                ['name' => 'name', 'label' => 'Name'],
                ['name' => 'frequency', 'label' => 'Frequency', 'format' => 'badge'],
                ['name' => 'is_optional', 'label' => 'Optional', 'format' => 'bool', 'on' => 'Optional', 'off' => 'Required'],
                ['name' => 'sort_order', 'label' => 'Order', 'format' => 'muted'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 150],
                ['name' => 'frequency', 'label' => 'Frequency', 'type' => 'select', 'required' => true, 'default' => 'monthly', 'options' => [
                    'monthly' => 'Monthly',
                    'yearly' => 'Yearly',
                    'one-time' => 'One time',
                ]],
                ['name' => 'is_optional', 'label' => 'Optional', 'type' => 'checkbox', 'checkboxLabel' => 'Students may opt out of this fee', 'default' => 0],
                ['name' => 'sort_order', 'label' => 'Sort order', 'type' => 'number', 'default' => 0, 'unique' => true, 'uniqueScope' => 'branch', 'uniqueMessage' => 'This order is already used by another fee head in this campus.'],
            ],
            'search' => ['name'],
            'order' => 'sort_order ASC, name ASC',
            'beforeIndex' => static function (): void {
                $branchId = BranchContext::id();
                $db = Database::connection();
                $duplicates = $db->prepare('SELECT sort_order FROM fee_heads WHERE branch_id = :branch_id GROUP BY sort_order HAVING COUNT(*) > 1 LIMIT 1');
                $duplicates->execute(['branch_id' => $branchId]);
                if ($duplicates->fetchColumn() === false) return;

                $db->beginTransaction();
                try {
                    $rows = $db->prepare('SELECT id, sort_order FROM fee_heads WHERE branch_id = :branch_id ORDER BY sort_order, id FOR UPDATE');
                    $rows->execute(['branch_id' => $branchId]);
                    $feeHeads = $rows->fetchAll();
                    $usedOrders = [];
                    $nextOrder = 0;
                    foreach ($feeHeads as $feeHead) {
                        $order = (int) $feeHead['sort_order'];
                        $nextOrder = max($nextOrder, $order);
                        if (!isset($usedOrders[$order])) {
                            $usedOrders[$order] = true;
                            continue;
                        }
                        do { $nextOrder++; } while (isset($usedOrders[$nextOrder]));
                        $update = $db->prepare('UPDATE fee_heads SET sort_order = :sort_order WHERE id = :id AND branch_id = :branch_id');
                        $update->execute(['sort_order' => $nextOrder, 'id' => (int) $feeHead['id'], 'branch_id' => $branchId]);
                        $usedOrders[$nextOrder] = true;
                    }
                    $db->commit();
                } catch (\Throwable $error) {
                    if ($db->inTransaction()) $db->rollBack();
                    throw $error;
                }
            },
        ];
    }
}
