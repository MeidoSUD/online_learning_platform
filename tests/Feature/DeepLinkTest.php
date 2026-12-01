<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DeepLinkTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name_key')->unique();
                $table->string('name_en');
                $table->string('name_ar');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('first_name')->nullable();
                $table->string('last_name')->nullable();
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->unsignedBigInteger('role_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('user_profiles')) {
            Schema::create('user_profiles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->text('bio')->nullable();
                $table->text('description')->nullable();
                $table->unsignedBigInteger('profile_photo_id')->nullable();
                $table->boolean('verified')->default(false);
                $table->string('language_pref')->nullable();
                $table->boolean('terms_accepted')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('teacher_info')) {
            Schema::create('teacher_info', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('teacher_id');
                $table->text('bio')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('attachments')) {
            Schema::create('attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('file_path');
                $table->string('file_name')->nullable();
                $table->string('file_type')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('attached_to_type')->nullable();
                $table->timestamps();
            });
        }
    }

    public function test_apple_app_site_association_returns_valid_json_without_redirects(): void
    {
        $response = $this->get('/.well-known/apple-app-site-association');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/json')
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonPath('applinks.details.0.appID', 'S6P2Z22J9Q.com.ewangeniuses.ewanapp')
            ->assertJsonPath('applinks.details.0.paths.0', '/teacher/*')
            ->assertJsonPath('applinks.details.0.paths.1', '/teachers/*')
            ->assertJsonPath('webcredentials.apps.0', 'S6P2Z22J9Q.com.ewangeniuses.ewanapp');
    }

    public function test_assetlinks_json_returns_valid_android_app_links_payload(): void
    {
        config(['deeplink.android.sha256_cert_fingerprints' => ['AA:BB:CC:DD']]);

        $response = $this->get('/.well-known/assetlinks.json');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/json')
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonPath('0.relation.0', 'delegate_permission/common.handle_all_urls')
            ->assertJsonPath('0.target.namespace', 'android_app')
            ->assertJsonPath('0.target.package_name', 'com.ewan_mobile_app')
            ->assertJsonPath('0.target.sha256_cert_fingerprints.0', 'AA:BB:CC:DD');
    }

    public function test_teacher_deep_link_page_renders_profile_metadata_and_store_fallback(): void
    {
        Role::firstOrCreate(
            ['id' => 3],
            ['name_key' => 'teacher', 'name_en' => 'Teacher', 'name_ar' => 'معلم']
        );

        $teacher = User::create([
            'first_name' => 'أحمد',
            'last_name' => 'الغامدي',
            'email' => 'deeplink_teacher_' . uniqid() . '@example.com',
            'password' => Hash::make('secret123'),
            'role_id' => 3,
            'is_active' => 1,
        ]);

        UserProfile::create([
            'user_id' => $teacher->id,
            'bio' => 'معلم رياضيات بخبرة 10 سنوات',
        ]);

        Attachment::create([
            'user_id' => $teacher->id,
            'attached_to_type' => 'profile_picture',
            'file_name' => 'avatar.jpg',
            'file_path' => 'images/profile_photos/avatar.jpg',
            'file_type' => 'image/jpeg',
            'file_size' => 1024,
        ]);

        foreach (['/teacher/' . $teacher->id, '/teachers/' . $teacher->id] as $path) {
            $response = $this->get($path);

            $response->assertStatus(200)
                ->assertSee('أحمد الغامدي')
                ->assertSee('معلم رياضيات بخبرة 10 سنوات')
                ->assertSee('ewan://teacher/' . $teacher->id, false)
                ->assertSee('https://apps.apple.com/app/id6754520719', false)
                ->assertSee('https://play.google.com/store/apps/details?id=com.ewan_mobile_app', false)
                ->assertSee('storage/images/profile_photos/avatar.jpg', false)
                ->assertSee('window.location.replace', false);
        }
    }

    public function test_teacher_deep_link_returns_404_for_missing_or_inactive_teacher(): void
    {
        Role::firstOrCreate(
            ['id' => 3],
            ['name_key' => 'teacher', 'name_en' => 'Teacher', 'name_ar' => 'معلم']
        );

        $inactiveTeacher = User::create([
            'first_name' => 'معلم',
            'last_name' => 'غير نشط',
            'email' => 'inactive_teacher_' . uniqid() . '@example.com',
            'password' => Hash::make('secret123'),
            'role_id' => 3,
            'is_active' => 0,
        ]);

        $this->get('/teacher/' . $inactiveTeacher->id)
            ->assertStatus(404)
            ->assertDontSee('window.location.replace', false);

        $this->get('/teacher/999999999')
            ->assertStatus(404)
            ->assertDontSee('window.location.replace', false);
    }

    public function test_existing_authenticated_teacher_routes_are_not_shadowed(): void
    {
        $response = $this->get('/teacher/dashboard');

        $response->assertStatus(302);
    }
}
