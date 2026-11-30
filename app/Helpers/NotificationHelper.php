<?php
namespace App\Helpers;

use App\Models\Booking;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class NotificationHelper
{
    protected static $service;

    protected static function getService(): NotificationService
    {
        if (!self::$service) {
            self::$service = app(NotificationService::class);
        }
        return self::$service;
    }

    // Order Notifications
    public static function orderCreated($teachers, $order): void
    {
        self::getService()->send(
            $teachers,
            'order_created',
            'New Order Available',
            "A new order for {$order->subject->name_en} has been posted.",
            ['order_id' => $order->id]
        );
    }

    public static function applicationReceived($student, $application): void
    {
        self::getService()->send(
            $student,
            'application_received',
            'New Teacher Application',
            "A teacher has applied for your order.",
            [
                'order_id' => $application->order_id,
                'application_id' => $application->id
            ]
        );
    }

    public static function applicationAccepted($teacher, $order, $session): void
    {
        self::getService()->send(
            $teacher,
            'application_accepted',
            'Application Accepted!',
            "Your application has been accepted. Session scheduled for {$session->scheduled_at->format('Y-m-d H:i')}",
            [
                'order_id' => $order->id,
                'session_id' => $session->id
            ]
        );
    }

    public static function applicationRejected($teacher, $order): void
    {
        self::getService()->send(
            $teacher,
            'application_rejected',
            'Application Not Selected',
            "The student has selected another teacher for this order.",
            ['order_id' => $order->id]
        );
    }

    // Booking Notifications
    public static function bookingCreated($booking): void
    {
        if (!$booking) {
            return;
        }

        try {
            if ($booking instanceof Booking) {
                $booking->loadMissing(['student', 'teacher']);
            }

            $firstSessionDateStr = $booking->first_session_date;
            $firstSessionTimeStr = $booking->first_session_start_time;
            if ($firstSessionDateStr instanceof \DateTimeInterface) {
                $firstSessionDateStr = $firstSessionDateStr->format('Y-m-d');
            }
            if ($firstSessionTimeStr instanceof \DateTimeInterface) {
                $firstSessionTimeStr = $firstSessionTimeStr->format('H:i');
            }
            $firstSessionStart = '';
            if (!empty($firstSessionDateStr) && !empty($firstSessionTimeStr)) {
                try {
                    $firstSessionStart = Carbon::parse((string) $firstSessionDateStr . ' ' . (string) $firstSessionTimeStr)->format('Y-m-d H:i');
                } catch (\Throwable $e) {
                    $firstSessionStart = (string) $firstSessionDateStr . ' ' . (string) $firstSessionTimeStr;
                }
            }

            $isConfirmed = ($booking->status === Booking::STATUS_CONFIRMED);
            $service = self::getService();

            // 1. Notify Student
            if ($booking->student) {
                $titleStudent = app()->getLocale() == 'ar'
                    ? ($isConfirmed ? 'تم تأكيد الحجز' : 'تم إنشاء الحجز')
                    : ($isConfirmed ? 'Booking Confirmed' : 'Booking Created');

                if ($isConfirmed) {
                    $msgStudent = app()->getLocale() == 'ar'
                        ? "نجاح! لقد حجزت {$booking->sessions_count} جلسات. " . ($firstSessionStart ? "تبدأ جلستك الأولى في {$firstSessionStart}." : "")
                        : "Success! You have booked {$booking->sessions_count} sessions. " . ($firstSessionStart ? "Your first session starts on {$firstSessionStart}." : "");
                } else {
                    $msgStudent = app()->getLocale() == 'ar'
                        ? "تم إنشاء حجزك (#{$booking->booking_reference}) بنجاح. يرجى إتمام عملية الدفع لتأكيد الحجز."
                        : "Your booking (#{$booking->booking_reference}) has been created successfully. Please complete the payment to confirm your booking.";
                }

                $service->send(
                    $booking->student,
                    $isConfirmed ? 'payment_success' : 'booking_created',
                    $titleStudent,
                    $msgStudent,
                    [
                        'booking_id' => (string) $booking->id,
                        'booking_reference' => (string) $booking->booking_reference,
                        'status' => (string) $booking->status,
                        'amount' => (string) $booking->total_amount,
                        'first_session_start' => (string) $firstSessionStart,
                    ]
                );

                if (!empty($booking->student->phone_number)) {
                    try {
                        $smsMsgStudent = $isConfirmed
                            ? "نجاح! لقد حجزت {$booking->sessions_count} جلسات. / Success! You booked {$booking->sessions_count} sessions."
                            : "تم إنشاء حجزك (#{$booking->booking_reference}). يرجى إتمام الدفع. / Your booking (#{$booking->booking_reference}) has been created. Please complete payment.";
                        $service->sendBilingualSMS($booking->student->phone_number, $smsMsgStudent);
                    } catch (\Throwable $e) {
                        Log::warning('Failed to send booking SMS to student', ['error' => $e->getMessage()]);
                    }
                }
            }

            // 2. Notify Teacher
            if ($booking->teacher) {
                $studentName = trim(($booking->student?->first_name ?? '') . ' ' . ($booking->student?->last_name ?? ''));
                $studentName = $studentName ?: ($booking->student?->name ?? 'طالب');

                $titleTeacher = app()->getLocale() == 'ar' ? 'حجز جديد' : 'New Booking';
                $msgTeacher = app()->getLocale() == 'ar'
                    ? "لديك حجز جديد (#{$booking->booking_reference}) من {$studentName}" . ($firstSessionStart ? " تبدأ يوم {$firstSessionStart}." : ".")
                    : "You have a new booking (#{$booking->booking_reference}) from {$studentName}" . ($firstSessionStart ? " starting on {$firstSessionStart}." : ".");

                $service->send(
                    $booking->teacher,
                    'booking_received',
                    $titleTeacher,
                    $msgTeacher,
                    [
                        'booking_id' => (string) $booking->id,
                        'booking_reference' => (string) $booking->booking_reference,
                        'student_id' => (string) $booking->student_id,
                        'student_name' => (string) $studentName,
                        'status' => (string) $booking->status,
                        'first_session_start' => (string) $firstSessionStart,
                    ]
                );

                if (!empty($booking->teacher->phone_number)) {
                    try {
                        $smsMsgTeacher = "لديك حجز جديد (#{$booking->booking_reference}) من {$studentName}. / You have a new booking (#{$booking->booking_reference}) from {$studentName}.";
                        $service->sendBilingualSMS($booking->teacher->phone_number, $smsMsgTeacher);
                    } catch (\Throwable $e) {
                        Log::warning('Failed to send booking SMS to teacher', ['error' => $e->getMessage()]);
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('NotificationHelper::bookingCreated failed: ' . $e->getMessage(), [
                'booking_id' => $booking->id ?? null,
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    // Payment Notifications
    public static function paymentCompleted($user, $order, $amount): void
    {
        self::getService()->send(
            $user,
            'payment_completed',
            'Payment Successful',
            "Your payment of {$amount} SAR has been completed successfully.",
            ['order_id' => $order->id, 'amount' => $amount]
        );
    }

    public static function paymentFailed($user, $order, $reason): void
    {
        self::getService()->send(
            $user,
            'payment_failed',
            'Payment Failed',
            "Payment failed: {$reason}. Please try again.",
            ['order_id' => $order->id]
        );
    }

    // Session Notifications
    public static function sessionScheduled($users, $session): void
    {
        self::getService()->send(
            $users,
            'session_scheduled',
            'Session Scheduled',
            "Your session is scheduled for {$session->scheduled_at->format('Y-m-d H:i')}",
            ['session_id' => $session->id]
        );
    }

    public static function sessionReminder($users, $session): void
    {
        $joinUrl = $session->join_url ?? ($session->zoom_join_url ?? '');
        self::getService()->send(
            $users,
            'session_reminder',
            app()->getLocale() == 'ar' ? 'الجلسة تبدأ قريباً' : 'Session Starting Soon',
            app()->getLocale() == 'ar' ? 'تبدأ جلستك خلال 15 دقيقة. انقر للانضمام.' : 'Your session starts in 15 minutes. Click to join.',
            [
                'session_id' => (string) $session->id,
                'join_url' => (string) $joinUrl,
                'zoom_url' => (string) $joinUrl,
            ]
        );
    }

    public static function sessionStarted($student, $session): void
    {
        try {
            if (!$student && $session) {
                $student = $session->student ?? $session->booking?->student ?? User::find($session->student_id);
            }

            if (!$student) {
                Log::warning('sessionStarted: student not found for session', ['session_id' => $session?->id]);
                return;
            }

            $joinUrl = $session->join_url ?? ($session->zoom_join_url ?? '');
            $title = app()->getLocale() == 'ar' ? 'بدأت الجلسة' : 'Session Started';
            $message = app()->getLocale() == 'ar'
                ? 'المعلم بدأ الجلسة الآن، انضم الآن!'
                : 'Your teacher has started the session. Join now!';

            $service = self::getService();

            $service->send(
                $student,
                'session_started',
                $title,
                $message,
                [
                    'session_id' => (string) $session->id,
                    'booking_id' => (string) ($session->booking_id ?? ''),
                    'join_url'   => (string) $joinUrl,
                    'zoom_url'   => (string) $joinUrl,
                    'channel'    => 'session_' . $session->id,
                    'meeting_id' => (string) ($session->meeting_id ?? ''),
                ]
            );

            if (!empty($student->phone_number)) {
                try {
                    $smsMsg = app()->getLocale() == 'ar'
                        ? "المعلم بدأ الجلسة الآن! يمكنك الانضمام من التطبيق. / Your teacher has started the session! Join now from the app."
                        : "Your teacher has started the session! Join now from the app. / المعلم بدأ الجلسة الآن! يمكنك الانضمام من التطبيق.";
                    $service->sendBilingualSMS($student->phone_number, $smsMsg);
                } catch (\Throwable $e) {
                    Log::warning('Failed to send session started SMS', ['error' => $e->getMessage()]);
                }
            }
        } catch (\Throwable $e) {
            Log::error('NotificationHelper::sessionStarted failed: ' . $e->getMessage(), [
                'session_id' => $session->id ?? null,
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    public static function sessionCompleted($users, $session): void
    {
        self::getService()->send(
            $users,
            'session_completed',
            'Session Completed',
            "Your session has been completed. Please rate your experience.",
            ['session_id' => $session->id]
        );
    }

    // General Notification (Custom)
    public static function custom($user, string $title, string $message, array $data = []): void
    {
        self::getService()->send(
            $user,
            'custom',
            $title,
            $message,
            $data
        );
    }
}
