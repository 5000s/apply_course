<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use App\Http\Controllers\AdminMemberController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\SheltersController;
use App\Http\Controllers\ApplyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseApplyController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseLimitController;
use App\Http\Controllers\GoogleSheetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EmailTestController;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CronController;


Auth::routes();

// token ปัจจุบันของ session สำหรับหน้าที่เปิดค้างไว้นาน (public/js/csrf-refresh.js)
Route::get('/csrf-token', [PagesController::class, 'csrfToken'])->name('csrf.token');

Route::get('/', [PagesController::class, 'index'])->name('pages.index');

Route::get('/login', [AuthController::class, 'index'])->name('pages.login');

Route::get('/preregister', [AuthController::class, 'preregister'])->name('preregister');

Route::get('/request-access', [AuthController::class, 'formPreregister'])->name('request-access');

Route::post('/check-email', [AuthController::class, 'checkEmail'])->name('check-email');
Route::get('/check-email/result', [AuthController::class, 'checkEmailResult'])->name('check-email.result');
Route::post('/request-password-reset', [AuthController::class, 'requestPasswordReset'])->name('request-password-reset');
Route::get('/new-password-sent', [AuthController::class, 'newPasswordSent'])->name('new-password-sent');

Route::post('/post-login', [AuthController::class, 'login'])->name('pages.postlogin');

// เข้าสู่ระบบด้วย Google / LINE (ผู้ให้บริการที่ไม่ได้ตั้งค่าใน .env จะได้ 404)
Route::middleware('guest')->group(function () {
    Route::get('/auth/{provider}/redirect', [\App\Http\Controllers\SocialAuthController::class, 'redirect'])
        ->where('provider', 'google|line')->name('auth.social.redirect');
    Route::get('/auth/{provider}/callback', [\App\Http\Controllers\SocialAuthController::class, 'callback'])
        ->where('provider', 'google|line')->middleware('throttle:20,1')->name('auth.social.callback');
    // ไม่พบบัญชี: ถามว่าเป็นศิษย์ใหม่หรือศิษย์เก่า
    Route::get('/auth/choose', [\App\Http\Controllers\SocialAuthController::class, 'choose'])->name('auth.social.choose');
    Route::get('/auth/existing', [\App\Http\Controllers\SocialAuthController::class, 'existingStudent'])->name('auth.social.existing');
    Route::get('/auth/new', [\App\Http\Controllers\SocialAuthController::class, 'newStudentForm'])->name('auth.social.new');
    Route::post('/auth/new/google', [\App\Http\Controllers\SocialAuthController::class, 'newStudentGoogle'])->middleware('throttle:5,1')->name('auth.social.new.google');
    Route::post('/auth/new/line', [\App\Http\Controllers\SocialAuthController::class, 'newStudentLine'])->middleware('throttle:5,1')->name('auth.social.new.line');
    Route::get('/auth/link', [\App\Http\Controllers\SocialAuthController::class, 'linkForm'])->name('auth.social.link.form');
    Route::post('/auth/link', [\App\Http\Controllers\SocialAuthController::class, 'sendLink'])->middleware('throttle:5,1')->name('auth.social.link.send');
});
Route::get('/auth/signup/{token}', [\App\Http\Controllers\SocialAuthController::class, 'signupConfirmForm'])->name('auth.social.signup.confirm');
Route::post('/auth/signup/confirm', [\App\Http\Controllers\SocialAuthController::class, 'signupConfirm'])->middleware('throttle:10,1')->name('auth.social.signup.confirm.save');
// ลิงก์เข้าสู่ระบบทางอีเมล (ใช้ได้ครั้งเดียว) | หน้าเข้าสู่ระบบด้วยรหัสผ่านสำหรับแอดมิน/editor
Route::get('/auth/email/{token}', [\App\Http\Controllers\SocialAuthController::class, 'emailConfirmForm'])->name('auth.email.confirm');
Route::post('/auth/email/confirm', [\App\Http\Controllers\SocialAuthController::class, 'emailConfirm'])->middleware('throttle:10,1')->name('auth.email.confirm.save');
Route::get('/staff/login', [\App\Http\Controllers\Auth\LoginController::class, 'showStaffLoginForm'])->middleware('guest')->name('staff.login');
Route::get('/auth/link/{token}', [\App\Http\Controllers\SocialAuthController::class, 'confirmForm'])->name('auth.social.link.confirm');
Route::post('/auth/link/confirm', [\App\Http\Controllers\SocialAuthController::class, 'confirm'])->middleware('throttle:10,1')->name('auth.social.link.confirm.save');

Route::get('/updatePhone', [AuthController::class, 'updatePhone']);

