<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sapagcxc extends Model
{
    use HasFactory;
    protected $table    = 'sapagcxc';
    protected $fillable = ['fk_sucursal', 'NumeroD', 'TipoCxc', 'NroPpal',
        'Monto', 'NroUnico', 'Descrip', 'codclie','FechaE','montodolar'];

    public function sucursal  (){
        return $this->belongsTo(Sasucursal::class, 'fk_sucursal', 'id');
    }

    public function cxc  (){
        return $this->belongsTo(Saacxc::class, 'NroPpal', 'nrounico');
    }

}
