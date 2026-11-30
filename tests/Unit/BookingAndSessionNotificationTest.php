<?php

namespace Tests\Unit;

use App\Helpers\NotificationHelper;
use App\Models\Booking;
use App\Models\NotificationSetting;
use App\Models\Sessions;
use App\Models\User;
use App\Services\FirebaseNotificationService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
use Mockery;

class BookingAndSessionNotificationTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_notification_service_settings_defaults_are_enabled()
    {
        $service = new NotificationService();
        $reflector = new \ReflectionClass($service);
        $method = $reflector->getMethod('isNotificationTypeEnabled');
        $method->setAccessible(true);

        $settings = new NotificationSetting([
            'push_enabled' => true,
            'session_notifications' => true,
            'order_notifications' => true,
        ]);

        $this->assertTrue($method->invoke($service, $settings, 'booking_created'));
        $this->assertTrue($method->invoke($service, $settings, 'booking_received'));
        $this->assertTrue($method->invoke($service, $settings, 'session_started'));
    }

    public function test_booking_created_dispatches_notifications_to_student_and_teacher()
    {
        $student = new User([
            'first_name' => 'John',
            'last_name' => 'Student',
            'email' => 'student@test.com',
            'phone_number' => '+966500000001',
        ]);
        $student->id = 101;

        $teacher = new User([
            'first_name' => 'Jane',
            'last_name' => 'Teacher',
            'email' => 'teacher@test.com',
            'phone_number' => '+966500000002',
        ]);
        $teacher->id = 202;

        $booking = new Booking([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'booking_reference' => 'BK-TEST-1234',
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'sessions_count' => 3,
            'first_session_date' => '2026-12-01',
            'first_session_start_time' => '14:00:00',
            'total_amount' => 150.00,
        ]);
        $booking->id = 55;
        $booking->setRelation('student', $student);
        $booking->setRelation('teacher', $teacher);

        $mockNotificationService = Mockery::mock(NotificationService::class);

        // Expect send to student
        $mockNotificationService->shouldReceive('send')
            ->once()
            ->with(
                Mockery::on(fn($u) => $u->id === $student->id),
                'booking_created',
                Mockery::type('string'),
                Mockery::type('string'),
                Mockery::on(fn($data) => $data['booking_id'] === '55' && $data['booking_reference'] === 'BK-TEST-1234')
            );

        // Expect SMS to student
        $mockNotificationService->shouldReceive('sendBilingualSMS')
            ->once()
            ->with('+966500000001', Mockery::type('string'));

        // Expect send to teacher
        $mockNotificationService->shouldReceive('send')
            ->once()
            ->with(
                Mockery::on(fn($u) => $u->id === $teacher->id),
                'booking_received',
                Mockery::type('string'),
                Mockery::type('string'),
                Mockery::on(fn($data) => $data['booking_id'] === '55' && $data['booking_reference'] === 'BK-TEST-1234')
            );

        // Expect SMS to teacher
        $mockNotificationService->shouldReceive('sendBilingualSMS')
            ->once()
            ->with('+966500000002', Mockery::type('string'));

        $this->app->instance(NotificationService::class, $mockNotificationService);

        // Reset static service on helper
        $reflector = new \ReflectionClass(NotificationHelper::class);
        $prop = $reflector->getProperty('service');
        $prop->setAccessible(true);
        $prop->setValue(null, null);

        NotificationHelper::bookingCreated($booking);

        $this->assertTrue(true);
    }

    public function test_session_started_dispatches_notification_with_join_url_and_channel()
    {
        $student = new User([
            'first_name' => 'Alice',
            'last_name' => 'Student',
            'email' => 'alice@test.com',
            'phone_number' => '+966500000003',
        ]);
        $student->id = 303;

        $session = new Sessions([
            'student_id' => $student->id,
            'teacher_id' => 404,
            'booking_id' => 99,
            'join_url' => 'https://ewan.com/session/303/join',
            'meeting_id' => 'session_777',
        ]);
        $session->id = 777;
        $session->setRelation('student', $student);

        $mockNotificationService = Mockery::mock(NotificationService::class);

        $mockNotificationService->shouldReceive('send')
            ->once()
            ->with(
                Mockery::on(fn($u) => $u->id === $student->id),
                'session_started',
                Mockery::type('string'),
                Mockery::type('string'),
                Mockery::on(function ($data) {
                    return $data['session_id'] === '777'
                        && $data['booking_id'] === '99'
                        && $data['join_url'] === 'https://ewan.com/session/303/join'
                        && $data['channel'] === 'session_777';
                })
            );

        $mockNotificationService->shouldReceive('sendBilingualSMS')
            ->once()
            ->with('+966500000003', Mockery::type('string'));

        $this->app->instance(NotificationService::class, $mockNotificationService);

        $reflector = new \ReflectionClass(NotificationHelper::class);
        $prop = $reflector->getProperty('service');
        $prop->setAccessible(true);
        $prop->setValue(null, null);

        NotificationHelper::sessionStarted($student, $session);

        $this->assertTrue(true);
    }
}
