<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Sessions;
use Illuminate\Http\JsonResponse;
use App\Services\AgoraService;
use App\Services\TeacherWalletService;
use App\Services\NelcXapiService;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Helpers\NotificationHelper;


class SessionsController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/sessions",
     *     summary="Get all sessions for the authenticated user",
     *     tags={"Sessions"},
     *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string")),
     *     @OA\Response(
     *         response=200,
     *         description="List of sessions for the authenticated user"
     *     )
     * )
     */

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->autoUpdateOverdueSessions($user);

        $status = $request->get('status', null); // optional: filter by status
        $perPage = $request->get('per_page', 15);

        // Build query based on user type
        $query = Sessions::with(['teacher:id,first_name,last_name,email,nationality', 'student:id,first_name,last_name,email', 'booking']);

        if ($user->role_id == 3) {
            // TEACHER: Get all sessions for this teacher
            $query->where('teacher_id', $user->id);
        } elseif ($user->role_id == 4) {
            // STUDENT: Get all sessions for this student
            $query->where('student_id', $user->id);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid user role'
            ], 403);
        }

        // Filter by status if provided
        if ($status) {
            $query->where('status', $status);
        }

        // Order by date and time (newest first)
        $sessions = $query->orderByDesc('session_date')->orderByDesc('start_time')->paginate($perPage);

        // Transform sessions with full data
        $transformedSessions = $sessions->through(function ($session) use ($user) {
            return $this->transformSession($session, $user);
        });

        return response()->json([
            'success' => true,
            'data' => $transformedSessions,
            'pagination' => [
                'current_page' => $sessions->currentPage(),
                'last_page' => $sessions->lastPage(),
                'per_page' => $sessions->perPage(),
                'total' => $sessions->total(),
            ]
        ]);
    }

    /**
     * Get grouped sessions by time (for teacher view)
     * Sessions that share the same time/date are grouped together
     * GET /api/sessions/grouped
     */
    /**
     * @OA\Get(
     *     path="/api/sessions/grouped",
     *     summary="Get grouped sessions (teacher view)",
     *     tags={"Sessions"},
     *     @OA\Response(response=200, description="Grouped sessions")
     * )
     */
    public function groupedSessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->autoUpdateOverdueSessions($user);

        if ($user->role_id != 3) {
            return response()->json([
                'success' => false,
                'message' => 'This endpoint is for teachers only'
            ], 403);
        }

        $status = $request->get('status', null);

        // Get all sessions for this teacher
        $query = Sessions::with(['teacher:id,first_name,last_name,email,nationality', 'student:id,first_name,last_name,email', 'booking'])
            ->where('teacher_id', $user->id);

        if ($status) {
            $query->where('status', $status);
        }

        $allSessions = $query->orderBy('session_date')->orderBy('start_time')->get();

        $serverTz = config('app.timezone', 'Asia/Riyadh');
        $userTzInput = request()->header('X-Timezone') ?? request()->query('timezone') ?? request()->query('timezone_name') ?? ($user ? $user->timezone_name : null);
        $userOffsetInput = request()->header('X-Timezone-Offset') ?? request()->query('timezone_offset') ?? ($user ? $user->timezone_offset : null);
        $userTz = \App\Helpers\CountryTimezone::fromInput($userTzInput, $userOffsetInput, $serverTz);
        $userOffset = $userOffsetInput ?: \App\Helpers\CountryTimezone::getOffset($userTz);

        // Group by session_date and start_time
        $grouped = $allSessions->groupBy(function ($session) {
            return $session->session_date . '|' . $session->start_time;
        })->map(function ($sessionGroup) use ($user, $serverTz, $userTz, $userOffset) {
            $firstSession = $sessionGroup->first();
            $startAtIso = null;
            $endAtIso = null;
            $startDt = null;
            $endDt = null;
            try {
                $startDt = \Carbon\Carbon::parse($firstSession->session_date . ' ' . $firstSession->start_time, $serverTz);
                $endDt = \Carbon\Carbon::parse($firstSession->session_date . ' ' . $firstSession->end_time, $serverTz);
                $startAtIso = $startDt->toIso8601String();
                $endAtIso = $endDt->toIso8601String();
            } catch (\Throwable $e) {
            }

            $userStartDt = $startDt ? $startDt->copy()->setTimezone($userTz) : null;
            $userEndDt = $endDt ? $endDt->copy()->setTimezone($userTz) : null;

            return [
                'session_datetime' => [
                    'date' => $userStartDt ? $userStartDt->format('Y-m-d') : $firstSession->session_date,
                    'start_time' => $userStartDt ? $userStartDt->format('H:i:s') : $firstSession->start_time,
                    'end_time' => $userEndDt ? $userEndDt->format('H:i:s') : $firstSession->end_time,
                    'duration' => $firstSession->duration,
                    'timezone' => $userTz,
                    'timezone_offset' => $userOffset,
                    'start_at_iso' => $userStartDt ? $userStartDt->toIso8601String() : $startAtIso,
                    'end_at_iso' => $userEndDt ? $userEndDt->toIso8601String() : $endAtIso,
                    'platform_date' => $firstSession->session_date,
                    'platform_start_time' => $firstSession->start_time,
                    'platform_end_time' => $firstSession->end_time,
                    'platform_timezone' => $serverTz,
                    'platform_timezone_offset' => \App\Helpers\CountryTimezone::getOffset($serverTz),
                ],
                'group_info' => [
                    'total_students' => $sessionGroup->count(),
                    'session_type' => $sessionGroup->count() > 1 ? 'group' : 'single',
                    'status' => $firstSession->status,
                    'meeting_id' => $firstSession->meeting_id,
                    'join_url' => $firstSession->join_url,
                    'host_url' => $firstSession->host_url,
                    'can_start' => $firstSession->can_start,
                    'can_join' => $firstSession->can_join,
                ],
                'students' => $sessionGroup->map(function ($session) use ($user) {
                    return $this->transformSession($session, $user);
                })->values(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $grouped,
            'total_groups' => count($grouped),
        ]);
    }

    /**
     * Transform a session record with full related data
     */
    private function transformSession($session, $user): array
    {
        $subjectData = null;
        if ($session->booking) {
            if ($session->booking->course) {
                $subjectData = [
                    'id' => $session->booking->course->id,
                    'name' => $session->booking->course->name,
                    'course_id' => $session->booking->course->id,
                ];
            } else {
                if (isset($session->booking->subject_id)) {
                    $subject = \App\Models\Subject::find($session->booking->subject_id);
                    if ($subject) {
                        $subjectData = [
                            'id' => $subject->id,
                            'name_en' => $subject->name_en,
                            'name_ar' => $subject->name_ar,
                        ];
                    }
                }
                if (!$subjectData && isset($session->booking->language_id)) {
                    $lang = \App\Models\Languages::find($session->booking->language_id);
                    if ($lang) {
                        $subjectData = [
                            'id' => $lang->id,
                            'name_en' => $lang->name_en,
                            'name_ar' => $lang->name_ar,
                        ];
                    }
                }
                if (!$subjectData && isset($session->booking->ability_id)) {
                    $ab = \App\Models\Abilities::find($session->booking->ability_id);
                    if ($ab) {
                        $subjectData = [
                            'id' => $ab->id,
                            'name_en' => $ab->name_en,
                            'name_ar' => $ab->name_ar,
                        ];
                    }
                }
                if (!$subjectData && isset($session->booking->general_service_id)) {
                    $gs = \App\Models\GeneralService::find($session->booking->general_service_id);
                    if ($gs) {
                        $subjectData = [
                            'id' => $gs->id,
                            'name_en' => $gs->title_en ?? $gs->name_en ?? '',
                            'name_ar' => $gs->title_ar ?? $gs->name_ar ?? '',
                        ];
                    }
                }
                if (!$subjectData && isset($session->booking->service_id)) {
                    $svc = \App\Models\Services::find($session->booking->service_id);
                    if ($svc) {
                        $subjectData = [
                            'id' => $svc->id,
                            'name_en' => $svc->name_en,
                            'name_ar' => $svc->name_ar,
                        ];
                    }
                }
            }
        }

        // Normalize session date to Y-m-d and provide day info
        $rawDate = $session->session_date;
        try {
            if ($rawDate instanceof \Carbon\Carbon) {
                $sessionDateFormatted = $rawDate->format('Y-m-d');
                $dayNumber = $rawDate->dayOfWeek; // 0 (Sunday) .. 6 (Saturday)
                $dayName = $rawDate->format('l');
            } else {
                $dt = \Carbon\Carbon::parse((string) $rawDate);
                $sessionDateFormatted = $dt->format('Y-m-d');
                $dayNumber = $dt->dayOfWeek;
                $dayName = $dt->format('l');
            }
        } catch (\Exception $e) {
            // Fallback: take first 10 chars
            $sessionDateFormatted = substr((string) $rawDate, 0, 10);
            try {
                $dt = \Carbon\Carbon::parse($sessionDateFormatted);
                $dayNumber = $dt->dayOfWeek;
                $dayName = $dt->format('l');
            } catch (\Exception $ex) {
                $dayNumber = null;
                $dayName = null;
            }
        }

        $serverTz = config('app.timezone', 'Asia/Riyadh');
        $serverOffset = \App\Helpers\CountryTimezone::getOffset($serverTz);

        $startTimeRaw = $session->start_time instanceof \Carbon\Carbon
            ? $session->start_time->format('H:i:s')
            : (string) $session->start_time;
        $endTimeRaw = $session->end_time instanceof \Carbon\Carbon
            ? $session->end_time->format('H:i:s')
            : (string) $session->end_time;

        $startAtIso = null;
        $endAtIso = null;
        $startDt = null;
        $endDt = null;
        try {
            $startDt = \Carbon\Carbon::parse($sessionDateFormatted . ' ' . $startTimeRaw, $serverTz);
            $endDt = \Carbon\Carbon::parse($sessionDateFormatted . ' ' . $endTimeRaw, $serverTz);
            $startAtIso = $startDt->toIso8601String();
            $endAtIso = $endDt->toIso8601String();
        } catch (\Throwable $e) {
        }

        // Determine client/user timezone: authenticated user record, or X-Timezone header / query param
        $userTzInput = request()->header('X-Timezone') ?? request()->query('timezone') ?? request()->query('timezone_name') ?? ($user ? $user->timezone_name : null);
        $userOffsetInput = request()->header('X-Timezone-Offset') ?? request()->query('timezone_offset') ?? ($user ? $user->timezone_offset : null);
        $userTz = \App\Helpers\CountryTimezone::fromInput($userTzInput, $userOffsetInput, $serverTz);
        $userOffset = $userOffsetInput ?: \App\Helpers\CountryTimezone::getOffset($userTz);

        $userLocalTime = null;
        if ($startDt && $endDt) {
            $userStartDt = $startDt->copy()->setTimezone($userTz);
            $userEndDt = $endDt->copy()->setTimezone($userTz);
            $userLocalTime = [
                'timezone' => $userTz,
                'timezone_offset' => $userOffset,
                'session_date' => $userStartDt->format('Y-m-d'),
                'day_name' => $userStartDt->format('l'),
                'day_number' => $userStartDt->dayOfWeek,
                'start_time' => $userStartDt->format('H:i:s'),
                'end_time' => $userEndDt->format('H:i:s'),
                'start_at_iso' => $userStartDt->toIso8601String(),
                'end_at_iso' => $userEndDt->toIso8601String(),
            ];
        }

        return [
            'id' => $session->id,
            'booking_id' => $session->booking_id,
            'chat_room_id' => $session->chat_room_id,
            'session_number' => $session->session_number,
            'session_title' => $session->session_title,
            // User local time (ensures mobile app & web reading start_time immediately see their local time)
            'session_date' => $userLocalTime ? $userLocalTime['session_date'] : $sessionDateFormatted,
            'day_name' => $userLocalTime ? $userLocalTime['day_name'] : $dayName,
            'day_number' => $userLocalTime ? $userLocalTime['day_number'] : $dayNumber,
            'start_time' => $userLocalTime ? $userLocalTime['start_time'] : $startTimeRaw,
            'end_time' => $userLocalTime ? $userLocalTime['end_time'] : $endTimeRaw,
            'timezone' => $userTz,
            'timezone_offset' => $userOffset,
            'start_at_iso' => $userLocalTime ? $userLocalTime['start_at_iso'] : $startAtIso,
            'end_at_iso' => $userLocalTime ? $userLocalTime['end_at_iso'] : $endAtIso,
            'user_local_time' => $userLocalTime,
            // Platform storage values (Saudi reference time)
            'platform_session_date' => $sessionDateFormatted,
            'platform_start_time' => $startTimeRaw,
            'platform_end_time' => $endTimeRaw,
            'platform_timezone' => $serverTz,
            'platform_timezone_offset' => $serverOffset,
            'platform_start_at_iso' => $startAtIso,
            'platform_end_at_iso' => $endAtIso,
            'server_timezone' => $serverTz,
            'server_timezone_offset' => $serverOffset,
            'can_start' => (bool) $session->can_start,
            'can_join' => (bool) $session->can_join,
            'duration' => $session->duration,
            'status' => $session->status,
            'teacher' => [
                'id' => $session->teacher->id,
                'name' => $session->teacher->first_name . ' ' . $session->teacher->last_name,
                'email' => $session->teacher->email,
            ],
            'student' => [
                'id' => $session->student->id,
                'name' => $session->student->first_name . ' ' . $session->student->last_name,
                'email' => $session->student->email,
            ],
            'meeting' => [
                'meeting_id' => $session->meeting_id,
                'join_url' => $session->join_url,
                'host_url' => $session->host_url,
            ],
            'subject' => $subjectData,
            'booking' => $session->booking ? [
                'id' => $session->booking->id,
                'reference' => $session->booking->booking_reference,
                'type' => $session->booking->session_type,
                'total_sessions' => $session->booking->sessions_count,
                'completed_sessions' => $session->booking->sessions_completed,
            ] : null,
            'session_info' => [
                'started_at' => $session->started_at,
                'ended_at' => $session->ended_at,
                'teacher_notes' => $session->teacher_notes,
                'homework' => $session->homework,
                'materials_shared' => $session->materials_shared,
            ],
            'ratings' => [
                'student_rating' => $session->student_rating,
                'teacher_rating' => $session->teacher_rating,
            ],
        ];
    }

    /**
     * Get details of a specific session
     * GET /api/sessions/{sessionId}
     */
    /**
     * @OA\Get(
     *     path="/api/sessions/{sessionId}",
     *     summary="Get session details",
     *     tags={"Sessions"},
     *     @OA\Parameter(name="sessionId", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Session details")
     * )
     */
    public function show(Request $request, $sessionId): JsonResponse
    {
        $user = $request->user();
        $this->autoUpdateOverdueSessions($user);

        $session = Sessions::with(['teacher:id,first_name,last_name,email,nationality', 'student:id,first_name,last_name,email', 'booking'])->where('id', $sessionId)
            ->where(function ($query) use ($user) {
                if ($user->role_id == 3) { // teacher
                    $query->where('teacher_id', $user->id);
                } elseif ($user->role_id == 4) { // student
                    $query->where('student_id', $user->id);
                }
            })->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Session not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformSession($session, $user)
        ]);
    }

    /**
     * Get Agora Chat credentials for a session.
     * Can be called BEFORE the session starts (unlike join() which requires live status).
     * Mobile app calls this to register the user on Agora Chat and get an RTM token + channel.
     *
     * POST /api/sessions/{id}/chat-token
     */
    public function getChatToken(Request $request, $sessionId): JsonResponse
    {
        $user = $request->user();

        $session = Sessions::with(['teacher', 'student'])
            ->where('id', $sessionId)
            ->where(function ($q) use ($user) {
                $q->where('student_id', $user->id)->orWhere('teacher_id', $user->id);
            })
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Session not found or you are not a participant'
            ], 404);
        }

        $userType = ($user->id == $session->teacher_id) ? 'teacher' : 'student';

        $agora = new AgoraService();

        $chatCredentials = $agora->generateChatCredentials(
            (int) $session->id,
            (int) $user->id,
            $userType
        );

        if (!$chatCredentials) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate Agora Chat credentials'
            ], 500);
        }

        // Persist the Agora Chat UUID on the user record (one-time)
        if ($user->agora_chat_uid !== $chatCredentials['agora_uid']) {
            User::where('id', $user->id)->update(['agora_chat_uid' => $chatCredentials['agora_uid']]);
        }
        Log::info('Generated Agora Chat credentials', [
            'chat credentials' => $chatCredentials,
        ]);
        // Ensure a chat room exists for this session. createChatRoom will
        // return an Agora chat room id when successful. Persist it once.
        $chatRoomId = $session->chat_room_id ?? null;
        if (!$chatRoomId) {
            try {
                $createdId = $agora->createChatRoom('session_' . $session->id, 'teacher_' . $session->teacher_id);
                if ($createdId) {
                    $session->chat_room_id = $createdId;
                    $session->save();
                    $chatRoomId = $createdId;
                    Log::info('Persisted chat_room_id to session', ['session_id' => $session->id, 'chat_room_id' => $chatRoomId]);
                } else {
                    Log::warning('createChatRoom returned null or room already exists', ['session_id' => $session->id]);
                }
            } catch (\Throwable $e) {
                Log::error('Failed to create or persist chat_room_id', ['session_id' => $session->id, 'error' => $e->getMessage()]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'chat' => [
                    'token' => $chatCredentials['token'],
                    'uid' => $chatCredentials['uid'],
                    'channel' => $chatCredentials['channel'],
                    'expires_in' => $chatCredentials['expires_in'],
                    'app_id' => $chatCredentials['app_id'],
                    'agora_uid' => $chatCredentials['agora_uid'],
                    'chat_room_id' => $chatRoomId,
                ],
            ],
        ]);
    }

    public function start(Request $request, $sessionId): JsonResponse
    {
        $user = $request->user();

        if ($user->role_id != 3) {
            return response()->json(['success' => false, 'message' => 'Only teachers can start sessions'], 403);
        }

        $session = Sessions::with(['teacher', 'student', 'booking'])
            ->where('id', $sessionId)
            ->where('teacher_id', $user->id)
            ->first();

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Session not found or you are not the teacher'], 404);
        }

        if (!$session->can_start) {
            Log::info('Teacher tried to start session outside allowed window', ['session_id' => $session->id]);
        }

        $agora = new AgoraService();
        $channel = 'session_' . $session->id;
        $teacherAccount = 'teacher_' . $session->teacher_id;

        // 1. Generate RTC host token
        $host = $agora->generateTokenForAccount($channel, $teacherAccount, \App\Agora\RtcTokenBuilder::RolePublisher);

        if (!$host || empty($host['token'])) {
            Log::error('Failed to generate Agora host token', [
                'channel' => $channel,
                'account' => $teacherAccount,
            ]);
            return response()->json(['success' => false, 'message' => 'Failed to generate Agora host token. Check Agora credentials.'], 500);
        }

        // 2. Persist meeting_id
        try {
            $session->meeting_id = $channel;
            $session->save();
        } catch (\Throwable $e) {
            Log::warning('Failed to persist meeting id to session: ' . $e->getMessage());
        }

        // 3. Start session — sets status to LIVE + started_at (can_start must pass)
        // If session is already live, teacher is rejoining — skip start() and regenerate token
        if ($session->status === \App\Models\Sessions::STATUS_LIVE) {
            Log::info('Teacher rejoining already-live session', ['session_id' => $session->id]);
        } elseif (!$session->start()) {
            Log::error('Failed to start session — can_start check failed', ['session_id' => $session->id]);
            return response()->json(['success' => false, 'message' => 'Cannot start session. It may have already started or be outside the allowed window.'], 400);
        }

        try {
            if ($session->student && $session->booking && $session->booking->teacher) {
                app(NelcXapiService::class)->initialized($session->student, $session->booking);
            }
        } catch (\Throwable $e) {
            Log::warning('NELC xAPI: initialized hook failed', ['error' => $e->getMessage()]);
        }

        // Send notification to student that session is live
        try {
            NotificationHelper::sessionStarted($session->student, $session);
        } catch (\Throwable $e) {
            Log::warning('Failed to send session started notification: ' . $e->getMessage());
        }

        // 3. Register teacher on Agora Chat + generate Chat USER token
        $chatCredentials = $agora->generateChatCredentials(
            (int) $session->id,
            (int) $user->id,
            'teacher'
        );

        if ($chatCredentials && $user->agora_chat_uid !== $chatCredentials['agora_uid']) {
            User::where('id', $user->id)->update(['agora_chat_uid' => $chatCredentials['agora_uid']]);
        }

        // 4. Get or create the chat room — single source of truth, persists the ID
        $chatRoomId = $agora->getOrCreateChatRoomForSession($session);

        return response()->json([
            'success' => true,
            'message' => 'Session started',
            'data' => [
                'agora' => [
                    'channel' => $host['channel'],
                    'token' => $host['token'],
                    'uid' => $host['uid'],
                    'role' => 'host',
                    'expires_in' => $host['expires_in'],
                    'chat_channel' => $host['channel'],
                    'app_id' => $chatCredentials['app_id'] ?? config('services.agora.app_id'),
                    'chat_token' => $chatCredentials['token'] ?? null,
                    'chat_uid' => $chatCredentials['uid'] ?? null,
                    'chat_expires_in' => $chatCredentials['expires_in'] ?? null,
                    'chat_agora_uid' => $chatCredentials['agora_uid'] ?? null,
                    'chat_room_id' => $chatRoomId,
                ],
                'session_status' => 'live',
            ],
            'errors' => null,
            'meta' => null,
        ]);
    }

    /**
     * Student (or participant) joins a session and receives join token/urls
     * POST /api/student/sessions/{id}/join
     */
    public function join(Request $request, $sessionId): JsonResponse
    {
        $user = $request->user();

        $session = Sessions::with(['teacher', 'student', 'booking'])
            ->where('id', $sessionId)
            ->where(function ($q) use ($user) {
                $q->where('student_id', $user->id)->orWhere('teacher_id', $user->id);
            })
            ->first();

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Session not found or you are not a participant'], 404);
        }

        if ($session->status !== Sessions::STATUS_LIVE) {
            return response()->json([
                'success' => false,
                'message' => 'Waiting for teacher to start the session',
                'data' => ['session_status' => 'waiting_for_teacher'],
                'errors' => null,
                'meta' => null,
            ], 423);
        }

        $agora = new AgoraService();
        $channel = 'session_' . $session->id;
        $isTeacher = $user->id == $session->teacher_id;

        $account = $isTeacher ? 'teacher_' . $user->id : 'student_' . $user->id;
        $roleConst = \App\Agora\RtcTokenBuilder::RolePublisher;
        $roleName = $isTeacher ? 'host' : 'participant';

        $tokenInfo = $agora->generateTokenForAccount($channel, $account, $roleConst);

        if (!$tokenInfo || empty($tokenInfo['token'])) {
            Log::error('Failed to generate Agora token for participant', [
                'channel' => $channel,
                'account' => $account,
                'role' => $roleName,
            ]);
            return response()->json(['success' => false, 'message' => 'Failed to generate Agora token for participant. Check Agora credentials.'], 500);
        }

        // 2. Register user on Agora Chat + generate Chat USER token
        $chatCredentials = $agora->generateChatCredentials(
            (int) $session->id,
            (int) $user->id,
            $isTeacher ? 'teacher' : 'student'
        );

        if ($chatCredentials && $user->agora_chat_uid !== $chatCredentials['agora_uid']) {
            User::where('id', $user->id)->update(['agora_chat_uid' => $chatCredentials['agora_uid']]);
        }

        // 3. Get or create the chat room — returns the SAME room ID the teacher already created
        $chatRoomId = $agora->getOrCreateChatRoomForSession($session);

        return response()->json([
            'success' => true,
            'message' => 'You can now join the session',
            'data' => [
                'agora' => [
                    'channel' => $tokenInfo['channel'],
                    'token' => $tokenInfo['token'],
                    'uid' => $tokenInfo['uid'],
                    'role' => $roleName,
                    'expires_in' => $tokenInfo['expires_in'],
                    'chat_channel' => $tokenInfo['channel'],
                    'app_id' => $chatCredentials['app_id'] ?? config('services.agora.app_id'),
                    'chat_token' => $chatCredentials['token'] ?? null,
                    'chat_uid' => $chatCredentials['uid'] ?? null,
                    'chat_expires_in' => $chatCredentials['expires_in'] ?? null,
                    'chat_agora_uid' => $chatCredentials['agora_uid'] ?? null,
                    'chat_room_id' => $chatRoomId,
                ],
            ],
            'errors' => null,
            'meta' => null,
        ]);
    }

    public function end(Request $request, $sessionId): JsonResponse
    {
        $user = $request->user();

        if ($user->role_id != 3) { // teacher
            return response()->json(['success' => false, 'message' => 'Only teachers can end sessions'], 403);
        }

        $session = Sessions::where('id', $sessionId)->where('teacher_id', $user->id)->first();

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Session not found or you are not the teacher'], 404);
        }

        // mark session as ended (this sets status -> completed and ended_at)
        $ended = $session->end();
        Log::info(' $ended', [' $ended' => $ended]);
        if ($ended) {
            try {
                $walletService = new TeacherWalletService();
                $walletService2 = $walletService->creditTeacherForSession($session);
                Log::info('$walletService', ['$walletService' => $walletService]);
                Log::info('$walletService2', ['$walletService2' => $walletService2]);
            } catch (\Exception $e) {
                Log::error('Failed to credit teacher wallet after session completion', [
                    'session_id' => $session->id,
                    'error' => $e->getMessage()
                ]);
            }

            try {
                $student = $session->student;
                $booking = $session->booking;
                if ($student && $booking && $booking->teacher) {
                    $nelc = app(NelcXapiService::class);
                    $sessionUrl = url('/') . '/session/' . $session->id;
                    $duration = $session->duration ? 'PT' . $session->duration . 'M0S' : 'PT30M0S';
                    $nelc->attended($student, $booking, $sessionUrl, $session->session_title ?? 'Session ' . $session->id, $duration);
                    $nelc->completedLesson($student, $booking, $sessionUrl, $session->session_title ?? 'Session ' . $session->id, $duration);

                    $completedSessions = $booking->sessions_completed;
                    $totalSessions = $booking->sessions_count;
                    if ($totalSessions > 0) {
                        $progress = round($completedSessions / $totalSessions, 2);
                        $nelc->progressed($student, $booking, $progress, $progress >= 1.0);
                        if ($progress >= 1.0) {
                            $nelc->completedCourse($student, $booking);
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('NELC xAPI: session end hook failed', ['error' => $e->getMessage()]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Session ended',
            'data' => [
                'session_status' => 'completed'
            ],
            'errors' => null,
            'meta' => null
        ]);
    }

    /**
     * Automatically update overdue sessions to 'ended' status.
     * A session is considered overdue if the session_date is before today.
     * This logic gives flexibility for teachers to start/end sessions on the same day.
     */
    private function autoUpdateOverdueSessions($user): void
    {
        try {
            $today = \Carbon\Carbon::today()->format('Y-m-d');

            $query = Sessions::whereIn('status', [Sessions::STATUS_SCHEDULED, Sessions::STATUS_LIVE])
                ->where('session_date', '<', $today);

            // Filter by user to optimize, though global update is also fine
            if ($user->role_id == 3) { // Teacher
                $query->where('teacher_id', $user->id);
            } elseif ($user->role_id == 4) { // Student
                $query->where('student_id', $user->id);
            }

            $overdueSessions = $query->with('booking')->get();
            $affected = 0;

            foreach ($overdueSessions as $session) {
                if (!$session->update([
                    'status' => Sessions::STATUS_ENDED,
                    'ended_at' => $session->ended_at ?? now(),
                ])) {
                    continue;
                }

                $session->booking?->incrementCompletedSessions();
                app(TeacherWalletService::class)->creditTeacherForSession($session);
                $affected++;
            }

            if ($affected > 0) {
                Log::info("Auto-updated {$affected} overdue sessions to 'ended' for user {$user->id}");
            }
        } catch (\Exception $e) {
            Log::error("Failed to auto-update overdue sessions: " . $e->getMessage());
        }
    }
}
