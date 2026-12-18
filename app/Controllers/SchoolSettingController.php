<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BranchContext;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guard;
use App\Core\IdCardDesign;
use App\Core\Request;
use App\Core\Toast;
use App\Core\Url;
use App\Core\Upload;
use App\Core\View;
use App\Core\PhoneNumber;

/**
 * School settings.
 *
 * The settings live in a simple key/value table. This controller renders one
 * form per group of related keys and writes whatever was submitted back,
 * creating the row when a key is seen for the first time.
 */
final class SchoolSettingController
{
    /**
     * The editable settings, grouped for the form.
     *
     * @return array<string, array{title: string, hint: string, fields: array<string, array<string, mixed>>}>
     */
    public static function groups(): array
    {
        return [
            'identity' => [
                'title' => 'School identity',
                'hint' => 'Shown on the notice board, printed documents and the public header.',
                'fields' => [
                    'school_name' => ['label' => 'School name', 'type' => 'text', 'max' => 150],
                    'school_name_bn' => ['label' => 'School name in Bangla', 'type' => 'text', 'max' => 150],
                    'school_eiin' => ['label' => 'EIIN code', 'type' => 'text', 'max' => 50],
                    'school_code' => ['label' => 'School Code', 'type' => 'text', 'max' => 50],
                    'school_primary_code' => ['label' => 'Primary Code', 'type' => 'text', 'max' => 50],
                    'school_vocational_code' => ['label' => 'Vocational Code', 'type' => 'text', 'max' => 50],
                    'school_established' => ['label' => 'Established', 'type' => 'text', 'max' => 20],
                ],
            ],
            'contact' => [
                'title' => 'Contact details',
                'hint' => 'Where parents and visitors can reach the school.',
                'fields' => [
                    'school_address' => ['label' => 'Address', 'type' => 'text', 'max' => 255],
                    'school_address_bn' => ['label' => 'Address in Bangla', 'type' => 'text', 'max' => 255],
                    'school_phone' => ['label' => 'Phone', 'type' => 'tel', 'max' => 14],
                    'school_email' => ['label' => 'Email', 'type' => 'text', 'max' => 190],
                ],
            ],
            'sidebar' => [
                'title' => 'Sidebar branding',
                'hint' => 'Set the logo and text displayed in the dashboard sidebar.',
                'fields' => [
                    'sidebar_brand_name' => ['label' => 'Sidebar text', 'type' => 'text', 'max' => 60, 'default' => 'WSIT School'],
                    'school_logo' => ['label' => 'Sidebar logo', 'type' => 'file', 'max' => 2097152, 'directory' => 'school-logos', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'accept' => 'image/jpeg,image/png,image/webp', 'hint' => 'JPG, PNG, or WebP · maximum 2 MB', 'removeLabel' => 'Remove sidebar logo'],
                    'sidebar_brand_typography' => ['label' => 'Typography', 'type' => 'typography', 'hint' => 'Customize the sidebar text font, size, spacing, and style.'],
                ],
            ],
            'academic' => [
                'title' => 'Academic and finance',
                'hint' => 'Default academic, finance, and employee ID settings for this campus.',
                'fields' => [
                    'admission_prefix' => ['label' => 'Student ID prefix', 'type' => 'text', 'max' => 20, 'default' => 'STU', 'hint' => 'New student IDs use this prefix, followed by the academic year and a unique number.'],
                    'teacher_id_prefix' => ['label' => 'Teacher ID prefix', 'type' => 'text', 'max' => 20, 'default' => 'TCH', 'hint' => 'New teacher IDs use this prefix followed by a unique number.'],
                    'staff_id_prefix' => ['label' => 'Staff ID prefix', 'type' => 'text', 'max' => 20, 'default' => 'STF', 'hint' => 'New staff IDs use this prefix followed by a unique number.'],
                    'currency' => ['label' => 'Currency code', 'type' => 'text', 'max' => 10],
                    'school_footer' => ['label' => 'Footer text', 'type' => 'text', 'max' => 255],
                    'school_footer_url' => ['label' => 'Footer link', 'type' => 'text', 'max' => 255],
                    'date_format' => [
                        'label' => 'Date format',
                        'type' => 'select',
                        'default' => 'd-m-Y',
                        'options' => [
                            'd-m-Y' => 'DD-MM-YYYY (13-11-2026)',
                            'd/m/Y' => 'DD/MM/YYYY (13/11/2026)',
                            'Y-m-d' => 'YYYY-MM-DD (2026-11-13)',
                            'M j, Y' => 'Month day, year (Nov 13, 2026)',
                        ],
                    ],
                ],
            ],
            'display' => [
                'title' => 'Dashboard colors',
                'hint' => 'Customize the dashboard colors for this campus.',
                'fields' => [
                    'dashboard_color_scheme' => [
                        'label' => 'Dashboard color scheme',
                        'type' => 'select',
                        'default' => 'emerald',
                        'options' => self::dashboardColorSchemes(),
                    ],
                    'dashboard_custom_color' => [
                        'label' => 'Custom dashboard color',
                        'type' => 'color',
                        'default' => '#34d399',
                        'hint' => 'Choose a custom accent color. Select “Custom color” above to apply it.',
                    ],
                    'dashboard_custom_font_color' => [
                        'label' => 'Dashboard font color',
                        'type' => 'color',
                        'default' => '#f1f5f9',
                        'hint' => 'Choose the text color used across the dashboard when “Custom color” is selected.',
                    ],
                    'dashboard_page_color' => ['label' => 'Page background', 'type' => 'color', 'default' => '#073d30'],
                    'dashboard_sidebar_color' => ['label' => 'Sidebar background', 'type' => 'color', 'default' => '#064039'],
                    'dashboard_surface_color' => ['label' => 'Cards and panels', 'type' => 'color', 'default' => '#0b3425'],
                    'dashboard_control_color' => ['label' => 'Fields and controls', 'type' => 'color', 'default' => '#062f2d'],
                    'dashboard_table_color' => ['label' => 'Table headers', 'type' => 'color', 'default' => '#087557'],
                    'dashboard_border_color' => ['label' => 'Borders', 'type' => 'color', 'default' => '#1b6b50'],
                    'dashboard_button_color' => ['label' => 'Buttons', 'type' => 'color', 'default' => '#062f2d'],
                ],
            ],
            'id_cards' => [
                'title' => 'ID card design',
                'hint' => 'Customize the student ID card logo and printed colors for this campus.',
                'actionUrl' => '/id-cards',
                'actionLabel' => 'Browse ID card templates',
                'fields' => [
                    'id_card_logo' => ['label' => 'ID card logo', 'type' => 'file', 'max' => 2097152, 'directory' => 'id-card-logos', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'accept' => 'image/jpeg,image/png,image/webp', 'hint' => 'JPG, PNG, or WebP · maximum 2 MB. The school logo is used if no ID card logo is uploaded.', 'removeLabel' => 'Remove ID card logo'],
                    'id_card_custom_background' => ['label' => 'Custom ID card template', 'type' => 'file', 'max' => 5242880, 'directory' => 'id-card-templates', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'accept' => 'image/jpeg,image/png,image/webp', 'hint' => 'Upload a blank portrait card design, ideally in a 2:3 ratio. JPG, PNG, or WebP · maximum 5 MB. Position the text after saving.', 'removeLabel' => 'Remove custom template'],
                    'id_card_template_colors' => ['label' => 'Template colors', 'type' => 'card_palette'],
                ],
            ],
            'print_signatures' => [
                'title' => 'Print signatures',
                'hint' => 'Head teacher signature is linked to the signature uploaded on the teacher record designated as Head Teacher.',
                'fields' => [
                    'invigilator_signature' => ['label' => 'Invigilator signature', 'type' => 'file', 'max' => 2097152],
                    'exam_controller_signature' => ['label' => 'Exam controller signature', 'type' => 'file', 'max' => 2097152],
                    'principal_signature' => ['label' => 'Principal signature', 'type' => 'file', 'max' => 2097152],
                ],
            ],
            'modules' => [
                'title' => 'Admission form modules',
                'hint' => 'Toggle the optional sections shown on the student admission form.',
                'fields' => [
                    'enable_transport_details' => ['label' => 'Transport Details', 'type' => 'checkbox'],
                    'enable_hostel_details' => ['label' => 'Hostel Details', 'type' => 'checkbox'],
                ],
            ],
        ];
    }

