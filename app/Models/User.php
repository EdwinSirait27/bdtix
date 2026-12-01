<?php

namespace App\Models;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;
    protected $connection = 'hrx';
    protected $table = 'users';
    protected $guard_name = 'web';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'username',
        'password',
        'active_role_bdtix',
        'all_roles_bdtix',
    ];
    protected $hidden = [
        'password',
        'remember_token',
    ];
    protected $casts = [
    'all_roles_bdtix' => 'array',
];
    public function employee()
    {
         return $this->belongsTo(Employee::class, 'employee_id');
    }
    public const ACTIVE_STATUSES = ['Active', 'Pending', 'Mutation'];
    public const ACCESS_ROLES    = ['human', 'admin', 'executor'];

    // Alasan akun tidak boleh masuk, atau null bila boleh. Dipakai saat login dan di setiap request.
    public function accessDeniedReason(): ?string
    {
        $employee = $this->employee;

        if ($this->deleted_at || ! $employee || $employee->deleted_at
            || ! in_array($employee->status, self::ACTIVE_STATUSES, true)) {
            return 'Account is inactive';
        }

        if (! $this->hasAnyRole(self::ACCESS_ROLES)) {
            return 'Account has no access role. Please contact Edwin Sirait.';
        }

        return null;
    }

    public function findForAuth($username)
    {
        return $this->where('username', $username)->first();
    }
}
