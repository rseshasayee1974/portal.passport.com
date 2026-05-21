<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'last_login_at' => $this->last_login_at ? $this->last_login_at->toIso8601String() : null,
            'created_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->toIso8601String() : null,
            'applications' => $this->relationLoaded('applications') ? $this->applications->map(function($app) {
                return [
                    'id' => $app->id,
                    'app_name' => $app->app_name,
                    'app_code' => $app->app_code,
                    'domain' => $app->domain,
                    'role' => $app->pivot->role,
                    'status' => $app->pivot->status
                ];
            }) : null,
        ];
    }
}