Route::get('/about', [PagesController::class, 'about'])->name('pages.about');


//student
Route::get('/course/list', [ApplyController::class, 'showCourseForStudent'])->name('showCourseForStudent');


// Course

Route::get('/course/{location}/detail', [CourseController::class, 'locationCourse']);
Route::get('/course/{course}/register', [CourseController::class, 'courseRegister']);
Route::post('/member/search', [CourseController::class, 'memberSearch']);
Route::post('/course/apply', [CourseController::class, 'courseApply']);
Route::post('/course/confirm', [CourseController::class, 'courseConfirm']);
Route::post('/course/apply/finish', [CourseController::class, 'courseApplyFinish']);

Route::get('userform/{time}/{member_id}/{filename}', [CourseController::class, 'getApplication']);
Route::get('profile/course', [CourseController::class, 'userCourse']);

#### MEMBER ADMIN

Route::get('/calendar/{location_id}/{lang}/{index}/{year}', [CalendarController::class, 'getCalendar'])->name('calendar.get');

Route::prefix('admin')->middleware('auth', 'admin')->group(function () {

    // Route for upload image calendar /calendar/upload-image
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/calendar/{location_id}', [CalendarController::class, 'locationCalendar'])->name('calendar.location');
    Route::post('/calendar/upload-image/{location_id}', [CalendarController::class, 'uploadImage'])->name('calendar.upload-image');
    Route::post('/calendar/delete-image/{location_id}', [CalendarController::class, 'deleteImage'])->name('calendar.delete-image');


    Route::get('courses', [CourseController::class, 'courseList'])->name("admin.courses");
    Route::get('courses/create', [CourseController::class, 'courseCreate'])->name("admin.courses.create");
    Route::get('courses/edit/{course_id}', [CourseController::class, 'courseEdit'])->name("admin.courses.edit");
    Route::post('courses/save', [CourseController::class, 'courseSave'])->name("admin.courses.save");

    Route::put('courses/update/{course_id}', [CourseController::class, 'courseUpdate'])->name("admin.courses.update");
    Route::delete('courses/delete/{course_id}', [CourseController::class, 'courseDelete'])->name("admin.courses.delete");

    Route::get('courses/applylist/{course_id}', [CourseController::class, 'courseApplyList'])->name("admin.courseList");
    Route::get('courses/applylist/{course_id}/download', [CourseController::class, 'courseApplyListDownload'])->name('admin.applylist.download');
    Route::get('courses/applylist/{course_id}/pdf', [CourseController::class, 'courseApplyListPdfDownload'])->name('admin.applylist.totalform.pdf');
    Route::get('courses/applylist/{course_id}/zip', [CourseController::class, 'courseApplyListZipDownload'])->name('admin.applylist.totalform.zip');


    Route::get('courses/applylist/{course_id}/{apply_id}/form', [CourseController::class, 'viewForm'])->name("admin.courseApplyForm");

    Route::post('courses/add-member', [CourseController::class, 'adminAddExistingMember'])->name('admin.courses.addExistingMember');

    Route::get('courses/applylist/{course_id}/{apply_id}/update/{status}', [CourseController::class, 'updateApplyStatus'])->name("admin.courseApplyStatus");
    Route::post('courses/applylist/{apply_id}/update-join-date', [CourseController::class, 'updateJoinDate'])->name("admin.courseApplyJoinDate");


    Route::get('member/ajax', [AdminMemberController::class, 'getMembersAjax'])->name("admin.members.ajax");
    Route::get('member', [AdminMemberController::class, 'profile'])->name("admin.members");
    Route::get('member/senior', [AdminMemberController::class, 'senior'])->name("admin.members.senior");
    Route::get('member/senior/{id}/edit', [AdminMemberController::class, 'editSenior'])->name("admin.members.senior.edit");
    Route::put('member/senior/{id}', [AdminMemberController::class, 'updateSenior'])->name("admin.members.senior.update");
    Route::get('member/type', [AdminMemberController::class, 'getMemberType'])->name("admin.membersType");
    Route::get('member/course', [AdminMemberController::class, 'adminMemberCourse']);
    Route::post('member/soft-delete/{id}', [AdminMemberController::class, 'softDelete'])->name("admin.members.soft_delete");
    Route::post('member/restore/{id}', [AdminMemberController::class, 'restoreMember'])->name("admin.members.restore");
    Route::get('report-cases', [AdminMemberController::class, 'reportCases'])->name('admin.members.report_cases');
    Route::post('report-cases/toggle', [AdminMemberController::class, 'toggleReportCaseSolve'])->name('admin.members.report_cases.toggle');


    Route::get('gap/course/{course_id}', [CourseController::class, 'calculateGap']);

    Route::post('/apply/{apply_id}/remark', [ApplyController::class, 'updateRemark'])
        ->name('admin.apply.remark');
    Route::post('/apply/{apply_id}/shelter', [ApplyController::class, 'updateShelter'])
        ->name('admin.apply.shelter');
    Route::post('/apply/{apply_id}/van', [ApplyController::class, 'updateVan'])
        ->name('admin.apply.van');



    // IMPORT GOOGLE SHEET

    Route::get('/sheet', [GoogleSheetController::class, 'showSheetButtons'])->name('admin.import.sheet.buttons');
    Route::get('/sheet/{index}', [GoogleSheetController::class, 'importSheetByIndex'])->name('admin.import.sheet.direct');
    Route::get('/sheet/member/{locationId}', [GoogleSheetController::class, 'showUnsyncedApplications'])->name('admin.applications.sync');
    Route::post('/sheet/member/{locationId}/sync', [GoogleSheetController::class, 'syncToMembers'])->name('admin.applications.sync.store');


    ##### LOGIN DO BY SRA
    Route::get('login', [UserController::class, 'login'])->name("adminLogin");
    Route::post('login', [UserController::class, 'login']);
    Route::get('logout', [UserController::class, 'logout']);



    Route::resource('teams', TeamController::class);

    Route::get('shelters/auto-set-member', [SheltersController::class, 'autoSetMemberID'])->name('shelters.autoSetMemberID');
    Route::resource('shelters', SheltersController::class)->except(['show']);

    // ตั้งค่าจำนวนรับ (course_limit) ต่อ ประเภทคอร์ส x สถานที่
    Route::get('course-limits', [CourseLimitController::class, 'index'])->name('admin.courseLimits');
    Route::post('course-limits', [CourseLimitController::class, 'save'])->name('admin.courseLimits.save');

    // จัดการผู้ใช้ระบบ (เฉพาะ superadmin): กำหนด role / สิทธิ์ admin, editor / เพิ่มผู้ใช้ / ตั้งรหัสผ่านใหม่
    Route::middleware('superadmin')->prefix('users')->name('admin.users.')->group(function () {
        Route::get('/', [AdminUserController::class, 'index'])->name('index');
        Route::get('create', [AdminUserController::class, 'create'])->name('create');
        Route::get('member-search', [AdminUserController::class, 'memberSearch'])->name('memberSearch');
        Route::post('/', [AdminUserController::class, 'store'])->name('store');
        Route::get('{user}/edit', [AdminUserController::class, 'edit'])->name('edit');
        Route::put('{user}', [AdminUserController::class, 'update'])->name('update');
        Route::put('{user}/password', [AdminUserController::class, 'resetPassword'])->name('password');
    });

    // Team-Member CRUD (all in TeamController)
    Route::prefix('teams/{team}')->name('teammembers.')->group(function () {
        // List members
        Route::get('members', [TeamController::class, 'indexMember'])
            ->name('index');
        // Show “add member” form
        Route::get('members/create', [TeamController::class, 'createMember'])
            ->name('create');
        // Handle add
        Route::post('members', [TeamController::class, 'addMember'])
            ->name('store');
        // Show “edit member” form
        Route::get('members/{member}/edit', [TeamController::class, 'editMemberForm'])
            ->name('edit');
        // Handle edit
        Route::put('members/{member}', [TeamController::class, 'editMember'])
            ->name('update');
        // Handle delete
        Route::delete('members/{member}/delete', [TeamController::class, 'deleteMember'])
            ->name('destroy');
    });



    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
    Route::get('/dashboard/course-types', [DashboardController::class, 'typesByLocation'])
        ->name('dashboard.course-types');

    // Admin Cron Routes
    Route::get('/cron/setCourseData', [CourseController::class, 'setCourseData'])->name('admin.cron.setCourseData');
    Route::get('/cron/checkAndCancelPastApplications', [CronController::class, 'checkAndCancelPastApplications'])->name('admin.cron.checkAndCancelPastApplications');
    Route::get('/cron/closeCourseAuto', [CronController::class, 'closeCourseAuto'])->name('admin.cron.closeCourseAuto');
    Route::get('/cron/applyCutoff', [CronController::class, 'applyCutoff'])->name('admin.cron.applyCutoff');
    Route::get('/cron/newStudentReport', [CronController::class, 'newStudentReport'])->name('admin.cron.newStudentReport');
    Route::get('/cron/updateMemberStatus', [CronController::class, 'updateMemberStatus'])->name('admin.cron.updateMemberStatus');
    Route::get('/cron/smsCourseReminder', [SmsController::class, 'remindUpcomingCourses'])->name('admin.cron.smsCourseReminder');
    Route::get('/cron/smsNewApplyNotify', [SmsController::class, 'notifyAdminNewApplies'])->name('admin.cron.smsNewApplyNotify');
});





