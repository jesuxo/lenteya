<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewSaexis extends Model
{
    use HasFactory;
    protected $table    = 'newsaexis';
    protected $fillable = ['codubic', 'codprod', 'existen', 'fk_sucursal'];
}
