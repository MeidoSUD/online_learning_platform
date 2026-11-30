<?php

namespace App\Models;

use App\Traits\Favoriter;
use App\Traits\HasInAppPurchases;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;
use MacsiDigital\API\Support\Relations\Relation;
use PhpParser\Node\Expr\AssignOp\Mod;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, Favoriter, HasInAppPurchases, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'nationality',
        'timezone',
        'phone_number',
        'gender',
        'teacher_type',
        'password',
        'role_id',
        'fcm_token',
        'verified',
        'verification_code',
        'profile_completed',
        'agora_chat_uid',
        'notional_id',
        'is_active',
        'social_provider',
        'social_provider_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['name', 'has_active_subscription'];

    public function getNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'profile_completed' => 'boolean',
    ];

    // Example relationship for user_type (if needed)
    public function user_type()
    {
        return $this->hasOne(UserType::class, 'id', 'user_type_id');
    }


    public function teacherServices()
    {
        return $this->hasMany(TeacherServices::class, 'teacher_id');
    }

    public function generalServices()
    {
        return $this->hasMany(TeacherGeneralService::class, 'teacher_id');
    }

    public function hiddenServices()
    {
        return $this->hasMany(UserHiddenService::class, 'user_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'reviewed_id');
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    public function profile()
    {
        return $this->hasOne(UserProfile::class, 'user_id');
    }

    public function getProfilePictureAttribute()
    {
        $attachment = $this->attachments()
            ->where('attached_to_type', 1)
            ->latest()
            ->first();

        return $attachment ? $attachment->file_path : null;
    }
    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'user_id');
    }
    public function teacherInfo()
    {
        return $this->hasOne(TeacherInfo::class, 'teacher_id');
    }
    public function teacherClasses()
    {
        return $this->hasMany(TeacherTeachClasses::class, 'teacher_id');
    }
    public function wallet()
    {
        return $this->hasOne(Wallet::class, 'user_id');
    }
    public function teacherSubjects()
    {
        return $this->hasMany(TeacherSubject::class, 'teacher_id');
    }
    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'teacher_subjects', 'teacher_id', 'subject_id');
    }
    
    /**
     * Get all languages taught by this teacher
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function teacherLanguages()
    {
        return $this->hasMany(TeacherLanguage::class, 'teacher_id');
    }

    public function teacherAbilities()
    {
        return $this->hasMany(TeacherAbility::class, 'teacher_id');
    }
    
    public function availableSlots()
    {
        return $this->hasMany(AvailabilitySlot::class, 'teacher_id');
    }

    public function groupClassAvailabilitySlots()
    {
        return $this->hasMany(GroupClassAvailabilitySlot::class, 'teacher_id');
    }
    public function role()
    {
        return $this->hasOne(Role::class, 'id', 'role_id');
    }
    public function paymentMethods()
    {
        return $this->hasMany(UserPaymentMethod::class, 'user_id');
    }

    /**
     * Teacher bank account stored in user_payment_methods table.
     * We consider a bank account entry when bank_id is present.
     */
    public function teacherBankAccount()
    {
        return $this->hasOne(\App\Models\UserPaymentMethod::class, 'user_id')
            ->whereNotNull('bank_id');
    }


    public function defaultPaymentMethod()
    {
        return $this->hasOne(UserPaymentMethod::class, 'user_id')->where('is_default', true);
    }

    // function that return only the path of profile photo
    public function getProfilePhotoPathAttribute()
    {
        $attachment = $this->attachments()
            ->where('attached_to_type', 1)
            ->where('user_id', $this->id)
            ->latest()
            ->first();

        return $attachment ? $attachment->file_path : null;
    }

    /**
     * Get all support tickets created by this user
     */
    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class, 'user_id');
    }

    /**
     * Get all support ticket replies made by this user
     */
    public function supportTicketReplies()
    {
        return $this->hasMany(SupportTicketReply::class, 'user_id');
    }

    /**
     * Get institute information if user is an institute teacher
     */
    public function institute()
    {
        return $this->hasOne(TeacherInstitute::class, 'user_id');
    }

    public function favoriters(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'favorites',
            'favoriteable_id',
            'user_id'
        )->where('favoriteable_type', static::class);
    }

    public function hasBeenFavoritedBy(User $user): bool
    {
        return $this->favoriters()->where('user_id', $user->getKey())->exists();
    }

    public function subscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Subscription::class, 'student_id');
    }

    public function activeSubscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->subscriptions()->where('status', Subscription::STATUS_ACTIVE);
    }

    public function marketingSubscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TeacherMarketingSubscription::class, 'teacher_id');
    }

    public function activeMarketingSubscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TeacherMarketingSubscription::class, 'teacher_id')
            ->where('status', TeacherMarketingSubscription::STATUS_ACTIVE)
            ->where(function ($q) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            })
            ->latest('id');
    }

    public function getHasActiveSubscriptionAttribute(): bool
    {
        if ($this->relationLoaded('activeMarketingSubscription')) {
            return !is_null($this->activeMarketingSubscription);
        }
        return $this->activeMarketingSubscription()->exists();
    }

    public function getIsBoostedAttribute(): bool
    {
        return $this->has_active_subscription;
    }

    /**
     * Get user resolved timezone name (e.g. 'Asia/Riyadh', 'Africa/Cairo', 'Asia/Dubai')
     */
    public function getTimezoneNameAttribute(): string
    {
        if ($this->timezone && \App\Helpers\CountryTimezone::isValidTimezone($this->timezone)) {
            return $this->timezone;
        }

        if ($this->nationality) {
            return \App\Helpers\CountryTimezone::fromCountry(null, $this->nationality);
        }

        return config('app.timezone', 'Asia/Riyadh');
    }

    /**
     * Get user's current UTC offset string (e.g. '+03:00', '+02:00', '-05:00')
     */
    public function getTimezoneOffsetAttribute(): string
    {
        return \App\Helpers\CountryTimezone::getOffset($this->timezone_name);
    }
}
