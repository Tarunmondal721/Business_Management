<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

/**
 * Deliberately has no tenant global scope (authentication must be able to load it);
 * tenant pages query users through User::inCompany().
 */
#[Fillable(['name', 'email', 'password', 'phone', 'status', 'company_id', 'branch_id', 'role_id', 'role_name', 'profile_image'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopeInCompany($query, ?int $companyId = null)
    {
        return $query->where('users.company_id', $companyId ?? \App\Support\Tenant::id());
    }

    /** The company owner role implicitly holds every tenant permission. */
    public function isOwner(): bool
    {
        return $this->is_super_admin || $this->hasRole('admin');
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->profile_image && Storage::disk('public')->exists('users/'.$this->profile_image)
            ? asset('storage/users/'.$this->profile_image)
            : asset('assets/images/profile/profile-image.png');
    }
}