Auth::routes(['verify' => true]);


Route::middleware(['verified'])->group(function () {

    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/profile', [HomeController::class, 'profile'])->name('profile');

    // Route to show form for creating a new member
    Route::get('/member/create', [MemberController::class, 'create'])->name('member.create');

    // Route to store a new member
    Route::post('/member', [MemberController::class, 'store'])->name('member.store');
    Route::post('/memberadmin', [MemberController::class, 'storeAdmin'])->name('member.store.admin');

    // Route to show form for editing an existing member
    Route::get('/member/{member}/edit', [MemberController::class, 'edit'])->name('member.edit');

    // Route to update an existing member
    Route::put('/member/update', [MemberController::class, 'update'])->name('member.update');
    Route::put('/member/updateadmin', [MemberController::class, 'updateAdmin'])->name('member.update.admin');

    Route::get('apply/{member_id}/courses', [ApplyController::class, 'index'])->name('courses.index');

    Route::get('apply/{member_id}/courses/history', [ApplyController::class, 'memberApplyHistory'])->name('courses.history');


    Route::get('apply/{member_id}/courses/{course_id}', [ApplyController::class, 'show'])->name('courses.show');
    Route::post('apply/{member_id}/courses', [ApplyController::class, 'save'])->name('courses.save');
    Route::post('apply/{member_id}/courses/{apply}', [ApplyController::class, 'update'])->name('courses.update');

    Route::post('apply/{member_id}/courses/{apply}/cancel', [ApplyController::class, 'cancel'])->name('courses.cancel');

    Route::get('apply/{member_id}/courses/{apply_id}/cancelbyuser', [ApplyController::class, 'cancelByUser'])->name('courses.cancelbyuser');


    Route::get('apply/{member_id}/courses/edit/{course_id}', [ApplyController::class, 'edit'])->name('courses.edit');
});



