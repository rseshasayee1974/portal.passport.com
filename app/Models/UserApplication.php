<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['api_user_id', 'email_address', 'phone', 'application_id',  'status'])]
class UserApplication extends Model
{
    protected $table = 'user_applications';

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}