    public function index(Request $request): void
    {
        $groups = self::groups();
        unset($groups['identity'], $groups['contact'], $groups['display'], $groups['id_cards'], $groups['print_signatures']);
        $this->renderSettings($groups, 'School Settings', 'Academic defaults and admission form settings.', '/settings/school', true);
    }

    public function identity(Request $request): void
    {
        $groups = self::groups();
        $this->renderSettings([
            'identity' => $groups['identity'],
            'contact' => $groups['contact'],
            'print_signatures' => $groups['print_signatures'],
        ], 'School Identity', 'School name, contact details, logo, and signatures used on printed documents.', '/settings/identity', true);
    }

    public function display(Request $request): void
    {
        $groups = self::groups();
        $this->renderSettings(['display' => $groups['display'], 'id_cards' => $groups['id_cards']], 'Display Preferences', 'Customize dashboard and ID card colors for this campus.', '/settings/display', true);
    }

    private function renderSettings(array $groups, string $title, string $description, string $formAction, bool $wideLayout = false): void
    {
        Guard::requireAdmin();
        $values = $this->values();
        $yearId = $formAction === '/settings/display' ? (int) (\App\Core\AcademicYearContext::selected()['id'] ?? 0) : 0;
        $paletteTemplate = (int) ($values['id_card_design_template'] ?? $values[IdCardDesign::key(BranchContext::id(), $yearId)] ?? 1);
        if (!IdCardDesign::valid($paletteTemplate) || ($paletteTemplate === 21 && empty($values['id_card_custom_background']))) $paletteTemplate = 1;
        View::render('settings/school', [
            'title' => $title,
            'user' => Auth::user(),
            'groups' => $groups,
            'values' => $values,
            'paletteTemplate' => $paletteTemplate,
            'pageDescription' => $description,
            'formAction' => $formAction,
            'wideLayout' => $wideLayout,
        ]);
    }

