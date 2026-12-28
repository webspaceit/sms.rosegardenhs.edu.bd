<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use PDOException;

/**
 * A reusable list/create/edit/delete controller.
 *
 * Most of the modules in this system are flat records: a table, a handful of
 * fields, and a list to browse. Rather than repeating the same controller
 * for each one, a module declares its table and fields once and this class
 * handles listing with search, the add and edit form, validation and
 * persistence.
 *
 * A module definition looks like this:
 *
 *     [
 *         'table'    => 'notices',
 *         'route'    => '/notices',
 *         'title'    => 'Notice Board',
 *         'singular' => 'notice',
 *         'columns'  => [['name' => 'title', 'label' => 'Title']],
 *         'fields'   => [['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true]],
 *         'search'   => ['title', 'content'],
 *         'order'    => 'published_date DESC, id DESC',
 *     ]
 */
final class Crud
{
    public function __construct(private array $module) {}

    public function index(Request $request): void
    {
        $this->guardView();
        $beforeIndex = $this->module['beforeIndex'] ?? null;
        if (is_callable($beforeIndex)) $beforeIndex();

        $search = trim((string) $request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));
        $defaultPerPage = max(1, (int) ($this->module['perPage'] ?? 25));
        $perPageOptions = array_values(array_unique(array_filter(
            array_map('intval', $this->module['perPageOptions'] ?? []),
            static fn (int $value): bool => $value > 0 && $value <= 500
        )));
        $perPage = $defaultPerPage;
        if ($perPageOptions !== []) {
            if (!in_array($defaultPerPage, $perPageOptions, true)) $defaultPerPage = $perPageOptions[0];
            $requestedPerPage = (int) $request->input('per_page', $defaultPerPage);
            $perPage = in_array($requestedPerPage, $perPageOptions, true) ? $requestedPerPage : $defaultPerPage;
        }

        $from = (string) ($this->module['from'] ?? $this->table());
        $select = (string) ($this->module['select'] ?? '*');
        $sortableColumns = $this->module['sortableColumns'] ?? [];
        $sort = (string) $request->input('sort', '');
        $sortDirection = strtolower((string) $request->input('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
        $sortApplied = isset($sortableColumns[$sort][$sortDirection]) && preg_match('/^[a-zA-Z0-9_]+$/', $sort) === 1;
        $orderBy = $sortApplied
            ? (string) $sortableColumns[$sort][$sortDirection] . ', t.id DESC'
            : (string) ($this->module['order'] ?? 'id DESC');
        [$where, $bindings] = $this->searchClause($search);
        $baseWhere = trim((string) ($this->module['baseWhere'] ?? ''));
        if ($baseWhere !== '') {
            $where .= ($where === '' ? ' WHERE ' : ' AND ') . '(' . $baseWhere . ')';
        }
        $filterDefinitions = [];
        $selectedFilters = [];
        foreach ($this->module['filters'] ?? [] as $filter) {
            $name = (string) ($filter['name'] ?? '');
            $column = (string) ($filter['column'] ?? '');
            $condition = trim((string) ($filter['condition'] ?? ''));
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name) || ($condition === '' && !preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', $column))) {
                continue;
            }
            $optionsSource = $filter['options'] ?? [];
            $options = is_callable($optionsSource) ? $optionsSource() : $optionsSource;
            if (!is_array($options)) $options = [];
            $optionClassIds = $filter['optionClassIds'] ?? [];
            $optionClassIds = is_callable($optionClassIds) ? $optionClassIds() : $optionClassIds;
            if (!is_array($optionClassIds)) $optionClassIds = [];
            $filterDefinitions[] = array_merge($filter, ['options' => $options, 'optionClassIds' => $optionClassIds]);
            $candidate = trim((string) $request->input($name, ''));
            $validDateFilter = ($filter['type'] ?? '') === 'date'
                && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $candidate) === 1
                && DateTimeImmutable::createFromFormat('!Y-m-d', $candidate)?->format('Y-m-d') === $candidate
                && $candidate <= date('Y-m-d');
            if (($validDateFilter || ($candidate !== '' && array_key_exists($candidate, $options))) && $candidate !== '') {
                $placeholder = '__filter_' . $name;
                $where .= ($where === '' ? ' WHERE ' : ' AND ') . ($condition !== '' ? $condition : $column . ' = :' . $placeholder);
                $bindings[$placeholder] = $candidate;
                $selectedFilters[$name] = $candidate;
            }
        }
        $branch = $this->branchScope($from);
        if ($branch !== null) {
            $branchClause = $branch['alias'] . '.branch_id = :__branch_id';
            $where = $where === '' ? ' WHERE ' . $branchClause : $where . ' AND ' . $branchClause;
            $bindings['__branch_id'] = $branch['id'];
        }

