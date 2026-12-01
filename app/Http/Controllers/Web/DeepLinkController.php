<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class DeepLinkController extends Controller
{
    /**
     * Serve Apple Universal Links association JSON without redirects.
     */
    public function appleAppSiteAssociation(): JsonResponse
    {
        $appId = config('deeplink.apple.app_id');

        $payload = [
            'applinks' => [
                'apps' => [],
                'details' => [
                    [
                        'appID' => $appId,
                        'paths' => config('deeplink.apple.paths', ['/teacher/*', '/teachers/*']),
                        'components' => [
                            [
                                '/' => '/teacher/*',
                                'comment' => 'Matches all teacher profile paths',
                            ],
                            [
                                '/' => '/teachers/*',
                                'comment' => 'Alternative teacher profile paths',
                            ],
                        ],
                    ],
                ],
            ],
            'webcredentials' => [
                'apps' => [$appId],
            ],
        ];

        return response()
            ->json($payload, 200, [
                'Content-Type' => 'application/json',
                'Access-Control-Allow-Origin' => '*',
                'Cache-Control' => 'public, max-age=300',
            ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Serve Android App Links assetlinks.json verification file.
     */
    public function assetLinks(): JsonResponse
    {
        $payload = [
            [
                'relation' => ['delegate_permission/common.handle_all_urls'],
                'target' => [
                    'namespace' => 'android_app',
                    'package_name' => config('deeplink.android.package_name'),
                    'sha256_cert_fingerprints' => config('deeplink.android.sha256_cert_fingerprints', []),
                ],
            ],
        ];

        return response()
            ->json($payload, 200, [
                'Content-Type' => 'application/json',
                'Access-Control-Allow-Origin' => '*',
                'Cache-Control' => 'public, max-age=300',
            ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Render smart fallback landing page for shared teacher profile links.
     */
    public function teacherProfile(int|string $id): Response
    {
        $teacher = User::with(['profile.profilePhoto', 'teacherInfo'])
            ->where('role_id', 3)
            ->find($id);

        $iosStoreUrl = (string) config('deeplink.stores.ios');
        $androidStoreUrl = (string) config('deeplink.stores.android');
        $scheme = (string) config('deeplink.scheme', 'ewan');

        if (!$teacher || !$teacher->is_active) {
            return response()->view('deeplink.teacher', [
                'teacher' => null,
                'teacherName' => 'الملف التعريفي غير متاح',
                'teacherBio' => 'تعذر العثور على هذا المعلم أو أن الحساب غير نشط حالياً. يمكنك تصفح المعلمين داخل تطبيق إيوان التعلم.',
                'avatarUrl' => asset('logo.png'),
                'canonicalUrl' => url('/teacher/' . $id),
                'deepLinkUrl' => $scheme . '://',
                'iosStoreUrl' => $iosStoreUrl,
                'androidStoreUrl' => $androidStoreUrl,
                'shouldAutoRedirect' => false,
            ], 404);
        }

        $teacherName = trim(($teacher->first_name ?? '') . ' ' . ($teacher->last_name ?? ''));
        if ($teacherName === '') {
            $teacherName = (string) ($teacher->name ?: 'معلم إيوان');
        }

        $teacherBio = trim((string) (
            optional($teacher->profile)->bio
            ?: optional($teacher->teacherInfo)->bio
            ?: ''
        ));
        if ($teacherBio === '') {
            $teacherBio = 'معلم معتمد على منصة إيوان التعلم';
        }

        $avatarUrl = $this->resolveTeacherAvatarUrl($teacher);

        return response()->view('deeplink.teacher', [
            'teacher' => $teacher,
            'teacherName' => $teacherName,
            'teacherBio' => $teacherBio,
            'avatarUrl' => $avatarUrl,
            'canonicalUrl' => url('/teacher/' . $teacher->id),
            'deepLinkUrl' => $scheme . '://teacher/' . $teacher->id,
            'iosStoreUrl' => $iosStoreUrl,
            'androidStoreUrl' => $androidStoreUrl,
            'shouldAutoRedirect' => true,
        ], 200);
    }

    /**
     * Resolve teacher's public avatar URL with fallback to platform logo.
     */
    private function resolveTeacherAvatarUrl(User $teacher): string
    {
        $rawPath = $teacher->attachments()
            ->where('attached_to_type', 'profile_picture')
            ->latest()
            ->value('file_path');

        if (empty($rawPath)) {
            $rawPath = optional(optional($teacher->profile)->profilePhoto)->file_path;
        }

        if (empty($rawPath)) {
            return asset('logo.png');
        }

        if (str_starts_with($rawPath, 'http://') || str_starts_with($rawPath, 'https://')) {
            return $rawPath;
        }

        $clean = ltrim($rawPath, '/');
        if (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        }

        return asset('storage/' . $clean);
    }
}
