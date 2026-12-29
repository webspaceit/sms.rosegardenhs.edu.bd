<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\AcademicSetupController;
use App\Controllers\AuditLogController;
use App\Controllers\BranchContextController;
use App\Controllers\BranchTransferController;
use App\Controllers\AccountController;
use App\Controllers\AllocationMatrixController;
use App\Controllers\AttendanceRegisterController;
use App\Controllers\StaffAttendanceRegisterController;
use App\Controllers\AuthController;
use App\Controllers\BatchAttendanceController;
use App\Controllers\BulkMarkController;
use App\Controllers\ClassTeacherController;
use App\Controllers\DashboardController;
use App\Controllers\HikvisionAgentController;
use App\Controllers\HikvisionController;
use App\Controllers\IdCardController;
use App\Controllers\OnlineExamController;
use App\Controllers\PermissionController;
use App\Controllers\PortalController;
use App\Controllers\PortalCallController;
use App\Controllers\PublicController;
use App\Controllers\ResultController;
use App\Controllers\SchoolSettingController;
use App\Controllers\MediaLibraryController;
use App\Controllers\SeatingChartController;
use App\Controllers\SetupController;
use App\Controllers\StudentController;
use App\Controllers\StudentPaymentController;
use App\Controllers\SmsController;
use App\Controllers\StudentImportController;
use App\Controllers\TimetableController;
use App\Controllers\TeacherProfileController;
use App\Controllers\TeacherAttendanceRegisterController;
use App\Controllers\TeacherImportController;
use App\Controllers\UploadController;
use App\Controllers\FeeGenerationController;
use App\Controllers\UserController;
use App\Models\Attendance;
use App\Models\BankReconciliation;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Branch;
use App\Models\Certificate;
use App\Models\ClassRoutine;
use App\Models\Complaint;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Event;
use App\Models\Exam;
use App\Models\ExamAttendance;
use App\Models\ExamSchedule;
use App\Models\ExamSuggestion;
use App\Models\FeeCarryForward;
use App\Models\FeeCollection;
use App\Models\FeeDiscount;
use App\Models\FeeHead;
use App\Models\FeeStructure;
use App\Models\Guardian;
use App\Models\Holiday;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\LeaveRequest;
use App\Models\LessonPlan;
use App\Models\Notice;
use App\Models\OnlineExam;
use App\Models\PaymentGateway;
use App\Models\SalaryPayment;
use App\Models\SalaryStructure;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\SmsSetting;
use App\Models\StaffAttendance;
use App\Models\Staff;
use App\Models\StaffDesignation;
use App\Models\StudentHouse;
use App\Models\StudentTransport;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\SubjectType;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeacherSubject;
use App\Models\Transaction;
use App\Models\TransportRoute;
use App\Models\TransportStop;

final class Application
{
    public function __construct(private array $config) {}

