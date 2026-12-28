<?php

namespace App\Http\Controllers;

use App\Exports\SaprodExport;
use App\Imports\SaprodUpdate;
use App\Models\NewSaexis;
use App\Models\Sacomercial;
use App\Models\Sainsta;
use App\Models\Saitemfac;
use App\Models\Saprod;
use App\Models\Saprodsucursal;
use App\Models\Saserv;
use App\Models\Sasucursal;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Maatwebsite\Excel\Facades\Excel;
use function Symfony\Component\Translation\t;

class SaprodController extends Controller
{
    public function inventarios(Request $request){
        $comercialid = session('comercialid');
        if(!$comercialid) {
            session(['comercialid' => 1]);
            $comercialid = 1;
        }

        $sqlcostoinv = "

                           SELECT sum((a.preciod + a.preciod2)*b.existen) as suma, c.descrip
                                    from   saprod a , newsaexis b, sasucursal c
                                    where  a.codprod = b.codprod
                                    and b.fk_sucursal = c.id
                                    and a.comercial = $comercialid
                                    and c.fk_comercial = $comercialid
                                group by  c.descrip order by c.descrip


                                    ";

        $costoinven = DB::select($sqlcostoinv);

        return view('reporteInventarios', compact('costoinven') );
    }

    public function saprodexport($codalte)
    {
        $file = Excel::download(new SaprodExport($codalte), 'productos.xlsx');

        return $file;
    }

    public function buscarproductoget($codprod, $comercial){

        $producto   = Saprod::where(['codprod'=>$codprod, "comercial" => $comercial])->first();
        session(['comercialid' => $comercial]);
        if(isset($producto) and isset($producto->id)){
            $instancias = Sainsta::selectRaw("concat( repeat('&nbsp;',((nivel-1)*4)), Descrip ) as label, descrip, id, nivel, codinst ")
                ->with(['padre'])
                ->whereRaw('tipoins = 0')
                ->orderBy('codalte','asc')->get();

            $id = $producto->id;
            return view('product-edit', compact('instancias','producto', 'id'));
        }else{
            return response()->redirectTo('index');
        }

    }

    public function updateSaprodData(Request $request)
    {
        $request->validate([
            'import_file' => [
                'required',
                'file'
            ],
        ]);

        Excel::import(new SaprodUpdate(), $request->file('import_file'));

        return redirect()->back()->with('status', 'Archivo Procesado Exitosamente');
    }