        $countStatement = Database::read()->prepare('SELECT COUNT(*) FROM ' . $from . $where);
        $countStatement->execute($bindings);
        $total = (int) $countStatement->fetchColumn();

        $stmt = Database::read()->prepare(
            'SELECT ' . $select . ' FROM ' . $from . $where . ' ORDER BY ' . $orderBy . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
        );
        $stmt->execute($bindings);
        $records = $stmt->fetchAll();

        $indexViewData = [];
        if (is_callable($this->module['indexViewData'] ?? null)) {
            $extraData = ($this->module['indexViewData'])($request);
            if (is_array($extraData)) $indexViewData = $extraData;
        }
        View::render('crud/index', array_merge([
            'title' => $this->module['title'],
            'user' => Auth::user(),
            'module' => $this->module,
            'records' => $records,
            'sortableColumns' => $sortableColumns,
            'sort' => $sortApplied ? $sort : '',
            'sortDirection' => $sortDirection,
            'search' => $search,
            'filters' => $filterDefinitions,
            'selectedFilters' => $selectedFilters,
            'page' => $page,
            'perPage' => $perPage,
            'perPageOptions' => $perPageOptions,
            'total' => $total,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ], $indexViewData));
    }

    public function create(Request $request): void
    {
        $this->guardManage();
        View::render('crud/form', [
            'title' => 'New ' . $this->module['singular'],
            'user' => Auth::user(),
            'module' => $this->module,
            'record' => null,
        ]);
    }

    public function store(Request $request): void
    {
        $this->guardManage();
        $this->verifyCsrf($request);

        $data = $this->validated($request, null);
        if ($data === null) {
            header('Location: ' . Url::to($this->route() . '/new'));
            exit;
        }

        try {
            $branch = $this->branchScope((string) ($this->module['from'] ?? $this->table()));
            $this->insert($data + $this->extraDefaults('insertDefaults') + ($branch === null ? [] : ['branch_id' => $branch['id']]));
        } catch (PDOException $error) {
            error_log((string) $error);
            ErrorLog::write($error);
            Toast::flash(self::failureMessage($error), 'error');
            header('Location: ' . Url::to($this->route() . '/new'));
            exit;
        }

        $id = (int) Database::connection()->lastInsertId();
        AuditLog::record('record.created', $this->table(), $id, ['route' => $this->route()]);
        $this->afterSave($id, $data, $request);

        Toast::flash(ucfirst($this->module['singular']) . ' saved successfully.');
        header('Location: ' . Url::to($this->route()));
        exit;
    }

    public function edit(Request $request): void
    {
        $this->guardManage();
        $record = $this->find((int) $request->input('id', 0));
        if ($record === null) {
            Toast::flash(ucfirst($this->module['singular']) . ' not found.', 'error');
            header('Location: ' . Url::to($this->route()));
            exit;
        }
        $recordForEdit = $this->module['recordForEdit'] ?? null;
        if (is_callable($recordForEdit)) {
            $record = $recordForEdit($record) ?? $record;
        }
        View::render('crud/form', [
            'title' => 'Edit ' . $this->module['singular'],
            'user' => Auth::user(),
            'module' => $this->module,
            'record' => $record,
        ]);
    }

    public function update(Request $request): void
    {
        $this->guardManage();
        $this->verifyCsrf($request);

        $id = (int) $request->input('id', 0);
        $existing = $this->find($id);
        if ($existing === null) {
            Toast::flash(ucfirst($this->module['singular']) . ' not found.', 'error');
            header('Location: ' . Url::to($this->route()));
            exit;
        }

        $data = $this->validated($request, $existing);
        if ($data === null) {
            header('Location: ' . Url::to($this->route() . '/edit?id=' . $id));
            exit;
        }

        try {
            $this->updateRow($id, $data + $this->extraDefaults('updateDefaults'));
        } catch (PDOException $error) {
            error_log((string) $error);
            ErrorLog::write($error);
            Toast::flash(self::failureMessage($error), 'error');
            header('Location: ' . Url::to($this->route() . '/edit?id=' . $id));
            exit;
        }

        foreach ($this->module['fields'] as $field) {
            if (($field['type'] ?? '') !== 'file' || empty($field['deleteOldOnReplace'])) {
                continue;
            }
            $name = (string) $field['name'];
            $oldPath = $existing[$name] ?? null;
            $newPath = $data[$name] ?? null;
            if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath) {
                Upload::delete($oldPath);
            }
        }

        AuditLog::record('record.updated', $this->table(), $id, ['route' => $this->route()]);
        $this->afterSave($id, $data, $request);

        Toast::flash(ucfirst($this->module['singular']) . ' updated.');
        header('Location: ' . Url::to($this->route()));
        exit;
    }

    public function destroy(Request $request): void
    {
        $this->guardManage();
        $this->verifyCsrf($request);

        if (!empty($this->module['hideDelete'])) {
            Toast::flash('These records cannot be deleted.', 'error');
            header('Location: ' . Url::to($this->route()));
            exit;
        }

        $id = (int) $request->input('id', 0);
        $existing = $this->find($id);
        if ($existing !== null) {
            $deleteGuard = $this->module['deleteGuard'] ?? null;
            if (is_callable($deleteGuard)) {
                $message = $deleteGuard($id, $existing);
                if (is_string($message) && trim($message) !== '') {
                    Toast::flash($message, 'error');
                    header('Location: ' . Url::to($this->route()));
                    exit;
                }
            }
            $branch = $this->branchScope($this->table());
            $sql = 'DELETE FROM ' . $this->table() . ' WHERE id = :id' . ($branch === null ? '' : ' AND branch_id = :__branch_id');
            $stmt = Database::connection()->prepare($sql);
            try {
                $stmt->execute(['id' => $id] + ($branch === null ? [] : ['__branch_id' => $branch['id']]));
            } catch (PDOException $error) {
                $message = $this->foreignKeyDeleteMessage($error);
                if ($message === null) throw $error;
                error_log((string) $error);
                Toast::flash($message, 'error');
                header('Location: ' . Url::to($this->route()));
                exit;
            }
            AuditLog::record('record.deleted', $this->table(), $id, ['route' => $this->route()]);
            Toast::flash(ucfirst($this->module['singular']) . ' deleted.');
        }

        header('Location: ' . Url::to($this->route()));
        exit;
    }

    public function deleteSelected(Request $request): void
    {
        $this->guardManage();
        $this->verifyCsrf($request);

        if (empty($this->module['bulkDelete']) || !empty($this->module['hideDelete'])) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Page not found']);
            return;
        }

        $idInputName = (string) ($this->module['bulkDeleteInput'] ?? 'routine_ids');
        $itemSingular = strtolower((string) ($this->module['singular'] ?? 'record'));
        $itemPlural = $itemSingular . 's';
        $rawIds = $request->input($idInputName, []);
        $ids = [];
        if (is_array($rawIds)) {
            foreach ($rawIds as $rawId) {
                if (!is_scalar($rawId) || filter_var((string) $rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
                    Toast::flash('The selected ' . strtolower($itemPlural) . ' are invalid. No records were deleted.', 'error');
                    header('Location: ' . Url::to($this->route()));
                    exit;
                }
                $ids[] = (int) $rawId;
            }
        }
        $ids = array_values(array_unique($ids));
        if ($ids === [] || count($ids) > 100) {
            Toast::flash($ids === [] ? 'Select at least one ' . $itemSingular . ' to delete.' : 'Select no more than 100 records at a time.', 'error');
            header('Location: ' . Url::to($this->route()));
            exit;
        }

        $connection = Database::connection();
        try {
            $connection->beginTransaction();
            foreach ($ids as $id) {
                $existing = $this->find($id);
                if ($existing === null) continue;
                $deleteGuard = $this->module['deleteGuard'] ?? null;
                if (is_callable($deleteGuard)) {
                    $message = $deleteGuard($id, $existing);
                    if (is_string($message) && trim($message) !== '') {
                        throw new \RuntimeException($message);
                    }
                }
                $branch = $this->branchScope($this->table());
                $sql = 'DELETE FROM ' . $this->table() . ' WHERE id = :id' . ($branch === null ? '' : ' AND branch_id = :__branch_id');
                $stmt = $connection->prepare($sql);
                $stmt->execute(['id' => $id] + ($branch === null ? [] : ['__branch_id' => $branch['id']]));
                if ($stmt->rowCount() > 0) {
                    AuditLog::record('record.deleted', $this->table(), $id, ['route' => $this->route(), 'bulk' => true]);
                }
            }
            $connection->commit();
            Toast::flash(count($ids) . ' ' . (count($ids) === 1 ? $itemSingular : $itemPlural) . ' ' . (count($ids) === 1 ? 'was' : 'were') . ' deleted.');
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) $connection->rollBack();
            error_log((string) $error);
            $foreignKeyMessage = $error instanceof PDOException ? $this->foreignKeyDeleteMessage($error) : null;
            $fallback = $foreignKeyMessage ?? 'The selected ' . $itemPlural . ' could not be deleted. No changes were saved.';
            Toast::flash($error instanceof \RuntimeException ? $error->getMessage() : $fallback, 'error');
        }

        $query = [];
        foreach (['q', 'class_id', 'section_id', 'per_page', 'page'] as $key) {
            $value = $request->input($key);
            if (is_scalar($value) && (string) $value !== '') $query[$key] = (string) $value;
        }
        header('Location: ' . Url::to($this->route() . ($query === [] ? '' : '?' . http_build_query($query))));
        exit;
    }

    /* ---------------------------------------------------------------------
     * Internals
     * ------------------------------------------------------------------ */

    private function table(): string
    {
        return (string) $this->module['table'];
    }

    /**
     * Check the permission needed to see the module listing.
     */
    private function guardView(): void
    {
        $slug = $this->module['permission'] ?? null;
        if (is_string($slug) && $slug !== '') {
            Guard::requirePermission($slug);
            return;
        }
        Guard::requireAdmin();
    }

    /**
     * Check the permission needed to add, change or remove a record.
     */
    private function guardManage(): void
    {
        $slug = $this->module['managePermission'] ?? null;
        if (is_string($slug) && $slug !== '') {
            Guard::requirePermission($slug);
            return;
        }
        Guard::requireAdmin();
    }

    private function route(): string
    {
        return (string) $this->module['route'];
    }

    private function foreignKeyDeleteMessage(PDOException $error): ?string
    {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1451) return null;

        if ($this->table() === 'branches') {
            return 'This campus is still linked to school records and cannot be deleted. Use its Move data action to transfer the records to another active campus first, then delete it.';
        }

        return 'This record is still linked to other records and cannot be deleted. Remove the linked records first.';
    }

    /** The whitelisted, always safe to interpolate table and column names. */
    private function find(int $id): ?array
    {
        $branch = $this->branchScope($this->table());
        $sql = 'SELECT * FROM ' . $this->table() . ' WHERE id = :id' . ($branch === null ? '' : ' AND branch_id = :__branch_id') . ' LIMIT 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['id' => $id] + ($branch === null ? [] : ['__branch_id' => $branch['id']]));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function searchClause(string $search): array
    {
        $columns = $this->module['search'] ?? [];
        if ($search === '' || $columns === []) {
            return ['', []];
        }

        $parts = [];
        $bindings = [];
        foreach ($columns as $index => $column) {
            $key = 's' . $index;
            $parts[] = $column . ' LIKE :' . $key;
            $bindings[$key] = '%' . $search . '%';
        }

        return [' WHERE (' . implode(' OR ', $parts) . ')', $bindings];
    }

    /**
     * The search terms a module allows, for use in the search placeholder.
     *
     * @return array<int, string>
     */
    public function searchLabels(): array
    {
        return $this->module['search'] ?? [];
    }

    /**
     * Validate the request against the module field definitions.
     *
     * @return array<string, mixed>|null Null when validation failed.
     */
    private function validated(Request $request, ?array $existing): ?array
    {
        $data = [];
        $errors = [];

        foreach ($this->module['fields'] as $field) {
            if (($field['virtual'] ?? false) === true) {
                continue;
            }

            $name = (string) $field['name'];
            $type = (string) ($field['type'] ?? 'text');
            $required = (bool) ($field['required'] ?? false);
            $raw = $request->input($name, null);
            if ($existing !== null && !empty($field['readOnlyOnEdit'])) {
                $raw = $existing[$name] ?? null;
            }
            $autoGenerate = $field['autoGenerate'] ?? null;
            if ($existing === null && is_callable($autoGenerate)) {
                $raw = $autoGenerate();
            }

            if ($type === 'file') {
                try {
                    $uploaded = !empty($field['resizeJpeg'])
                        ? Upload::storeJpegImage($name, (string) ($field['directory'] ?? 'documents'), (int) ($field['maxBytes'] ?? 5242880), (int) ($field['maxDimension'] ?? 300))
                        : Upload::store($name, (string) ($field['directory'] ?? 'documents'), $field['extensions'] ?? ['pdf'], (int) ($field['maxBytes'] ?? 10485760));
                } catch (\RuntimeException $error) {
                    Toast::flash($error->getMessage(), 'error');
                    return null;
                }
                $removeExisting = !empty($field['deletable']) && $request->input('remove_' . $name) === '1';
                $data[$name] = $uploaded ?? ($removeExisting ? null : ($existing[$name] ?? null));
                if ($required && !$data[$name]) {
                    Toast::flash($field['label'] . ' is required.', 'error');
                    return null;
                }
                continue;
            }

            if ($type === 'checkbox') {
                $data[$name] = $this->checked($raw) ? 1 : 0;
                continue;
            }

            if ($type === 'multiselect') {
                $values = is_array($raw) ? array_values($raw) : [];
                $options = $this->optionsFor($field);
                foreach ($values as $value) {
                    $isUnchangedExistingOption = !empty($field['preserveExisting'])
                        && $existing !== null
                        && (string) ($existing[$name] ?? '') === (string) $value;
                    if (!array_key_exists((string) $value, $options) && !$isUnchangedExistingOption) {
                        $errors[] = 'One of the selected ' . $field['label'] . ' values is not valid.';
                    }
                }
                $data[$name] = implode(',', array_map('strval', $values));
                continue;
            }

            $value = is_string($raw) ? trim($raw) : $raw;

            if ($value === null || $value === '') {
                if ($required) {
                    $errors[] = $field['label'] . ' is required.';
                }
                $data[$name] = $field['default'] ?? null;
                continue;
            }

            if (str_contains(strtolower($name), 'phone') || str_contains(strtolower($name), 'mobile')) {
                if (!PhoneNumber::isBangladeshiMobile((string) $value)) {
                    $errors[] = $field['label'] . ' must be a valid Bangladesh mobile number (01XXXXXXXXX or +8801XXXXXXXXX).';
                }
            }

            switch ($type) {
                case 'number':
                    if (!is_numeric($value)) {
                        $errors[] = $field['label'] . ' must be a number.';
                    }
                    $data[$name] = $field['integer'] ?? true ? (int) $value : (float) $value;
                    break;

                case 'date':
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);
                    if (!$date || $date->format('Y-m-d') !== $value) {
                        $errors[] = $field['label'] . ' must be a valid date.';
                    }
                    $data[$name] = (string) $value;
                    break;

                case 'time':
                    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', (string) $value)) {
                        $errors[] = $field['label'] . ' must be a valid time.';
                    }
                    $data[$name] = (string) $value . ':00';
                    break;

                case 'select':
                    $options = $this->optionsFor($field);
                    $otherInput = (string) ($field['otherInput'] ?? '');
                    if ($otherInput !== '' && (string) $value === (string) ($field['otherValue'] ?? 'Other')) {
                        $otherValue = $request->input($otherInput, null);
                        $otherValue = is_string($otherValue) ? trim($otherValue) : '';
                        if ($otherValue === '') {
                            $errors[] = (string) ($field['otherLabel'] ?? 'Other ' . $field['label']) . ' is required when Other is selected.';
                        } elseif (isset($field['otherMax'])) {
                            preg_match_all('/./us', $otherValue, $otherCharacters);
                            $otherLength = isset($otherCharacters[0]) ? count($otherCharacters[0]) : strlen($otherValue);
                            if ($otherLength > (int) $field['otherMax']) {
                                $errors[] = (string) ($field['otherLabel'] ?? $field['label']) . ' must be ' . (int) $field['otherMax'] . ' characters or fewer.';
                            }
                        }
                        $data[$name] = $otherValue;
                        break;
                    }
                    $isUnchangedExistingOption = !empty($field['preserveExisting'])
                        && $existing !== null
                        && (string) ($existing[$name] ?? '') === (string) $value;
                    if (!array_key_exists((string) $value, $options) && !$isUnchangedExistingOption) {
                        $errors[] = $field['label'] . ' is not a valid choice.';
                    }
                    $data[$name] = (string) $value;
                    break;

                default:
                    $string = (string) $value;
                    $max = (int) ($field['max'] ?? 0);
                    preg_match_all('/./us', $string, $characters);
                    $length = isset($characters[0]) ? count($characters[0]) : strlen($string);
                    if ($max > 0 && $length > $max) {
                        $errors[] = $field['label'] . ' must be ' . $max . ' characters or fewer.';
                    }
                    $data[$name] = $string;
                    break;
            }

            if (!empty($field['unique']) && isset($data[$name]) && $data[$name] !== null && (string) $data[$name] !== '') {
                $sql = 'SELECT id FROM ' . $this->table() . ' WHERE ' . $name . ' = :unique_value';
                $bindings = ['unique_value' => $data[$name]];
                if (($field['uniqueScope'] ?? '') === 'branch' && ($branch = $this->branchScope($this->table())) !== null) {
                    $sql .= ' AND branch_id = :unique_branch_id';
                    $bindings['unique_branch_id'] = $branch['id'];
                }
                if ($existing !== null && isset($existing['id'])) {
                    $sql .= ' AND id <> :existing_id';
                    $bindings['existing_id'] = (int) $existing['id'];
                }
                $duplicate = Database::read()->prepare($sql . ' LIMIT 1');
                $duplicate->execute($bindings);
                if ($duplicate->fetchColumn() !== false) {
                    $errors[] = (string) ($field['uniqueMessage'] ?? ($field['label'] . ' must be unique.'));
                }
            }
        }

        if ($errors !== []) {
            Toast::flash(implode(' ', $errors), 'error');
            return null;
        }

        $beforeSave = $this->module['beforeSave'] ?? null;
        if (is_callable($beforeSave)) {
            try {
                $data = $beforeSave($data, $existing, $request) ?? $data;
            } catch (\RuntimeException $error) {
                Toast::flash($error->getMessage(), 'error');
                return null;
            }
        }
        return $data;
    }

    /** @return array<string, string> */
    private function optionsFor(array $field): array
    {
        return self::fieldOptions($field);
    }

    /**
     * Resolve the choices for a select field.
     *
     * A field may declare its options inline or as a callable, which lets a
     * module pull live values such as the current class list.
     *
     * @return array<string, string>
     */
    public static function fieldOptions(array $field): array
    {
        $options = $field['options'] ?? [];
        if (is_callable($options)) {
            $options = $options();
        }
        return is_array($options) ? $options : [];
    }

    private function checked(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array((string) $value, ['1', 'on', 'true', 'yes'], true);
    }

    /**
     * A message that tells the administrator what actually went wrong.
     */
    private static function failureMessage(PDOException $error): string
    {
        $state = (string) ($error->errorInfo[0] ?? '');
        $driverCode = (int) ($error->errorInfo[1] ?? 0);

        if ($state === '23000' && $driverCode === 1452) {
            return 'That record refers to something that no longer exists. Pick the linked record again.';
        }
        if ($state === '23000' && $driverCode === 1451) {
            return 'This record is still being used somewhere else and cannot be removed.';
        }
        if ($state === '23000') {
            return 'That value is already used by another record.';
        }
        if ($state === '22001') {
            return 'That value is too long for the field.';
        }

        return 'That record could not be saved. Check the values and try again.';
    }

    /** @return array<string, mixed> */
    private function extraDefaults(string $key): array
    {
        $defaults = $this->module[$key] ?? null;
        if (!is_callable($defaults)) {
            return [];
        }
        $values = $defaults();
        return is_array($values) ? $values : [];
    }

    /**
     * Run a module hook after a record is created or updated, so modules can
     * write related rows such as junction tables.
     *
     * @param array<string, mixed> $data
     */
    private function afterSave(int $id, array $data, Request $request): void
    {
        $hook = $this->module['afterSave'] ?? null;
        if (is_callable($hook)) {
            $hook($id, $data, $request);
        }
    }

    /** @param array<string, mixed> $data */
    private function insert(array $data): void
    {
        $columns = array_keys($data);
        $placeholders = implode(', ', array_map(static fn (string $column): string => ':' . $column, $columns));

        $stmt = Database::connection()->prepare(
            'INSERT INTO ' . $this->table() . ' (' . implode(', ', $columns) . ') VALUES (' . $placeholders . ')'
        );
        $stmt->execute($data);
    }

    /** @param array<string, mixed> $data */
    private function updateRow(int $id, array $data): void
    {
        $assignments = implode(', ', array_map(static fn (string $column): string => $column . ' = :' . $column, array_keys($data)));

        $stmt = Database::connection()->prepare(
            'UPDATE ' . $this->table() . ' SET ' . $assignments . ' WHERE id = :id'
                . (($branch = $this->branchScope($this->table())) === null ? '' : ' AND branch_id = :__branch_id')
        );
        $stmt->execute($data + ['id' => $id] + ($branch === null ? [] : ['__branch_id' => $branch['id']]));
    }

    /** @return array{alias:string,id:int}|null */
    private function branchScope(string $from): ?array
    {
        if (($this->module['branchScoped'] ?? true) === false || $this->table() === 'branches') return null;
        preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*(?:AS\s+)?([A-Za-z_][A-Za-z0-9_]*)?/i', $from, $matches);
        $table = (string) ($matches[1] ?? $this->table());
        $alias = (string) ($matches[2] ?? $table);
        if (in_array(strtoupper($alias), ['JOIN','LEFT','RIGHT','INNER','OUTER','CROSS','WHERE'], true)) $alias = $table;
        return ['alias' => $alias, 'id' => BranchContext::id()];
    }

    private function verifyCsrf(Request $request): void
    {
        if (Csrf::verify($request)) {
            return;
        }
        http_response_code(419);
        Toast::flash('Your session expired. Please try again.', 'error');
        header('Location: ' . Url::to($this->route()), true, 419);
        exit;
    }
}