    public function update(Request $request): void
    {
        $this->save($request, ['sidebar', 'academic', 'modules'], '/settings/school');
    }

    public function updateIdentity(Request $request): void
    {
        $this->save($request, ['identity', 'contact', 'print_signatures'], '/settings/identity');
    }

    public function updateDisplay(Request $request): void
    {
        $this->save($request, ['display', 'id_cards'], '/settings/display');
    }

    public function restoreDisplayColor(Request $request): void
    {
        Guard::requireAdmin();
        $redirect = '/settings/display';
        if (!Csrf::verify($request)) {
            http_response_code(419);
            Toast::flash('Your session expired. Refresh Display Preferences and try again.', 'error');
            header('Location: ' . Url::to($redirect), true, 419);
            exit;
        }

        $key = trim((string) $request->input('color_setting', ''));
        $groups = self::groups();
        $field = $groups['display']['fields'][$key] ?? $groups['id_cards']['fields'][$key] ?? null;
        if (!is_array($field) || ($field['type'] ?? '') !== 'color') {
            Toast::flash('That color setting cannot be reset.', 'error');
            header('Location: ' . Url::to($redirect));
            exit;
        }

        $default = strtoupper((string) ($field['default'] ?? '#34D399'));
        $db = Database::connection();
        $find = $db->prepare('SELECT id FROM school_settings WHERE `key`=:key AND branch_id=:branch ORDER BY id DESC LIMIT 1');
        $find->execute(['key' => $key, 'branch' => BranchContext::id()]);
        $id = $find->fetchColumn();
        if ($id !== false) {
            $save = $db->prepare('UPDATE school_settings SET value=:value, updated_at=CURRENT_TIMESTAMP WHERE id=:id');
            $save->execute(['value' => $default, 'id' => (int) $id]);
        } else {
            $save = $db->prepare('INSERT INTO school_settings (`key`, value, branch_id) VALUES (:key, :value, :branch)');
            $save->execute(['key' => $key, 'value' => $default, 'branch' => BranchContext::id()]);
        }

        Toast::flash($field['label'] . ' restored to its default color.');
        header('Location: ' . Url::to($redirect));
        exit;
    }

