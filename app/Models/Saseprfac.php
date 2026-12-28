<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Saseprfac extends Model
{
    use HasFactory;
    protected $table    = 'saseprfac';
    protected $fillable = ['tipofac', 'numerod', 'nroserial', 'nrolinea', 'nrolineac', 'coditem', 'codubic', 'fk_sucursal', 'compraprov'];
}
