<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;

final class MediaLibraryController
{
    private const PER_PAGE_OPTIONS = [25, 50, 100];

    public function index(Request $request): void
    {
        Guard::requireAdmin();

        $allFiles = $this->files();
        $referencedPaths = $this->referencedPaths();
        foreach ($allFiles as &$file) {
            $file['in_use'] = isset($referencedPaths[$file['path']]);
        }
        unset($file);

        $query = trim((string) $request->input('q', ''));
        $type = strtolower(trim((string) $request->input('type', 'all')));
        $folder = trim((string) $request->input('folder', 'all'));
        $dateFilter = trim((string) $request->input('date', 'all'));
        if ($dateFilter !== 'all' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $dateFilter)) $dateFilter = 'all';
        $view = in_array($request->input('view', 'grid'), ['grid', 'list'], true) ? (string) $request->input('view', 'grid') : 'grid';
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, self::PER_PAGE_OPTIONS, true)) $perPage = 25;
        $files = array_values(array_filter($allFiles, static function (array $file) use ($query, $type, $folder, $dateFilter): bool {
            if ($query !== '' && stripos($file['path'], $query) === false) return false;
            if ($folder !== 'all' && $file['folder'] !== $folder) return false;
            if ($dateFilter !== 'all' && date('Y-m', $file['modified']) !== $dateFilter) return false;
            if ($type === 'images' && !str_starts_with($file['mime'], 'image/')) return false;
            if ($type === 'documents' && !in_array($file['extension'], ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'], true)) return false;
            if ($type === 'videos' && !str_starts_with($file['mime'], 'video/')) return false;
            if ($type === 'other' && (str_starts_with($file['mime'], 'image/') || str_starts_with($file['mime'], 'video/') || in_array($file['extension'], ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'], true))) return false;
            return true;
        }));

        $total = count($files);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pageCount, (int) $request->input('page', 1)));
        $visibleFiles = array_slice($files, ($page - 1) * $perPage, $perPage);
        $folders = array_values(array_unique(array_column($allFiles, 'folder')));
        sort($folders, SORT_NATURAL | SORT_FLAG_CASE);
        $dateOptions = [];
        foreach ($allFiles as $file) {
            $month = date('Y-m', $file['modified']);
            $dateOptions[$month] = date('F Y', $file['modified']);
        }
        krsort($dateOptions);

        View::render('media-library/index', [
            'title' => 'Media Library',
            'user' => Auth::user(),
            'files' => $visibleFiles,
            'totalFiles' => count($allFiles),
            'filteredTotal' => $total,
            'folders' => $folders,
            'query' => $query,
            'type' => $type,
            'folder' => $folder,
            'dateFilter' => $dateFilter,
            'dateOptions' => $dateOptions,
            'view' => $view,
            'page' => $page,
            'pageCount' => $pageCount,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function picker(Request $request): void
    {
        Guard::requireAdmin();
        $files = array_map(static fn (array $file): array => [
            'name' => $file['name'],
            'path' => $file['path'],
            'folder' => $file['folder'],
            'extension' => $file['extension'],
            'mime' => $file['mime'],
            'size' => $file['size'],
            'url' => Url::to('/uploads/file?path=' . rawurlencode($file['path'])),
        ], $this->files());
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['files' => $files], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public function upload(Request $request): void
    {
        Guard::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!Csrf::verify($request)) {
            http_response_code(419);
            echo json_encode(['error' => 'Your session expired. Refresh the page and try again.']);
            exit;
        }
        $file = $_FILES['file'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            http_response_code(400);
            echo json_encode(['error' => 'Choose a file to upload.']);
            exit;
        }
        if ((int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > 25 * 1024 * 1024) {
            http_response_code(413);
            echo json_encode(['error' => 'Files must be smaller than 25 MB.']);
            exit;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']) ?: '';
        $extensions = [
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
            'application/pdf' => 'pdf', 'text/plain' => 'txt', 'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.ms-powerpoint' => 'ppt', 'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov',
        ];
        if (!isset($extensions[$mime])) {
            http_response_code(415);
            echo json_encode(['error' => 'This file type is not supported by the Media Library.']);
            exit;
        }
        $relative = 'media-library/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $directory = BASE_PATH . '/storage/uploads/media-library';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            http_response_code(500);
            echo json_encode(['error' => 'The server upload folder is unavailable.']);
            exit;
        }
        if (!move_uploaded_file((string) $file['tmp_name'], BASE_PATH . '/storage/uploads/' . $relative)) {
            http_response_code(500);
            echo json_encode(['error' => 'The file could not be saved on the server.']);
            exit;
        }
        echo json_encode(['file' => [
            'name' => basename((string) ($file['name'] ?? $relative)),
            'path' => $relative,
            'folder' => 'media-library',
            'extension' => $extensions[$mime],
            'mime' => $mime,
            'size' => (int) $file['size'],
            'modified' => time(),
            'url' => Url::to('/uploads/file?path=' . rawurlencode($relative)),
        ]], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public function deletePickerImages(Request $request): void
    {
        Guard::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!Csrf::verify($request)) {
            http_response_code(419);
            echo json_encode(['error' => 'Your session expired. Refresh the page and try again.']);
            exit;
        }
        $submitted = $request->input('paths', []);
        if (!is_array($submitted) || $submitted === []) {
            http_response_code(400);
            echo json_encode(['error' => 'Select at least one image to delete.']);
            exit;
        }
        $root = realpath(BASE_PATH . '/storage/uploads');
        if ($root === false) {
            http_response_code(500);
            echo json_encode(['error' => 'The upload storage folder is unavailable.']);
            exit;
        }
        $imagePaths = [];
        foreach ($this->files() as $file) {
            if (str_starts_with($file['mime'], 'image/')) $imagePaths[$file['path']] = true;
        }
        $referenced = $this->referencedPaths();
        $deleted = 0;
        $protected = 0;
        $failed = 0;
        $deletedPaths = [];
        $paths = [];
        foreach ($submitted as $rawPath) {
            if (is_string($rawPath)) $paths[] = str_replace('\\', '/', trim($rawPath));
        }
        foreach (array_slice(array_unique($paths), 0, 100) as $relative) {
            if (!$this->validRelativePath($relative) || !isset($imagePaths[$relative])) { $failed++; continue; }
            if (isset($referenced[$relative])) { $protected++; continue; }
            $candidate = $root;
            foreach (explode('/', $relative) as $segment) {
                $candidate .= DIRECTORY_SEPARATOR . $segment;
                if (is_link($candidate)) { $candidate = ''; break; }
            }
            if ($candidate === '') { $failed++; continue; }
            $path = realpath($candidate);
            if ($path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path) || !@unlink($path)) {
                $failed++;
                continue;
            }
            $deleted++;
            $deletedPaths[] = $relative;
        }
        echo json_encode(['deleted' => $deleted, 'protected' => $protected, 'failed' => $failed, 'paths' => $deletedPaths]);
        exit;
    }

    public function delete(Request $request): void
    {
        Guard::requireAdmin();
        parse_str(trim((string) $request->input('return_query', '')), $returnParams);
        $returnQuery = http_build_query([
            'q' => is_string($returnParams['q'] ?? null) ? substr($returnParams['q'], 0, 120) : '',
            'type' => in_array($returnParams['type'] ?? '', ['all', 'images', 'documents', 'videos', 'other'], true) ? $returnParams['type'] : 'all',
            'date' => is_string($returnParams['date'] ?? null) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $returnParams['date']) ? $returnParams['date'] : 'all',
            'folder' => is_string($returnParams['folder'] ?? null) ? substr($returnParams['folder'], 0, 255) : 'all',
            'view' => in_array($returnParams['view'] ?? '', ['grid', 'list'], true) ? $returnParams['view'] : 'grid',
            'per_page' => in_array((int) ($returnParams['per_page'] ?? 25), self::PER_PAGE_OPTIONS, true) ? (int) $returnParams['per_page'] : 25,
            'page' => max(1, (int) ($returnParams['page'] ?? 1)),
        ]);
        $redirect = Url::to('/media-library?' . $returnQuery);
        if (!Csrf::verify($request)) {
            Toast::flash('Your session expired. Refresh the Media Library and try again.', 'error');
            header('Location: ' . $redirect, true, 419);
            exit;
        }

        $relative = str_replace('\\', '/', trim((string) $request->input('path', '')));
        if (!$this->validRelativePath($relative)) {
            Toast::flash('That file path is not valid.', 'error');
            header('Location: ' . $redirect);
            exit;
        }
        if (isset($this->referencedPaths()[$relative])) {
            Toast::flash('This file is linked to a school record and cannot be deleted from the Media Library.', 'error');
            header('Location: ' . $redirect);
            exit;
        }

        $root = realpath(BASE_PATH . '/storage/uploads');
        if ($root === false) {
            Toast::flash('The upload storage folder is unavailable.', 'error');
            header('Location: ' . $redirect);
            exit;
        }
        $candidate = $root;
        foreach (explode('/', $relative) as $segment) {
            $candidate .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($candidate)) {
                Toast::flash('Symbolic links cannot be deleted from the Media Library.', 'error');
                header('Location: ' . $redirect);
                exit;
            }
        }
        $path = realpath($candidate);
        if ($path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            Toast::flash('The file could not be found on the server.', 'error');
            header('Location: ' . $redirect);
            exit;
        }
        if (!@unlink($path)) {
            Toast::flash('The file could not be deleted. Check the server storage permissions.', 'error');
            header('Location: ' . $redirect);
            exit;
        }

        Toast::flash('File deleted from the server.');
        header('Location: ' . $redirect);
        exit;
    }

    public function deleteSelected(Request $request): void
    {
        Guard::requireAdmin();
        parse_str(trim((string) $request->input('return_query', '')), $params);
        $returnQuery = http_build_query([
            'q' => is_string($params['q'] ?? null) ? substr($params['q'], 0, 120) : '',
            'type' => in_array($params['type'] ?? '', ['all', 'images', 'documents', 'videos', 'other'], true) ? $params['type'] : 'all',
            'date' => is_string($params['date'] ?? null) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $params['date']) ? $params['date'] : 'all',
            'folder' => is_string($params['folder'] ?? null) ? substr($params['folder'], 0, 255) : 'all',
            'view' => in_array($params['view'] ?? '', ['grid', 'list'], true) ? $params['view'] : 'grid',
            'per_page' => in_array((int) ($params['per_page'] ?? 25), self::PER_PAGE_OPTIONS, true) ? (int) $params['per_page'] : 25,
            'page' => max(1, (int) ($params['page'] ?? 1)),
        ]);
        $redirect = Url::to('/media-library?' . $returnQuery);
        if (!Csrf::verify($request)) {
            Toast::flash('Your session expired. Refresh the Media Library and try again.', 'error');
            header('Location: ' . $redirect, true, 419);
            exit;
        }

        $submitted = $request->input('paths', []);
        if (!is_array($submitted) || $submitted === []) {
            Toast::flash('Select at least one unused file to delete.', 'warning');
            header('Location: ' . $redirect);
            exit;
        }

        $root = realpath(BASE_PATH . '/storage/uploads');
        if ($root === false) {
            Toast::flash('The upload storage folder is unavailable.', 'error');
            header('Location: ' . $redirect);
            exit;
        }
        $referenced = $this->referencedPaths();
        $deleted = 0;
        $protected = 0;
        $failed = 0;
        $paths = [];
        foreach ($submitted as $rawPath) {
            if (is_string($rawPath)) $paths[] = str_replace('\\', '/', trim($rawPath));
        }
        foreach (array_slice(array_unique($paths), 0, 100) as $relative) {
            if (!$this->validRelativePath($relative)) { $failed++; continue; }
            if (isset($referenced[$relative])) { $protected++; continue; }

            $candidate = $root;
            foreach (explode('/', $relative) as $segment) {
                $candidate .= DIRECTORY_SEPARATOR . $segment;
                if (is_link($candidate)) { $candidate = ''; break; }
            }
            if ($candidate === '') { $failed++; continue; }
            $path = realpath($candidate);
            if ($path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path) || !@unlink($path)) {
                $failed++;
                continue;
            }
            $deleted++;
        }

        $message = number_format($deleted) . ' file' . ($deleted === 1 ? '' : 's') . ' deleted.';
        if ($protected > 0) $message .= ' ' . number_format($protected) . ' file' . ($protected === 1 ? ' is' : 's are') . ' in use and protected.';
        if ($failed > 0) $message .= ' ' . number_format($failed) . ' file' . ($failed === 1 ? ' could' : 's could') . ' not be deleted.';
        Toast::flash($message, $deleted > 0 ? 'success' : 'warning');
        header('Location: ' . $redirect);
        exit;
    }

    /** @return list<array{path:string,folder:string,name:string,extension:string,mime:string,size:int,modified:int}> */
    private function files(): array
    {
        $root = realpath(BASE_PATH . '/storage/uploads');
        if ($root === false || !is_dir($root)) return [];
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        foreach ($iterator as $entry) {
            if (!$entry->isFile() || $entry->isLink()) continue;
            $absolute = $entry->getRealPath();
            if ($absolute === false || !str_starts_with($absolute, $root . DIRECTORY_SEPARATOR)) continue;
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($absolute, strlen($root) + 1));
            $extension = strtolower(pathinfo($entry->getFilename(), PATHINFO_EXTENSION));
            $files[] = [
                'path' => $relative,
                'folder' => dirname($relative) === '.' ? 'uploads root' : dirname($relative),
                'name' => $entry->getFilename(),
                'extension' => $extension,
                'mime' => (string) ($finfo->file($absolute) ?: 'application/octet-stream'),
                'size' => $entry->getSize(),
                'modified' => $entry->getMTime(),
            ];
        }
        usort($files, static fn (array $a, array $b): int => strnatcasecmp($a['path'], $b['path']));
        return $files;
    }

    /**
     * Collect known file-path columns across all campuses. Paths are shared on
     * disk, so a file in use by any campus must remain protected from deletion.
     * @return array<string, true>
     */
    private function referencedPaths(): array
    {
        $known = [
            'school_settings' => ['value'],
            'teachers' => ['photo', 'teacher_signature', 'teacher_cv'],
            'staff' => ['photo', 'cv'],
            'students' => ['photo', 'father_photo', 'mother_photo'],
            'guardians' => ['photo'],
            'student_documents' => ['file_path'],
            'classes' => ['class_teacher_signature'],
            'teacher_subject' => ['class_teacher_signature'],
            'study_materials' => ['file_path'],
            'exam_suggestions' => ['file_path'],
        ];
        $db = Database::connection();
        $columns = $db->query(
            'SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()'
        )->fetchAll();
        $existing = [];
        foreach ($columns as $column) {
            $table = (string) $column['TABLE_NAME'];
            $name = (string) $column['COLUMN_NAME'];
            if (isset($known[$table]) && in_array($name, $known[$table], true)) $existing[$table][$name] = true;
        }

        $referenced = [];
        foreach ($known as $table => $names) {
            foreach ($names as $name) {
                if (empty($existing[$table][$name])) continue;
                $statement = $db->query('SELECT `' . $name . '` FROM `' . $table . '` WHERE `' . $name . '` IS NOT NULL AND `' . $name . '` <> \'\'');
                foreach ($statement->fetchAll(\PDO::FETCH_COLUMN) as $path) {
                    if (is_string($path) && $path !== '') $referenced[$path] = true;
                }
            }
        }
        return $referenced;
    }

    private function validRelativePath(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, "\0")) return false;
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') return false;
        }
        return true;
    }
}