    public function index(Request $request)
    {
        $materialcheck = '';
        $comercialid = session('comercialid');
        if(!$comercialid) {
            session(['comercialid' => 1]);
            $comercialid = 1;
        }

        $allowedTabs = ['tab1', 'tab2', 'tab3', 'tab33'];
        $tab = (isset($request->tab) && in_array($request->tab, $allowedTabs)) ? $request->tab : '';
        $ins = (isset($request->ins))?$request->ins : 0;
        $ter = (isset($request->ins))?$request->creartermiandos : 0;
        $sem = (isset($request->ins))?$request->crearsemitermiandos : 0;
        $ojo = (isset($request->ojo))?substr($request->ojo,0,3) : '';
        $material    = (isset($request->material)   )? $request->material    : '';
        $tabmaterial = (isset($request->tabmaterial))? $request->tabmaterial : '';

        $arr = [];
        $auxojo = $ojo ;
        if($ojo == 'Amb')
            $auxojo = '';

        if(!is_numeric($ins) or !$tab)
            $ins = 0;

        if($ter == 1 and $ins > 0){

            $descripterminado = strtoupper("T-".$request->descripterminado)." $auxojo";
            $desdeesfera      = (isset($request->desdeesfera   ))?  $request->desdeesfera    : 0;
            $hastaesfera      = (isset($request->hastaesfera   ))?  $request->hastaesfera    : 0;
            $desdecilindro    = (isset($request->desdecilindro ))?  $request->desdecilindro  : 0;
            $hastacilindro    = (isset($request->hastacilindro ))?  $request->hastacilindro  : 0;
            $desdeadicion     = (isset($request->desdeadicion  ))?  $request->desdeadicion   : 0;
            $hastaadicion     = (isset($request->hastaadicion  ))?  $request->hastaadicion   : 0;
            $costoterminado   = (isset($request->costoterminado))?  $request->costoterminado : 0;
            $precioterminado  = (isset($request->precioterminado))? $request->precioterminado: 0;
            $marcaterminado   = (isset($request->marcaterminado))?  $request->marcaterminado :'';
            $esexento         = (isset($request->esexento))?        $request->esexento       : 0;


            for($i = $desdeesfera; $i <= $hastaesfera; $i= $i+0.25){
                $cadenaprin = "";
                if($i >0){ $cadenaprin = "+";}

                $cadenaprin .= number_format($i,2,'.','');

                if($desdecilindro != 0 || $hastacilindro != 0){
                    for($j = $desdecilindro; $j<=$hastacilindro; $j= $j+0.25){
                        $auxj = number_format($j,2,'.','');
                        array_push($arr, "$cadenaprin$auxj  $descripterminado");
                    }
                }

                if($desdecilindro == $hastacilindro and $hastacilindro == 0){

                    if($desdeadicion == 0 and $desdeadicion == $hastaadicion){
                        $cadenaprin .= "0.00";
                        array_push($arr, "$cadenaprin $descripterminado");
                    }else{
                        for($h = $desdeadicion; $h <= $hastaadicion; $h= $h+0.25){
                            $auxh = number_format($h,2,'.','');
                            array_push($arr, "$cadenaprin ADD+$auxh $descripterminado");
                        }
                    }
                }
                $cadenaprin = "";

            }

            $product    = Saprod::where(['comercial'=> 1, 'codinst' => $ins])
                ->orderBy('id', 'desc')->first();

            $instancia  = Sainsta::where('codinst', $ins)->first();
            $codalte = explode('.', $instancia->codalte);

            $len = count($codalte);
            $cod = $codalte[$len-2];
            $last = 0;

            if(isset($product) and $product->codprod != ''){
                $last = $product->codprod;
                $last = substr($last, 3, 4);
            }

            $last     = $last + 1;
            $cod      = $this->lpad($cod , 3);
            $numprx   = $this->lpad($last, 4);

            $creados  = 0;
            $omitidos = 0;

            foreach ($arr as $key => $value) {

                $comerciales = Sacomercial::get();

                foreach ($comerciales as $comercial){

                    $norm = fn($s) => preg_replace('/\s+/', ' ', trim($s));

                    $existe = Saprod::where('comercial', $comercial->id)
                        ->where('codinst', $ins)
                        ->get()
                        ->contains(function ($p) use ($value, $norm) {
                            return $norm($p->descrip) === $norm($value);
                        });

                    if ($existe) {
                        if ($comercial->id == 1) $omitidos++; // contar solo una vez
                        continue;
                    }

                    $newprod = new Saprod();
                    $newprod->descrip   = $value;
                    if($comercial->id == 1){
                        $newprod->costod    = $precioterminado;
                        $newprod->costod2   = $precioterminado;
                        $newprod->costod3   = $precioterminado;
                        $newprod->preciod   = $costoterminado;
                    }
                    $newprod->marca     = strtoupper($marcaterminado);
                    $newprod->codinst   = $ins;
                    $newprod->esexento  = $esexento;
                    $newprod->codprod   = "$cod$numprx";
                    $newprod->material  = "Terminado";
                    $newprod->ojo       = "$ojo";
                    $newprod->comercial = $comercial->id;
                    $newprod->save();

                    if ($comercial->id == 1) $creados++;

                    $numprx++;
                    $numprx   = $this->lpad($numprx, 4);
                }


            }

            session()->flash('success', "Productos creados: {$creados}. Omitidos (ya existían): {$omitidos}.");

            $ins = 0;
        }

        if($sem == 1 and $ins > 0){
            $descripsemiterminado = strtoupper("S-". $request->descripsemiterminado)." $ojo";
            $desdebase        = (isset($request->desdebase     ))?  $request->desdebase    : 0;
            $hastabase        = (isset($request->hastabase     ))?  $request->hastabase    : 0;
            $desdeadicion     = (isset($request->desdeadicion  ))?  $request->desdeadicion : 0;
            $hastaadicion     = (isset($request->hastaadicion  ))?  $request->hastaadicion : 0;
            $costosemiterminado   = (isset($request->costosemiterminado))?  $request->costosemiterminado : 0;
            $preciosemiterminado  = (isset($request->preciosemiterminado))? $request->preciosemiterminado: 0;
            $marcasemiterminado   = (isset($request->marcasemiterminado))?  $request->marcasemiterminado :'';
            $esexento         = (isset($request->esexento))?        $request->esexento       : 0;

            for($i = $desdebase; $i <= $hastabase; $i= $i+2){
                $cadenaprin = "";
                if($i >0){ $cadenaprin .= "+";}

                $cadenaprin .= number_format($i,2,'.','');

                if($desdeadicion == 0 and $desdeadicion == $hastaadicion){
                    $cadenaprin .= "0.00";
                    array_push($arr, "$cadenaprin $descripsemiterminado");
                }else{
                    for($h = $desdeadicion; $h <= $hastaadicion; $h= $h+0.25){
                        $auxh = number_format($h,2,'.','');
                        array_push($arr, "$cadenaprin ADD+$auxh $descripsemiterminado");
                    }
                }

            }

            $product    = Saprod::where(['comercial'=> 1, 'codinst' => $ins])
                ->orderBy('id', 'desc')->first();
            $instancia  = Sainsta::where('codinst', $ins)->first();
            $codalte = explode('.', $instancia->codalte);

            $len = count($codalte);
            $cod = $codalte[$len-2];
            $last = 0;

            if(isset($product) and $product->codprod != ''){
                $last = $product->codprod;
                $last = substr($last, 3, 4);
            }

            $last     = $last + 1;
            $cod      = $this->lpad($cod , 3);
            $numprx   = $this->lpad($last, 4);

            $creados  = 0;
            $omitidos = 0;

            foreach ($arr as $key => $value) {

                $comerciales = Sacomercial::get();

                foreach ($comerciales as $comercial){

                    $norm = fn($s) => preg_replace('/\s+/', ' ', trim($s));

                    $existe = Saprod::where('comercial', $comercial->id)
                        ->where('codinst', $ins)
                        ->get()
                        ->contains(function ($p) use ($value, $norm) {
                            return $norm($p->descrip) === $norm($value);
                        });

                    if ($existe) {
                        if ($comercial->id == 1) $omitidos++;
                        continue;
                    }

                    $newprod = new Saprod();
                    $newprod->descrip   = $value;
                    if($comercial->id == 1){
                        $newprod->costod    = $preciosemiterminado;
                        $newprod->costod2   = $preciosemiterminado;
                        $newprod->costod3   = $preciosemiterminado;
                        $newprod->preciod   = $costosemiterminado;
                    }
                    $newprod->marca     = strtoupper($marcasemiterminado);
                    $newprod->esexento  = $esexento;
                    $newprod->codinst   = $ins;
                    $newprod->codprod   = "$cod$numprx";
                    $newprod->ojo       = "$ojo";
                    $newprod->material  = "Semiterminado";
                    $newprod->comercial = $comercial->id;
                    $newprod->save();

                    if ($comercial->id == 1) $creados++;

                    $numprx++;
                    $numprx   = $this->lpad($numprx, 4);
                }

            }

            session()->flash('success', "Semiterminados creados: {$creados}. Omitidos (ya existían): {$omitidos}.");

            $ins = 0;
        }

        $selected = null;
        if($ins > 0){
            $selected = Sainsta::where('codinst', $ins)->first();
        }

        $precioinstancia      = (isset($request->precioinstancia))? $request->precioinstancia : 0;
        $costoinstancia       = (isset($request->costoinstancia))? $request->costoinstancia   : 0;
        $actualizarinstancia  = (isset($request->actualizarinstancia))? $request->actualizarinstancia   : 0;

        if($actualizarinstancia > 0 and $ins > 0){


            if($tabmaterial == 'tab3'){
                $materialcheck = "Terminado";
            }
            if($tabmaterial == 'tab33'){
                $materialcheck = "Semiterminado";
            }

            try {

                $actualizados = Saprod::whereRaw("codinst = $ins and comercial = $comercialid and material = '$materialcheck'")
                    ->update([
                        'costod'  => $precioinstancia,
                        'costod2' => $precioinstancia,
                        'costod3' => $precioinstancia,
                        'preciod' => $costoinstancia
                    ]);

                session()->flash('success', "Se actualizaron {$actualizados} productos correctamente.");

                $allsucursa = Sasucursal::where('fk_comercial',$comercialid)->pluck('id')->toArray();
                $allsucursa = implode(',' , $allsucursa);

                $prodsucursal = Saprodsucursal::with('producto')
                                ->whereIn('fk_sucursal',[$allsucursa])
                                ->whereHas('producto', function($query) use($ins,$comercialid) {
                                    $query->where('codinst', $ins)->where('comercial', $comercialid);
                                })->get();

                if($prodsucursal)
                    foreach ($prodsucursal as $item){
                        $item->delete();
                    }

            } catch (\Exception $e) {
                session()->flash('error', 'Error al actualizar los productos: ' . $e->getMessage());
            }

        }

        if($tab=='tab3' or $tab=='tab33'){
            $prodinst = Saprod::where('codinst', $ins)->first();
            if(isset($prodinst)){
                $precioinstancia = $prodinst->costod;
                $costoinstancia  = $prodinst->preciod;
            }
        }

        $instancias = Sainsta::selectRaw("  Descrip as label, descrip, id, nivel, codinst , codalte")
            ->with(['padre','hijos',  'productos'])
            ->whereRaw('tipoins = 0')
            ->orderBy('codalte','asc')
            ->get();

        return view('product-list', compact('precioinstancia', 'costoinstancia', 'instancias', 'tab', 'ins', 'selected') );
    }