    /** @param list<string> $groupKeys */
    private function save(Request $request, array $groupKeys, string $redirectPath): void
    {
        Guard::requireAdmin();

        if (!Csrf::verify($request)) {
            http_response_code(419);
            Toast::flash('Your session expired. Please try again.', 'error');
            header('Location: ' . Url::to($redirectPath), true, 419);
            exit;
        }

        $prefixDefaults = ['admission_prefix' => 'STU', 'teacher_id_prefix' => 'TCH', 'staff_id_prefix' => 'STF'];
        $prefixValues = [];
        foreach ($groupKeys as $groupKey) {
            foreach (self::groups()[$groupKey]['fields'] ?? [] as $key => $field) {
                if (!isset($prefixDefaults[$key])) continue;
                $prefix = strtoupper(trim((string) $request->input($key, '')));
                if ($prefix === '') $prefix = $prefixDefaults[$key];
                if (strlen($prefix) > (int) ($field['max'] ?? 20) || preg_match('/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/', $prefix) !== 1) {
                    Toast::flash($field['label'] . ' must use letters, numbers, or single hyphens between segments.', 'error');
                    header('Location: ' . Url::to($redirectPath));
                    exit;
                }
                $prefixValues[$key] = $prefix;
            }
        }

        $schoolPhone = trim((string) $request->input('school_phone', ''));
        if (in_array('contact', $groupKeys, true) && $schoolPhone !== '' && !PhoneNumber::isBangladeshiMobile($schoolPhone)) {
            Toast::flash('School phone must be a valid Bangladeshi mobile number (01XXXXXXXXX or +8801XXXXXXXXX).', 'error');
            header('Location: ' . Url::to($redirectPath));
            exit;
        }

        $identityCodes = [
            'school_code' => 'School Code',
            'school_primary_code' => 'Primary Code',
            'school_vocational_code' => 'Vocational Code',
        ];
        $findDuplicateCode = Database::read()->prepare(
            'SELECT 1 FROM school_settings WHERE `key` = :key AND value = :value AND branch_id <> :branch LIMIT 1'
        );
        foreach (in_array('identity', $groupKeys, true) ? $identityCodes : [] as $key => $label) {
            $code = trim((string) $request->input($key, ''));
            if ($code === '') continue;
            $findDuplicateCode->execute(['key' => $key, 'value' => $code, 'branch' => BranchContext::id()]);
            if ($findDuplicateCode->fetchColumn() !== false) {
                Toast::flash($label . ' is already assigned to another campus. Enter a unique code.', 'error');
                header('Location: ' . Url::to($redirectPath));
                exit;
            }
        }

        $database = Database::connection();
        $findSetting = $database->prepare(
            'SELECT id, value FROM school_settings WHERE `key` = :key AND branch_id = :branch ORDER BY id DESC LIMIT 1'
        );
        $updateSetting = $database->prepare(
            'UPDATE school_settings SET value = :value, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $insertSetting = $database->prepare(
            'INSERT INTO school_settings (`key`, value, branch_id) VALUES (:key, :value, :branch)'
        );

        $saved = 0;
        $allGroups = self::groups();
        foreach ($groupKeys as $groupKey) {
            $group = $allGroups[$groupKey] ?? null;
            if ($group === null) continue;
            foreach ($group['fields'] as $key => $field) {
                $fieldType = (string) ($field['type'] ?? 'text');
                if ($fieldType === 'typography') {
                    foreach (self::sidebarTypographyInputValues($request) as $typographyKey => $value) {
                        $findSetting->execute(['key' => $typographyKey, 'branch' => BranchContext::id()]);
                        $existingSetting = $findSetting->fetch();
                        if ($existingSetting !== false) {
                            $updateSetting->execute(['id' => (int) $existingSetting['id'], 'value' => $value]);
                        } else {
                            $insertSetting->execute(['key' => $typographyKey, 'value' => $value, 'branch' => BranchContext::id()]);
                        }
                        $saved++;
                    }
                    continue;
                }
                if ($fieldType === 'file') {
                    $file = $_FILES[$key] ?? [];
                    $hasUpload = is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                    $removeUpload = $request->input('remove_' . $key) === '1';
                    if (!$hasUpload && !$removeUpload) continue;
                    $findSetting->execute(['key' => $key, 'branch' => BranchContext::id()]);
                    $existingSetting = $findSetting->fetch();
                    $settingId = $existingSetting ? (int) $existingSetting['id'] : false;
                    $oldPath = (string) ($existingSetting['value'] ?? '');
                    $value = '';
                    if ($hasUpload) {
                        try {
                            $value = Upload::store($key, (string) ($field['directory'] ?? 'school-signatures'), $field['extensions'] ?? ['jpg', 'jpeg', 'png', 'webp'], (int) $field['max']) ?? '';
                        } catch (\RuntimeException $exception) {
                            Toast::flash($exception->getMessage(), 'error');
                            header('Location: ' . Url::to($redirectPath));
                            exit;
                        }
                        if ($value === '') continue;
                    }
                    if ($settingId !== false) {
                        $updateSetting->execute(['id' => $settingId, 'value' => $value]);
                    } else {
                        $insertSetting->execute(['key' => $key, 'value' => $value, 'branch' => BranchContext::id()]);
                    }
                    if ($oldPath !== '' && $oldPath !== $value) Upload::delete($oldPath);
                    $saved++;
                    continue;
                }
                if ($fieldType === 'card_palette') {
                    if ($request->input($key) === null) continue;
                    $value = json_encode(IdCardDesign::colorOverrides((string) $request->input($key)), JSON_THROW_ON_ERROR);
                    $selectedTemplate = (int) $request->input('id_card_design_template', 1);
                    if (!IdCardDesign::valid($selectedTemplate)) $selectedTemplate = 1;
                    if ($selectedTemplate === 21) {
                        $findSetting->execute(['key' => 'id_card_custom_background', 'branch' => BranchContext::id()]);
                        if (trim((string) ($findSetting->fetch()['value'] ?? '')) === '') {
                            Toast::flash('Upload a custom ID card template before selecting it.', 'error');
                            header('Location: ' . Url::to($redirectPath));
                            exit;
                        }
                    }
                    $findSetting->execute(['key' => 'id_card_design_template', 'branch' => BranchContext::id()]);
                    $selectedSetting = $findSetting->fetch();
                    if ($selectedSetting !== false) {
                        $updateSetting->execute(['id' => (int) $selectedSetting['id'], 'value' => (string) $selectedTemplate]);
                    } else {
                        $insertSetting->execute(['key' => 'id_card_design_template', 'value' => (string) $selectedTemplate, 'branch' => BranchContext::id()]);
                    }
                } elseif ($fieldType === 'checkbox') {
                    $value = $request->input($key) === '1' ? '1' : '0';
                } elseif ($fieldType === 'select') {
                    $value = (string) $request->input($key, '');
                    if (!array_key_exists($value, $field['options'] ?? [])) {
                        continue;
                    }
                } elseif ($fieldType === 'color') {
                    $value = strtoupper(trim((string) $request->input($key, '')));
                    if (!preg_match('/^#[0-9A-F]{6}$/', $value)) {
                        continue;
                    }
                } elseif (array_key_exists($key, $prefixValues)) {
                    $value = $prefixValues[$key];
                } else {
                    $value = trim((string) $request->input($key, ''));
                    if ($value === '') {
                        continue;
                    }
                }
                $branchId = BranchContext::id();
                $findSetting->execute(['key' => $key, 'branch' => BranchContext::id()]);
                $existingSetting = $findSetting->fetch();
                if ($existingSetting !== false) {
                    $updateSetting->execute(['id' => (int) $existingSetting['id'], 'value' => $value]);
                } else {
                    $insertSetting->execute(['key' => $key, 'value' => $value, 'branch' => $branchId]);
                }
                $saved++;
            }
        }

        Toast::flash($saved > 0 ? 'School settings saved.' : 'No settings were changed.');
        header('Location: ' . Url::to($redirectPath));
        exit;
    }

