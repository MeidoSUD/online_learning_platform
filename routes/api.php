<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\AvailabilityController;
use App\Http\Controllers\API\GroupClassAvailabilityController;
use App\Http\Controllers\API\GroupClassController;
use App\Http\Controllers\API\CourseController;
use App\Http\Controllers\API\LessonController;
use App\Http\Controllers\API\BookingController;
use App\Http\Controllers\API\ReviewController;
use App\Http\Controllers\API\ServicesController;
use App\Http\Controllers\API\EducationLevelController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\ProfileCompleteController;
use App\Http\Controllers\API\TeacherApplicationController;
use App\Http\Controllers\API\TeacherController;
use App\Http\Controllers\API\PaymentMethodController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\SessionsController;
use App\Http\Controllers\API\AiAssistantController;
use App\Http\Controllers\API\LanguageStudyController;
use App\Http\Controllers\API\LanguageController;
use App\Http\Controllers\API\AbilityController;
use App\Http\Controllers\API\GeneralServiceController;
use App\Http\Controllers\FCMTokenController;
use App\Http\Controllers\API\Admin\DashboardController;
use App\Http\Controllers\API\Admin\UsersController;
use App\Http\Controllers\API\Admin\PayoutAdminController;
use App\Http\Controllers\API\Admin\SystemController;
use App\Http\Controllers\API\Admin\ServiceAdminController;
use App\Http\Controllers\API\Admin\GalleryController;
use App\Http\Controllers\API\Admin\DisputeAdminController;
use App\Http\Controllers\API\Admin\BookingAdminController;
use App\Http\Controllers\API\Admin\PaymentAdminController;
use App\Http\Controllers\API\Admin\ClassesAdminController;
use App\Http\Controllers\API\Admin\SubjectAdminController;
use App\Http\Controllers\API\TakafulRequestController;
use App\Http\Controllers\API\Admin\EducationLevelAdminController;
use App\Http\Controllers\API\Admin\CourseAdminController;
use App\Http\Controllers\API\Admin\SupportTicketController;
use App\Http\Controllers\API\Admin\SettingController;
use App\Http\Controllers\API\Admin\RevenuePercentageController;
use App\Http\Controllers\API\Admin\OrderAdminController;
use App\Http\Controllers\API\Admin\ConsultationAdminController;
use App\Http\Controllers\API\Admin\TermsConditionsAdminController;
use App\Http\Controllers\API\Admin\SystemLogController;
use App\Http\Controllers\API\Admin\ActivityRecordController;
use App\Http\Controllers\API\Admin\MarketingNotificationController;
use App\Http\Controllers\API\Admin\MarketingAnnouncementAdminController;
use App\Http\Controllers\API\MarketingAnnouncementController;
use App\Http\Controllers\API\Admin\SystemReportController;


use App\Http\Controllers\API\Admin\InstructionAdminController;
use App\Http\Controllers\API\Admin\InstituteController;
// Agora token route for sessions