    public function productospreview(Request $request)
    {

        $ins = (isset($request->ins))?$request->ins : 0;
        $ter = (isset($request->ins))?$request->creartermiandos : 0;
        $sem = (isset($request->ins))?$request->crearsemitermiandos : 0;
        $ojo = (isset($request->ojo))?substr($request->ojo,0,3) : '';
        $arr = [];

        $auxojo = $ojo ;
        if($ojo == 'Amb')
            $auxojo = '' ;

        if($ter == 1 and $ins > 0){

            $descripterminado = strtoupper("T-".$request->descripterminado)." $auxojo";
            $desdeesfera      = (isset($request->desdeesfera   ))?  $request->desdeesfera   : 0;
            $hastaesfera      = (isset($request->hastaesfera   ))?  $request->hastaesfera   : 0;
            $desdecilindro    = (isset($request->desdecilindro ))?  $request->desdecilindro : 0;
            $hastacilindro    = (isset($request->hastacilindro ))?  $request->hastacilindro : 0;
            $desdeadicion     = (isset($request->desdeadicion  ))?  $request->desdeadicion  : 0;
            $hastaadicion     = (isset($request->hastaadicion  ))?  $request->hastaadicion   : 0;

            for($i = $desdeesfera; $i <= $hastaesfera; $i= $i+0.25){
                $cadenaprin = "";
                if($i >0){ $cadenaprin = "+";}

                $cadenaprin .= number_format($i,2,'.','');

                if($desdecilindro != 0 || $hastacilindro != 0){
                    for($j = $desdecilindro; $j<=$hastacilindro; $j= $j+0.25){
                        $auxj = number_format($j,2,'.','');
                        array_push($arr, "$cadenaprin$auxj  $descripterminado");

                    }
                }

                if($desdecilindro == $hastacilindro and $hastacilindro == 0){

                    if($desdeadicion == 0 and $desdeadicion == $hastaadicion){
                        $cadenaprin .= "0.00";
                        array_push($arr, "$cadenaprin $descripterminado");
                    }else{
                        for($h = $desdeadicion; $h <= $hastaadicion; $h= $h+0.25){
                            $auxh = number_format($h,2,'.','');
                            array_push($arr, "$cadenaprin ADD+$auxh $descripterminado");
                        }
                    }
                }
            }


        }

        if($sem == 1 and $ins > 0){

            $descripsemiterminado = strtoupper("S-". $request->descripsemiterminado)." $ojo";
            $desdebase        = (isset($request->desdebase     ))?  $request->desdebase    : 0;
            $hastabase        = (isset($request->hastabase     ))?  $request->hastabase    : 0;
            $desdeadicion     = (isset($request->desdeadicion  ))?  $request->desdeadicion : 0;
            $hastaadicion     = (isset($request->hastaadicion  ))?  $request->hastaadicion : 0;

            for($i = $desdebase; $i <= $hastabase; $i= $i+2){
                $cadenaprin = "";
                if($i >0){ $cadenaprin .= "+";}

                $cadenaprin .= number_format($i,2,'.','');

                    if($desdeadicion == 0 and $desdeadicion == $hastaadicion){
                        $cadenaprin .= "0.00";
                        array_push($arr, "$cadenaprin $descripsemiterminado");
                    }else{
                        for($h = $desdeadicion; $h <= $hastaadicion; $h= $h+0.25){
                            $auxh = number_format($h,2,'.','');
                            array_push($arr, "$cadenaprin ADD+$auxh $descripsemiterminado");
                        }
                    }

            }
        }

        $comercialid = session('comercialid', 1);
        $existentes  = [];


        if (!empty($arr) && $ins > 0) {
            // Función de normalización: trim + colapsar múltiples espacios en uno
            $norm = function ($s) {
                return preg_replace('/\s+/', ' ', trim($s));
            };

            // Obtener todos los descrip de esta instancia y comercial
            $todos = Saprod::where('codinst', $ins)
                ->where('comercial', $comercialid)
                ->pluck('descrip')
                ->toArray();

            // Normalizar ambos lados y luego intersectar
            $todosNorm = array_map($norm, $todos);
            $arrNorm   = array_map($norm, $arr);

            $existentes = array_values(array_intersect($arrNorm, $todosNorm));
        }

        return view('saprodpreview', compact('arr','existentes'))->render();
    }

