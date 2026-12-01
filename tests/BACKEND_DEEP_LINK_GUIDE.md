# 🔗 دليل إعداد الروابط العميقة للباك إند (Backend Deep Linking & Universal Links Guide)

> **تاريخ التحديث**: 2026  
> **الهدف**: تمكين مشاركة رابط الملف الشخصي للمعلم (Teacher Public Profile) بحيث يفتح مباشرة داخل التطبيق (iOS & Android)، وفي حال عدم تثبيت التطبيق يفتح صفحة ويب ذكية (Smart Fallback Landing Page) توجه المستخدم تلقائياً إلى متجر التطبيقات (Google Play لأندرويد، و App Store لآيفون).

---

## 📌 1. بيانات التطبيق والنطاقات (Domains & App Info)

يدعم التطبيق الآن كلاً من **نطاق الإنتاج الرئيسي (Production)** و **نطاق الاختبار التجريبي (Staging / Testing)**:

| البيان | القيمة |
| :--- | :--- |
| **النطاق الرئيسي (Main Production)** | `portal.ewan-geniuses.com` |
| **نطاق الاختبار التجريبي (Testing)** | `test.ewan-geniuses.com` |
| **مسارات الروابط (URL Paths)** | `https://portal.ewan-geniuses.com/teacher/{id}`<br>`https://test.ewan-geniuses.com/teacher/{id}` |
| **iOS Bundle Identifier** | `com.ewangeniuses.ewanapp` |
| **Apple Developer Team ID** | `S6P2Z22J9Q` |
| **Apple App ID (Prefix.BundleID)** | `S6P2Z22J9Q.com.ewangeniuses.ewanapp` |
| **Android Package Name** | `com.ewan_mobile_app` |
| **Custom URL Scheme (Fallback)** | `ewan://teacher/{id}` |

> ⚠️ **ملاحظة هامة**: يجب رفع ملفات التحقق التالية على **كلا النطاقين** (`portal.ewan-geniuses.com` و `test.ewan-geniuses.com`) حتى تعمل الروابط العميقة في بيئة الاختبار وبيئة الإنتاج معاً.

---

## 🍏 2. متطلبات نظام iOS (Apple Universal Links)

يتحقق نظام iOS تلقائياً من ملكية النطاق عبر تحميل ملف باسم `apple-app-site-association` من الخادم.

### أ. مسار الملف على الخادمين (Location)
```text
https://portal.ewan-geniuses.com/.well-known/apple-app-site-association
https://test.ewan-geniuses.com/.well-known/apple-app-site-association
```

### ب. شروط استضافة الملف (Strict Requirements)
1. **اسم الملف**: `apple-app-site-association` (**بدون أي امتداد .json أو غيره نهائياً**).
2. **نوع المحتوى (Content-Type)**: `application/json`
3. **البروتوكول**: `HTTPS` فقط مع شهادة SSL صالحة وموثوقة.
4. **كود الاستجابة**: `200 OK` مباشرة بدون أي إعادة توجيه (No 301 / 302 Redirects).

### ج. محتوى الملف (JSON Body)
```json
{
  "applinks": {
    "apps": [],
    "details": [
      {
        "appID": "S6P2Z22J9Q.com.ewangeniuses.ewanapp",
        "paths": [
          "/teacher/*",
          "/teachers/*"
        ],
        "components": [
          {
            "/": "/teacher/*",
            "comment": "Matches all teacher profile paths"
          },
          {
            "/": "/teachers/*",
            "comment": "Alternative teacher profile paths"
          }
        ]
      }
    ]
  },
  "webcredentials": {
    "apps": [
      "S6P2Z22J9Q.com.ewangeniuses.ewanapp"
    ]
  }
}
```

---

## 🤖 3. متطلبات نظام Android (Android App Links)

يتحقق نظام Android تلقائياً من ملكية النطاق عبر تحميل ملف `assetlinks.json`.

### أ. مسار الملف على الخادمين (Location)
```text
https://portal.ewan-geniuses.com/.well-known/assetlinks.json
https://test.ewan-geniuses.com/.well-known/assetlinks.json
```

### ب. محتوى الملف (JSON Body)
```json
[
  {
    "relation": ["delegate_permission/common.handle_all_urls"],
    "target": {
      "namespace": "android_app",
      "package_name": "com.ewan_mobile_app",
      "sha256_cert_fingerprints": [
        "ضع_هنا_بصمة_شهادة_الريليز_RELEASE_SHA256",
        "ضع_هنا_بصمة_جوجل_بلاي_GOOGLE_PLAY_APP_SIGNING_SHA256"
      ]
    }
  }
]
```

