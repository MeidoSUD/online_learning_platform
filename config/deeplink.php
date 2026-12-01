<?php

$iosAppIdRaw = (string) env('APPSFLYER_IOS_APP_ID', 'id6754520719');
$iosAppId = str_starts_with($iosAppIdRaw, 'id') ? $iosAppIdRaw : 'id' . $iosAppIdRaw;
$androidPackage = (string) env('DEEP_LINK_ANDROID_PACKAGE', env('APPSFLYER_ANDROID_APP_ID', 'com.ewan_mobile_app'));

$fingerprints = array_values(array_filter(array_map(
    static fn (string $fp): string => trim($fp),
    explode(',', (string) env('DEEP_LINK_ANDROID_SHA256', ''))
)));

$appleTeamId = (string) env('DEEP_LINK_APPLE_TEAM_ID', 'S6P2Z22J9Q');
$iosBundleId = (string) env('DEEP_LINK_IOS_BUNDLE_ID', 'com.ewangeniuses.ewanapp');

return [
    'scheme' => (string) env('DEEP_LINK_SCHEME', 'ewan'),

    'apple' => [
        'team_id' => $appleTeamId,
        'bundle_id' => $iosBundleId,
        'app_id' => (string) env('DEEP_LINK_APPLE_APP_ID', $appleTeamId . '.' . $iosBundleId),
        'paths' => [
            '/teacher/*',
            '/teachers/*',
        ],
    ],

    'android' => [
        'package_name' => $androidPackage,
        'sha256_cert_fingerprints' => $fingerprints,
    ],

    'stores' => [
        'ios' => (string) env('DEEP_LINK_IOS_STORE_URL', 'https://apps.apple.com/app/' . $iosAppId),
        'android' => (string) env('DEEP_LINK_ANDROID_STORE_URL', 'https://play.google.com/store/apps/details?id=' . $androidPackage),
    ],
];