    public function lpad($number, $tantos)
    {
        $sqlcheck = "select lpad('$number', $tantos, '0') as cadena ";
        $resquery = DB::select($sqlcheck);
        return $resquery[0]->cadena;
    }


    public function existencias()
    {
        $comercial  = session('comercialid') ;
        if(!$comercial) {
            session(['comercialid' => 1]);
            $comercial = 1;
        }

        $instancias = Sainsta::selectRaw("  Descrip as label, descrip, id, nivel, codinst , codalte")
            ->whereRaw("nivel=1 AND insPadre=0 AND tipoins=0")
            ->orderBy('descrip','asc')
            ->get();

        $sucursales  = Sasucursal::where("fk_comercial", $comercial)->get();
        $sucursalarr = $sucursales->pluck('id');
        $sucursalIds = implode(",", $sucursalarr->toArray());

        $consulta = " SELECT a.descrip as producto, a.codprod, b.codinst, b.codalte, b.nivel, b.insPadre, b.descrip as instancia, d.descrip as sucursal, d.id as sucursalid,
                              (c.existen * a.preciod) as costo,  (c.existen) as cantidad
                      FROM   saprod a, sainsta b, newsaexis c, sasucursal d
                      WHERE
                              a.comercial    = $comercial
                          AND a.codprod      = c.codprod
                          AND a.codinst      = b.codinst
                          AND c.fk_sucursal  = d.id
                          and b.tipoins      = 0
                          AND c.fk_sucursal IN ($sucursalIds)
                          and c.existen     <> 0

                       ";

        $query = DB::select($consulta);

        $arraysucursal = array();
        $arrayinstanci = array();
        $arrayproducto = array();

        foreach ($query as $item) {
            if(!isset($arrayproducto[$item->codprod])){
                $arrayproducto[$item->codprod] = $item->producto;
            }

            if(!isset($arraysucursal[$item->sucursalid])){
                $arraysucursal[$item->sucursalid] = [];
            }

            $arraysucursal[$item->sucursalid]['descrip'] = $item->sucursal;
            if(!isset($arraysucursal[$item->sucursalid]['costo']   )) $arraysucursal[$item->sucursalid]['costo']    = 0;
            if(!isset($arraysucursal[$item->sucursalid]['cantidad'])) $arraysucursal[$item->sucursalid]['cantidad'] = 0;
            $arraysucursal[$item->sucursalid]['costo']    += $item->costo;
            $arraysucursal[$item->sucursalid]['cantidad'] += $item->cantidad;

            foreach ($instancias as  $instancia) {
                $len = strlen($instancia->codalte);
                if(substr($item->codalte,0, $len) == $instancia->codalte){

                    if(!isset($arrayinstanci[$instancia->codinst]))             $arrayinstanci[$instancia->codinst] = [];

                    $arrayinstanci[$instancia->codinst]['descrip'] = $instancia->descrip;
                    $arrayinstanci[$instancia->codinst]['codalte'] = $instancia->codalte;

                    if(!isset($arrayinstanci[$instancia->codinst]['costo']   )) $arrayinstanci[$instancia->codinst]['costo']    = 0;
                    if(!isset($arrayinstanci[$instancia->codinst]['cantidad'])) $arrayinstanci[$instancia->codinst]['cantidad'] = 0;
                    $arrayinstanci[$instancia->codinst]['costo']    += $item->costo;
                    $arrayinstanci[$instancia->codinst]['cantidad'] += $item->cantidad;
                }
            }


        }

        return view('existenciasInstancias', compact( 'arraysucursal', 'arrayinstanci', 'arrayproducto') );
    }

    public function existenciasphp(Request $request)
    {
        $codinst    = $request->codinst;
        $fksucursal = $request->fksucursal;


        $comercial  = session('comercialid') ;
        if(!$comercial) {
            session(['comercialid' => 1]);
            $comercial = 1;
        }

        $instancias = Sainsta::selectRaw("  Descrip as label, descrip, id, nivel, codinst , codalte, insPadre")
            ->whereRaw('tipoins = 0')
            ->orderBy('descrip','asc')
            ->get();
        $insPadre = 0;

        $sucursales = Sasucursal::where("fk_comercial", $comercial)->get();

        $instanciaselected = '';
        foreach ($instancias as $instancia){
            if($instancia->codinst == $codinst){
                $instanciaselected = $instancia;
                $insPadre = $instancia->insPadre;
                break;
            }
        }
        return view('existenciasInstanciasphp', compact('fksucursal', 'insPadre', 'codinst', 'sucursales', 'instancias', 'instanciaselected', 'comercial') )->render();
    }

    public function viewprodinstsanciascodalte(Request $request)
    {
        $comercial  = session('comercialid') ;
        if(!$comercial) {
            session(['comercialid' => 1]);
            $comercial = 1;
        }

        $codalte     = $request->codalte;
        $len         = strlen($codalte);

        $sqlcostoinv = "SELECT a.preciod, a.descrip, a.codprod, e.codubic, b.existen, e.descrip as deposito
								from saprod a , saexis b, sasucursal c, sainsta d, sadepo e
								where a.codprod    = b.codprod
                                and b.fk_sucursal  = c.id
								and d.tipoins      = 0
								and b.codubic      = e.codubic
                                and c.fk_comercial = $comercial
								and a.comercial    = $comercial
								and d.comercial    = $comercial
								and e.comercial    = $comercial
								and d.codinst      = a.codinst
                                and left(d.codalte,$len) = '$codalte'
								and b.existen <> 0
                                order by a.descrip
								";

        $listado = DB::select($sqlcostoinv);

        $productos    = [];
        $deposito     = [];
        $existencias  = [];

        foreach($listado as $producto){

            if(!isset($productos[$producto->codprod]))
                $productos[$producto->codprod] = [];

            $productos[$producto->codprod]['descrip']    = $producto->descrip;
            $productos[$producto->codprod]['preciod']    = $producto->preciod;

            if(!isset($deposito[$producto->codubic]))
                $deposito[$producto->codubic] = $producto->deposito;

            if(!isset($existencias[$producto->codprod][$producto->codubic]))
                $existencias[$producto->codprod][$producto->codubic] = 0;

            $existencias[$producto->codprod][$producto->codubic] = $producto->existen;
        }

        return view('productosallinstsancias', compact('productos', 'deposito', 'existencias') )->render();


    }


