<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => $this->relationLoaded('user') ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ] : null,
            'action' => $this->action,
            'module_name' => $this->module_name,
            'description' => $this->description,
            'ip_address' => $this->ip_address,
            'created_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
        ];
    }
}
