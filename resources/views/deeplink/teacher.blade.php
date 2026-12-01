<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Meta Tags للمعاينة في السوشيال ميديا وواتساب -->
    <title>{{ $teacherName }} | منصة إيوان التعلم</title>
    <meta name="description" content="{{ $teacher ? 'تعرّف على الأستاذ ' . $teacherName . '، احجز دروسك واستكشف المواد التعليمية في منصة إيوان التعلم.' : $teacherBio }}">

    <meta property="og:type" content="profile">
    <meta property="og:title" content="{{ $teacher ? 'الملف التعريفي للأستاذ: ' . $teacherName . ' 🎓' : $teacherName }}">
    <meta property="og:description" content="{{ $teacherBio }}">
    <meta property="og:image" content="{{ $avatarUrl }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $teacherName }} - إيوان التعلم">
    <meta name="twitter:description" content="{{ $teacherBio }}">
    <meta name="twitter:image" content="{{ $avatarUrl }}">

    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #EFF6F4;
            margin: 0;
            padding: 24px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #0D4A5F;
            box-sizing: border-box;
        }
        .card {
            background: #fff;
            max-width: 420px;
            width: 100%;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
        }
        .avatar {
            width: 110px;
            height: 110px;
            border-radius: 55px;
            object-fit: cover;
            border: 4px solid #5B9F48;
            margin-bottom: 16px;
        }
        .name {
            font-size: 22px;
            font-weight: bold;
            margin: 0 0 8px;
            color: #0D4A5F;
        }
        .bio {
            font-size: 14px;
            color: #666;
            line-height: 1.6;
            margin-bottom: 24px;
        }
        .btn-open {
            display: block;
            background-color: #5B9F48;
            color: white;
            text-decoration: none;
            padding: 14px 20px;
            border-radius: 14px;
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 14px;
            transition: 0.2s;
        }
        .btn-open:hover {
            background-color: #4d8a3c;
        }
        .store-badges {
            display: flex;
            gap: 10px;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        .store-badge img {
            height: 40px;
        }
    </style>
</head>
<body>
    <div class="card">
        <img class="avatar" src="{{ $avatarUrl }}" alt="{{ $teacherName }}">
        <h1 class="name">{{ $teacherName }}</h1>
        <p class="bio">{{ $teacherBio }}</p>

        <a id="openAppBtn" href="{{ $deepLinkUrl }}" class="btn-open">
            فتح في تطبيق إيوان 📱
        </a>

        <p style="font-size: 13px; color: #888; margin-top: 20px;">ليس لديك التطبيق بعد؟ حمّله الآن مجاناً:</p>

        <div class="store-badges">
            <a href="{{ $iosStoreUrl }}" class="store-badge" rel="noopener noreferrer">
                <img src="https://upload.wikimedia.org/wikipedia/commons/3/3c/Download_on_the_App_Store_Badge.svg" alt="App Store">
            </a>
            <a href="{{ $androidStoreUrl }}" class="store-badge" rel="noopener noreferrer">
                <img src="https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg" alt="Google Play">
            </a>
        </div>
    </div>

    @if ($shouldAutoRedirect)
    <script>
        // التحقق التلقائي والتوجيه المباشر للمتجر إذا لم يكن التطبيق مثبتاً
        window.onload = function() {
            var userAgent = navigator.userAgent || navigator.vendor || window.opera;
            var isAndroid = /android/i.test(userAgent);
            var isIOS = (/iPad|iPhone|iPod/.test(userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) && !window.MSStream;

            var googlePlayUrl = @json($androidStoreUrl);
            var appStoreUrl = @json($iosStoreUrl);

            if (isAndroid) {
                window.location.replace(googlePlayUrl);
            } else if (isIOS) {
                window.location.replace(appStoreUrl);
            }
        };
    </script>
    @endif
</body>
</html>