    public function run(): void
    {
        $router = new Router();
        $auth = new AuthController();
        $dashboard = new DashboardController();
        $setup = new SetupController();
        $students = new StudentController();
        $academics = new AcademicSetupController();
        $schoolSettings = new SchoolSettingController();
        $sms = new SmsController();
        $permissions = new PermissionController();
        $public = new PublicController();
        $import = new StudentImportController();
        $batchAttendance = new BatchAttendanceController();
        $accounts = new AccountController();
        $results = new ResultController();
        $allocation = new AllocationMatrixController();
        $classTeachers = new ClassTeacherController();
        $idCards = new IdCardController();
        $onlineExams = new OnlineExamController();
        $portal = new PortalController();
        $portalCalls = new PortalCallController();
        $register = new AttendanceRegisterController();
        $timetable = new TimetableController();
        $seating = new SeatingChartController();
        $bulkMarks = new BulkMarkController();
        $users = new UserController();
        $uploads = new UploadController();
        $mediaLibrary = new MediaLibraryController();
        $feeGeneration = new FeeGenerationController();
        $studentPayments = new StudentPaymentController();
        $auditLogs = new AuditLogController();
        $branchContext = new BranchContextController();
        $branchTransfer = new BranchTransferController();

        // The public website, open to everyone.
        $router->get('/', [$public, 'home']);

        // The portals of a teacher, a student and a parent.
        $router->get('/portal', [$portal, 'index']);
        $router->get('/portal/student', [$portal, 'student']);
        $router->get('/portal/teacher', [$portal, 'teacher']);
        $router->get('/portal/parent', [$portal, 'parent']);
        $router->get('/portal/parent/attendance', [$portal, 'parentAttendance']);
        $router->get('/portal/parent/fees', [$portal, 'parentFees']);
        $router->get('/portal/calls', [$portalCalls, 'page']);
        $router->post('/portal/calls/start', [$portalCalls, 'start']);
        $router->post('/portal/calls/poll', [$portalCalls, 'poll']);
        $router->post('/portal/calls/action', [$portalCalls, 'action']);
        $router->post('/portal/calls/signal', [$portalCalls, 'signal']);
        $router->get('/portal/exams', [$portal, 'exams']);
        $router->get('/portal/exams/take', [$portal, 'takeExam']);
        $router->post('/portal/exams/submit', [$portal, 'submitExam']);
        $router->get('/portal/results', [$portal, 'results']);
        $router->get('/portal/attendance', [$portal, 'attendance']);
        $router->get('/portal/fees', [$portal, 'fees']);

        $router->get('/login', [$auth, 'loginForm']);
        $router->post('/login', [$auth, 'login']);
        $router->post('/logout', [$auth, 'logout']);
        $router->get('/dashboard', [$dashboard, 'index']);
        $router->get('/setup', [$setup, 'form']);
        $router->post('/setup', [$setup, 'createAdmin']);

        // Students and academics
        $router->get('/students', [$students, 'index']);
        $router->get('/students/incomplete-registrations', [$students, 'incompleteRegistrations']);
        $router->post('/students/incomplete-registrations/delete-selected', [$students, 'deleteSelectedIncompleteRegistrations']);
        $router->get('/students/export', [$students, 'export']);
        $router->get('/students/view', [$students, 'show']);
        $router->get('/students/admission-slip', [$students, 'admissionSlip']);
        $router->get('/students/new', [$students, 'create']);
        $router->post('/students/wizard-save', [$students, 'saveWizardStep']);
        $router->get('/students/quick-admit', [$students, 'quickCreate']);
        $router->post('/students/quick-admit', [$students, 'store']);
        $router->get('/students/create', [$students, 'create']); // alias
        $router->post('/students', [$students, 'store']);
        $router->get('/students/edit', [$students, 'edit']);
        // Some shared-host deployments or stale edit forms post to their
        // current URL. Accept that submission as an update as well.
        $router->post('/students/edit', [$students, 'update']);
        $router->post('/students/update', [$students, 'update']);
        $router->post('/students/archive', [$students, 'archive']);
        $router->post('/students/delete-selected', [$students, 'deleteSelected']);
        $router->get('/students/guardians', [$students, 'guardians']);
        $router->post('/students/guardians/link', [$students, 'linkGuardian']);
        $router->post('/students/guardians/unlink', [$students, 'unlinkGuardian']);
        $router->post('/students/guardians/primary', [$students, 'setPrimaryGuardian']);
        $router->get('/students/promote', [(new \App\Controllers\StudentPromotionController()), 'index']);
        $router->post('/students/promote', [(new \App\Controllers\StudentPromotionController()), 'promote']);
        $router->get('/students/guardians', [$students, 'guardians']);
        $router->post('/students/guardians/link', [$students, 'linkGuardian']);
        $router->post('/students/guardians/unlink', [$students, 'unlinkGuardian']);
        $router->post('/students/guardians/primary', [$students, 'setPrimaryGuardian']);
        $router->get('/uploads/file', [$uploads, 'show']);
        $router->get('/students/import', [$import, 'show']);
        $router->get('/students/import/example', [$import, 'example']);
        $router->post('/students/import', [$import, 'store']);
        $router->get('/academics', [$academics, 'index']);
        $router->post('/academic-years/active', [$academics, 'selectSession']);
        $router->post('/academics/years', [$academics, 'storeYear']);
        $router->post('/academics/years/update', [$academics, 'updateYear']);
        $router->post('/academics/years/current', [$academics, 'setCurrentYear']);
        $router->post('/academics/classes', [$academics, 'storeClass']);
        $router->post('/academics/sections', [$academics, 'storeSection']);
        $router->get('/academic-groups', [$academics, 'academicGroups']);
        // Use the resource URL for the create form, and keep the explicit
        // /create alias for links rendered by older browser sessions.
        $router->post('/academic-groups', [$academics, 'storeAcademicGroup']);
        $router->post('/academic-groups/create', [$academics, 'storeAcademicGroup']);
        $router->post('/academic-groups/update', [$academics, 'updateAcademicGroup']);
        $router->post('/academic-groups/delete', [$academics, 'deleteAcademicGroup']);

        // Communication
        $this->crud($router, new Crud(Notice::module()), '/notices');
        $this->crud($router, new Crud(Holiday::module()), '/holidays');
        $this->crud($router, new Crud(Event::module()), '/events');
        $this->crud($router, new Crud(Complaint::module()), '/complaints');

        // People and academic
        $teachers = new Crud(Teacher::module());
        $this->crud($router, $teachers, '/teachers');
        $teacherImport = new TeacherImportController();
        $router->get('/teachers/import', [$teacherImport, 'show']);
        $router->get('/teachers/import/example', [$teacherImport, 'example']);
        $router->post('/teachers/import', [$teacherImport, 'store']);
        $router->post('/teachers/delete-selected', [$teachers, 'deleteSelected']);
        $router->get('/teachers/view', [new TeacherProfileController(), 'show']);
        $this->crud($router, new Crud(Designation::module()), '/designations');
        $this->crud($router, new Crud(Guardian::module()), '/guardians');
        $this->crud($router, new Crud(StudentHouse::module()), '/student-houses');
        $this->crud($router, new Crud(Subject::module()), '/subjects');
        $this->crud($router, new Crud(SubjectType::module()), '/subject-types');
        $this->crud($router, new Crud(SchoolClass::module()), '/classes');
        $this->crud($router, new Crud(Shift::module()), '/shifts');
        $this->crud($router, new Crud(Section::module()), '/sections');
        $this->crud($router, new Crud(Department::module()), '/departments');
        $this->crud($router, new Crud(StudyMaterial::module()), '/study-materials');
        $this->crud($router, new Crud(LessonPlan::module()), '/lesson-plans');
        $this->crud($router, new Crud(Branch::module()), '/branches');

        // Attendance
        $studentAttendance = new Crud(Attendance::module());
        $this->crud($router, $studentAttendance, '/student-attendances');
        $router->get('/student-attendances/report', [$register, 'report']);
        // Keep the old path working for saved bookmarks while navigation uses the dedicated student URL.
        $this->crud($router, $studentAttendance, '/attendance');
        $router->get('/attendance-register', [$register, 'index']);
        $router->get('/batch-attendance', [$batchAttendance, 'create']);
        $router->post('/batch-attendance', [$batchAttendance, 'store']);
        $this->crud($router, new Crud(TeacherAttendance::module()), '/teacher-attendances');
        $router->post('/teacher-attendances/register', [(new TeacherAttendanceRegisterController()), 'save']);
        $router->get('/teacher-attendances/report', [(new TeacherAttendanceRegisterController()), 'report']);
        $router->get('/teacher-attendances/history', [(new TeacherAttendanceRegisterController()), 'history']);
        $this->crud($router, new Crud(StaffAttendance::module()), '/staff-attendances');
        $router->post('/staff-attendances/register', [(new StaffAttendanceRegisterController()), 'save']);
        $router->get('/staff-attendances/report', [(new StaffAttendanceRegisterController()), 'report']);
        $router->get('/staff-attendances/history', [(new StaffAttendanceRegisterController()), 'history']);
        $this->crud($router, new Crud(\App\Models\StaffLeaveRequest::module()), '/staff-leave-requests');
        $this->crud($router, new Crud(Staff::module()), '/staff');
        $this->crud($router, new Crud(StaffDesignation::module()), '/staff-designations');
        $this->crud($router, new Crud(LeaveRequest::module()), '/leave-requests');

        // Finance
        $this->crud($router, new Crud(FeeHead::module()), '/fee-heads');
        $this->crud($router, new Crud(FeeStructure::module()), '/fee-structures');
        $this->crud($router, new Crud(FeeCollection::module()), '/fees', false);
        $router->get('/fees/new', [$studentPayments, 'collect']);
        $router->post('/fees/new', [$studentPayments, 'save']);
        $router->get('/fees/collect', [$studentPayments, 'collect']);
        $router->post('/fees/collect', [$studentPayments, 'save']);
        $router->get('/fees/receipts', [$studentPayments, 'history']);
        $router->get('/fees/receipt', [$studentPayments, 'receipt']);
        $router->get('/fees/generate', [$feeGeneration, 'form']);
        $router->post('/fees/generate', [$feeGeneration, 'generate']);

        // Accounts
        $router->get('/accounts', [$accounts, 'dashboard']);
        $this->crud($router, new Crud(Transaction::module()), '/accounts/transactions');
        $this->crud($router, new Crud(FeeDiscount::module()), '/accounts/discounts');
        $this->crud($router, new Crud(FeeCarryForward::module()), '/accounts/carry-forwards');
        $this->crud($router, new Crud(BankReconciliation::module()), '/accounts/reconciliations');

        // Payroll
        $this->crud($router, new Crud(SalaryStructure::module()), '/salary-structures');
        $this->crud($router, new Crud(SalaryPayment::module()), '/salary-payments');

        // Teacher assignments
        $router->get('/allocation-matrix', [$allocation, 'index']);
        $router->post('/allocation-matrix/update', [$allocation, 'update']);
        // Older and cached forms post back to the matrix URL itself.
        $router->post('/allocation-matrix', [$allocation, 'update']);
        $router->post('/allocation-matrix/assign', [$allocation, 'assign']);
        $router->get('/class-teachers', [$classTeachers, 'index']);
        // Accept forms rendered before the explicit /update target was added.
        $router->post('/class-teachers', [$classTeachers, 'update']);
        $router->post('/class-teachers/update', [$classTeachers, 'update']);
        $this->crud($router, new Crud(TeacherSubject::module()), '/teacher-subjects');
        $classRoutines = new Crud(ClassRoutine::module());
        $this->crud($router, $classRoutines, '/class-routines');
        $router->post('/class-routines/delete-selected', [$classRoutines, 'deleteSelected']);
        $router->get('/timetable', [$timetable, 'index']);

        // Facilities
        $this->crud($router, new Crud(Book::module()), '/books');
        $this->crud($router, new Crud(BookIssue::module()), '/book-issues');
        $this->crud($router, new Crud(TransportRoute::module()), '/transport-routes');
        $this->crud($router, new Crud(TransportStop::module()), '/transport-stops');
        $this->crud($router, new Crud(StudentTransport::module()), '/student-transport');
        $this->crud($router, new Crud(HostelRoom::module()), '/hostel-rooms');
        $this->crud($router, new Crud(HostelAllocation::module()), '/hostel-allocations');
        $this->crud($router, new Crud(InventoryCategory::module()), '/inventory/categories');
        $this->crud($router, new Crud(InventoryItem::module()), '/inventory');

        // Exams and results
        $this->crud($router, new Crud(Exam::module()), '/exams');
        $this->crud($router, new Crud(ExamSchedule::module()), '/exam-schedules');
        $router->get('/reports', [$results, 'reports']);
        $router->get('/reports/form', [$results, 'reportForm']);
        $router->post('/reports/save', [$results, 'reportSave']);
        $router->get('/reports/config', [$results, 'configForm']);
        $router->post('/reports/config/save', [$results, 'configSave']);
        $router->post('/reports/config/delete', [$results, 'configDelete']);
        $router->get('/fail-lists', [$results, 'failLists']);
        $router->get('/section-results', [$results, 'sectionResults']);
        $router->get('/tabulation-sheets', [$results, 'tabulationSheets']);
        $router->get('/merit-lists', [$results, 'meritLists']);
        $router->get('/admit-cards', [$results, 'admitCards']);
        $router->get('/admit-cards/print', [$results, 'printAdmitCard']);
        $router->get('/admit-cards/bulk-print', [$results, 'bulkPrintAdmitCards']);
        $this->crud($router, new Crud(ExamSuggestion::module()), '/exam-suggestions');
        $this->crud($router, new Crud(ExamAttendance::module()), '/exam-attendances');
        $router->get('/id-cards', [$idCards, 'index']);
        $router->get('/teacher-id-cards', [$idCards, 'teachers']);
        $router->get('/staff-id-cards', [$idCards, 'staff']);
        $router->post('/id-cards/template', [$idCards, 'saveTemplate']);
        $router->get('/id-cards/custom-layout', [$idCards, 'customLayout']);
        $router->post('/id-cards/custom-layout', [$idCards, 'saveCustomLayout']);
        $router->get('/marks', [$bulkMarks, 'index']);
        $router->post('/marks/save', [$bulkMarks, 'store']);
        $router->get('/marks/sheet', [$bulkMarks, 'sheet']);
        $router->get('/seating-chart', [$seating, 'index']);
        $router->post('/seating-chart/generate', [$seating, 'generate']);
        $router->post('/seating-chart/clear', [$seating, 'clear']);
        $this->crud($router, new Crud(Certificate::module()), '/certificates');
        $this->crud($router, new Crud(OnlineExam::module()), '/online-exams');
        $router->get('/online-exams/questions', [$onlineExams, 'questions']);
        $router->post('/online-exams/questions/store', [$onlineExams, 'storeQuestion']);
        $router->post('/online-exams/questions/delete', [$onlineExams, 'deleteQuestion']);
        $router->get('/online-exams/results', [$onlineExams, 'results']);

        // Settings
        $router->get('/settings/hikvision', [(new HikvisionController()), 'index']);
        $router->post('/settings/hikvision/sync', [(new HikvisionController()), 'sync']);
        $router->post('/settings/hikvision/save', [(new HikvisionController()), 'save']);
        $router->post('/settings/hikvision/test', [(new HikvisionController()), 'test']);
        $router->post('/settings/hikvision/link', [(new HikvisionController()), 'link']);
        $router->post('/settings/hikvision/unlink', [(new HikvisionController()), 'unlink']);
        $router->post('/api/hikvision/events', [(new HikvisionAgentController()), 'ingest']);
        $router->get('/settings/identity', [$schoolSettings, 'identity']);
        $router->post('/settings/identity', [$schoolSettings, 'updateIdentity']);
        $router->get('/settings/display', [$schoolSettings, 'display']);
        $router->post('/settings/display', [$schoolSettings, 'updateDisplay']);
        $router->post('/settings/display/restore-color', [$schoolSettings, 'restoreDisplayColor']);
        $router->get('/settings/school', [$schoolSettings, 'index']);
        $router->get('/media-library', [$mediaLibrary, 'index']);
        $router->get('/media-library/picker', [$mediaLibrary, 'picker']);
        $router->post('/media-library/upload', [$mediaLibrary, 'upload']);
        $router->post('/media-library/delete', [$mediaLibrary, 'delete']);
        $router->post('/media-library/delete-selected', [$mediaLibrary, 'deleteSelected']);
        $router->post('/media-library/picker/delete-images', [$mediaLibrary, 'deletePickerImages']);
        $router->get('/audit-logs', [$auditLogs, 'index']);
        $router->post('/branches/active', [$branchContext, 'switch']);
        $router->get('/branches/transfer', [$branchTransfer, 'show']);
        $router->post('/branches/transfer', [$branchTransfer, 'move']);
        $router->post('/settings/school', [$schoolSettings, 'update']);
        $router->get('/permissions', [$permissions, 'index']);
        $router->post('/permissions', [$permissions, 'update']);
        $this->crud($router, new Crud(SmsSetting::module()), '/sms-settings');
        $router->get('/sms-center', [$sms, 'index']);
        $router->get('/sms-center/recipients', [$sms, 'previewRecipients']);
        // Accept forms rendered by older browser tabs that submit to the
        // current SMS Center URL instead of their explicit action URL.
        $router->post('/sms-center', [$sms, 'submitFromCenter']);
        $router->post('/sms-center/send', [$sms, 'send']);
        $router->post('/sms-center/test', [$sms, 'test']);
        $this->crud($router, new Crud(PaymentGateway::module()), '/payment-gateways');

        // User accounts, and the person record each one is linked to.
        $router->get('/users', [$users, 'index']);
        $router->get('/users/new', [$users, 'create']);
        $router->post('/users', [$users, 'store']);
        $router->get('/users/edit', [$users, 'edit']);
        $router->post('/users/update', [$users, 'update']);
        $router->post('/users/delete', [$users, 'destroy']);

        try {
            $router->dispatch(new Request());
        } catch (\Throwable $error) {
            http_response_code(500);
            error_log((string) $error);
            ErrorLog::write($error);
            View::render('errors/500', ['title' => 'Application error', 'message' => 'The request could not be completed. Check the database configuration and try again.']);
        }
    }

    /**
     * Register the six routes a standard list and form module needs.
     */
    private function crud(Router $router, Crud $controller, string $route, bool $allowCreate = true): void
    {
        $router->get($route, [$controller, 'index']);
        if ($allowCreate) {
            $router->get($route . '/new', [$controller, 'create']);
            $router->post($route, [$controller, 'store']);
            // Accept submissions to the form URL as well. Some browsers or
            // previously rendered form markup can retain the current URL as the
            // submit target; without these aliases that POST falls through to 404.
            $router->post($route . '/new', [$controller, 'store']);
        }
        $router->get($route . '/edit', [$controller, 'edit']);
        $router->post($route . '/update', [$controller, 'update']);
        $router->post($route . '/edit', [$controller, 'update']);
        $router->post($route . '/delete', [$controller, 'destroy']);
    }
}