    /** @return array<string, string> */
    private function values(): array
    {
        $rows = Database::connection()->query('SELECT `key`, value FROM school_settings WHERE branch_id=' . BranchContext::id() . ' ORDER BY id ASC')->fetchAll();
        $values = [];
        foreach ($rows as $row) {
            $values[(string) $row['key']] = (string) $row['value'];
        }
        return self::withCurrentHeadTeacherSignature($values);
    }

    /** @return array<string, string> */
    private static function sidebarTypographyInputValues(Request $request): array
    {
        $choice = static function (string $key, array $allowed, string $default) use ($request): string {
            $value = trim((string) $request->input($key, $default));
            return in_array($value, $allowed, true) ? $value : $default;
        };
        $number = static function (string $key, float $minimum, float $maximum, float $default, int $precision = 1) use ($request): string {
            $raw = trim((string) $request->input($key, (string) $default));
            $value = is_numeric($raw) ? (float) $raw : $default;
            $value = min($maximum, max($minimum, $value));
            return rtrim(rtrim(number_format($value, $precision, '.', ''), '0'), '.');
        };

        return [
            'sidebar_brand_font_family' => $choice('sidebar_brand_font_family', ['dm-sans', 'system', 'arial', 'georgia', 'verdana', 'monospace'], 'dm-sans'),
            'sidebar_brand_font_size' => $number('sidebar_brand_font_size', 8, 32, 12, 1) . 'px',
            'sidebar_brand_font_weight' => $choice('sidebar_brand_font_weight', ['300', '400', '500', '600', '700', '800', '900'], '500'),
            'sidebar_brand_text_transform' => $choice('sidebar_brand_text_transform', ['none', 'uppercase', 'lowercase', 'capitalize'], 'uppercase'),
            'sidebar_brand_font_style' => $choice('sidebar_brand_font_style', ['normal', 'italic', 'oblique'], 'normal'),
            'sidebar_brand_text_decoration' => $choice('sidebar_brand_text_decoration', ['none', 'underline', 'overline', 'line-through'], 'none'),
            'sidebar_brand_line_height' => $number('sidebar_brand_line_height', 0.8, 2.5, 1.5, 1),
            'sidebar_brand_letter_spacing' => $number('sidebar_brand_letter_spacing', -2, 12, 2.9, 1) . 'px',
            'sidebar_brand_word_spacing' => $number('sidebar_brand_word_spacing', -2, 20, 0, 1) . 'px',
        ];
    }

