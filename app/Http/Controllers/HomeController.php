<?php

namespace App\Http\Controllers;

use App\Models\Saacxc;
use App\Models\Saacxcw;
use App\Models\Saclie;
use App\Models\Sacomercial;
use App\Models\Safact;
use App\Models\Sainsta;
use App\Models\Saitemfac;
use App\Models\Saprod;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function reportebases(Request $request)
    {
        $inspadre = (isset($request->inspadre) and $request->inspadre >0) ? $request->inspadre: 0;
        $codalte  = '01.';

        if($inspadre>0){
            $instanciapadre = Sainsta::where('codinst',$inspadre)->first();
            if($instanciapadre){ $codalte = $instanciapadre->codalte; }
        }

        $comercialid = session('comercialid');
        if(!$comercialid) {
            session(['comercialid' => 1]);
            $comercialid = 1;
        }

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

        $fecha1 = $fec1;
        $fecha2 = $fec2;

        list($d1,$m1,$y1) = explode("/",$fec1);
        list($d2,$m2,$y2) = explode("/",$fec2);

        $fec1 = "$y1-$m1-$d1";
        $fec2 = "$y2-$m2-$d2";

        $topprod = Saitemfac::query()
            ->whereIn('TipoFac', ['Z', 'W'])
            ->where('esserv', 0)
            ->whereBetween('FechaE', ["{$fec1} 00:00:00.00", "{$fec2} 23:59:59.00"])
            ->whereHas('sucursal.comercial', fn($q) => $q->where('fk_comercial', $comercialid))
            ->whereHas('producto.instancia', fn($q) => $q->where('codalte', 'LIKE', "{$codalte}%"))
            ->selectRaw("CodItem, SUM(Cantidad * Signo) as salidas, fk_sucursal")
            ->groupBy(['CodItem', 'fk_sucursal'])
            ->orderByDesc('salidas')
            ->with([
                'factura.sucursal.comercial',
                'producto' => fn($q) => $q->select(['id', 'codprod', 'descrip', 'codinst']),
                'producto.instancia.padre',
                'sucursal'
            ])
            ->get();

        $ventaProductos = [];
        $ventaSucursal  = [];
        $ventaSucuProd  = [];
        $productos      = [];
        $instancias     = [];
        $sucursales     = [];
        $ventaInstancia = [];
        $instanciaspadre= [];
        $ventainspadre  = [];
        $ventainsprodsucu= [];
        $basesucupradcamb= [];

        foreach ($topprod as $prod){
            $inspadre = 0;
            $descpadr = 'basesS';
            if(isset($prod->producto->instancia->padre->codinst)){
                $inspadre  = $prod->producto->instancia->padre->codinst;
                $descpadr  = $prod->producto->instancia->padre->descrip;
            }else{
                $basesucupradcamb[$prod->CodItem] = $prod->producto->id;

            }

            if(!isset($instanciaspadre[$inspadre])) $instanciaspadre[$inspadre] = $descpadr;
            if(!isset($ventainspadre[$inspadre])) $ventainspadre[$inspadre] = 0;
            if(!isset($ventainsprodsucu[$prod->producto->codinst][$prod->fk_sucursal])) $ventainsprodsucu[$prod->producto->codinst][$prod->fk_sucursal] = 0;

            if(!isset($instancias[$prod->producto->codinst]))     $instancias[$prod->producto->codinst] = $prod->producto->instancia->descrip;
            if(!isset($ventaInstancia[$prod->producto->codinst])) $ventaInstancia[$prod->producto->codinst] = 0;

            if(!isset($productos[$prod->CodItem]))        $productos[$prod->CodItem] = $prod->producto->descrip;
            if(!isset($ventaProductos[$prod->CodItem]))   $ventaProductos[$prod->CodItem] = 0;

            if(!isset($sucursales[$prod->fk_sucursal]))   $sucursales[$prod->fk_sucursal] = $prod->sucursal->descrip;
            if(!isset($ventaSucursal[$prod->fk_sucursal]))$ventaSucursal[$prod->fk_sucursal] = 0;

            if(!isset($ventaSucuProd[$prod->CodItem][$prod->fk_sucursal]))$ventaSucuProd[$prod->CodItem][$prod->fk_sucursal] = 0;

            $ventaProductos[$prod->CodItem]           += $prod->salidas;
            $ventaSucursal[$prod->fk_sucursal]        += $prod->salidas;
            $ventaInstancia[$prod->producto->codinst] += $prod->salidas;

            $ventaSucuProd[$prod->CodItem][$prod->fk_sucursal]              += $prod->salidas;
            $ventainsprodsucu[$prod->producto->codinst][$prod->fk_sucursal] += $prod->salidas;
            $ventainspadre[$inspadre]      += $prod->salidas;

        }

        return view('reportebases', compact( 'basesucupradcamb', 'inspadre', 'ventainsprodsucu', 'ventainspadre', 'instanciaspadre', 'ventaSucuProd', 'fechasreport', 'productos', 'instancias', 'sucursales', 'ventaInstancia', 'ventaSucursal', 'ventaProductos', 'fecha1', 'fecha2'));
    }

    public function reporteventa(Request $request)
    {
        $comercialid = session('comercialid');
        if(!$comercialid) {
            session(['comercialid' => 1]);
            $comercialid = 1;
        }

        $fechasreport = $request->fechasreport;
        $fechashoy   =  Carbon::now()->format('d/m/Y');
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
            //
        }

        $fecha1 = $fec1;
        $fecha2 = $fec2;

        list($d1,$m1,$y1) = explode("/",$fec1);
        list($d2,$m2,$y2) = explode("/",$fec2);

        $fec1 = "$y1-$m1-$d1";
        $fec2 = "$y2-$m2-$d2";



        $ventas = Safact::selectRaw("fk_sucursal,
                            sum((dolares-vuelto_dolares)*Signo) as dolares,
                            sum(pesos*Signo) as pesos,
                            sum(peso_tranf*Signo) as peso_tranf ,
                            sum(euros*Signo) as euros,
                            sum(dolar_transf*Signo) as transf,
                            sum((cancele-efectivosumado-vuelto_cancele)*Signo) as cancele,
                            sum((vuelto_cancele)*Signo) as vuelto_cancele,

                            sum(mtotax*Signo) as mtotax,
                            sum(TGravable*Signo) as montobase,
                            sum((cancelt-tarjetasumado)*Signo) as cancelt,
                            sum(texento*Signo) as texentofact,
                            sum(igtf_cancele*Signo) as igtf_cancele,
                            sum(igtf_cancelt*Signo) as igtf_cancelt ,
                            sum(igtf_dolares*Signo) as igtf_dolares  ,
                            sum(igtf_pesos*Signo) as igtf_pesos,
                            sum(igtf_dolar_transf*Signo) as igtf_transf,
                            sum(igtf_monto*Signo) as igtf_monto ,


                            sum((mtototal*Signo)/tasa_dolar) as mtototal,
                            sum(((contado+credito)*Signo)/tasa_dolar) as totalventa,
                            sum((credito*Signo)/tasa_dolar) as credito,
                            sum((contado*Signo)/tasa_dolar) as contado
                            ")
            ->with(['sucursal.comercial'])
            ->whereHas('sucursal.comercial', function($q) use ($comercialid) {
                $q->where('fk_comercial',$comercialid);
            })
            ->whereRaw(" TipoFac in('Z','W') ")
            ->whereBetween('fechat', [$fec1.' 00:00:00.00', $fec2.' 23:58:22.00'])
            ->groupBy("fk_sucursal")->get();

        $sucursales = [];
        $listado    = [];
        if(isset($ventas))
            foreach ($ventas as $venta) {
                if(!isset($sucursales[$venta->sucursal->id])){
                    $sucursales[$venta->sucursal->id]         = $venta->sucursal->descrip;
                }
                if(!isset($listado[$venta->sucursal->id]['dolares']))
                    $listado[$venta->sucursal->id]['dolares'] =0;
                $listado[$venta->sucursal->id]['dolares'] = $venta->dolares;

                if(!isset($listado[$venta->sucursal->id]['pesos']))
                    $listado[$venta->sucursal->id]['pesos'] =0;
                $listado[$venta->sucursal->id]['pesos']   = $venta->pesos;

                if(!isset($listado[$venta->sucursal->id]['peso_tranf']))
                    $listado[$venta->sucursal->id]['peso_tranf'] =0;
                $listado[$venta->sucursal->id]['peso_tranf'] = $venta->peso_tranf;

                if(!isset($listado[$venta->sucursal->id]['euros']))
                    $listado[$venta->sucursal->id]['euros'] =0;
                $listado[$venta->sucursal->id]['euros']   = $venta->euros;

                if(!isset($listado[$venta->sucursal->id]['transf']))
                    $listado[$venta->sucursal->id]['transf'] =0;
                $listado[$venta->sucursal->id]['transf']  = $venta->transf;

                if(!isset($listado[$venta->sucursal->id]['cancele']))
                    $listado[$venta->sucursal->id]['cancele'] =0;
                $listado[$venta->sucursal->id]['cancele'] = $venta->cancele;

                if(!isset($listado[$venta->sucursal->id]['vuelto_cancele']))
                    $listado[$venta->sucursal->id]['vuelto_cancele'] =0;
                $listado[$venta->sucursal->id]['vuelto_cancele'] = $venta->vuelto_cancele;

                if(!isset($listado[$venta->sucursal->id]['cancelt']))
                    $listado[$venta->sucursal->id]['cancelt'] =0;
                $listado[$venta->sucursal->id]['cancelt'] = $venta->cancelt;

                if(!isset($listado[$venta->sucursal->id]['credito']))
                    $listado[$venta->sucursal->id]['credito'] =0;
                $listado[$venta->sucursal->id]['credito'] = $venta->credito;

                if(!isset($listado[$venta->sucursal->id]['totalventa']))
                    $listado[$venta->sucursal->id]['totalventa'] =0;
                $listado[$venta->sucursal->id]['totalventa'] = $venta->totalventa;
            }

        asort($sucursales);

        $results = DB::select("SELECT  sum( b.costodoriginal * b.cantidad * b.signo) as precioventa, e.descrip,
                                                sum(b.Cantidad*b.Signo) as cant,
                                                sum(b.Cantidad*( b.preciod)*b.Signo) as preciod,
                                                sum(( ( b.costodoriginal- b.preciod) * b.signo ) * b.cantidad ) as resta,
                                                sum(( ( b.costodoriginal- b.preciod)/ b.costodoriginal ) * b.signo* b.cantidad) as utilidad,
                                                sum((b.costodoriginal ) * b.signo* b.cantidad) as basesuma

                                              FROM  sasucursal a, saitemfac as b,
                                                   saprod as d, sainsta as e
                                              WHERE
                                                  d.codprod = b.coditem
											  and d.comercial = $comercialid
											  and e.comercial = $comercialid
                                              and e.CodInst = d.CodInst
                                              and e.TipoIns = 0
                                              and a.id = b.fk_sucursal
                                              and a.fk_comercial = $comercialid
                                              and (b.FechaE >= '$y1-$m1-$d1 00:00:00' and b.FechaE <= '$y2-$m2-$d2 23:00:00')
                                              and b.tipofac in ('W','Z')
                                              and b.EsServ = 0
                                               group by e.descrip
											   order by cant desc");

        $resultsvend = DB::select("
                                      SELECT   c.codvend, c.descrip as vendedor,
                                               sum(b.costodoriginal * b.cantidad * b.Signo) AS venta,
                                               sum(b.Cantidad                    * b.Signo) as cant
                                      FROM saitemfac as b, safact as a, savend as c
                                      WHERE           b.EsServ = 0
                                                  and b.costodoriginal > 0
                                                  and (b.FechaE >= '$y1-$m1-$d1 00:00:00' and b.FechaE <= '$y2-$m2-$d2 23:00:00')
                                                  and b.TipoFac in ('W', 'Z')
                                                  and a.numerod   = b.numerod
                                                  and b.fk_sucursal = a.fk_sucursal
                                                  and b.fk_sucursal in (select id from sasucursal where fk_comercial = $comercialid)
                                                  and a.tipofac   = b.tipofac
                                                  and a.codvend   = c.codvend
                                      group by c.codvend, c.descrip

                                      ");

        return view('reporteVentas', compact('results', 'resultsvend', 'fechasreport',  'comercialid', 'sucursales','ventas', 'fecha1', 'fecha2', 'listado'));
    }

    public function reporteventasucu(Request $request)
    {
        $comercialid = session('comercialid');
        if(!$comercialid) {
            session(['comercialid' => 1]);
            $comercialid = 1;
        }

        $fechasreport = $request->fechasreport;
        $fksucursal   = $request->fksucursal;
        $contado      = $request->contado;
        $credito      = $request->credito;

        $fechasaux = str_replace(' ','',$fechasreport);
        $fec1 = $fec2 = '';

        if(strpos($fechasaux,"-"))
            list($fec1, $fec2) = explode("-",$fechasaux);
        else {
            list($d1, $m1, $y1) = explode("/", $fechasreport);
            $fec1 = "$d1/$m1/$y1";
            $fec2 = $fec1;
        }

        $fecha1 = $fec1;
        $fecha2 = $fec2;

        list($d1,$m1,$y1) = explode("/",$fec1);
        list($d2,$m2,$y2) = explode("/",$fec2);

        $fec1 = "$y1-$m1-$d1";
        $fec2 = "$y2-$m2-$d2";

        $ventas = Safact::selectRaw("fk_sucursal,nrounico,descrip,
                            ((dolares-vuelto_dolares)*Signo) as dolares,
                            (pesos*Signo) as pesos,
                            (peso_tranf*Signo) as peso_tranf ,
                            (euros*Signo) as euros,
                            (dolar_transf*Signo) as transf,
                            ((cancele-efectivosumado-vuelto_cancele)*Signo) as cancele,
                             ((vuelto_cancele)*Signo) as vuelto_cancele,

                            (mtotax*Signo) as mtotax,
                            (TGravable*Signo) as montobase,
                            ((cancelt-tarjetasumado)*Signo) as cancelt,
                            (texento*Signo) as texentofact,
                            (igtf_cancele*Signo) as igtf_cancele,
                            (igtf_cancelt*Signo) as igtf_cancelt ,
                            (igtf_dolares*Signo) as igtf_dolares  ,
                            (igtf_pesos*Signo) as igtf_pesos,
                            (igtf_dolar_transf*Signo) as igtf_transf,
                             (igtf_monto*Signo) as igtf_monto ,


                             ((mtototal*Signo)/tasa_dolar) as mtototal,
                             (((contado+credito)*Signo)/tasa_dolar) as totalventa,
                             (((cancelaUSD)*Signo)) as cancelaUSD,
                             ((credito*Signo)/tasa_dolar) as credito,
                             ((contado*Signo)/tasa_dolar) as contado
                            ")
            ->whereRaw(" TipoFac in('A','B','Z','W') and fk_sucursal = $fksucursal")
            ->whereBetween('fechat', [$fec1.' 00:00:00.00', $fec2.' 23:58:22.00']);

        if($credito == 1)
            $ventas = $ventas->whereRaw("credito > 10");

        $ventas = $ventas->get();

        $listado    = [];
        if(isset($ventas))
            foreach ($ventas as $venta) {

                if(!isset($listado[$venta->nrounico]['dolares']))
                    $listado[$venta->nrounico]['dolares'] =0;
                $listado[$venta->nrounico]['dolares'] = $venta->dolares;

                if(!isset($listado[$venta->nrounico]['cliente']))
                    $listado[$venta->nrounico]['cliente'] ='';
                $listado[$venta->nrounico]['cliente'] =$venta->descrip;

                if(!isset($listado[$venta->nrounico]['pesos']))
                    $listado[$venta->nrounico]['pesos'] =0;
                $listado[$venta->nrounico]['pesos']   = $venta->pesos;

                if(!isset($listado[$venta->nrounico]['peso_tranf']))
                    $listado[$venta->nrounico]['peso_tranf'] =0;
                $listado[$venta->nrounico]['peso_tranf'] = $venta->peso_tranf;

                if(!isset($listado[$venta->nrounico]['euros']))
                    $listado[$venta->nrounico]['euros'] =0;
                $listado[$venta->nrounico]['euros']   = $venta->euros;

                if(!isset($listado[$venta->nrounico]['transf']))
                    $listado[$venta->nrounico]['transf'] =0;
                $listado[$venta->nrounico]['transf']  = $venta->transf;

                if(!isset($listado[$venta->nrounico]['cancele']))
                    $listado[$venta->nrounico]['cancele'] =0;
                $listado[$venta->nrounico]['cancele'] = $venta->cancele;

                if(!isset($listado[$venta->nrounico]['vuelto_cancele']))
                    $listado[$venta->nrounico]['vuelto_cancele'] =0;
                $listado[$venta->nrounico]['vuelto_cancele'] = $venta->vuelto_cancele;

                if(!isset($listado[$venta->nrounico]['cancelt']))
                    $listado[$venta->nrounico]['cancelt'] =0;
                $listado[$venta->nrounico]['cancelt'] = $venta->cancelt;

                if(!isset($listado[$venta->nrounico]['credito']))
                    $listado[$venta->nrounico]['credito'] =0;
                $listado[$venta->nrounico]['credito'] = $venta->credito;

                if(!isset($listado[$venta->nrounico]['cancelaUSD']))
                    $listado[$venta->nrounico]['cancelaUSD'] =0;
                $listado[$venta->nrounico]['cancelaUSD'] = $venta->cancelaUSD;

                if(!isset($listado[$venta->nrounico]['totalventa']))
                    $listado[$venta->nrounico]['totalventa'] =0;
                $listado[$venta->nrounico]['totalventa'] = $venta->totalventa;
            }



        $cobranzas = Saacxcw::selectRaw("(cancele - (dolares*tasadolar)) as cancele, codusua, (cancelt - (dolar_tranf*tasadolar)) as cancelt, dolar_tranf as transf, dolares, codclie,
          date_format(FechaT, '%d/%m/%Y') as fecha, codvend, Document, nrounico, euros,cancelaUSD,
        tasadolar, pesos, peso_tranf, tasapeso, numerod, tipocxc, montodolares, fk_sucursal ")
            ->with([ 'cliente',
                'sucursal.comercial:id',
            ])
            ->whereRaw(" (tipocxc = 50 or EsUnPago = 1)  and fk_sucursal = $fksucursal")
            ->whereBetween('fechat', [$fec1.' 00:00:00.00', $fec2.' 23:58:22.00'])
            ->whereHas('sucursal.comercial', function ($q) use ($comercialid) {
                $q->where('fk_comercial', $comercialid);
            })
            ->get();
        $listadoc = [];
        if(isset($cobranzas))
            foreach ($cobranzas as $cobranza) {

                if(!isset($listadoc[$cobranza->nrounico]['dolares']))
                    $listadoc[$cobranza->nrounico]['dolares'] =0;
                $listadoc[$cobranza->nrounico]['dolares'] = $cobranza->dolares;

                if(!isset($listadoc[$cobranza->nrounico]['cliente']))
                    $listadoc[$cobranza->nrounico]['cliente'] ='';
                $listadoc[$cobranza->nrounico]['cliente'] =$cobranza->cliente->descrip;

                if(!isset($listadoc[$cobranza->nrounico]['pesos']))
                    $listadoc[$cobranza->nrounico]['pesos'] =0;
                $listadoc[$cobranza->nrounico]['pesos']   = $cobranza->pesos;

                if(!isset($listadoc[$cobranza->nrounico]['peso_tranf']))
                    $listadoc[$cobranza->nrounico]['peso_tranf'] =0;
                $listadoc[$cobranza->nrounico]['peso_tranf'] = $cobranza->peso_tranf;

                if(!isset($listadoc[$cobranza->nrounico]['euros']))
                    $listadoc[$cobranza->nrounico]['euros'] =0;
                $listadoc[$cobranza->nrounico]['euros']   = $cobranza->euros;

                if(!isset($listadoc[$cobranza->nrounico]['transf']))
                    $listadoc[$cobranza->nrounico]['transf'] =0;
                $listadoc[$cobranza->nrounico]['transf']  = $cobranza->transf;

                if(!isset($listadoc[$cobranza->nrounico]['cancele']))
                    $listadoc[$cobranza->nrounico]['cancele'] =0;
                $listadoc[$cobranza->nrounico]['cancele'] = ($cobranza->cancele > 1) ? $cobranza->cancele : 0;

                if(!isset($listadoc[$cobranza->nrounico]['cancelt']))
                    $listadoc[$cobranza->nrounico]['cancelt'] =0;
                $listadoc[$cobranza->nrounico]['cancelt'] = ($cobranza->cancelt > 1) ? $cobranza->cancelt : 0;

                if(!isset($listadoc[$cobranza->nrounico]['cancelaUSD']))
                    $listadoc[$cobranza->nrounico]['cancelaUSD'] =0;
                $listadoc[$cobranza->nrounico]['cancelaUSD'] = $cobranza->cancelaUSD;

                if(!isset($listadoc[$cobranza->nrounico]['totalcobranza']))
                    $listadoc[$cobranza->nrounico]['totalcobranza'] =0;
                $listadoc[$cobranza->nrounico]['totalcobranza'] = $cobranza->montodolares;
            }

        $topprod = Saitemfac::whereIn('TipoFac', ['Z', 'W'])
            ->selectRaw("coditem, SUM(Cantidad * Signo) as salidas ")
            ->where('esserv', 0)
            ->whereBetween('FechaE', ["{$fec1} 00:00:00.00", "{$fec2} 23:59:59.00"])
            ->with([
                'factura.sucursal.comercial:id',
                'producto:codprod,descrip',
            ])
            ->groupBy(["coditem"])
            ->where('fk_sucursal',$fksucursal)
            ->orderByDesc('salidas');

        if($credito == 1){
            $topprod = $topprod->whereHas('factura', function ($q) use ($fksucursal) {
                $q->whereRaw("safact.credito > 0 and safact.fk_sucursal = $fksucursal");
            });
        }
        $topprod = $topprod->get();

        //dd($topprod->toSql(), $topprod->getBindings());
        return view('reporteventasucursal', compact('fechasreport','listadoc', 'topprod', 'ventas', 'fecha1', 'fecha2', 'listado'))->render();
    }

    public function cambiarcomercial(Request $request)
    {
        $comercialid = $request->comercialid;
        session(['comercialid' => $comercialid]);
        return redirect()->back();
    }

    public function index(Request $request)
    {
       // dd(bcrypt('LenteYa00'));
        $comercialid = session('comercialid');
        if(!$comercialid) {
            session(['comercialid' => 1]);
            $comercialid = 1;
        }


        if(Auth::user() and auth()->user()->type == 'admin') {

        }

        Session::put('lang', 'sp');
        Session::save();

        if(Auth::user() and auth()->user()->type == 'admin') {
            return view('index');
        }else{
            return view('indexusuario');
        }

    }

    public function resumenVentas(Request $request)
    {

        $comercialid = session('comercialid');
        if(!$comercialid) {
            session(['comercialid' => 1]);
            $comercialid = 1;
        }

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



        $costoinven   = [];
        $unidadesvendidas = '';
        $contado      = 0;
        $credito      = 0;
        $facturas     = 0;
        $devoluciones = 0;
        $sucursales   = [];
        $cxc          = '';

        if(Auth::user() and auth()->user()->type == 'admin') {

            $contado = $credito =  $facturas = $devoluciones = $unidadesvendidas = 0;
            $sucursales  = [];

            if(isset($items))
                $unidadesvendidas =  $items->tantos;


            $ventas = Safact::selectRaw("
                                                    fk_sucursal,
                                                    tipofac,
                                                    count(*) as tantas,
                                                    sum(((contado + credito) * Signo) / tasa_dolar) as totalventa,
                                                    sum((credito * Signo) / tasa_dolar) as credito,
                                                    sum((contado * Signo) / tasa_dolar) as contado
                                                ")
                ->with([
                    'sucursal.comercial:id', // Solo las columnas necesarias
                ])
                ->whereIn('TipoFac', ['A', 'B']) // Reemplazo de whereRaw con whereIn
                ->whereBetween('fechat', ["{$fec1} 00:00:00", "{$fec2} 23:59:59"]) // Reemplazo de fecha con formato claro
                ->whereHas('sucursal.comercial', function ($q) use ($comercialid) {
                    $q->where('fk_comercial', $comercialid);
                })
                ->groupBy(['fk_sucursal', 'tipofac'])
                ->get();

            foreach($ventas as $venta){

                if($venta->tipofac == 'A' or $venta->tipofac == 'A'){
                    $facturas += $venta->tantas;
                }
                if($venta->tipofac == 'B' or $venta->tipofac == 'B'){
                    $devoluciones += $venta->tantas;
                }

                $contado += number_format($venta->contado, 2, '.', '');
                $credito += number_format($venta->credito, 2, '.', '');

                if(!isset($sucursales[$venta->fk_sucursal]['descrip'])) {
                    $sucursales[$venta->fk_sucursal]['descrip'] = $venta->sucursal->descrip;
                    $sucursales[$venta->fk_sucursal]['id']           = $venta->fk_sucursal;
                    $sucursales[$venta->fk_sucursal]['total']        = 0;
                    $sucursales[$venta->fk_sucursal]['contado']      = 0;
                    $sucursales[$venta->fk_sucursal]['credito']      = 0;
                    $sucursales[$venta->fk_sucursal]['facturas']     = 0;
                    $sucursales[$venta->fk_sucursal]['tcobranzas']   = 0;
                    $sucursales[$venta->fk_sucursal]['devoluciones'] = 0;
                    $sucursales[$venta->fk_sucursal]['cobranzas']    = 0;
                }

                $sucursales[$venta->fk_sucursal]['total']   = $venta->contado + $venta->credito;
                $sucursales[$venta->fk_sucursal]['contado'] += number_format($venta->contado,2,'.','');
                $sucursales[$venta->fk_sucursal]['credito'] += number_format($venta->credito,2,'.','');

                if($venta->tipofac == 'A' or $venta->tipofac == 'A'){
                    $sucursales[$venta->fk_sucursal]['facturas'] = $venta->tantas;
                }
                if($venta->tipofac == 'B' or $venta->tipofac == 'B'){
                    $sucursales[$venta->fk_sucursal]['devoluciones'] = $venta->tantas;
                }
            }


            $cobranzas = Saacxc::selectRaw("count(*) as tantas, sum(montodolares) as cobranza, fk_sucursal ")
                ->with([
                    'sucursal.comercial:id',
                ])
                ->whereRaw("tipocxc <> 99 and  (tipocxc = 50 or EsUnPago = 1) ")
                ->whereBetween('fechat', ["{$fec1} 00:00:00", "{$fec2} 23:59:59"])
                ->whereHas('sucursal.comercial', function ($q) use ($comercialid) {
                    $q->where('fk_comercial', $comercialid);
                })
                ->groupBy(['fk_sucursal' ])
                ->get();

            //dd($cobranzas->toSql(), $cobranzas->getBindings());

            foreach($cobranzas as $cobranza){

                if(!isset($sucursales[$cobranza->fk_sucursal]['descrip'])) {
                    $sucursales[$cobranza->fk_sucursal]['descrip']      = $cobranza->sucursal->descrip;
                    $sucursales[$cobranza->fk_sucursal]['id']           = $cobranza->sucursal->id;
                    $sucursales[$cobranza->fk_sucursal]['total']        = 0;
                    $sucursales[$cobranza->fk_sucursal]['contado']      = 0;
                    $sucursales[$cobranza->fk_sucursal]['credito']      = 0;
                    $sucursales[$cobranza->fk_sucursal]['facturas']     = 0;
                    $sucursales[$cobranza->fk_sucursal]['tcobranzas']   = 0;
                    $sucursales[$cobranza->fk_sucursal]['cobranzas']    = 0;
                    $sucursales[$cobranza->fk_sucursal]['devoluciones'] = 0;
                }
                $sucursales[$cobranza->fk_sucursal]['tcobranzas'] += $cobranza->tantas;
                $sucursales[$cobranza->fk_sucursal]['cobranzas']  += $cobranza->cobranza;

            }

            sort($sucursales);

        }

        Session::put('lang', 'sp');
        Session::save();

        if(Auth::user() and auth()->user()->type == 'admin') {
            return view('resumenVentas',compact(    'fechasreport',
                'costoinven',   'unidadesvendidas',
                'contado','credito', 'facturas', 'devoluciones', 'sucursales', 'cxc'));
        }else{

        }

    }

    public function lang($locale) {
        if ($locale) {
            App::setLocale($locale);
            Session::put('lang', $locale);
            Session::save();
            return redirect()->back()->with('locale', $locale);
        } else {
            return redirect()->back();
        }
    }
}
