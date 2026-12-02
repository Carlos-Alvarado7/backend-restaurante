<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MesaRemota extends Model
{
    protected $connection = 'reservas';
    protected $table = 'mesas';
}
