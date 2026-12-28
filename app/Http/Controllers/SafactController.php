<?php

namespace App\Http\Controllers;

use App\Models\Safact;
use App\Models\Saipavta;
use App\Models\Saitemfac;
use App\Models\Saseprfac;
use App\Models\Sasucursal;
use Illuminate\Http\Request;

class SafactController extends Controller
{
    public function documento(Request $request)
    {
        $sucursalid = str_replace("300","",$request->sucursal);
        $facturas = $request->facturas;
        $facturas = json_decode($facturas);
        $vector   = [];

            if(isset($facturas)){
                foreach ($facturas as $fac){

                    if(isset($fac->nrounico)){
                        $record = Safact::where(['nrounico'=>  $fac->nrounico, 'fk_sucursal'=> $sucursalid])->first();

                        $additems = 0;
                        $aux = (array) $fac;

                        if(isset($record) and isset($record->id) and $record->id >0){
                            $record = Safact::find($record->id);
                            $record->fill($aux) ;
                            $record->save();
                            $vector[$fac->nrounico] = 1;
                        }else{

                            $record = new Safact();
                            $record->fill($aux) ;
                            $additems = 1;

                            $record->fk_sucursal = $sucursalid ;

                            if($additems and isset($fac->allitems)){
                                foreach ($fac->allitems as $allitem){
                                    $newitem = new Saitemfac();
                                    $auxitem = (array) $allitem;
                                    $newitem->fill($auxitem);
                                    $newitem->fk_sucursal = $sucursalid ;
                                    $newitem->save();
                                }
                            }

                            if($additems and isset($fac->tarjetas)){
                                foreach ($fac->tarjetas as $tarjeta){
                                    $newtar  = new Saipavta();
                                    $auxitem = (array) $tarjeta;
                                    $newtar->fill($auxitem);
                                    $newtar->fk_sucursal = $sucursalid ;
                                    $newtar->save();
                                }
                            }

                            if($additems and isset($fac->seriales)){
                                foreach ($fac->seriales as $seriales){
                                    $newser = new Saseprfac();
                                    $auxser = (array) $seriales;
                                    $newser->fill($auxser);
                                    $newser->fk_sucursal = $sucursalid ;
                                    $newser->save();
                                }
                            }

                            $record->save();
                            $vector[$fac->nrounico] = 1;
                        }
                    }
                }
                return response()->json(['success' => 'success', 'vector' => $vector], 200);
            }

        return response()->json(['json' => 'json', ], 200);
    }

    public function index()
    {
        //
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        //
    }

    public function show(Safact $safact)
    {
        //
    }

    public function edit(Safact $safact)
    {
        //
    }

    public function update(Request $request, Safact $safact)
    {
        //
    }

    public function destroy(Safact $safact)
    {
        //
    }

    public function getcount(Request $request)
    {
        $fecha      = $request->fecha;
        $sucursalid = str_replace("300","",$request->sucursal);
        $sucursal   = Sasucursal::find($sucursalid);
        $comercial  = $sucursal->fk_comercial;

        $count = Safact::selectRaw("fk_sucursal")
            ->with(['vendedor','cliente','sucursal.comercial'])
            ->whereRaw(" TipoFac in('A','B','Z','W') and fk_sucursal = $sucursalid")
            ->whereBetween('fechat', [$fecha.' 00:00:00.00', $fecha.' 23:58:22.00'])
            ->whereHas('sucursal.comercial', function($q) use ($comercial) {
                $q->where('fk_comercial',$comercial);
            })
            ->groupBy(['fk_sucursal'])->count();

        return response()->json(['success'=>'success', 'conteo'=> $count]);
    }
}
