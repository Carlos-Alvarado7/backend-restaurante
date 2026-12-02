<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsuarioAuth extends Model
{
    protected $connection = 'auth';
    protected $table = 'usuarios';
}
