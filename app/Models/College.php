<?php

namespace App\Models;

class College extends BaseModel
{
    protected static bool $tenantScoped = false;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'subscription_expires_at' => 'date',
            'module_toggles' => 'array',
        ];
    }

    public function isSchool(): bool
    {
        return $this->institution_type === 'school';
    }

    public function isModuleEnabled(string $module): bool
    {
        $toggles = $this->module_toggles ?? [];
        if (array_key_exists($module, $toggles)) {
            return (bool) $toggles[$module];
        }

        $schoolOnly = ['homework', 'ptm', 'promotion'];
        $collegeOnly = ['placements', 'accreditation', 'research'];

        if ($this->isSchool()) {
            return ! in_array($module, $collegeOnly, true);
        }

        return ! in_array($module, $schoolOnly, true);
    }

    public function campus()
    {
        return $this->belongsTo(Campus::class);
    }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function isSuspendedOrExpired(): bool
    {
        if ($this->subscription_status === 'Suspended') {
            return true;
        }

        if ($this->subscription_expires_at && $this->subscription_expires_at->isPast() && $this->subscription_status !== 'Grace') {
            return true;
        }

        return false;
    }

    public function needsRenewalWarning(): bool
    {
        if ($this->subscription_status === 'Grace') {
            return true;
        }

        if ($this->subscription_expires_at && ! $this->subscription_expires_at->isPast()) {
            return $this->subscription_expires_at->diffInDays(now()) <= 14;
        }

        return false;
    }
}