    public function newexistencias()
    {
        $comercial  = session('comercialid') ;
        if(!$comercial) {
            session(['comercialid' => 1]);
            $comercial = 1;
        }

        $instancias = Sainsta::selectRaw("  Descrip as label, descrip, id, nivel, codinst , codalte")
            ->whereRaw("nivel=1 AND insPadre=0 AND tipoins=0")
            ->orderBy('descrip','asc')
            ->get();

        $sucursales  = Sasucursal::where("fk_comercial", $comercial)->get();
        $sucursalarr = $sucursales->pluck('id');
        $sucursalIds = implode(",", $sucursalarr->toArray());

        $consulta = " SELECT a.descrip as producto, a.codprod, b.codinst, b.codalte, b.nivel, b.insPadre, b.descrip as instancia, d.descrip as sucursal, d.id as sucursalid,
                              (c.existen * a.preciod) as costo,  (c.existen) as cantidad
                      FROM   saprod a, sainsta b, newsaexis c, sasucursal d
                      WHERE
                              a.comercial    = $comercial
                          AND a.codprod      = c.codprod
                          AND a.codinst      = b.codinst
                          and b.tipoins      = 0
                          AND c.fk_sucursal  = d.id
                          AND c.fk_sucursal IN ($sucursalIds)
                          and c.existen     <> 0

                       ";

        $query = DB::select($consulta);

        $arraysucursal = array();
        $arrayinstanci = array();
        $arrayproducto = array();

        foreach ($query as $item) {
            if(!isset($arrayproducto[$item->codprod])){
                $arrayproducto[$item->codprod] = $item->producto;
            }

            if(!isset($arraysucursal[$item->sucursalid])){
                $arraysucursal[$item->sucursalid] = [];
            }

            $arraysucursal[$item->sucursalid]['descrip'] = $item->sucursal;
            if(!isset($arraysucursal[$item->sucursalid]['costo']   )) $arraysucursal[$item->sucursalid]['costo']    = 0;
            if(!isset($arraysucursal[$item->sucursalid]['cantidad'])) $arraysucursal[$item->sucursalid]['cantidad'] = 0;
            $arraysucursal[$item->sucursalid]['costo']    += $item->costo;
            $arraysucursal[$item->sucursalid]['cantidad'] += $item->cantidad;

            foreach ($instancias as  $instancia) {
                $len = strlen($instancia->codalte);
                if(substr($item->codalte,0, $len) == $instancia->codalte){

                    if(!isset($arrayinstanci[$instancia->codinst]))             $arrayinstanci[$instancia->codinst] = [];

                    $arrayinstanci[$instancia->codinst]['descrip'] = $instancia->descrip;
                    $arrayinstanci[$instancia->codinst]['codalte'] = $instancia->codalte;

                    if(!isset($arrayinstanci[$instancia->codinst]['costo']   )) $arrayinstanci[$instancia->codinst]['costo']    = 0;
                    if(!isset($arrayinstanci[$instancia->codinst]['cantidad'])) $arrayinstanci[$instancia->codinst]['cantidad'] = 0;
                    $arrayinstanci[$instancia->codinst]['costo']    += $item->costo;
                    $arrayinstanci[$instancia->codinst]['cantidad'] += $item->cantidad;
                }
            }


        }

        return view('newexistenciasInstancias', compact( 'arraysucursal', 'arrayinstanci', 'arrayproducto') );
    }

    public function newexistenciasphp(Request $request)
    {
        $codinst    = $request->codinst;
        $fksucursal = $request->fksucursal;


        $comercial  = session('comercialid') ;
        if(!$comercial) {
            session(['comercialid' => 1]);
            $comercial = 1;
        }

        $instancias = Sainsta::selectRaw("  Descrip as label, descrip, id, nivel, codinst , codalte, insPadre")
            ->whereRaw("tipoins = 0")
            ->orderBy('descrip','asc')
            ->get();
        $insPadre = 0;

        $sucursales = Sasucursal::where("fk_comercial", $comercial)->get();

        $instanciaselected = '';
        foreach ($instancias as $instancia){
            if($instancia->codinst == $codinst){
                $instanciaselected = $instancia;
                $insPadre = $instancia->insPadre;
                break;
            }
        }
        return view('newexistenciasInstanciasphp', compact('fksucursal', 'insPadre', 'codinst', 'sucursales', 'instancias', 'instanciaselected', 'comercial') )->render();
    }


    public function newviewprodinstsanciascodalte(Request $request)
    {
        $comercial  = session('comercialid') ;
        if(!$comercial) {
            session(['comercialid' => 1]);
            $comercial = 1;
        }

        $codalte     = $request->codalte;
        $len         = strlen($codalte);

        $sqlcostoinv = "SELECT a.preciod, a.descrip, a.codprod, e.codubic, b.existen, e.descrip as deposito
								from saprod a , newsaexis b, sasucursal c, sainsta d, sadepo e
								where a.codprod    = b.codprod
                                and b.fk_sucursal  = c.id
								and c.tipoins      = 0
								and b.codubic      = e.codubic
                                and c.fk_comercial = $comercial
								and a.comercial    = $comercial
								and d.comercial    = $comercial
								and e.comercial    = $comercial
								and d.codinst      = a.codinst
                                and left(d.codalte,$len) = '$codalte'
								and b.existen <> 0
                                order by a.descrip
								";

        $listado = DB::select($sqlcostoinv);

        $productos    = [];
        $deposito     = [];
        $existencias  = [];

        foreach($listado as $producto){

            if(!isset($productos[$producto->codprod]))
                $productos[$producto->codprod] = [];

            $productos[$producto->codprod]['descrip']    = $producto->descrip;
            $productos[$producto->codprod]['preciod']    = $producto->preciod;

            if(!isset($deposito[$producto->codubic]))
                $deposito[$producto->codubic] = $producto->deposito;

            if(!isset($existencias[$producto->codprod][$producto->codubic]))
                $existencias[$producto->codprod][$producto->codubic] = 0;

            $existencias[$producto->codprod][$producto->codubic] = $producto->existen;
        }

        return view('newproductosallinstsancias', compact('productos', 'deposito', 'existencias') )->render();


    }