    /** Use the signature stored on the teacher whose designation is Head Teacher. */
    public static function currentHeadTeacherSignature(?int $branchId = null): string
    {
        $statement = Database::read()->prepare(
            'SELECT t.teacher_signature FROM teachers t'
            . ' JOIN designations d ON d.id=t.designation_id AND d.branch_id=t.branch_id'
            . ' WHERE t.branch_id=:branch AND LOWER(TRIM(d.name))=\'head teacher\''
            . ' AND NULLIF(TRIM(t.teacher_signature), \'\') IS NOT NULL'
            . ' ORDER BY t.id DESC LIMIT 1'
        );
        $statement->execute(['branch' => $branchId ?? BranchContext::id()]);
        return trim((string) ($statement->fetchColumn() ?: ''));
    }

    /** @param array<string, string> $settings @return array<string, string> */
    public static function withCurrentHeadTeacherSignature(array $settings, ?int $branchId = null): array
    {
        $settings['head_teacher_signature'] = self::currentHeadTeacherSignature($branchId);
        return $settings;
    }

    /** @return array<string, string> */
    public static function dashboardColorSchemes(): array
    {
        return [
            'emerald' => 'Emerald Green',
            'ocean' => 'Ocean Blue',
            'violet' => 'Royal Violet',
            'slate' => 'Slate Teal',
            'custom' => 'Custom color',
        ];
    }

