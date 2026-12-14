<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeBlockTranslation extends Model
{
    public $timestamps = false;

    protected $fillable = ['title', 'subtitle', 'content'];
}