    public function json()
    {
        $comercial  = session('comercialid') ;
        $all = Saprod::where('comercial',$comercial)->with(['instancia'])->orderBy('descrip','asc')->get();
        $aux = [];
        $productos = [];
        $noimage = URL::asset('build/images/noimagen.jpg');
        foreach ($all as $item){
            $aux = [
                "id"            => "$item->id",
                "price"         => "$item->costod3",
                "exdecimal"     => "$item->exdecimal",
                "image"         => (isset($item->productImg))? '': $noimage,
                "productTitle"  => "$item->descrip",
                "category"      => $item->instancia->descrip
            ];

            array_push($productos,$aux);
        }
        return response()->json($productos );
    }

    public function productossucursales(Request $request)
    {
        $comercialid  = session('comercialid') ;
        $fechasreport = $request->fechasreport;
        $fechashoy    =  Carbon::now()->format('d/m/Y');
        $nofilterdate = 0;

        if(!$fechasreport) {
            $nofilterdate = 1;
            $fechasreport = $fechashoy;
        }

        $fechasaux = str_replace(' ','',$fechasreport);
        $fec1 = $fec2 = '';

        if(strpos($fechasaux,"to"))
            list($fec1, $fec2) = explode("to",$fechasaux);
        else {
            if(!$nofilterdate) {
                list($d1, $m1, $y1) = explode("/", $fechasreport);
                $fec1 = "$d1/$m1/$y1";
                $fec2 = $fec1;
                $fechasreport = "$fec1 to $fec2";
            }else{
                list($d1, $m1, $y1) = explode("/", $fechasreport);
                $fec1 = "$d1/$m1/$y1";
                $fec2 = "$d1/$m1/$y1";
                $fechasreport = "$fec1 to $fec2";
            }
        }

        list($d1,$m1,$y1) = explode("/",$fec1);
        list($d2,$m2,$y2) = explode("/",$fec2);

        $fec1 = "$y1-$m1-$d1";
        $fec2 = "$y2-$m2-$d2";

        $listado = Saitemfac::whereRaw("TipoFac in ('A','B','Z','W')")
            ->selectRaw("fk_sucursal, coditem, SUM(Cantidad*Signo) as salidas")
            ->with(['sucursal','producto.instancia' => function($q) { $q->orderBy('codalte', 'asc'); }])
            ->where('esserv',0)
            ->whereHas('sucursal.comercial', function($q) use ($comercialid) {
                $q->where('fk_comercial',$comercialid);
            })
            ->whereBetween('FechaE', [$fec1.' 00:00:00.00', $fec2.' 23:58:22.00'])
            ->groupBy(['fk_sucursal','coditem'])->orderBy('fk_sucursal')->get();

        $sucursales = [];
        $cantidadprod = [];
        $itemventas = [];

        if(isset($listado))
            foreach($listado as $prodsuc){

                if(!isset($sucursales[$prodsuc->sucursal->id])){
                    $sucursales[$prodsuc->sucursal->id] = $prodsuc->sucursal->descrip;
                }

                if(!isset($cantidadprod[$prodsuc->coditem.$prodsuc->sucursal->id])){
                    $cantidadprod[$prodsuc->coditem.$prodsuc->sucursal->id]=0;
                }

                $cantidadprod[$prodsuc->coditem.$prodsuc->sucursal->id] += $prodsuc->salidas;
                $itemventas[$prodsuc->producto->instancia->descrip][$prodsuc->coditem]['descrip']   = $prodsuc->producto->descrip;
                $itemventas[$prodsuc->producto->instancia->descrip][$prodsuc->coditem]['exdecimal'] = $prodsuc->producto->exdecimal;

            }

        asort($sucursales);

        return view('productosSucursales', compact('fechasreport', 'sucursales',   'itemventas', 'cantidadprod'));
    }

    public function busquedaHomeProd(Request $request)
    {
        $busqueda = $request->busqueda;
        $busqueda = str_replace("\"", "", $busqueda);
        $busqueda = str_replace("'", "", $busqueda);
        $busqueda = str_replace("*", " ", $busqueda);
        $vector = explode(" ", $busqueda);

        if ($vector ) {
            $numerito = 0;
            $cadena   = '';
            foreach ($vector as $value) {
                if ($numerito > 0) {
                    $cadena  .= ' AND ';
                }
                $cadena  .= "(codprod like '%$value%' or descrip like '%$value%' or refere like '%$value%' or marca like '%$value%' or descrip2 like '%$value%')";
                $numerito++;
            }
        }

        $comercial = session('comercialid') ;
        $productos = Saprod::where('comercial',$comercial)->whereRaw($cadena)->orderBy('updated_at','desc')->get()->take(50);

        return view('layouts.ajaxbusqueda',compact('productos'))->render();
    }

    public function saprodsucursal(Request $request)
    {
        $sucursalid = str_replace("300", "", $request->sucursal);
        $productos = $request->productos;
        $productos = json_decode($productos);

        if (isset($productos))
            foreach ($productos as $producto){
                $aux = Saprodsucursal::where(['codprod' => $producto->codprod, 'fk_sucursal'=>$sucursalid])->first();
                if(!$aux){
                    $rel              = new Saprodsucursal();
                    $rel->codprod     = $producto->codprod;
                    $rel->fk_sucursal = $sucursalid;
                    $rel->save();
                }
            }

        return response()->json(['success'=>'success']);
    }


