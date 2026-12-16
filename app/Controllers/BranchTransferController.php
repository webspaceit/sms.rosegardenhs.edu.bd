<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLog;
use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;
use PDO;
use PDOException;
use Throwable;

final class BranchTransferController
{
    public function show(Request $request): void
    {
        Guard::requirePermission('branches.manage');
        $sourceId = (int) $request->input('id', 0);
        $source = $this->branch($sourceId);
        if ($source === null) {
            Toast::flash('The campus could not be found.', 'error');
            header('Location: ' . Url::to('/branches'));
            exit;
        }

        $targets = Database::connection()->prepare(
            "SELECT id, name FROM branches WHERE status='active' AND id <> :source ORDER BY is_main DESC, name"
        );
        $targets->execute(['source' => $sourceId]);

        View::render('branches/transfer', [
            'title' => 'Move campus data',
            'user' => Auth::user(),
            'source' => $source,
            'targets' => $targets->fetchAll(),
            'tableCounts' => $this->tableCounts($sourceId),
        ]);
    }

    public function move(Request $request): void
    {
        Guard::requirePermission('branches.manage');
        if (!Csrf::verify($request)) {
            Toast::flash('Your session expired. Please reopen the move data page and try again.', 'error');
            header('Location: ' . Url::to('/branches'));
            exit;
        }

        $sourceId = (int) $request->input('source_id', 0);
        $targetId = (int) $request->input('target_id', 0);
        $source = $this->branch($sourceId);
        $target = $this->branch($targetId);
        if ($source === null || $target === null || $sourceId === $targetId || $target['status'] !== 'active') {
            Toast::flash('Choose an existing campus and a different active destination campus.', 'error');
            header('Location: ' . Url::to('/branches'));
            exit;
        }
        if ((int) $source['is_main'] === 1) {
            Toast::flash('The main campus data cannot be moved to another campus.', 'error');
            header('Location: ' . Url::to('/branches'));
            exit;
        }
        if ($source['status'] !== 'inactive') {
            Toast::flash('Deactivate the source campus before moving its data.', 'error');
            header('Location: ' . Url::to('/branches/transfer?id=' . $sourceId));
            exit;
        }
        if ((string) $request->input('confirm_move', '') !== '1') {
            Toast::flash('Confirm that you want to move all records before continuing.', 'error');
            header('Location: ' . Url::to('/branches/transfer?id=' . $sourceId));
            exit;
        }

        $db = Database::connection();
        try {
            $db->beginTransaction();

            $lockSource = $db->prepare('SELECT id, name, is_main, status FROM branches WHERE id=:id FOR UPDATE');
            $lockSource->execute(['id' => $sourceId]);
            $lockedSource = $lockSource->fetch();
            $lockTarget = $db->prepare('SELECT id, name, status FROM branches WHERE id=:id FOR UPDATE');
            $lockTarget->execute(['id' => $targetId]);
            $lockedTarget = $lockTarget->fetch();
            if (!$lockedSource || (int) $lockedSource['is_main'] === 1 || $lockedSource['status'] !== 'inactive'
                || !$lockedTarget || $lockedTarget['status'] !== 'active') {
                throw new \RuntimeException('The source or destination campus changed. Reload the page and try again.');
            }

            $tables = $this->branchScopedTables($db);
            $movedRows = 0;
            // Academic groups are named categories and students store the
            // selected group by name, not by academic_groups.id. If the
            // destination already has the same category, keep that row and
            // remove the source duplicate inside this transaction.
            if (in_array('academic_groups', $tables, true)) {
                $mergeGroups = $db->prepare(
                    'DELETE source_group FROM academic_groups source_group '
                    . 'INNER JOIN academic_groups target_group ON target_group.name = source_group.name '
                    . 'AND target_group.branch_id = :target '
                    . 'WHERE source_group.branch_id = :source'
                );
                $mergeGroups->execute(['target' => $targetId, 'source' => $sourceId]);
                $movedRows += $mergeGroups->rowCount();
            }
            $movedRows += $this->mergeAcademicYears($db, $sourceId, $targetId);
            foreach ($tables as $table) {
                if ($table === 'academic_groups') continue;
                $quotedTable = '`' . str_replace('`', '``', $table) . '`';
                $statement = $db->prepare("UPDATE {$quotedTable} SET branch_id=:target WHERE branch_id=:source");
                $statement->execute(['target' => $targetId, 'source' => $sourceId]);
                $movedRows += $statement->rowCount();
            }

            $db->commit();
            if ((int) ($_SESSION['active_branch_id'] ?? 0) === $sourceId) {
                $_SESSION['active_branch_id'] = $targetId;
            }
            AuditLog::record('branch.data_moved', 'branches', $sourceId, [
                'route' => '/branches/transfer',
                'count' => $movedRows,
                'source' => $source['name'],
            ]);
            Toast::flash(number_format($movedRows) . ' linked record(s) moved from ' . $source['name'] . ' to ' . $target['name'] . '. Matching academic groups and years were merged. You can now delete the empty campus if you no longer need it.');
            header('Location: ' . Url::to('/branches'));
            exit;
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            error_log((string) $error);
            if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
                $detail = (string) ($error->errorInfo[2] ?? '');
                $index = '';
                if (preg_match("/for key ['\"]([^'\"]+)['\"](?:$|\s)/", $detail, $match) === 1) {
                    $index = basename(str_replace('\\', '/', $match[1]));
                    $index = preg_replace('/[^a-zA-Z0-9_.-]/', '', $index) ?? '';
                }
                $message = 'The destination has a duplicate that conflicts with ' . ($index !== '' ? $index : 'a unique record rule') . '. No data was moved; resolve that duplicate and try again.';
            } elseif ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1451) {
                $message = 'Some records have dependencies that cannot be moved together. No data was moved.';
            } elseif ($error instanceof \RuntimeException) {
                $message = $error->getMessage();
            } else {
                $message = 'The campus data could not be moved. No changes were saved.';
            }
            Toast::flash($message, 'error');
            header('Location: ' . Url::to('/branches/transfer?id=' . $sourceId));
            exit;
        }
    }

    /** @return array{id:int,name:string,is_main:int,status:string}|null */
    private function branch(int $id): ?array
    {
        if ($id < 1) return null;
        $statement = Database::connection()->prepare('SELECT id, name, is_main, status FROM branches WHERE id=:id LIMIT 1');
        $statement->execute(['id' => $id]);
        return $statement->fetch() ?: null;
    }

    /** @return list<string> */
    private function branchScopedTables(PDO $db): array
    {
        $statement = $db->prepare(
            "SELECT c.TABLE_NAME FROM information_schema.COLUMNS c
             JOIN information_schema.TABLES t
               ON t.TABLE_SCHEMA=c.TABLE_SCHEMA AND t.TABLE_NAME=c.TABLE_NAME
             WHERE c.TABLE_SCHEMA=DATABASE() AND c.COLUMN_NAME='branch_id'
               AND c.TABLE_NAME <> 'branches' AND t.TABLE_TYPE='BASE TABLE'
             ORDER BY c.TABLE_NAME"
        );
        $statement->execute();
        return array_values(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    private function mergeAcademicYears(PDO $db, int $sourceId, int $targetId): int
    {
        $sourceYearsQuery = $db->prepare(
            'SELECT id, name, start_date, end_date FROM academic_years WHERE branch_id=:branch ORDER BY id FOR UPDATE'
        );
        $sourceYearsQuery->execute(['branch' => $sourceId]);
        $sourceYears = $sourceYearsQuery->fetchAll();

        $targetYearsQuery = $db->prepare(
            'SELECT id, name, start_date, end_date FROM academic_years WHERE branch_id=:branch ORDER BY id FOR UPDATE'
        );
        $targetYearsQuery->execute(['branch' => $targetId]);
        $targetYears = $targetYearsQuery->fetchAll();

        $referencesQuery = $db->prepare(
            "SELECT c.TABLE_NAME FROM information_schema.COLUMNS c
             JOIN information_schema.TABLES t
               ON t.TABLE_SCHEMA=c.TABLE_SCHEMA AND t.TABLE_NAME=c.TABLE_NAME
             WHERE c.TABLE_SCHEMA=DATABASE() AND c.COLUMN_NAME='academic_year_id'
               AND c.TABLE_NAME <> 'academic_years' AND t.TABLE_TYPE='BASE TABLE'
             ORDER BY c.TABLE_NAME"
        );
        $referencesQuery->execute();
        $referenceTables = array_values(array_map('strval', $referencesQuery->fetchAll(PDO::FETCH_COLUMN)));

        $mergedRows = 0;
        foreach ($sourceYears as $sourceYear) {
            $matchingYear = null;
            foreach ($targetYears as $targetYear) {
                if (strcasecmp((string) $sourceYear['name'], (string) $targetYear['name']) === 0) {
                    $matchingYear = $targetYear;
                    break;
                }
            }
            if ($matchingYear === null) continue;

            if ((string) $sourceYear['start_date'] !== (string) $matchingYear['start_date']
                || (string) $sourceYear['end_date'] !== (string) $matchingYear['end_date']) {
                throw new \RuntimeException(
                    'Academic year “' . $sourceYear['name'] . '” has different date ranges in the two campuses. Align the dates before moving campus data.'
                );
            }

            foreach ($referenceTables as $table) {
                $quotedTable = '`' . str_replace('`', '``', $table) . '`';
                $updateReferences = $db->prepare("UPDATE {$quotedTable} SET academic_year_id=:target WHERE academic_year_id=:source");
                $updateReferences->execute(['target' => (int) $matchingYear['id'], 'source' => (int) $sourceYear['id']]);
                $mergedRows += $updateReferences->rowCount();
            }

            $deleteSourceYear = $db->prepare('DELETE FROM academic_years WHERE id=:id AND branch_id=:branch');
            $deleteSourceYear->execute(['id' => (int) $sourceYear['id'], 'branch' => $sourceId]);
            $mergedRows += $deleteSourceYear->rowCount();
        }

        return $mergedRows;
    }

    /** @return list<array{table:string,count:int}> */
    private function tableCounts(int $branchId): array
    {
        $db = Database::connection();
        $rows = [];
        foreach ($this->branchScopedTables($db) as $table) {
            $quotedTable = '`' . str_replace('`', '``', $table) . '`';
            $statement = $db->prepare("SELECT COUNT(*) FROM {$quotedTable} WHERE branch_id=:branch");
            $statement->execute(['branch' => $branchId]);
            $count = (int) $statement->fetchColumn();
            if ($count > 0) $rows[] = ['table' => $table, 'count' => $count];
        }
        return $rows;
    }
}
