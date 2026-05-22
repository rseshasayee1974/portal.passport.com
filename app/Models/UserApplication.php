<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['api_user_id', 'email_address', 'phone', 'application_id', 'role', 'status', 'api_data'])]
class UserApplication extends Model
{
    protected $table = 'user_applications';

    protected $casts = [
        'api_data' => 'array',
    ];

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}