    public static function dashboardColorScheme(?int $branchId = null): string
    {
        $statement = Database::read()->prepare(
            'SELECT value FROM school_settings WHERE `key`=:key AND branch_id=:branch ORDER BY id DESC LIMIT 1'
        );
        $statement->execute(['key' => 'dashboard_color_scheme', 'branch' => $branchId ?? BranchContext::id()]);
        $scheme = (string) ($statement->fetchColumn() ?: 'emerald');
        return array_key_exists($scheme, self::dashboardColorSchemes()) ? $scheme : 'emerald';
    }

    public static function dashboardCustomColor(?int $branchId = null): string
    {
        $statement = Database::read()->prepare(
            'SELECT value FROM school_settings WHERE `key`=:key AND branch_id=:branch ORDER BY id DESC LIMIT 1'
        );
        $statement->execute(['key' => 'dashboard_custom_color', 'branch' => $branchId ?? BranchContext::id()]);
        $color = strtoupper((string) ($statement->fetchColumn() ?: '#34D399'));
        return preg_match('/^#[0-9A-F]{6}$/', $color) ? $color : '#34D399';
    }

    public static function dashboardCustomFontColor(?int $branchId = null): string
    {
        $statement = Database::read()->prepare(
            'SELECT value FROM school_settings WHERE `key`=:key AND branch_id=:branch ORDER BY id DESC LIMIT 1'
        );
        $statement->execute(['key' => 'dashboard_custom_font_color', 'branch' => $branchId ?? BranchContext::id()]);
        $color = strtoupper((string) ($statement->fetchColumn() ?: '#F1F5F9'));
        return preg_match('/^#[0-9A-F]{6}$/', $color) ? $color : '#F1F5F9';
    }

    /** @return array<string, string> */
    public static function dashboardCustomColors(?int $branchId = null): array
    {
        $defaults = [
            'accent' => '#34D399',
            'font' => '#F1F5F9',
            'page' => '#073D30',
            'sidebar' => '#064039',
            'surface' => '#0B3425',
            'control' => '#062F2D',
            'table' => '#087557',
            'border' => '#1B6B50',
            'button' => '#062F2D',
        ];
        $keys = [
            'dashboard_custom_color' => 'accent',
            'dashboard_custom_font_color' => 'font',
            'dashboard_page_color' => 'page',
            'dashboard_sidebar_color' => 'sidebar',
            'dashboard_surface_color' => 'surface',
            'dashboard_control_color' => 'control',
            'dashboard_table_color' => 'table',
            'dashboard_border_color' => 'border',
            'dashboard_button_color' => 'button',
        ];
        $statement = Database::read()->prepare(
            'SELECT `key`, value FROM school_settings WHERE branch_id=? AND `key` IN ('
            . implode(',', array_fill(0, count($keys), '?')) . ')'
        );
        $statement->execute([$branchId ?? BranchContext::id(), ...array_keys($keys)]);
        foreach ($statement->fetchAll() as $row) {
            $key = (string) ($row['key'] ?? '');
            $color = strtoupper((string) ($row['value'] ?? ''));
            if (isset($keys[$key]) && preg_match('/^#[0-9A-F]{6}$/', $color)) {
                $defaults[$keys[$key]] = $color;
            }
        }
        return $defaults;
    }

    /**
     * Whether a boolean setting is enabled for the current branch. Defaults to
     * enabled when the setting has never been saved.
     */
    public static function flag(string $key, bool $default = true): bool
    {
        $statement = Database::connection()->prepare('SELECT value FROM school_settings WHERE `key` = :key AND branch_id = :branch ORDER BY id DESC LIMIT 1');
        $statement->execute(['key' => $key, 'branch' => BranchContext::id()]);
        $value = $statement->fetchColumn();
        if ($value === false || $value === null || $value === '') {
            return $default;
        }
        return $value === '1' || $value === 'on' || $value === 'true';
    }
}