---

## 🌐 4. إعداد خادم الويب (Nginx / Apache Configuration)

```nginx
# Apple Universal Links
location = /.well-known/apple-app-site-association {
    default_type application/json;
    add_header Access-Control-Allow-Origin *;
    add_header Content-Type application/json;
}

# Android App Links
location = /.well-known/assetlinks.json {
    default_type application/json;
    add_header Access-Control-Allow-Origin *;
    add_header Content-Type application/json;
}
```

---

## 📲 5. صفحة الويب الذكية مع التوجيه التلقائي للمتاجر (Smart Store Redirection)

عندما يفتح مستخدم الرابط في المتصفح (مما يعني أن التطبيق ليس مثبتاً لديه):

```html
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Meta Tags للمعاينة في السوشيال ميديا وواتساب -->
    <title>{{ $teacher->name }} | منصة إيوان التعلم</title>
    <meta name="description" content="تعرّف على الأستاذ {{ $teacher->name }}، احجز دروسك واستكشف المواد التعليمية في منصة إيوان التعلم.">
    
    <meta property="og:type" content="profile">
    <meta property="og:title" content="الملف التعريفي للأستاذ: {{ $teacher->name }} 🎓">
    <meta property="og:description" content="{{ $teacher->bio ?? 'مدرس معتمد على منصة إيوان التعلم' }}">
    <meta property="og:image" content="{{ $teacher->avatar_url }}">
    <meta property="og:url" content="https://portal.ewan-geniuses.com/teacher/{{ $teacher->id }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $teacher->name }} - إيوان التعلم">
    <meta name="twitter:image" content="{{ $teacher->avatar_url }}">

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
        .store-badges {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 15px;
        }
        .store-badge img {
            height: 40px;
        }
    </style>
</head>
<body>
    <div class="card">
        <img class="avatar" src="{{ $teacher->avatar_url }}" alt="{{ $teacher->name }}">
        <h1 class="name">{{ $teacher->name }}</h1>
        <p class="bio">{{ $teacher->bio ?? 'معلم معتمد على منصة إيوان التعلم' }}</p>

        <a id="openAppBtn" href="ewan://teacher/{{ $teacher->id }}" class="btn-open">
            فتح في تطبيق إيوان 📱
        </a>

        <p style="font-size: 13px; color: #888; margin-top: 20px;">ليس لديك التطبيق بعد؟ حمّله الآن مجاناً:</p>
        
        <div class="store-badges">
            <a href="https://apps.apple.com/app/idYOUR_APP_ID" class="store-badge">
                <img src="https://upload.wikimedia.org/wikipedia/commons/3/3c/Download_on_the_App_Store_Badge.svg" alt="App Store">
            </a>
            <a href="https://play.google.com/store/apps/details?id=com.ewan_mobile_app" class="store-badge">
                <img src="https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg" alt="Google Play">
            </a>
        </div>
    </div>

    <script>
        // التحقق التلقائي والتوجيه المباشر للمتجر إذا لم يكن التطبيق مثبتاً
        window.onload = function() {
            var userAgent = navigator.userAgent || navigator.vendor || window.opera;
            var isAndroid = /android/i.test(userAgent);
            var isIOS = /iPad|iPhone|iPod/.test(userAgent) && !window.MSStream;
            
            var googlePlayUrl = "https://play.google.com/store/apps/details?id=com.ewan_mobile_app";
            var appStoreUrl = "https://apps.apple.com/app/idYOUR_APP_ID"; // ضع معرف التطبيق في آب ستور

            if (isAndroid) {
                window.location.replace(googlePlayUrl);
            } else if (isIOS) {
                window.location.replace(appStoreUrl);
            }
        };
    </script>
</body>
</html>
```

---

## 🧪 6. أوامر التحقق من السيرفرين (Verification Commands)

### 1. التحقق من سيرفر الإنتاج (Production):
```bash
curl -I https://portal.ewan-geniuses.com/.well-known/apple-app-site-association
curl -I https://portal.ewan-geniuses.com/.well-known/assetlinks.json
```

### 2. التحقق من سيرفر الاختبار التجريبي (Testing):
```bash
curl -I https://test.ewan-geniuses.com/.well-known/apple-app-site-association
curl -I https://test.ewan-geniuses.com/.well-known/assetlinks.json
```
