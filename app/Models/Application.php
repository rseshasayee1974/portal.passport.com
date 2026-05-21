<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['app_name', 'app_code', 'domain', 'description', 'status'])]
class Application extends Model
{
    /**
     * Users assigned to this application.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_applications', 'application_id', 'email_address', 'id', 'email')
                    ->withPivot('role', 'status')
                    ->withTimestamps();
    }
}
