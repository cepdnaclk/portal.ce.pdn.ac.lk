<?php

namespace App\Http\Controllers\Backend;

use App\Domains\Email\Models\ApiKey;
use App\Domains\Email\Models\PortalApp;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PortalAppsController extends Controller
{
  public function index()
  {
    return view('backend.portal-apps.index');
  }

  public function keys(PortalApp $portalApp)
  {
    $portalApp->load(['apiKeys' => function ($query) {
      $query->orderByDesc('created_at');
    }]);

    return view('backend.portal-apps.keys.index', compact('portalApp'));
  }

  public function store(Request $request)
  {
    $data = $request->validate([
      'name' => ['required', 'string', 'max:255'],
      'status' => ['nullable', 'in:active,revoked'],
    ] + $this->scopeRules());

    $data['status'] = $data['status'] ?? PortalApp::STATUS_ACTIVE;

    PortalApp::create($data + ['scopes' => []]);

    return redirect()->route('dashboard.services.apps')
      ->withFlashSuccess('Portal app created.');
  }

  public function updateScopes(Request $request, PortalApp $portalApp)
  {
    $data = $request->validate($this->scopeRules());

    // No box ticked sends nothing, which means no access
    $portalApp->update(['scopes' => $data['scopes'] ?? []]);

    return redirect()->route('dashboard.services.apps.keys', $portalApp)
      ->withFlashSuccess('Scopes updated.');
  }

  public function generateKey(Request $request, PortalApp $portalApp)
  {
    $data = $request->validate([
      'expires_at' => ['nullable', 'date'],
    ]);

    $expiresAt = isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : null;

    [$apiKey, $plain] = ApiKey::issue($portalApp, $expiresAt);

    return redirect()->route('dashboard.services.apps.keys', $portalApp)
      ->withFlashSuccess('API key generated. Copy it now; it will not be shown again.')
      ->with('new_api_key', [
        'portal_app_id' => $portalApp->id,
        'key' => $plain,
        'key_id' => $apiKey->id,
      ]);
  }

  public function revokeKey(ApiKey $apiKey)
  {
    $portalApp = $apiKey->portalApp;
    $apiKey->forceFill(['revoked_at' => now()])->save();

    return redirect()->route('dashboard.services.apps.keys', $portalApp)
      ->withFlashSuccess('API key revoked.');
  }

  public function destroy(PortalApp $portalApp)
  {
    $portalApp->delete();

    return redirect()->route('dashboard.services.apps')
      ->withFlashSuccess('Portal app deleted.');
  }

  private function scopeRules(): array
  {
    return [
      'scopes' => ['nullable', 'array'],
      'scopes.*' => [Rule::in(array_keys(PortalApp::SCOPES))],
    ];
  }
}