use App\Http\Controllers\API\AppVersionController;
use App\Http\Controllers\API\AppConfigController;
use App\Http\Controllers\API\AdsController;
use App\Http\Controllers\API\Admin\AdsAdminController;
use App\Http\Controllers\API\Admin\SessionsAdminController;
use App\Http\Controllers\API\StudentPackageController;
use App\Http\Controllers\API\Admin\PackageAdminController;
use App\Http\Controllers\API\Admin\AdminCertificateController;
use App\Http\Controllers\API\FeaturedTeacherBannerController;
use App\Http\Controllers\API\Admin\TeacherMarketingPlanAdminController;
use App\Http\Controllers\API\Iap\IapController;
use App\Http\Controllers\API\Iap\IapWebhookController;
use App\Http\Controllers\API\CoinWalletController;
use App\Http\Controllers\API\Admin\IapAdminController;
/*  
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::get('/getteachers', [UsersController::class, 'teachers']);
Route::get('/users', [UsersController::class, 'index']);
Route::get('/dashboard', [DashboardController::class, 'dashboard']); // Comprehensive admin dashboard
Route::get('settings', [SettingController::class, 'index']);
Route::get('settings/{group}', [SettingController::class, 'byGroup']);
// App Configuration Routes (for mobile apps)
Route::get('app-config', [AppConfigController::class, 'getConfig']);
Route::get('app-settings', [AppConfigController::class, 'getAppSettings']);
Route::get('withdrawal-methods', [\App\Http\Controllers\API\WithdrawalMethodController::class, 'index']);
// Notification route
Route::post('/send-notification', [FCMTokenController::class, 'sendToToken']);
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/save-fcm-token', [FCMTokenController::class, 'save']);
    Route::get('/notifications', [FCMTokenController::class, 'getNotifications']);
    Route::post('/notifications/{id}/mark-as-read', [FCMTokenController::class, 'markAsRead']);
    Route::post('/notifications/mark-all-as-read', [FCMTokenController::class, 'markAllAsRead']);
    Route::delete('/notifications/{id}/delete', [FCMTokenController::class, 'deleteNotification']);
    Route::post('/notifications/send', [NotificationController::class, 'sendToToken']);
    // Delete attachment (file + DB record)
    Route::delete('/attachments/{id}', [UserController::class, 'deleteAttachment']);

    // Session Reviews (Accessible by both student and teacher)
    Route::get('/sessions/{session_id}/review', [ReviewController::class, 'getSessionReview']);
    Route::get('/my-session-reviews', [ReviewController::class, 'mySessionReviews']);

    // Teacher Reviews
    Route::get('/teachers/{teacher_id}/reviews', [ReviewController::class, 'index']);
    Route::post('/teachers/{teacher_id}/reviews', [ReviewController::class, 'storeTeacherReview']);

    // AI Educational Assistant
    Route::post('/ai/assistant', [AiAssistantController::class, 'send']);
    Route::get('/ai/assistant/history', [AiAssistantController::class, 'history']);
    Route::delete('/ai/assistant', [AiAssistantController::class, 'clear']);

    Route::get('/user/cards', [\App\Http\Controllers\API\CardController::class, 'index']);
    Route::post('/user/cards', [\App\Http\Controllers\API\CardController::class, 'store']);
    Route::put('/user/cards/{id}', [\App\Http\Controllers\API\CardController::class, 'update']);
    Route::post('/user/cards/{id}/default', [\App\Http\Controllers\API\CardController::class, 'setDefault']);
    Route::delete('/user/cards/{id}', [\App\Http\Controllers\API\CardController::class, 'destroy']);

    // Service visibility preferences (student home customization)
    Route::get('/user/service-preferences', [ServicesController::class, 'getServicePreferences']);
    Route::post('/user/service-preferences', [ServicesController::class, 'updateServicePreferences']);
});
Route::get('/common-subjects', [ServicesController::class, 'getAllSubjects']);
// General services (public)
Route::get('/general-services', [GeneralServiceController::class, 'index']);
Route::get('/general-services/{id}/teachers', [GeneralServiceController::class, 'teachers']);
Route::get('/teachers/{id}/general-services', [GeneralServiceController::class, 'teacherOffers']);
// main screen APIs
Route::get('/services', [ServicesController::class, 'listServices']);
Route::get('/services/specialization', [ServicesController::class, 'listServicesSpecialization']);
Route::get('/services/search', [ServicesController::class, 'searchServices']);
Route::get('/subjects/{id}', [ServicesController::class, 'listSubjects']);
Route::get('/subjects/{id}', [ServicesController::class, 'subjectDetails']);
Route::get('categories', [CourseController::class, 'listCategories']);
Route::get('courses', [CourseController::class, 'index']); // browse/search
Route::get('courses/{id}', [CourseController::class, 'show']); // course details
Route::get('courses/{id}/groups', [CourseController::class, 'getCourseGroups']); // get available groups
Route::get('language-study', [LanguageStudyController::class, 'index']);
Route::get('language-study/teachers', [LanguageStudyController::class, 'getAllTeachersWithLanguages']); // Get all teachers with languages
Route::get('language-study/teacher/{teacherId}', [LanguageStudyController::class, 'getTeacherLanguages']); // Get specific teacher languages
Route::get('language-study/teachers/filter', [LanguageStudyController::class, 'filterTeachersByLanguage']); // Filter teachers by language
Route::get('abilities', [AbilityController::class, 'index']);
Route::get('/teachers', [UserController::class, 'listTeachers']);
Route::get('/teachers/{id}', [UserController::class, 'teacherDetails']);
Route::get('/teachers/{id}/group-availability', [GroupClassAvailabilityController::class, 'getTeacherGroupSlots']);
Route::get('/teachers/{id}/group-classes', [GroupClassController::class, 'getTeacherGroupClasses']);
Route::get('/teachers/{id}/students', [BookingController::class, 'getTeacherStudentsPublic']);
Route::get('/students/{id}/teachers', [BookingController::class, 'getStudentTeachersPublic']);
Route::get('/education-levels', [EducationLevelController::class, 'levelsWithClassesAndSubjects']);
Route::get('/classes/{education_level_id}', [EducationLevelController::class, 'classes']);
Route::get('subjectsClasses/{class_id}', [EducationLevelController::class, 'getSubjectsByClass']);
// Public: list all available packages
Route::get('/packages', [StudentPackageController::class, 'index']);
// Terms and Conditions privacy policy
Route::get('/teacher-contract', [TermsConditionsAdminController::class, 'teacherContract']);
Route::get('teacher-terms' , [TermsConditionsAdminController::class, 'teacherTerms']);
Route::get('/teacher-policy', [TermsConditionsAdminController::class, 'teachersPrivacyPolicy']);
Route::get('/student-policy', [TermsConditionsAdminController::class, 'studentsPrivacyPolicy']);

// ========================================================================
// PAYMENT ENDPOINTS - PCI-DSS Compliant (Copy & Pay)
// ========================================================================
// These endpoints use HyperPay Copy & Pay widget (hosted payment form)
// Backend NEVER receives card details - only payment status and tokens
// ========================================================================


// DEPRECATED ENDPOINTS - Do not use
// Route::post('payments/direct', [PaymentController::class, 'directPayment']); // ❌ REMOVED - Backend no longer processes cards
// Route::get('payments/result', [PaymentController::class, 'paymentResult']); // ❌ REMOVED

// Public callback endpoint for payment gateways (HyperPay will redirect here after OTP/3DS)
// This must be public (no auth middleware) because the gateway won't include an auth token.
Route::get('payments/callback', [BookingController::class, 'paymentCallback'])->name('api.payment.callback');
Route::get('payment-methods', [PaymentMethodController::class, 'index']);
Route::get('banks', [PaymentMethodController::class, 'banks']);

// ======================
// App Config & Version Management (Public - no auth required)
// ======================
Route::get('config', [AppVersionController::class, 'getConfig']);

Route::get('instructions', [\App\Http\Controllers\InstructionController::class, 'index']);

// ======================
// Ads Panel (Public - accessible to all, role-based filtering)
// ======================
Route::get('ads', [AdsController::class, 'getAds']); // Get active ads based on user role
Route::get('ads/{id}', [AdsController::class, 'getAdById']); // Get single ad

// ======================
// Marketing Popups & Announcements (Public / Authenticated - for Flutter App & Web)
// ======================
Route::get('marketing-announcements/active', [MarketingAnnouncementController::class, 'getActive']);
Route::post('marketing-announcements/{id}/click', [MarketingAnnouncementController::class, 'trackClick']);
Route::post('marketing-announcements/{id}/view', [MarketingAnnouncementController::class, 'trackView']);

// ======================
// Featured Teacher Marketing Banners (Public - for Student & Guest Homepages)
// ======================
Route::get('featured-teachers/banners', [FeaturedTeacherBannerController::class, 'getBanners']);
Route::post('featured-teachers/{subscriptionId}/click', [FeaturedTeacherBannerController::class, 'recordClick']);
// ======================
// Authentication & User Management
// ======================
Route::prefix('auth')->group(function () {
    Route::middleware('auth:sanctum')->get('user/details', [AuthController::class, 'getUserDetails']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']); // Unified register - routes to teacher or student
    Route::post('register-teacher', [AuthController::class, 'registerTeacher']); // Explicit teacher registration
    Route::post('register-teacher-web', [AuthController::class, 'registerTeacherWeb']); // Web-only teacher registration
    Route::post('register-student', [AuthController::class, 'registerStudent']); // Explicit student registration
    Route::post('verify', [AuthController::class, 'verifyCode']);
    // NEW: OTP passwordless login (additive — existing routes untouched)
    Route::post('login-otp/request', [AuthController::class, 'requestLoginOtp']);
    Route::post('login-otp/verify', [AuthController::class, 'verifyLoginOtp']);
    // Embedded Social Sign-Up & Sign-In (Google & Apple ID)
    Route::post('social-login', [AuthController::class, 'socialLogin']);
    Route::post('social/google', [AuthController::class, 'socialLoginGoogle']);
    Route::post('social/apple', [AuthController::class, 'socialLoginApple']);
    Route::post('resend-code', [AuthController::class, 'resendCode']);
    Route::post('verify-reset-code', [AuthController::class, 'verifyResetCode']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('confirm-password', [AuthController::class, 'confirmResetPassword']);
    Route::post('change-password', [AuthController::class, 'updatePassword'])->middleware('auth:sanctum');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::post('delete-account', [AuthController::class, 'deleteAccount'])->middleware('auth:sanctum');
    Route::get('profile', [AuthController::class, 'profile'])->middleware('auth:sanctum');
});
// ======================
// NELC xAPI Debug
// ======================
Route::prefix('nelc')->group(function () {
    Route::get('config', function () {
        $enabled = (bool) config('lrs-nelc-xapi.enabled', false);
        $config = [
            'enabled'     => $enabled,
            'endpoint'    => config('lrs-nelc-xapi.endpoint') ? 'set' : 'MISSING',
            'key'         => config('lrs-nelc-xapi.key') ? 'set' : 'MISSING',
            'secret'      => config('lrs-nelc-xapi.secret') ? 'set' : 'MISSING',
            'platform'    => config('lrs-nelc-xapi.platform') ?: 'MISSING',
            'platform_ar' => config('lrs-nelc-xapi.platform_in_arabic') ?: 'MISSING',
            'platform_en' => config('lrs-nelc-xapi.platform_in_english') ?: 'MISSING',
        ];
        return response()->json(['success' => true, 'config' => $config], 200, [], JSON_UNESCAPED_UNICODE);
    });
    Route::get('test-student/{userId}', function ($userId) {
        if (!config('lrs-nelc-xapi.enabled', false)) {
            return response()->json(['success' => false, 'message' => 'NELC xAPI is disabled']);
        }
        $user = \App\Models\User::find($userId);
        if (!$user) return response()->json(['success' => false, 'error' => 'User not found']);
        if (!$user->notional_id) return response()->json(['success' => false, 'error' => 'User has no notional_id', 'user' => ['id' => $user->id, 'phone' => $user->phone_number]]);
        try {
            app(\App\Services\NelcXapiService::class)->platformRegistered($user);
            return response()->json(['success' => true, 'message' => 'platformRegistered sent', 'user_id' => $userId, 'notional_id' => $user->notional_id]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
        }
    });
});
// ======================
// Profile (Shared)
// ======================
Route::prefix('profile')->middleware('auth:sanctum')->group(function () {
    Route::post('/teacher/info', [UserController::class, 'updateTeacherInfo']);
    Route::post('/teacher/classes', [UserController::class, 'updateTeacherClasses']);
    Route::post('/teacher/subjects', [UserController::class, 'updateTeacherSubjects']);
    Route::put('/profile/update', [UserController::class, 'updateProfile']);
    Route::post('/profile', [UserController::class, 'storeProfile']);
    Route::get('/profile', [UserController::class, 'showProfile']);
    Route::get('/complete', [ProfileCompleteController::class, 'show']);
    Route::get('/education-levels', [UserController::class, 'educationLevels']);
    Route::get('/classes/{education_level_id}', [UserController::class, 'classes']);
    Route::delete('/delete', [UserController::class, 'deleteAccount']);
});
// ======================
// Student & Teacher
// ======================


require __DIR__ . '/teacher.php';
require __DIR__ . '/student.php';

Route::prefix('teacher')->middleware(['auth:sanctum', 'role:teacher'])->group(function () {
    Route::get('/education-levels', [EducationLevelController::class, 'levelsWithClassesAndSubjects']);
    Route::get('/classes/{education_level_id}', [EducationLevelController::class, 'classes']);
    Route::get('subjectsClasses/{class_id}', [EducationLevelController::class, 'getSubjectsByClass']);
    Route::get('banks', [PaymentMethodController::class, 'banks']);
    Route::get('profile/status', [TeacherController::class, 'profileCompletionStatus']);
    Route::get('get-services', [ServicesController::class, 'teacherServices']);
    Route::post('teacher-service', [ServicesController::class, 'addTeacherService']);
    Route::put('teacher-service', [ServicesController::class, 'setTeacherService']);
    Route::delete('teacher-service/{serviceId}', [ServicesController::class, 'removeTeacherService']);
    Route::post('teacher-upload-certificate', [ServicesController::class, 'uploadTeacherCertificate']);
    Route::put('active-status', [UserController::class, 'updateActiveStatus']);
    Route::get('active-status', [UserController::class, 'getActiveStatus']);

    // fcm token
    Route::post('/save-fcm-token', [FCMTokenController::class, 'save']);
    // Teacher Information
    Route::post('/info', [UserController::class, 'createOrUpdateTeacherInfo']);
    // services
    Route::get('/services', [ServicesController::class, 'teacherIndex']);
    // courses
    Route::post('/courses', [CourseController::class, 'store']);
    Route::put('/courses/{id}', [CourseController::class, 'update']);
    Route::delete('/courses/{id}', [CourseController::class, 'destroy']);
    Route::get('/courses', [CourseController::class, 'myCourses']);
    Route::get('/courses/{id}/groups', [CourseController::class, 'getTeacherGroups']);
    Route::post('/courses/{id}/groups', [CourseController::class, 'createGroup']);
    Route::get('/courses/{id}/groups/{groupId}/students', [CourseController::class, 'getGroupStudents']);
    Route::post('/courses/{id}/groups/{groupId}/start', [CourseController::class, 'startGroup']);
    // subjects and classes
    Route::get('subjects', [TeacherController::class, 'indexSubjects']);
    Route::post('subjects', [TeacherController::class, 'storeSubject']);
    Route::delete('subjects/{id}', [TeacherController::class, 'destroySubject']);
    Route::get('classes', [TeacherController::class, 'indexClasses']);
    Route::post('classes', [TeacherController::class, 'storeClass']);
    Route::delete('classes/{id}', [TeacherController::class, 'destroyClass']);
    // availability slots
    Route::get('availability', [AvailabilityController::class, 'index']); // List all my slots
    Route::post('availability', [AvailabilityController::class, 'store']); // Add new slot
    Route::get('availability/{id}', [AvailabilityController::class, 'show']); // Show slot details
    Route::put('availability/{id}', [AvailabilityController::class, 'update']); // Update slot
    Route::delete('availability/{id}', [AvailabilityController::class, 'destroy']); // Delete single slot
    Route::delete('availability', [AvailabilityController::class, 'destroyBatch']); // Delete multiple slots (batch)
    Route::get('group-availability', [GroupClassAvailabilityController::class, 'index']);
    Route::post('group-availability', [GroupClassAvailabilityController::class, 'store']);
    Route::get('group-availability/{id}', [GroupClassAvailabilityController::class, 'show']);
    Route::delete('group-availability/{id}', [GroupClassAvailabilityController::class, 'destroy']);
    Route::delete('group-availability', [GroupClassAvailabilityController::class, 'destroyBatch']);
    Route::get('group-classes', [GroupClassController::class, 'index']);
    Route::post('group-classes', [GroupClassController::class, 'store']);
    Route::get('group-classes/{id}', [GroupClassController::class, 'show']);
    Route::put('group-classes/{id}', [GroupClassController::class, 'update']);
    Route::delete('group-classes/{id}', [GroupClassController::class, 'destroy']);
    Route::post('group-classes/{id}/lessons', [GroupClassController::class, 'storeLessons']);
    Route::post('group-classes/{id}/lesson', [GroupClassController::class, 'storeLesson']);
    Route::delete('group-classes/{id}/lessons/{lessonId}', [GroupClassController::class, 'destroyLesson']);
    Route::post('group-class-lessons/{lessonId}/start-session', [GroupClassController::class, 'startSession']);
    // lessons
    Route::post('/courses/{course_id}/lessons', [LessonController::class, 'store']);
    Route::put('/lessons/{id}', [LessonController::class, 'update']);
    Route::delete('/lessons/{id}', [LessonController::class, 'destroy']);
    // Orders
    Route::get('/orders/browse', [TeacherApplicationController::class, 'browseOrders']);
    Route::post('/orders/{order_id}/apply', [TeacherApplicationController::class, 'apply']);
    Route::get('/my-applications', [TeacherApplicationController::class, 'myApplications']);
    Route::delete('/applications/{application_id}', [TeacherApplicationController::class, 'cancelApplication']);
    // bookings
    Route::post('booking', [BookingController::class, 'index']);
    Route::get('bookings/students', [BookingController::class, 'getTeacherStudents']);
    //sessions
    Route::get('/sessions', [SessionsController::class, 'index']);
    Route::get('/sessions/{id}', [SessionsController::class, 'show']);
    Route::post('/sessions/{id}/start', [SessionsController::class, 'start']);
    Route::post('/sessions/{id}/end', [SessionsController::class, 'end']);
    Route::post('/sessions/{id}/chat-token', [SessionsController::class, 'getChatToken']);
});


// Users & Teachers management (shared between admin and support roles)
Route::prefix('admin')->middleware(['auth:sanctum', 'role:admin,support'])->group(function () {
    Route::get('/teacher-edit/options', [UsersController::class, 'teacherEditOptions']);
    Route::get('/teacher-edit/subjects', [UsersController::class, 'teacherEditSubjects']);
    Route::get('/users', [UsersController::class, 'index']);
    Route::get('/users/export', [UsersController::class, 'export']);
    Route::get('/users/{id}', [UsersController::class, 'show']);
    Route::get('/users/{id}/profile', [UsersController::class, 'profile']);
    Route::post('/users', [UsersController::class, 'store']);
    Route::put('/users/{id}', [UsersController::class, 'update']);
    Route::delete('/users/{id}', [UsersController::class, 'destroy']);
    Route::get('/teachers', [UsersController::class, 'teachers']);
    Route::get('/teachers/{id}', [UsersController::class, 'teacherDetails']);
    Route::put('/teachers/{id}/profile', [UsersController::class, 'updateTeacherProfileByAdmin']);
    Route::put('/teachers/{id}/services', [UsersController::class, 'syncTeacherServicesByAdmin']);
    Route::put('/teachers/{id}/subjects', [UsersController::class, 'syncTeacherSubjectsByAdmin']);
    Route::put('/teachers/{id}/languages', [UsersController::class, 'syncTeacherLanguagesByAdmin']);
    Route::post('/teachers/{id}/availability', [UsersController::class, 'addTeacherAvailabilityByAdmin']);
    Route::put('/users/{id}/reset-password', [UsersController::class, 'resetPassword']);
    Route::put('/users/{id}/verify-teacher', [UsersController::class, 'verifyTeacher']);
    Route::put('/users/{id}/suspend', [UsersController::class, 'suspend']);
    Route::put('/users/{id}/activate', [UsersController::class, 'activate']);

    // Bookings & Sessions (shared between admin and support roles)
    Route::get('/teachers/export', function (\Illuminate\Http\Request $request, UsersController $controller) {
        $request->merge(['role_id' => 3]);
        return $controller->export($request);
    });
    Route::get('/bookings', [BookingAdminController::class, 'index']);
    Route::get('/bookings/export', [BookingAdminController::class, 'export']);
    Route::get('/bookings/{id}', [BookingAdminController::class, 'show']);
    Route::get('/sessions', [SessionsAdminController::class, 'index']);
    Route::get('/sessions/export', [SessionsAdminController::class, 'export']);
    Route::get('/sessions/{id}', [SessionsAdminController::class, 'show']);
    Route::put('/sessions/{id}/reschedule', [SessionsAdminController::class, 'reschedule']);
    // Marketing notifications (shared between admin and support roles)
    Route::get('/marketing/notifications', [MarketingNotificationController::class, 'index']);
    Route::post('/marketing/notifications/send', [MarketingNotificationController::class, 'send']);
    Route::get('/marketing/notifications/audience-count', [MarketingNotificationController::class, 'audienceCount']);
    Route::get('/marketing/users/search', [MarketingNotificationController::class, 'usersSearch']);

    // Marketing Announcements & Popups (Admin / Support)
    Route::get('/marketing-announcements', [MarketingAnnouncementAdminController::class, 'index']);
    Route::get('/marketing-announcements/stats', [MarketingAnnouncementAdminController::class, 'stats']);
    Route::post('/marketing-announcements', [MarketingAnnouncementAdminController::class, 'store']);
    Route::get('/marketing-announcements/{id}', [MarketingAnnouncementAdminController::class, 'show']);
    Route::post('/marketing-announcements/{id}', [MarketingAnnouncementAdminController::class, 'update']);
    Route::put('/marketing-announcements/{id}', [MarketingAnnouncementAdminController::class, 'update']);
    Route::put('/marketing-announcements/{id}/toggle', [MarketingAnnouncementAdminController::class, 'toggleActive']);
    Route::delete('/marketing-announcements/{id}', [MarketingAnnouncementAdminController::class, 'destroy']);

    Route::get('/takaful-requests', [TakafulRequestController::class, 'adminIndex']);
    Route::patch('/takaful-requests/{id}/status', [TakafulRequestController::class, 'updateStatus']);
    Route::delete('/takaful-requests/{id}', [TakafulRequestController::class, 'destroy']);
});

Route::prefix('admin')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    // Admin language management routes


    Route::get('settings', [SettingController::class, 'index']);
    Route::get('settings/{group}', [SettingController::class, 'byGroup']);
    Route::put('settings/bulk', [SettingController::class, 'bulkUpdate']);
    Route::put('settings/{id}', [SettingController::class, 'update']);
    Route::post('settings', [SettingController::class, 'store']);

    // Packages Management (Admin)
    Route::get('/packages', [PackageAdminController::class, 'index']);
    Route::post('/packages', [PackageAdminController::class, 'store']);
    Route::get('/packages/{id}', [PackageAdminController::class, 'show']);
    Route::put('/packages/{id}', [PackageAdminController::class, 'update']);
    Route::delete('/packages/{id}', [PackageAdminController::class, 'destroy']);
    Route::put('/packages/{id}/toggle', [PackageAdminController::class, 'toggleActive']);
    Route::get('/packages/stats', [PackageAdminController::class, 'stats']);

    // Teacher Marketing Plans & Boost Subscriptions (Admin)
    Route::get('/teacher-marketing-plans', [TeacherMarketingPlanAdminController::class, 'index']);
    Route::post('/teacher-marketing-plans', [TeacherMarketingPlanAdminController::class, 'store']);
    Route::get('/teacher-marketing-plans/{id}', [TeacherMarketingPlanAdminController::class, 'show']);
    Route::put('/teacher-marketing-plans/{id}', [TeacherMarketingPlanAdminController::class, 'update']);
    Route::delete('/teacher-marketing-plans/{id}', [TeacherMarketingPlanAdminController::class, 'destroy']);
    Route::put('/teacher-marketing-plans/{id}/toggle', [TeacherMarketingPlanAdminController::class, 'toggle']);
    Route::get('/teacher-marketing-subscriptions', [TeacherMarketingPlanAdminController::class, 'subscriptions']);
    Route::get('/teacher-marketing/stats', [TeacherMarketingPlanAdminController::class, 'stats']);

    // Withdrawal Methods Management
    Route::get('/withdrawal-methods', [\App\Http\Controllers\API\Admin\WithdrawalMethodController::class, 'index']);
    Route::post('/withdrawal-methods/{id}/toggle', [\App\Http\Controllers\API\Admin\WithdrawalMethodController::class, 'toggle']);

    // App Configuration Management (Admin)
    Route::get('app-config/settings', [AppConfigController::class, 'getAppSettings']);
    Route::put('app-config/version', [AppConfigController::class, 'updateAppVersion']);
    Route::put('app-config/maintenance', [AppConfigController::class, 'toggleMaintenanceMode']);
    Route::put('app-config/social-login', [AppConfigController::class, 'toggleSocialLogin']);

    // ======================
    // ADMIN SERVICES MANAGEMENT - Full CRUD with icon upload
    // ======================
    Route::get('/services', [ServiceAdminController::class, 'index']); // List all services with filters
    Route::post('/services', [ServiceAdminController::class, 'store']); // Create new service with icon
    Route::get('/services/{id}', [ServiceAdminController::class, 'show']); // Get service details
    Route::put('/services/{id}', [ServiceAdminController::class, 'update']); // Update service (icon optional)
    Route::delete('/services/{id}', [ServiceAdminController::class, 'destroy']); // Soft delete service

    // ======================
    // ADMIN REVENUE & PERCENTAGE MANAGEMENT
    // ======================
    Route::get('/revenue/percentages', [RevenuePercentageController::class, 'getCurrentPercentages']); // Get student and teacher percentages
    Route::get('/revenue/percentage', [RevenuePercentageController::class, 'getCurrentPercentage']); // Get current percentage
    Route::get('/revenue/history', [RevenuePercentageController::class, 'getPercentageHistory']); // Get percentage history
    Route::post('/revenue/percentage', [RevenuePercentageController::class, 'setPercentage']); // Set new percentage
    Route::get('/revenue/calculate', [RevenuePercentageController::class, 'calculatePrice']); // Calculate pricing
    Route::get('/revenue/analytics', [RevenuePercentageController::class, 'getRevenueAnalytics']); // Get analytics

    // ======================
    // ADMIN ORDER MANAGEMENT
    // ======================
    Route::get('/orders', [OrderAdminController::class, 'index']); // List all orders with filters
    Route::get('/orders/{id}', [OrderAdminController::class, 'show']); // Get single order details
    Route::get('/orders/{id}/applications', [OrderAdminController::class, 'viewApplications']); // Get applications for order
    Route::post('/orders/{id}/assign-teacher', [OrderAdminController::class, 'assignTeacher']); // Assign teacher to order
    Route::put('/orders/{id}/status', [OrderAdminController::class, 'updateStatus']); // Update order status

    // ======================
    // ADMIN CONSULTATION SERVICE
    // ======================
    Route::get('/consultations', [ConsultationAdminController::class, 'index']); // List all consultations
    Route::get('/consultations/stats', [ConsultationAdminController::class, 'stats']); // Status counts
    Route::get('/consultations/teachers', [ConsultationAdminController::class, 'teachers']); // Candidate teachers for assignment
    Route::get('/consultations/{id}', [ConsultationAdminController::class, 'show']); // Consultation details
    Route::post('/consultations/{id}/assign-teacher', [ConsultationAdminController::class, 'assignTeacher']); // Assign teacher
    Route::put('/consultations/{id}/status', [ConsultationAdminController::class, 'updateStatus']); // Update status
    Route::get('/consultation-categories', [ConsultationAdminController::class, 'categories']); // List categories
    Route::post('/consultation-categories', [ConsultationAdminController::class, 'storeCategory']); // Create category
    Route::put('/consultation-categories/{id}', [ConsultationAdminController::class, 'updateCategory']); // Update category
    Route::delete('/consultation-categories/{id}', [ConsultationAdminController::class, 'destroyCategory']); // Delete category

    Route::get('/services-list', [ServicesController::class, 'listServices']);
    Route::get('/services/search', [ServicesController::class, 'searchServices']);
    Route::get('/subjects/{id}', [ServicesController::class, 'listSubjects']);
    Route::get('/subjects/{id}', [ServicesController::class, 'subjectDetails']);
    Route::get('categories', [CourseController::class, 'listCategories']);
    Route::get('courses', [CourseController::class, 'index']); // browse/search
    Route::get('courses/{id}', [CourseController::class, 'show']); // course details
    Route::get('language-study', [LanguageStudyController::class, 'index']);
    Route::get('language-study/teachers', [LanguageStudyController::class, 'getAllTeachersWithLanguages']); // Get all teachers with languages
    Route::get('language-study/teacher/{teacherId}', [LanguageStudyController::class, 'getTeacherLanguages']); // Get specific teacher languages
    Route::get('language-study/teachers/filter', [LanguageStudyController::class, 'filterTeachersByLanguage']); // Filter teachers by language
    Route::get('/education-levels', [EducationLevelAdminController::class, 'levelsWithClassesAndSubjects']);
    Route::get('/classes/{education_level_id}', [EducationLevelAdminController::class, 'classes']);
    Route::get('subjectsClasses/{class_id}', [EducationLevelAdminController::class, 'getSubjectsByClass']);
    Route::get('/languages', [LanguageController::class, 'index']); // List all languages
    Route::post('/languages', [LanguageController::class, 'store']); // Create language
    Route::get('/languages/{id}', [LanguageController::class, 'show']); // Get language details
    Route::put('/languages/{id}', [LanguageController::class, 'update']); // Update language
    Route::delete('/languages/{id}', [LanguageController::class, 'destroy']); // Soft delete language
    Route::delete('/languages/{id}/force', [LanguageController::class, 'forceDestroy']); // Hard delete language
    Route::post('/languages/{id}/restore', [LanguageController::class, 'restore']); // Restore soft-deleted language

    Route::post('/abilities', [AbilityController::class, 'store']);
    Route::get('/abilities/{id}', [AbilityController::class, 'show']);
    Route::put('/abilities/{id}', [AbilityController::class, 'update']);
    Route::delete('/abilities/{id}', [AbilityController::class, 'destroy']);
    Route::delete('/abilities/{id}/force', [AbilityController::class, 'forceDestroy']);
    Route::post('/abilities/{id}/restore', [AbilityController::class, 'restore']);
    // Education Levels
    Route::get('/education-levels', [EducationLevelAdminController::class, 'index']); // List all education levels
    Route::post('/education-levels', [EducationLevelAdminController::class, 'store']); // Create education level
    Route::get('/education-levels/{id}', [EducationLevelAdminController::class, 'show']); // Get education level details
    Route::put('/education-levels/{id}', [EducationLevelAdminController::class, 'update']); // Update education level
    Route::delete('/education-levels/{id}', [EducationLevelAdminController::class, 'destroy']); // Soft delete education level
    Route::delete('/education-levels/{id}/force', [EducationLevelAdminController::class, 'forceDestroy']); // Hard delete education level
    Route::post('/education-levels/{id}/restore', [EducationLevelAdminController::class, 'restore']); // Restore soft-deleted education level

    // Classes
    Route::get('/classes', [ClassesAdminController::class, 'index']); // List all classes
    Route::post('/classes', [ClassesAdminController::class, 'store']); // Create class
    Route::get('/classes/{id}', [ClassesAdminController::class, 'show']); // Get class details
    Route::put('/classes/{id}', [ClassesAdminController::class, 'update']); // Update class
    Route::delete('/classes/{id}', [ClassesAdminController::class, 'destroy']); // Soft delete class
    Route::delete('/classes/{id}/force', [ClassesAdminController::class, 'forceDestroy']); // Hard delete class
    Route::post('/classes/{id}/restore', [ClassesAdminController::class, 'restore']); // Restore soft-deleted class

    // Subjects
    Route::get('/subjects', [SubjectAdminController::class, 'index']); // List all subjects
    Route::post('/subjects', [SubjectAdminController::class, 'store']); // Create subject
    Route::get('/subjects/{id}', [SubjectAdminController::class, 'show']); // Get subject details
    Route::put('/subjects/{id}', [SubjectAdminController::class, 'update']); // Update subject
    Route::delete('/subjects/{id}', [SubjectAdminController::class, 'destroy']); // Soft delete subject
    Route::delete('/subjects/{id}/force', [SubjectAdminController::class, 'forceDestroy']); // Hard delete subject
    Route::post('/subjects/{id}/restore', [SubjectAdminController::class, 'restore']); // Restore soft-deleted subject

    // Courses
    Route::get('/courses', [CourseAdminController::class, 'index']); // List all courses
    Route::get('/courses/{id}', [CourseController::class, 'show']); // Get course details
    Route::put('/courses/{id}/approve', [CourseAdminController::class, 'approve']); // Approve course
    Route::put('/courses/{id}/reject', [CourseAdminController::class, 'reject']); // Reject course
    Route::put('/courses/{id}/status', [CourseAdminController::class, 'updateStatus']); // Update course status
    Route::put('/courses/{id}/feature', [CourseAdminController::class, 'feature']); // Mark course as featured
    Route::delete('/courses/{id}', [CourseController::class, 'destroy']); // Delete course
    Route::get('/courses/pending-approval', [CourseController::class, 'pendingApproval']); // Get pending approval courses

    // Dashboard / system
    Route::get('/dashboard', [DashboardController::class, 'dashboard']); // Comprehensive admin dashboard
    Route::get('/stats', [DashboardController::class, 'stats']);
    Route::get('/health', [DashboardController::class, 'health']);

    // System coverage reports (subjects / levels / services / languages / abilities / time slots)
    Route::get('/reports/system', [SystemReportController::class, 'stats']);

    // Admin-only booking actions
    Route::post('/bookings/{id}/mark-paid', [BookingAdminController::class, 'markPaid']);
    Route::post('/bookings/{id}/refund', [BookingAdminController::class, 'refund']);

    // Payments
    Route::get('/payments/{id}', [PaymentAdminController::class, 'show']);
    Route::post('/payments/{id}/reconcile', [PaymentAdminController::class, 'reconcile']);

    // Disputes
    Route::get('/disputes', [DisputeAdminController::class, 'index']);
    Route::get('/disputes/{id}', [DisputeAdminController::class, 'show']);
    Route::post('/disputes/{id}/resolve', [DisputeAdminController::class, 'resolve']);

    // Support Tickets
    Route::get('/support-tickets', [SupportTicketController::class, 'index']);
    Route::get('/support-tickets/stats', [SupportTicketController::class, 'getStats']);
    Route::get('/support-tickets/{id}', [SupportTicketController::class, 'show']);
    Route::post('/support-tickets/{id}/reply', [SupportTicketController::class, 'addReply']);
    Route::post('/support-tickets/{id}/resolve', [SupportTicketController::class, 'resolve']);
    Route::put('/support-tickets/{id}/status', [SupportTicketController::class, 'updateStatus']);
    Route::post('/support-tickets/{id}/close', [SupportTicketController::class, 'close']);
    Route::delete('/support-tickets/{id}', [SupportTicketController::class, 'destroy']);

    // Institute Registration Management
    Route::get('/institutes', [InstituteController::class, 'index']);
    Route::get('/institutes/stats', [InstituteController::class, 'getStats']);
    Route::get('/institutes/{id}', [InstituteController::class, 'show']);
    Route::post('/institutes/{id}/approve', [InstituteController::class, 'approve']);
    Route::post('/institutes/{id}/reject', [InstituteController::class, 'reject']);
    Route::put('/institutes/{id}', [InstituteController::class, 'update']);
    Route::delete('/institutes/{id}', [InstituteController::class, 'destroy']);

    // Payouts / transfer to teachers
    Route::get('/payout-requests', [PayoutAdminController::class, 'index']);
    Route::post('/payout-requests', [PayoutAdminController::class, 'store']);
    Route::post('/payout-requests/{id}/mark-sent', [PayoutAdminController::class, 'markSent']);
    Route::post('/payout-requests/{id}/approve', [PayoutAdminController::class, 'approve']);
    Route::post('/payout-requests/{id}/reject', [PayoutAdminController::class, 'reject']);


    // Gallery / media control
    Route::get('/gallery', [GalleryController::class, 'index']);
    Route::post('/gallery', [GalleryController::class, 'store']);
    Route::delete('/gallery/{id}', [GalleryController::class, 'destroy']);

    // Activity Records
    Route::get('/activity-records/stats', [ActivityRecordController::class, 'stats']);
    Route::get('/activity-records/grouped-stats', [ActivityRecordController::class, 'groupedStats']);
    Route::get('/activity-records', [ActivityRecordController::class, 'index']);
    Route::post('/activity-records', [ActivityRecordController::class, 'store']);
    Route::get('/activity-records/{id}', [ActivityRecordController::class, 'show']);
    Route::put('/activity-records/{id}', [ActivityRecordController::class, 'update']);
    Route::delete('/activity-records/{id}', [ActivityRecordController::class, 'destroy']);
    Route::delete('/activity-records', [ActivityRecordController::class, 'clear']);

    // System Logs
    Route::get('/system-logs', [SystemLogController::class, 'index']);
    Route::get('/system-logs/{id}', [SystemLogController::class, 'show']);
    Route::delete('/system-logs/{id}', [SystemLogController::class, 'destroy']);
    Route::delete('/system-logs', [SystemLogController::class, 'clear']);

    // API Analytics
    Route::get('/analytics', [\App\Http\Controllers\API\Admin\ApiAnalyticsController::class, 'index']);
    Route::get('/analytics/records', [\App\Http\Controllers\API\Admin\ApiAnalyticsController::class, 'records']);

    // Misc admin tasks
    Route::post('/run-scheduler', [SystemController::class, 'runScheduler']);
    Route::post('/clear-cache', [SystemController::class, 'clearCache']);

    // App Version Management
    Route::get('/app-versions', [AppVersionController::class, 'listAppVersions']); // List all app versions
    Route::post('/app-versions', [AppVersionController::class, 'storeAppVersion']); // Create new app version
    Route::put('/app-versions/{id}', [AppVersionController::class, 'updateAppVersion']); // Update app version

    // Ads Panel Management
    Route::get('/ads', [AdsAdminController::class, 'listAds']); // List all ads with filters
    Route::post('/ads', [AdsAdminController::class, 'createAd']); // Create new ad with image upload
    Route::post('/ads/{id}', [AdsAdminController::class, 'updateAd']); // Update ad (use POST for multipart)
    Route::put('/ads/{id}/toggle', [AdsAdminController::class, 'toggleAdStatus']); // Toggle ad active/inactive
    Route::put('/ads/{id}', [AdsAdminController::class, 'updateAd']); // Toggle ad active/inactive
    Route::delete('/ads/{id}', [AdsAdminController::class, 'deleteAd']); // Delete ad

    // Terms & Conditions Management
    Route::get('/terms-conditions', [TermsConditionsAdminController::class, 'index']); // List all terms and conditions
    Route::post('/terms-conditions', [TermsConditionsAdminController::class, 'store']); // Create terms and conditions
    Route::get('/terms-conditions/{id}', [TermsConditionsAdminController::class, 'show']); // Get terms and conditions details
    Route::put('/terms-conditions/{id}', [TermsConditionsAdminController::class, 'update']); // Update terms and conditions
    Route::delete('/terms-conditions/{id}', [TermsConditionsAdminController::class, 'destroy']); // Soft delete terms and conditions
    Route::delete('/terms-conditions/{id}/force', [TermsConditionsAdminController::class, 'forceDelete']); // Permanently delete terms and conditions
    Route::post('/terms-conditions/{id}/restore', [TermsConditionsAdminController::class, 'restore']); // Restore soft-deleted terms and conditions
    Route::get('/terms-conditions/type/{type}', [TermsConditionsAdminController::class, 'getByType']); // Get latest active terms and conditions by type

    // Certificates
    Route::get('/certificates', [AdminCertificateController::class, 'index']);
    Route::get('/certificates/eligible', [AdminCertificateController::class, 'eligible']);
    Route::post('/certificates/issue', [AdminCertificateController::class, 'issue']);
    Route::get('/certificates/{id}', [AdminCertificateController::class, 'show']);
    Route::delete('/certificates/{id}', [AdminCertificateController::class, 'revoke']);

    // Instructions Management
    Route::get('/instructions', [InstructionAdminController::class, 'index']);
    Route::post('/instructions', [InstructionAdminController::class, 'store']);
    Route::get('/instructions/{id}', [InstructionAdminController::class, 'show']);
    Route::put('/instructions/{id}', [InstructionAdminController::class, 'update']);
    Route::delete('/instructions/{id}', [InstructionAdminController::class, 'destroy']);
    Route::put('/instructions/{id}/toggle', [InstructionAdminController::class, 'toggleActive']);

    Route::prefix('iap')->group(function () {
        Route::get('/products', [IapAdminController::class, 'products']);
        Route::post('/products', [IapAdminController::class, 'storeProduct']);
        Route::put('/products/{id}', [IapAdminController::class, 'updateProduct']);
        Route::patch('/products/{id}/toggle', [IapAdminController::class, 'toggleProduct']);
        Route::post('/products/{productId}/store-mappings', [IapAdminController::class, 'upsertStoreMapping']);
        Route::get('/transactions', [IapAdminController::class, 'transactions']);
        Route::get('/subscriptions', [IapAdminController::class, 'subscriptions']);
        Route::get('/entitlements', [IapAdminController::class, 'entitlements']);
        Route::post('/entitlements/adjust', [IapAdminController::class, 'adjustEntitlement']);
        Route::get('/balances', [IapAdminController::class, 'balances']);
        Route::post('/balances/adjust', [IapAdminController::class, 'adjustBalance']);
        Route::get('/notifications', [IapAdminController::class, 'notifications']);
        Route::post('/notifications/{id}/retry', [IapAdminController::class, 'retryNotification']);
        Route::get('/verification-logs', [IapAdminController::class, 'verificationLogs']);
    });
});

Route::prefix('v1/iap')->group(function () {
    Route::get('/products', [IapController::class, 'products']);
    Route::get('/products/{code}', [IapController::class, 'showProduct']);

    Route::post('/webhooks/google', [IapWebhookController::class, 'google'])->middleware('throttle:120,1');
    Route::post('/webhooks/apple', [IapWebhookController::class, 'apple'])->middleware('throttle:120,1');

    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        Route::post('/orders', [IapController::class, 'createOrder']);
        Route::post('/verify', [IapController::class, 'verify']);
        Route::post('/restore', [IapController::class, 'restore']);
        Route::get('/me', [IapController::class, 'me']);
        Route::get('/entitlements', [IapController::class, 'entitlements']);
        Route::get('/subscriptions', [IapController::class, 'subscriptions']);
        Route::get('/subscriptions/current', [IapController::class, 'currentSubscription']);
        Route::get('/transactions', [IapController::class, 'transactions']);
        Route::get('/balances', [IapController::class, 'balances']);
        Route::post('/balances/consume', [IapController::class, 'consumeBalance']);
    });
});

// Coin Packages, Apple IAP Verification & User Wallet Endpoints
Route::get('coin-packages', [CoinWalletController::class, 'coinPackages'])->middleware('throttle:60,1');
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::post('payments/apple/verify', [CoinWalletController::class, 'verifyApple'])->middleware('throttle:30,1');
    Route::get('wallet', [CoinWalletController::class, 'wallet']);
    Route::get('wallet/transactions', [CoinWalletController::class, 'transactions']);
});