Route::get('/admin/members/similar', [GoogleSheetController::class, 'similar'])
    ->name('admin.members.similar');

Route::post('/admin/applications/{application}/link-member', [GoogleSheetController::class, 'linkMember'])
    ->name('admin.applications.linkMember');




Route::get('lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'th'])) {
        Session::put('locale', $locale);
        App::setLocale($locale);
    }
    return redirect()->back();
})->name('lang.switch');





// Route::get('/setCourseData', [CourseController::class, 'setCourseData'])->name('admin.course.sync');
// Route::get('/setCoursePastApply', [CronController::class, 'checkAndCancelPastApplications'])->name('admin.course.past.sync');



Route::get('/sms/send', [SmsController::class, 'form'])->name('sms.form');
Route::post('/sms/send', [SmsController::class, 'send'])->name('sms.send');






Route::middleware(['allow.iframe'])->group(function () {

    Route::get('/apply/table/{type}/{lang}', [CourseApplyController::class, 'courseTableWordpress'])->name('course.table');

    Route::get('/apply/direct', [CourseApplyController::class, 'directApply'])->name('apply.direct');
    // Route::post('/apply/direct/request-otp', [CourseApplyController::class, 'directRequestOtp'])->name('apply.direct.requestOtp');

    // จำกัด 10 ครั้ง/นาที/IP กันการกดซ้ำหรือบอทสร้างสมาชิกชั่วคราวจำนวนมาก
    Route::post('/apply/direct/apply', [CourseApplyController::class, 'applyCourse'])->middleware('throttle:10,1')->name('apply.direct.apply');
    Route::PUT('/apply/direct/confirm/{course_id}/{member_id}', [CourseApplyController::class, 'directConfirm'])->name('apply.form.confirm');
    Route::post('/apply/direct/cancel/{course_id}/{member_id}', [CourseApplyController::class, 'directCancel'])->name('apply.direct.cancel');
});

Route::get('/search/member', [CourseApplyController::class, 'searchMember'])->name('search.member');


Route::post('/search/member/report', [CourseApplyController::class, 'reportMemberNotFound'])->name('report.member');

Route::get('/cron/cancel-past-applications', [CronController::class, 'checkAndCancelPastApplications']);



Route::prefix('email')->group(function () {
    Route::get('/test1', [EmailTestController::class, 'sendTestEmail']);
    Route::get('/test2', [EmailTestController::class, 'testEmail'])->name('testEmail');
});
