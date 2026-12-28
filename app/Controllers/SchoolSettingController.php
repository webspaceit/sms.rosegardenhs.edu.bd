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
        $groups = [
            'identity' => [
                'title' => 'School identity',
                'hint' => 'Shown on the notice board, printed documents and the public header.',
                'fields' => [
                    'school_name' => ['label' => 'School name', 'type' => 'text', 'max' => 150],
                    'school_name_bn' => ['label' => 'School name in Bangla', 'type' => 'text', 'max' => 150],
                    'browser_site_title' => ['label' => 'Browser tab school name', 'type' => 'text', 'max' => 80, 'default' => 'WSIT School', 'hint' => 'Shown after the page title in browser tabs.'],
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
            'teacher_attendance_rules' => [
                'title' => 'Teacher attendance rules',
                'hint' => 'Calculate status from recorded times when saving the teacher register. Approved leave applies when there is no check-in.',
                'fields' => [
                    'teacher_attendance_auto' => ['label' => 'Calculate statuses automatically', 'type' => 'checkbox', 'default' => '1'],
                    'teacher_attendance_start' => ['label' => 'School start time', 'type' => 'time', 'default' => '09:00'],
                    'teacher_attendance_end' => ['label' => 'School end time', 'type' => 'time', 'default' => '16:00'],
                    'teacher_attendance_grace' => ['label' => 'Late grace period (minutes)', 'type' => 'decimal', 'min' => 0, 'max' => 180, 'step' => 1, 'default' => 10],
                    'teacher_attendance_half_minutes' => ['label' => 'Minimum minutes for a full day', 'type' => 'decimal', 'min' => 1, 'max' => 1440, 'step' => 1, 'default' => 240, 'hint' => 'A shorter completed shift is Half day. Check-out is needed to calculate duration.'],
                ],
            ],
            'dashboard_text' => [
                'title' => 'Dashboard welcome text',
                'hint' => 'Customize the administrator dashboard greeting and welcome panel for this campus.',
                'fields' => [
                    'dashboard_greeting' => ['label' => 'Greeting', 'type' => 'text', 'max' => 80, 'default' => 'Good day', 'hint' => 'The signed-in user’s account name is added automatically.'],
                    'dashboard_browser_title' => ['label' => 'Dashboard browser tab title', 'type' => 'text', 'max' => 80, 'default' => 'Dashboard'],
                    'dashboard_welcome_label' => ['label' => 'Welcome panel label', 'type' => 'text', 'max' => 120, 'default' => 'Student admissions are ready'],
                    'dashboard_welcome_title' => ['label' => 'Welcome panel heading', 'type' => 'text', 'max' => 150, 'default' => 'Welcome to WSIT School Management'],
                    'dashboard_welcome_description' => ['label' => 'Welcome panel description', 'type' => 'text', 'max' => 500, 'default' => 'Your administrator account is active. Manage enrollment, class placement, roll numbers, and student status from the student register.'],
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
                'hint' => 'Customize the front and back of student ID cards, including text, colors, and typography for this campus.',
                'actionUrl' => '/id-cards',
                'actionLabel' => 'Browse ID Card',
                'fields' => [
                    'id_card_front_section' => ['label' => 'Front of ID card', 'type' => 'section_title', 'hint' => 'Logo, school name, template, and front colors.'],
                    'id_card_logo' => ['label' => 'ID card logo', 'type' => 'file', 'max' => 2097152, 'directory' => 'id-card-logos', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'accept' => 'image/jpeg,image/png,image/webp', 'hint' => 'JPG, PNG, or WebP · maximum 2 MB. The school logo is used if no ID card logo is uploaded.', 'removeLabel' => 'Remove ID card logo'],
                    'id_card_custom_background' => ['label' => 'Custom ID card template', 'type' => 'file', 'max' => 5242880, 'directory' => 'id-card-templates', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'accept' => 'image/jpeg,image/png,image/webp', 'hint' => 'Upload a blank portrait card design, ideally in a 2:3 ratio. JPG, PNG, or WebP · maximum 5 MB. Position the text after saving.', 'removeLabel' => 'Remove custom template'],
                    'id_card_school_name' => ['label' => 'School name on ID card', 'type' => 'text', 'max' => 120, 'hint' => 'Leave blank to use the school identity name.'],
                    'id_card_school_typography' => ['label' => 'School name typography', 'type' => 'card_typography'],
                    'id_card_template_colors' => ['label' => 'Template colors', 'type' => 'card_palette'],
                    'id_card_staff_classic_primary_color' => ['label' => 'Body and badge color', 'type' => 'color', 'default' => '#6c2164'],
                    'id_card_staff_classic_accent_color' => ['label' => 'Curve band color', 'type' => 'color', 'default' => '#fec810'],
                    'id_card_staff_classic_paper_color' => ['label' => 'Header background', 'type' => 'color', 'default' => '#ffffff'],
                    'id_card_staff_classic_photo_border_color' => ['label' => 'Photo border color', 'type' => 'color', 'default' => '#ffffff'],
                    'id_card_staff_classic_photo_border_width' => ['label' => 'Photo border width', 'type' => 'decimal', 'default' => '0.75', 'min' => 0, 'max' => 3, 'step' => 0.05, 'hint' => 'Percentage of card width. Set to 0 to hide the border.'],
                    'id_card_staff_classic_custom_footer' => ['label' => 'Use a separate footer color', 'type' => 'checkbox', 'default' => '0'],
                    'id_card_staff_classic_footer_color' => ['label' => 'Custom footer color', 'type' => 'color', 'default' => '#6c2164'],
                    'id_card_back_section' => ['label' => 'Back of ID card', 'type' => 'section_title', 'hint' => 'Edit back text, typography, and individual colors. Empty text fields hide that item.'],
                    'id_card_back_school_name' => ['label' => 'Back header school name', 'type' => 'text', 'max' => 120, 'hint' => 'Leave blank to use the school name from the front of the ID card.'],
                    'id_card_back_school_typography' => ['label' => 'Back header school name typography', 'type' => 'card_typography', 'prefix' => 'id_card_back_school', 'nameField' => 'id_card_back_school_name', 'preview' => 'School name'],
                    'id_card_back_logo' => ['label' => 'Back header logo', 'type' => 'file', 'max' => 2097152, 'directory' => 'id-card-back-logos', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'accept' => 'image/jpeg,image/png,image/webp', 'hint' => 'Leave blank to use the logo from the front of the ID card. JPG, PNG, or WebP · maximum 2 MB.', 'removeLabel' => 'Remove back header logo'],
                    'id_card_back_terms_heading' => ['label' => 'Back heading', 'type' => 'text', 'max' => 80, 'default' => 'Terms & Conditions'],
                    'id_card_back_heading_typography' => ['label' => 'Back heading typography', 'type' => 'card_typography', 'prefix' => 'id_card_back_heading', 'nameField' => 'id_card_back_terms_heading', 'preview' => 'Terms & Conditions'],
                    'id_card_back_term_1' => ['label' => 'Back term 1', 'type' => 'text', 'max' => 180, 'default' => 'This card is the property of the institution and is non-transferable.'],
                    'id_card_back_terms_typography' => ['label' => 'Back terms typography', 'type' => 'card_typography', 'prefix' => 'id_card_back_terms', 'nameField' => 'id_card_back_term_1', 'preview' => 'This card is the property of the institution and is non-transferable.'],
                    'id_card_back_term_2' => ['label' => 'Back term 2', 'type' => 'text', 'max' => 180, 'default' => 'Students must wear this ID card visibly while on campus.'],
                    'id_card_back_term_3' => ['label' => 'Back term 3', 'type' => 'text', 'max' => 180, 'default' => 'Loss of this card must be reported immediately to the office.'],
                    'id_card_back_term_4' => ['label' => 'Back term 4', 'type' => 'text', 'max' => 180, 'default' => 'If found, please return it to the school office.'],
                    'id_card_back_term_5' => ['label' => 'Back term 5', 'type' => 'text', 'max' => 180, 'default' => 'Misuse or alteration of this card is strictly prohibited.'],
                    'id_card_back_signature_label' => ['label' => 'Back signature label', 'type' => 'text', 'max' => 60, 'default' => 'Authorized Signature'],
                    'id_card_back_signature_typography' => ['label' => 'Back signature typography', 'type' => 'card_typography', 'prefix' => 'id_card_back_signature', 'nameField' => 'id_card_back_signature_label', 'preview' => 'Authorized Signature'],
                    'id_card_back_signature_role' => ['label' => 'Back signature role', 'type' => 'text', 'max' => 60, 'default' => 'Headteacher'],
                    'id_card_back_qr_content' => ['label' => 'Generate back QR from URL or text', 'type' => 'text', 'max' => 78, 'hint' => 'Enter the URL or text to encode. Leave blank to generate a student profile QR automatically. Maximum 78 bytes.'],
                    'id_card_back_qr' => ['label' => 'Back QR code image', 'type' => 'file', 'max' => 2097152, 'directory' => 'id-card-qr-codes', 'extensions' => ['jpg', 'jpeg', 'png', 'webp'], 'accept' => 'image/jpeg,image/png,image/webp', 'hint' => 'Upload an image to use on every ID card back · JPG, PNG, or WebP · maximum 2 MB. If blank, the QR generator creates a student profile QR for each card.', 'removeLabel' => 'Remove back QR code'],
                    'id_card_back_footer_campus' => ['label' => 'Back footer campus', 'type' => 'text', 'max' => 100, 'hint' => 'Leave blank to use the active campus name.'],
                    'id_card_back_footer_typography' => ['label' => 'Back footer typography', 'type' => 'card_typography', 'prefix' => 'id_card_back_footer', 'nameField' => 'id_card_back_footer_campus', 'preview' => 'Main Campus'],
                    'id_card_back_use_school_contact' => ['label' => 'Use School Identity contact details', 'type' => 'checkbox', 'default' => '1'],
                    'id_card_back_footer_contact' => ['label' => 'Back footer address, email, and phone', 'type' => 'text', 'max' => 320, 'hint' => 'Used when School Identity contact details are turned off.'],
                    'id_card_back_footer_address_typography' => ['label' => 'Back footer contact typography', 'type' => 'card_typography', 'prefix' => 'id_card_back_footer_address', 'nameField' => 'id_card_back_footer_contact', 'preview' => 'Address · email · phone'],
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
        $backColorLabels = [
            'header' => 'Header background', 'trim' => 'Header trim', 'body' => 'Body background',
            'heading' => 'Terms badge background', 'heading_text' => 'Terms badge text', 'terms' => 'Terms text',
            'rails' => 'Side bars', 'signature' => 'Signature text', 'footer' => 'Footer background',
            'decoration' => 'Pattern and border', 'pin' => 'Location pin',
        ];
        foreach (['student', 'teacher', 'staff'] as $type) {
            $groups['id_cards']['fields']["id_card_{$type}_back_custom_colors"] = [
                'label' => 'Use custom ' . $type . ' back colors', 'type' => 'checkbox', 'default' => '0',
            ];
            foreach ($backColorLabels as $part => $label) {
                $groups['id_cards']['fields']["id_card_{$type}_back_{$part}_color"] = [
                    'label' => $label, 'type' => 'color', 'default' => '#ffffff',
                    'backColorType' => $type, 'backColorPart' => $part,
                ];
            }
        }
        $groups['staff_attendance_rules'] = [
            'title' => 'Staff attendance rules',
            'hint' => 'Calculate staff status from recorded times when saving the staff register. Approved staff leave applies when there is no check-in.',
            'fields' => [],
        ];
        foreach ($groups['teacher_attendance_rules']['fields'] as $key => $field) {
            $groups['staff_attendance_rules']['fields'][str_replace('teacher_attendance_', 'staff_attendance_', $key)] = $field;
        }
        return $groups;
    }

    public function index(Request $request): void
    {
        $groups = self::groups();
        unset($groups['identity'], $groups['contact'], $groups['display'], $groups['id_cards'], $groups['print_signatures'], $groups['dashboard_text']);
        $this->renderSettings($groups, 'School Settings', 'Academic defaults and admission form settings.', '/settings/school', true);
    }

    public function identity(Request $request): void
    {
        $groups = self::groups();
        $this->renderSettings([
            'identity' => $groups['identity'],
            'contact' => $groups['contact'],
            'print_signatures' => $groups['print_signatures'],
            'dashboard_text' => $groups['dashboard_text'],
        ], 'School Identity', 'School name, contact details, logo, and signatures used on printed documents.', '/settings/identity', true);
    }

    public function display(Request $request): void
    {
        $groups = self::groups();
        $idCards = $groups['id_cards'];
        $frontFields = [];
        $backFields = [];
        $backSection = false;
        foreach ($idCards['fields'] as $key => $field) {
            if ($key === 'id_card_front_section' || $key === 'id_card_back_section') {
                $backSection = $key === 'id_card_back_section';
                continue;
            }
            if ($backSection) $backFields[$key] = $field;
            else $frontFields[$key] = $field;
        }
        $frontGroup = $idCards;
        $frontGroup['title'] = 'Front of ID card';
        $frontGroup['hint'] = 'Customize the logo, school name, template, and front colors.';
        $frontGroup['fields'] = $frontFields;
        $backGroup = $idCards;
        unset($backGroup['actionUrl'], $backGroup['actionLabel']);
        $backGroup['title'] = 'Back of ID card';
        $backGroup['hint'] = 'Customize the back text, colors, and typography.';
        $backGroup['fields'] = $backFields;
        $this->renderSettings([
            'display' => $groups['display'],
            'id_cards_front' => $frontGroup,
            'id_cards_back' => $backGroup,
        ], 'Display Preferences', 'Customize dashboard and ID card design for this campus.', '/settings/display', true);
    }

    private function renderSettings(array $groups, string $title, string $description, string $formAction, bool $wideLayout = false): void
    {
        Guard::requireAdmin();
        $values = $this->values($formAction === '/settings/identity');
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
        $groups = ['sidebar', 'academic', 'modules', 'teacher_attendance_rules', 'staff_attendance_rules'];
        // Accept the dashboard fields from an older School Settings form still open in a tab.
        if ($request->input('dashboard_greeting') !== null) $groups[] = 'dashboard_text';
        $this->save($request, $groups, '/settings/school');
    }

    public function updateIdentity(Request $request): void
    {
        $this->save($request, ['identity', 'contact', 'print_signatures', 'dashboard_text'], '/settings/identity');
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
        if (isset($field['backColorType'])) {
            $settings = $this->values();
            $type = $field['backColorType'];
            $template = (int) ($settings[IdCardDesign::typeTemplateKey($type)] ?? $settings['id_card_design_template'] ?? 1);
            if (!IdCardDesign::valid($template)) $template = 1;
            $default = strtoupper(IdCardDesign::backColorDefaults($template, $settings, $type)[$field['backColorPart']]);
        }
        if (isset($field['templateColor'])) {
            $settings = [];
            $settingsQuery = Database::connection()->prepare('SELECT `key`, value FROM school_settings WHERE branch_id=:branch');
            $settingsQuery->execute(['branch' => BranchContext::id()]);
            foreach ($settingsQuery->fetchAll() as $setting) {
                $settings[(string) $setting['key']] = (string) $setting['value'];
            }
            $selectedTemplate = (int) ($settings['id_card_design_template'] ?? 1);
            if (!IdCardDesign::valid($selectedTemplate)) $selectedTemplate = 1;
            $default = strtoupper(IdCardDesign::colorsFor($selectedTemplate, $settings)[(string) $field['templateColor']] ?? $default);
        }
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
        if (isset($field['templateColor'])) {
            $templateKey = $key . '_template';
            $find->execute(['key' => $templateKey, 'branch' => BranchContext::id()]);
            $templateSettingId = $find->fetchColumn();
            $templateValue = (string) ($settings['id_card_design_template'] ?? 1);
            $saveTemplate = $db->prepare($templateSettingId !== false
                ? 'UPDATE school_settings SET value=:value, updated_at=CURRENT_TIMESTAMP WHERE id=:id'
                : 'INSERT INTO school_settings (`key`, value, branch_id) VALUES (:key, :value, :branch)');
            if ($templateSettingId !== false) $saveTemplate->execute(['value' => $templateValue, 'id' => (int) $templateSettingId]);
            else $saveTemplate->execute(['key' => $templateKey, 'value' => $templateValue, 'branch' => BranchContext::id()]);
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

        if (in_array('teacher_attendance_rules', $groupKeys, true)) {
            $rules = [];
            foreach (array_keys(self::groups()['teacher_attendance_rules']['fields']) as $key) {
                $rules[$key] = (string) $request->input($key, '');
            }
            if (!\App\Core\TeacherAttendancePolicy::valid($rules)) {
                Toast::flash('Enter valid attendance hours and thresholds. End time must follow start time, and the full-day minimum must fit within the shift.', 'error');
                header('Location: ' . Url::to($redirectPath));
                exit;
            }
        }
        if (in_array('staff_attendance_rules', $groupKeys, true)) {
            $rules = [];
            foreach (array_keys(self::groups()['teacher_attendance_rules']['fields']) as $key) {
                $rules[$key] = (string) $request->input(str_replace('teacher_attendance_', 'staff_attendance_', $key), '');
            }
            if (!\App\Core\TeacherAttendancePolicy::valid($rules)) {
                Toast::flash('Enter valid staff attendance hours and thresholds. End time must follow start time, and the full-day minimum must fit within the shift.', 'error');
                header('Location: ' . Url::to($redirectPath));
                exit;
            }
        }

        $prefixDefaults = ['admission_prefix' => 'STU', 'teacher_id_prefix' => 'TCH', 'staff_id_prefix' => 'STF'];
        $prefixValues = [];
        foreach ($groupKeys as $groupKey) {
            foreach (self::groups()[$groupKey]['fields'] ?? [] as $key => $field) {
                if (!isset($prefixDefaults[$key])) continue;
                $prefix = str_replace('-', '', strtoupper(trim((string) $request->input($key, ''))));
                if ($prefix === '') $prefix = $prefixDefaults[$key];
                if (strlen($prefix) > (int) ($field['max'] ?? 20) || preg_match('/^[A-Z0-9]+$/', $prefix) !== 1) {
                    Toast::flash($field['label'] . ' must use letters and numbers.', 'error');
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
                if (isset($field['backColorType']) && $request->input('id_card_' . $field['backColorType'] . '_back_custom_colors') !== '1') continue;
                $fieldType = (string) ($field['type'] ?? 'text');
                if ($fieldType === 'typography' || $fieldType === 'card_typography') {
                        $typographyPrefix = $fieldType === 'typography' ? 'sidebar_brand' : (string) ($field['prefix'] ?? 'id_card_school');
                        foreach (self::typographyInputValues($request, $typographyPrefix) as $typographyKey => $value) {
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
                    $selectedMediaPath = trim((string) $request->input('media_path_' . $key, ''));
                    if (!$hasUpload && !$removeUpload && $selectedMediaPath === '') continue;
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
                    } elseif (!$removeUpload && $selectedMediaPath !== '') {
                        $extension = strtolower(pathinfo($selectedMediaPath, PATHINFO_EXTENSION));
                        $uploadRoot = realpath(BASE_PATH . '/storage/uploads');
                        $selectedFile = realpath(BASE_PATH . '/storage/uploads/' . $selectedMediaPath);
                        $allowedExtensions = $field['extensions'] ?? ['jpg', 'jpeg', 'png', 'webp'];
                        if ($uploadRoot === false || $selectedFile === false
                            || !str_starts_with($selectedFile, $uploadRoot . DIRECTORY_SEPARATOR)
                            || !is_file($selectedFile)
                            || !in_array($extension, $allowedExtensions, true)
                            || (int) filesize($selectedFile) > (int) ($field['max'] ?? 5242880)) {
                            Toast::flash('Choose a valid file from the Media Library.', 'error');
                            header('Location: ' . Url::to($redirectPath));
                            exit;
                        }
                        $value = str_replace(DIRECTORY_SEPARATOR, '/', substr($selectedFile, strlen($uploadRoot) + 1));
                    }
                    if ($settingId !== false) {
                        $updateSetting->execute(['id' => $settingId, 'value' => $value]);
                    } else {
                        $insertSetting->execute(['key' => $key, 'value' => $value, 'branch' => BranchContext::id()]);
                    }
                    if ($oldPath !== '' && $oldPath !== $value && !str_starts_with($oldPath, 'media-library/')) Upload::delete($oldPath);
                    $saved++;
                    continue;
                }
                if ($fieldType === 'card_palette') {
                    if ($request->input($key) === null) continue;
                    $value = json_encode(IdCardDesign::colorOverrides((string) $request->input($key)), JSON_THROW_ON_ERROR);
                    $selectedTemplates = [];
                    foreach (['student', 'teacher', 'staff'] as $type) {
                        $templateKey = IdCardDesign::typeTemplateKey($type);
                        $selectedTemplate = (int) $request->input($templateKey, 1);
                        $selectedTemplates[$templateKey] = IdCardDesign::valid($selectedTemplate) ? $selectedTemplate : 1;
                    }
                    if (in_array(21, $selectedTemplates, true)) {
                        $findSetting->execute(['key' => 'id_card_custom_background', 'branch' => BranchContext::id()]);
                        if (trim((string) ($findSetting->fetch()['value'] ?? '')) === '') {
                            Toast::flash('Upload a custom ID card template before selecting it.', 'error');
                            header('Location: ' . Url::to($redirectPath));
                            exit;
                        }
                    }
                    foreach ($selectedTemplates as $templateKey => $selectedTemplate) {
                        $findSetting->execute(['key' => $templateKey, 'branch' => BranchContext::id()]);
                        $selectedSetting = $findSetting->fetch();
                        if ($selectedSetting !== false) {
                            $updateSetting->execute(['id' => (int) $selectedSetting['id'], 'value' => (string) $selectedTemplate]);
                        } else {
                            $insertSetting->execute(['key' => $templateKey, 'value' => (string) $selectedTemplate, 'branch' => BranchContext::id()]);
                        }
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
                } elseif ($fieldType === 'decimal') {
                    $raw = $request->input($key, '');
                    if (!is_numeric($raw)) continue;
                    $number = (float) $raw;
                    if (!is_finite($number) || $number < $field['min'] || $number > $field['max']) continue;
                    $value = (string) $number;
                } elseif (array_key_exists($key, $prefixValues)) {
                    $value = $prefixValues[$key];
                } else {
                    $value = trim((string) $request->input($key, ''));
                    if ($value === '' && !str_starts_with($key, 'dashboard_welcome_') && $key !== 'dashboard_greeting' && $key !== 'id_card_school_name' && !str_starts_with($key, 'id_card_back_')) {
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
                if (isset($field['templateColor'])) {
                    $templateKey = $key . '_template';
                    $templateId = (int) $request->input('id_card_design_template', 1);
                    if (!IdCardDesign::valid($templateId)) $templateId = 1;
                    $findSetting->execute(['key' => $templateKey, 'branch' => BranchContext::id()]);
                    $existingTemplate = $findSetting->fetch();
                    if ($existingTemplate !== false) {
                        $updateSetting->execute(['id' => (int) $existingTemplate['id'], 'value' => (string) $templateId]);
                    } else {
                        $insertSetting->execute(['key' => $templateKey, 'value' => (string) $templateId, 'branch' => BranchContext::id()]);
                    }
                }
                $saved++;
            }
        }

        Toast::flash($saved > 0 ? 'School settings saved.' : 'No settings were changed.');
        header('Location: ' . Url::to($redirectPath));
        exit;
    }

    /** @return array<string, string> */
    private function values(bool $includeHeadTeacherSignature = false): array
    {
        $rows = Database::connection()->query('SELECT `key`, value FROM school_settings WHERE branch_id=' . BranchContext::id() . ' ORDER BY id ASC')->fetchAll();
        $values = [];
        foreach ($rows as $row) {
            $values[(string) $row['key']] = (string) $row['value'];
        }
        return $includeHeadTeacherSignature ? self::withCurrentHeadTeacherSignature($values) : $values;
    }

    /** @return array<string, string> */
    private static function typographyInputValues(Request $request, string $prefix = 'sidebar_brand'): array
    {
        $defaultWeight = match ($prefix) {
            'id_card_back_terms' => '400',
            'id_card_back_heading', 'id_card_back_signature' => '700',
            'id_card_back_footer', 'id_card_back_footer_address' => '600',
            'id_card_school', 'id_card_back_school' => '800',
            default => '500',
        };
        $defaultTransform = in_array($prefix, ['id_card_school', 'id_card_back_school', 'id_card_back_heading'], true) ? 'uppercase' : ($prefix === 'sidebar_brand' ? 'uppercase' : 'none');
        $defaultSize = match ($prefix) {
            'id_card_back_terms' => 11,
            'id_card_back_heading' => 13,
            'id_card_back_signature', 'id_card_back_footer', 'id_card_back_footer_address' => 9,
            'id_card_school', 'id_card_back_school' => 14,
            default => 12,
        };
        $defaultLineHeight = match ($prefix) {
            'id_card_back_terms' => 1.17,
            'id_card_back_signature' => 1.12,
            'id_card_back_footer', 'id_card_back_footer_address' => 1.15,
            'id_card_back_heading' => 1.1,
            'sidebar_brand' => 1.5,
            default => 1.14,
        };
        $defaultLetterSpacing = $prefix === 'sidebar_brand' ? 2.9 : 0;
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
            $prefix . '_font_family' => $choice($prefix . '_font_family', ['dm-sans', 'system', 'arial', 'georgia', 'verdana', 'monospace'], 'dm-sans'),
            $prefix . '_font_size' => $number($prefix . '_font_size', 8, 32, $defaultSize, 1) . 'px',
            $prefix . '_font_weight' => $choice($prefix . '_font_weight', ['300', '400', '500', '600', '700', '800', '900'], $defaultWeight),
            $prefix . '_text_transform' => $choice($prefix . '_text_transform', ['none', 'uppercase', 'lowercase', 'capitalize'], $defaultTransform),
            $prefix . '_font_style' => $choice($prefix . '_font_style', ['normal', 'italic', 'oblique'], 'normal'),
            $prefix . '_text_decoration' => $choice($prefix . '_text_decoration', ['none', 'underline', 'overline', 'line-through'], 'none'),
            $prefix . '_line_height' => $number($prefix . '_line_height', 0.8, 2.5, $defaultLineHeight, 2),
            $prefix . '_letter_spacing' => $number($prefix . '_letter_spacing', -2, 12, $defaultLetterSpacing, 1) . 'px',
            $prefix . '_word_spacing' => $number($prefix . '_word_spacing', -2, 20, 0, 1) . 'px',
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
