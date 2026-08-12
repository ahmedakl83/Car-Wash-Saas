<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WashCenter extends Model
{
    //
    protected $fillable = ['name', 'address', 'phone', 'logo_path', 'qr_code_path'];

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