    public function list(Request $request)
    {
        $sucursalid = str_replace("300","",$request->sucursal);
        $sucursal   = Sasucursal::find($sucursalid);
        $comercial  = $sucursal->fk_comercial;

        $productos = Saprod::where('comercial',$comercial)
            ->whereRaw("codprod not in (select codprod from saprodsucursal where fk_sucursal=$sucursalid )")->limit(500)->get();

        $servicios = Saserv::whereRaw("codserv not in (select codserv from saservsucursal where fk_sucursal=$sucursalid )")->limit(50)->get();;

        return response()->json(['success'=>'success', 'newproductos' => $productos, 'newservicios' => $servicios]);
    }


    public function create()
    {
        $comercialid  = session('comercialid') ;
        if(!$comercialid)
            $comercialid  = 1;

        $comercial    = Sacomercial::find($comercialid);
        $matchprod    = $comercial->matchprod;

        $instancias = Sainsta::selectRaw("concat( repeat('&nbsp;',((nivel-1)*4)), Descrip ) as label, descrip, id, nivel, codinst ")
            ->whereRaw('tipoins = 0')
            ->with(['padre'])
            ->where('comercial', $matchprod)
            ->orderBy('codalte','asc')->get();

        $last   = 0;
        $product = Saprod::orderBy('id','desc')->first();
        if(isset($product) and $product->codprod != '')
            $last = $product->codprod;

        return view('product-create', compact('instancias','last') );
    }

    public function checkcodprod($codprod)
    {
        $check   = 1;
        $comercial = session('comercialid') ;
        $comercial = Sacomercial::find($comercial);
        $matchprod = $comercial->matchprod;

        if($codprod != '')
            $product = Saprod::where(['codprod' => $codprod, 'comercial' => $matchprod])->first();

        if(isset($product) and $product->codprod != '')
            $check = 0;

        return response()->json(['check' => $check ]);
    }


    public function store(Request $request)
    {
        $comercial   = session('comercialid');

        $comercial   = Sacomercial::find($comercial);
        $matchprod   = $comercial->matchprod;
        $ojo         = (isset($request->ojo)     )?substr($request->ojo,0,3) : '';
        $material    = (isset($request->material))? $request->material                    : '';

        $comerciales = Sacomercial::where('matchprod',$matchprod)->get();

        foreach ($comerciales as $comercial){
            $newprod = new Saprod();
            $newprod->fill($request->all());
            $newprod->codprod   = substr($request->codprod,0,15);
            $newprod->ojo       = $ojo;
            $newprod->material  = $material;
            $newprod->comercial = $comercial->id;
            $newprod->save();
        }
        return redirect()->route('productos.index');
    }

    public function show($id)
    {
        //
    }

    public function edit($id)
    {
        $producto    = Saprod::find($id);
        $comercialid = session('comercialid') ;

        $comercial   = Sacomercial::find($comercialid);
        $matchprod   = $comercial->matchprod;


        $instancias = Sainsta::selectRaw("concat( repeat('&nbsp;',((nivel-1)*4)), Descrip ) as label, descrip, id, nivel, codinst ")
            ->with(['padre'])
            ->where('comercial',$matchprod)
            ->orderBy('codalte','asc')->get();

        return view('product-edit', compact('instancias','producto', 'id'));
    }

    public function update(Request $request, $id)
    {
        $comercialid = session('comercialid') ;

        $comercial   = Sacomercial::find($comercialid);
        $matchprod   = $comercial->matchprod;

        $allsucursa = Sasucursal::where('fk_comercial',$matchprod)->pluck('id')->toArray();
        $allsucursa = implode(',' , $allsucursa);

        $producto = Saprod::find($id);
        $codprod  = $producto->codprod;

        $producto->fill($request->all());

        $producto->ojo = substr($request->ojo,0,3);

        if(!$request->exdecimal)
            $producto->exdecimal = 0;
        if(!$request->activo)
            $producto->activo = 0;
        if(!$request->esexento)
            $producto->esexento = 0;

        if(isset($request->preciod)   ) {
            $preciod = $request->preciod;
            $coma = substr_count($preciod, ',');
            $punto = substr_count($preciod, '.');

            if ($coma > 0 and $punto > 0) {
                $preciod = str_replace(".", '', $preciod);
                $preciod = str_replace(",", '.', $preciod);
            }
            if ($coma > 0 and !$punto)
                $preciod = str_replace(",", '.', $preciod);
            $producto->preciod = $preciod;
        }

        /////////////////////////////////////////////
        if(isset($request->preciodant)) {
            $preciodant = $request->preciodant;
            $coma = substr_count($preciodant, ',');
            $punto = substr_count($preciodant, '.');

            if ($coma > 0 and $punto > 0) {
                $preciodant = str_replace(".", '', $preciodant);
                $preciodant = str_replace(",", '.', $preciodant);
            }
            if ($coma > 0 and !$punto)
                $preciodant = str_replace(",", '.', $preciodant);
            $producto->preciodant = $preciodant;
        }
        ////////////////////////////////////////////////////////////////////////////
        if(isset($request->costod) ) {
            $costod = $request->costod;

            $coma = strpos($costod, ',');
            $punto = strpos($costod, '.');

            if ($coma > 0 and $punto > 0) {
                dd($coma);
                $costod = str_replace(".", '', $costod);
                $costod = str_replace(",", '.', $costod);
            }
            if ($coma > 0 and !$punto)
                $costod = str_replace(",", '.', $costod);

            $producto->costod = $costod;
        }
        ////////////////////////////////////////////////////////////////////////////
        if(isset($request->costod2)) {
            $costod2 = $request->costod2;
            $coma = substr_count($costod2, ',');
            $punto = substr_count($costod2, '.');

            if ($coma > 0 and $punto > 0) {
                $costod2 = str_replace(".", '', $costod2);
                $costod2 = str_replace(",", '.', $costod2);
            }
            if ($coma > 0 and !$punto)
                $costod3 = str_replace(",", '.', $costod2);
            $producto->costod2 = $costod2;
        }
        ////////////////////////////////////////////////////////////////////////////
        if(isset($request->costod3)) {
            $costod3 = $request->costod3;
            $coma = substr_count($costod3, ',');
            $punto = substr_count($costod3, '.');

            if ($coma > 0 and $punto > 0) {
                $costod3 = str_replace(".", '', $costod3);
                $costod3 = str_replace(",", '.', $costod3);
            }
            if ($coma > 0 and !$punto)
                $costod3 = str_replace(",", '.', $costod3);
            $producto->costod3 = $costod3;
        }
        ////////////////////////////////////////////////////////////////////////////

        if(!isset($request->exdecimal))
            $producto->exdecimal = 0;

        if(!$request->activo)
            $producto->activo    = 0;

        $producto->save();

        $otrosprod = Saprod::where(['codprod'=>$codprod, 'comercial' => $matchprod])->get();
        foreach ($otrosprod as $otro){
            $otro->descrip  = $request->descrip;
            $otro->descrip2 = $request->descrip2;
            $otro->descrip3 = $request->descrip3;
            $otro->descrip4 = $request->descrip4;
            $otro->marca    = $request->marca;
            $otro->codinst  = $request->codinst;
            $otro->refere   = $request->refere;
            $otro->save();
        }


        $prodsucursal = Saprodsucursal::where('codprod', $producto->codprod)->whereIn('fk_sucursal',[$allsucursa])->get();

        if($prodsucursal)
            foreach ($prodsucursal as $item){
                $item->delete();
            }

        $comerciales = Sacomercial::where('matchprod', $matchprod)->get();

        foreach ($comerciales as $comercial){

            $product = Saprod::where(['codprod' => $codprod, 'comercial' => $comercial->id])
                ->first();

            if(isset($product) and isset($product->codprod) and $product->codprod != ''){

            }else{
                $newprod = new Saprod();
                $newprod->fill($request->all());
                $newprod->codprod   = $codprod;
                $newprod->preciod   = 0;
                $newprod->costod    =  0;
                if($comercial->id == 1 or $comercial->id == 2 or $comercial->id == 3){  $newprod->esexento = 1; }else{$newprod->esexento = 0;}
                $newprod->costod2   =  0;
                $newprod->costod3   =  0;
                $newprod->comercial = $comercial->id;
                $newprod->save();
            }
        }

        return redirect()->route('productos.edit',$id);
    }

