<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ["settings" => "array", "modules" => "array", "subscription_ends_at" => "date"];

    public function plan() { return $this->belongsTo(Plan::class); }
    public function users() { return $this->hasMany(User::class); }

    public function hasModule(string $module): bool
    {
        foreach ([$this->modules, $this->plan?->modules] as $allowed) {
            if (is_array($allowed) && ! in_array($module, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key) ?? $default;
    }

    public function isSubscriptionActive(): bool
    {
        return $this->subscription_status !== "suspended"
            && (! $this->subscription_ends_at || $this->subscription_ends_at->endOfDay()->isFuture());
    }
}
