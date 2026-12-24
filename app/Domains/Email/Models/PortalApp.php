<?php

namespace App\Domains\Email\Models;

use App\Models\Traits\Uuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PortalApp extends Model
{
  use HasFactory;
  use Uuid;

  public const STATUS_ACTIVE = 'active';
  public const STATUS_REVOKED = 'revoked';

  /**
   * Services an app's API keys may use. To add one, list it here
   * and protect its routes with the 'api.key:{scope}' middleware.
   */
  public const SCOPES = [
    'email' => 'Email',
    'inventory' => 'Inventory',
  ];

  protected $table = 'portal_apps';

  protected $fillable = [
    'name',
    'status',
    'scopes',
  ];

  protected $casts = [
    'scopes' => 'array',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
  ];

  protected $keyType = 'string';
  public $incrementing = false;
  protected $uuidName = 'id';

  public function hasScope(string $scope): bool
  {
    return in_array($scope, $this->scopes ?? [], true);
  }

  public function apiKeys()
  {
    return $this->hasMany(ApiKey::class);
  }

  public function activeKeys()
  {
    return $this->apiKeys()
      ->whereNull('revoked_at')
      ->where(function ($query) {
        $query->whereNull('expires_at')
          ->orWhere('expires_at', '>=', now());
      });
  }

  public function expiredKeys()
  {
    return $this->apiKeys()
      ->where('expires_at', '<', now())
      ->whereNull('revoked_at');
  }

  public function revokedKeys()
  {
    return $this->apiKeys()->whereNotNull('revoked_at');
  }

  public function deliveryLogs()
  {
    return $this->hasMany(EmailDeliveryLog::class);
  }

  public function scopeActive($query)
  {
    return $query->where('status', self::STATUS_ACTIVE);
  }
}