    public function destroy($id)
    {
        //
    }

    public function productosinstsancias(Request $request)
    {
        $codinst     = $request->codinst;

        $sqlcostoinv = "
                        SELECT  a.preciod, a.descrip, a.codprod, e.codubic, b.existen, e.descrip as deposito
								from   saprod a , newsaexis b, sasucursal c, sainsta d, sadepo e
								where  a.codprod = b.codprod
                                and b.fk_sucursal = c.id
								and b.codubic = e.codubic
								and d.tipoins = 0
								and d.codinst = a.codinst
                                and a.codinst = $codinst
								and b.existen > 0


								";


        $listado = DB::select($sqlcostoinv);

        return response()->json(['success'=>'success', 'listado' => $listado,'sql'=>$sqlcostoinv]);

    }

    public function productosinstsanciasnew(Request $request)
    {
        $codinst     = $request->codinst;

        $sqlcostoinv = "SELECT a.marca, a.preciod, a.descrip, a.codprod, e.codubic, b.existen, e.descrip as deposito
								from   saprod a , newsaexis b, sasucursal c, sainsta d, sadepo e
								where  a.codprod = b.codprod
                                and b.fk_sucursal = c.id
							    and d.tipoins = 0
								and b.codubic = e.codubic
								and d.codinst = a.codinst
                                and a.codinst = $codinst
								and b.existen > 0
								";

        $listado = DB::select($sqlcostoinv);

        return response()->json(['success'=>'success', 'listado' => $listado, 'sql' => $sqlcostoinv]);

    }

    public function productosallinstsanciasnew(Request $request)
    {
        $codalte  = $request->codalte;
        $len = strlen($codalte);
        $sqlcostoinv = "SELECT a.marca, a.preciod, a.descrip, a.codprod, c.codubic, c.existen, f.descrip as deposito
                        from saprod a, sainsta d, newsaexis c, sasucursal e, sadepo f
                        where d.codinst = a.codinst
                        and f.codubic = c.codubic
                        and e.id = c.fk_sucursal
                        and d.tipoins = 0
                        and c.codprod = a.codprod
                        and c.existen >0
                        and left(d.codalte,$len) = '$codalte'
                        order by a.codprod;";

        $listado = DB::select($sqlcostoinv);

        return response()->json(['success'=>'success', 'listado' => $listado,  'sqlcostoinv' => $sqlcostoinv, 'codalte' => $codalte]);

    }

    public function newlistprodubic(Request $request)
    {
        $sucursalid = str_replace("300","",$request->sucursal);
        $sucursal   = Sasucursal::find($sucursalid);
        $codprod    = $request->codprod;

        $allsucursa = Sasucursal::where('fk_comercial',$sucursal->fk_comercial)->get();
        $auxsucu    = [];

        foreach ($allsucursa as $sucu){
            array_push( $auxsucu, $sucu->id);
        }

        $auxsucu = implode(',' , $auxsucu);

        $existencias = NewSaexis::whereRaw("fk_sucursal in ($auxsucu) and codprod='$codprod' and existen <> 0")->orderBy('codubic')->get();

        return response()->json(['success'=>'success', 'existencias' => $existencias]);
    }

    public function listprodubic(Request $request)
    {
        $sucursalid = str_replace("300","",$request->sucursal);
        $sucursal   = Sasucursal::find($sucursalid);
        $codprod    = $request->codprod;

        $allsucursa = Sasucursal::where('fk_comercial',$sucursal->fk_comercial)->get();
        $auxsucu    = [];

        foreach ($allsucursa as $sucu){
            array_push( $auxsucu, $sucu->id);
        }

        $auxsucu = implode(',' , $auxsucu);

        $existencias = NewSaexis::whereRaw("fk_sucursal in ($auxsucu) and codprod='$codprod' and existen <> 0")->orderBy('codubic')->get();

        return response()->json(['success'=>'success', 'existencias' => $existencias]);
    }
}
