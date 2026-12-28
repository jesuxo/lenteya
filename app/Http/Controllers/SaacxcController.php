<?php

namespace App\Http\Controllers;

use App\Models\Saacxc;
use Illuminate\Http\Request;

class SaacxcController extends Controller
{
    public function index()
    {
        //
    }

    public function cuentaxcobrar(Request $request)
    {
        $sucursalid = str_replace("300","",$request->sucursal);
        $cuentasporcobrar = $request->cuentasporcobrar;
        $cuentasporcobrar = json_decode($cuentasporcobrar);

        if(isset($cuentasporcobrar)){
            foreach ($cuentasporcobrar as $cxc){

                if(isset($cxc->NroUnico)){
                    $record = Saacxc::where(['NroUnico'=>  $cxc->NroUnico, 'fk_sucursal'=> $sucursalid])->first();

                    if(!isset($record->id))
                        $record = new Saacxc();

                    $aux = (array) $cxc;
                    $record->fill($aux) ;

                    $record->fk_sucursal = $sucursalid ;

                    $record->save();
                }
            }
        }

        return response()->json(['success' => 'success', 'updated' => 1], 200);
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        //
    }

    public function show(Saacxc $saacxc)
    {
        //
    }

    public function edit(Saacxc $saacxc)
    {
        //
    }

    public function update(Request $request, Saacxc $saacxc)
    {
        //
    }

    public function destroy(Saacxc $saacxc)
    {
        //
    }
}
