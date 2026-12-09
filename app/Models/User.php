<?php

namespace App\Models;

use finfo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'password',
        'photo',
        'role',
    ];

    protected $hidden = ['password', 'remember_token', 'photo'];

    protected $appends = ['full_name'];

    public function getFullNameAttribute(): string
    {
        return trim("{$this->prenom} {$this->nom}");
    }

    public function profilePhotoDataUri(): ?string
    {
        if (! is_string($this->photo) || $this->photo === '') {
            return null;
        }

        $decoded = base64_decode($this->photo, true);
        $rawPhoto = $decoded !== false && $this->isImageData($decoded) ? $decoded : $this->photo;
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($rawPhoto);

        return is_string($mime) && in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)
            ? 'data:'.$mime.';base64,'.base64_encode($rawPhoto)
            : null;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class, 'user_id');
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class, 'user_id');
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class, 'user_id');
    }

    public function assignedMaintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class, 'technicien_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
}

    private function isImageData(string $data): bool
    {
        return str_starts_with($data, "\xFF\xD8\xFF")
            || str_starts_with($data, "\x89PNG\r\n\x1A\n")
            || str_starts_with($data, 'GIF8')
            || str_starts_with($data, 'RIFF') && substr($data, 8, 4) === 'WEBP';
    }
}
