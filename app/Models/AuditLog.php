<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string|null $user_name
 * @property string|null $user_email
 * @property string $request_id
 * @property string $method
 * @property string|null $route_name
 * @property string $path
 * @property array<string, mixed>|null $route_parameters
 * @property array<string, mixed>|null $request_data
 * @property int $status_code
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property int $duration_ms
 * @property Carbon $occurred_at
 */
#[Fillable([
    'user_id',
    'user_name',
    'user_email',
    'request_id',
    'method',
    'route_name',
    'path',
    'route_parameters',
    'request_data',
    'status_code',
    'ip_address',
    'user_agent',
    'duration_ms',
    'occurred_at',
])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'route_parameters' => 'array',
            'request_data' => 'array',
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
