<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;
    protected $fillable = ['email', 'password', 'role', 'active'];
    protected $hidden = ['password', 'remember_token'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }
    public function auditEntries() { return $this->hasMany(AuditEntry::class); }
    public function tenant() { return $this->hasOne(Tenant::class); }
    public function isStaff(): bool { return $this->role === 'staff'; }
    public function activate(): void { $this->update(['active' => true]); }
    public function deactivate(): void { $this->update(['active' => false]); }
}
