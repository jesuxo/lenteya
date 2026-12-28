@extends('layouts.master')
@section('title')
    Venta de productos por sucursal
@endsection
@section('css')
    <link href="{{ URL::asset('build/libs/jsvectormap/jsvectormap.min.css') }}" rel="stylesheet" type="text/css">

    <!--Swiper slider css-->
    <link href="{{ URL::asset('build/libs/swiper/swiper-bundle.min.css') }}" rel="stylesheet" type="text/css">
    <style>
    .botoncal{
        background: transparent;
        border: none;
        color: white;
    }
    .botoncal:hover{
         font-size: 13px;
    }
    </style>
@endsection
@section('content')
    <style>
        .tdline{
            border:1px solid #0072c5 !important;

        }
        .tdlineff{
            border-left:1px solid #fff !important;

            color: white !important;
            background-color: #0072c5 !important;
        }
    </style>
    <div class="row">
        <form  method="post" name="form1" id="form1" action="/reporte/venta">
            <div class="col-md-3 order-last">

                        <div class="input-group">
                            <input type="text" class="form-control" data-provider="flatpickr"
                                   data-range-date="true" data-date-format="d/m/Y"
                                   data-deafult-date="" name="fechasreport" readonly="readonly" value="{{$fechasreport}}"
                            >
                            <div class="input-group-text bg-primary border-primary text-white">
                                <button type="submit" class="botoncal" >Consultar</button>
                            </div>
                        </div>

            </div>
            @csrf
            @method('POST')
        </form>
        <div class="col-md-12 ">
            <table width="100%" border="0" class="ocultar" >
                <tr>
                    <td width="30%" height="53" align="center" class="titulo">
                        REPORTE DE VENTAS
                        <br />
                        DESDE  {{$fecha1}} HASTA {{$fecha2}}
                    </td>
                </tr>
                <tr>
                    <td width="30%" valign="top">
                        <table width="100%" border="0"  class="table table-borderless table-centered align-middle table-nowrap mb-0 " style="  color:#333; " >
                            <tr bgcolor="#fff">
                                <td width="39%" height="30"align="center" class="tdline" >SUCURSAL</td>
                                <td width="6%" align="center" class="tdlineff" > BS</td>
                                <td width="5%" align="center" class="tdlineff" > BS.T</td>
                                <td width="6%" align="center" class="tdlineff" > USD</td>
                                <td width="5%" align="center" class="tdlineff" > USD.T</td>
                                <td width="6%" align="center" class="tdlineff ocultarcop" > COP</td>
                                <td width="6%" align="center" class="tdlineff ocultarcopt" > COP.T</td>
                                <td width="5%" align="center" class="tdlineff ocultareur" > EUR</td>
                                <td width="5%" align="center" class="tdlineff" > CREDITO </td>
                                <td width="6%" align="center" class="tdlineff" > TOTAL USD</td>
                            </tr>
                            @if(isset($sucursales))
                                @php $n=0;
                                        $tcancele    =0;
                                        $tcancelt    =0;
                                        $tdolares    =0;
                                        $ttransf     =0;
                                        $tpesos      =0;
                                        $tpeso_tranf =0;
                                        $teuros      =0;
                                        $tcredito    =0;
                                        $ttotalventa =0;
                                @endphp
                                @foreach($sucursales as $indexsuc => $sucursal)
                                    @php
                                        $tcancele    += $listado[$indexsuc]['cancele'];
                                        $tcancelt    += $listado[$indexsuc]['cancelt'];
                                        $tdolares    += $listado[$indexsuc]['dolares'];
                                        $ttransf     += $listado[$indexsuc]['transf'];
                                        $tpesos      += $listado[$indexsuc]['pesos'];
                                        $tpeso_tranf += $listado[$indexsuc]['peso_tranf'];
                                        $teuros      += $listado[$indexsuc]['euros'];
                                        $tcredito    += $listado[$indexsuc]['credito'];
                                        $ttotalventa += $listado[$indexsuc]['totalventa'];
                                    @endphp
                                    <tr @php if(($n%2)==0){echo 'bgcolor="#eee"'; }else{echo 'bgcolor="#fff"';} @endphp>
                                        <td width="39%" height="30"align="left" class="tdline" >{{$sucursal}}</td>
                                        <td width="6%" align="right" class="tdline" >  {{($listado[$indexsuc]['cancele']!=0)?number_format($listado[$indexsuc]['cancele'],2,',','.') : ''}}</td>
                                        <td width="5%" align="right" class="tdline" >  {{($listado[$indexsuc]['cancelt']!=0)?number_format($listado[$indexsuc]['cancelt'],2,',','.') : ''}}</td>
                                        <td width="6%" align="right" class="tdline" >  {{($listado[$indexsuc]['dolares']!=0)?number_format($listado[$indexsuc]['dolares'],2,',','.') : ''}}</td>
                                        <td width="5%" align="right" class="tdline" >  {{($listado[$indexsuc]['transf'] !=0)?number_format($listado[$indexsuc]['transf'] ,2,',','.') : ''}}</td>
                                        <td width="6%" align="right" class="tdline ocultarcop" >  {{($listado[$indexsuc]['pesos']  !=0)?number_format($listado[$indexsuc]['pesos']  ,2,',','.') : ''}}</td>
                                        <td width="6%" align="right" class="tdline ocultarcopt" >  {{($listado[$indexsuc]['peso_tranf']!=0)?number_format($listado[$indexsuc]['peso_tranf'],2,',','.') : ''}}</td>
                                        <td width="5%" align="right" class="tdline ocultareur" >  {{($listado[$indexsuc]['euros']!=0)?number_format($listado[$indexsuc]['euros'],2,',','.') : ''}}</td>
                                        <td width="5%" align="right" class="tdline" >  {{($listado[$indexsuc]['credito']!=0)?number_format($listado[$indexsuc]['credito'],2,',','.') : ''}}</td>
                                        <td width="6%" align="right" class="tdline" >  {{($listado[$indexsuc]['totalventa']!=0)?number_format($listado[$indexsuc]['totalventa'],2,',','.') : ''}}</td>
                                    </tr>
                                    @php $n++; @endphp
                                @endforeach
                            @endif

                            <tr bgcolor="#eee">
                                <td width="39%" height="30"align="left" class="tdline" >TOTALES</td>
                                <td width="6%" align="right" class="tdline" >{{ ($tcancele!=0)? number_format($tcancele,2,',','.') : ''}}     </td>
                                <td width="5%" align="right" class="tdline" >{{ ($tcancelt!=0)?number_format($tcancelt,2,',','.'): ''}}        </td>
                                <td width="6%" align="right" class="tdline" >{{ ($tdolares!=0)?number_format($tdolares,2,',','.'): ''}}       </td>
                                <td width="5%" align="right" class="tdline" >{{ ($ttransf!=0)?number_format($ttransf,2,',','.'): ''}}         </td>
                                <td width="6%" align="right" class="tdline ocultarcop"  >{{ ($tpesos!=0)?number_format($tpesos,2,',','.'): ''}}           </td>
                                <td width="6%" align="right" class="tdline ocultarcopt" >{{ ($tpeso_tranf!=0)?number_format($tpeso_tranf,2,',','.'): ''}} </td>
                                <td width="5%" align="right" class="tdline ocultareur"  >{{ ($teuros!=0)?number_format($teuros,2,',','.'): ''}}           </td>
                                <td width="5%" align="right" class="tdline" >{{ ($tcredito!=0)?number_format($tcredito,2,',','.'): ''}}       </td>
                                <td width="6%" align="right" class="tdline" >{{ ($ttotalventa!=0)?number_format($ttotalventa,2,',','.'): ''}} </td>
                            </tr>

                        </table>
                    </td>
                </tr>
            </table>
        </div>
        <div class="col-md-12 mt-3">

            <table width="100%" border="0" class=" table table-borderless table-centered align-middle table-nowrap mb-0 " style="  color:#333; ">
                <tr>
                    <td width="30%" height="53" align="center" class="titulo">
                        VENTA POR INSTANCIAS <br />
                        DESDE  {{$fecha1}} HASTA {{$fecha2}}
                        @php $tbasesuma = $costoxcantidad = $restaxcantidad = $tprecioventa= 0; @endphp
                    </td>
                </tr>
                <tr>
                    <td width="30%" valign="top">

                        <table width="100%" border="0"   style="  border:1px solid #69ABBF; ">
                            <tr  >
                                <td width="19%" height="30"    align="center" class="tdline" style="font-size:12px">INSTANCIA DE INVENTARIO</td>
                                <td width="7%" align="center" class="tdline" style="font-size:12px; background-color:#eee" > CANTIDAD VENDIDA</td>
                                <td width="18%" align="center" class="tdlineff " style="font-size:12px">TOTAL VENTA</td>

                                <td width="17%" align="center" class="tdlineff" style="font-size:12px">TOTAL BASE VENTA</td>
                                <td width="18%"  align="center" class="tdlineff" style="font-size:12px">TOTAL COSTO</td>
                                <td width="12%" align="center" class="tdlineff" style="font-size:12px"> TOTAL UTILIDAD</td>
                                <td width="9%" align="center" class="tdlineff" style="font-size:12px"> % UTILIDAD</td>

                            </tr>

                            @php

                                $dataesta      = '';
                                $item          = 0;
                                $restaxcantidad= 0;
                                $totalcant     = 0;
                                $sumautilidad  = 0;
                                $utilidad      = 0;
                                $sql           = '';
                                list($d1,$m1,$y1) = explode("/",$fecha1);
                                list($d2,$m2,$y2) = explode("/",$fecha2);



                                $tantos = 0;
                            @endphp
                            @if(isset($results) and $results)
                                @foreach ($results as $listavend)
                                    @php
                                        $totalcant       += $listavend->cant;
                                        $tprecioventa    += $listavend->precioventa;
                                        $tbasesuma       += $listavend->basesuma;
                                        $costoxcantidad  += $listavend->preciod;
                                        $restaxcantidad  += $listavend->resta;
                                        $utilidad = 0;
                                        if($listavend->preciod != 0 )
                                            $utilidad = $listavend->resta / $listavend->preciod;

                                        $sumautilidad  += $utilidad*100

                                    @endphp
                                    @if( $listavend->cant!=0)
                                        @php $tantos ++;@endphp
                                        <tr   @php if(($tantos%2)==0){echo 'bgcolor="#eee"'; }else{echo 'bgcolor="#fff"';} @endphp>
                                            <td align="left" class="tdline" >{{$listavend->descrip}}</td>
                                            <td align="center"  style=" background-color:#eee"> {{number_format($listavend->cant,0,',','.')}}</td>
                                            <td align="right"  class="tdline"  >{{number_format($listavend->precioventa,2,',','.')}}</td>
                                            <td align="right"  class="tdline"  > {{number_format($listavend->basesuma,2,',','.')}}</td>
                                            <td align="right"  class="tdline"  > {{number_format($listavend->preciod,2,',','.')}} </td>
                                            <td align="right"  class="tdline"  > {{number_format($listavend->resta,2,',','.')}}   </td>
                                            <td align="right"  class="tdline"  > {{number_format($utilidad*100,2,',','.')}} % </td>
                                        </tr>
                                    @endif
                                @endforeach
                            @endif
                            <tr  >
                                <td height="25" align="left"  >TOTALES</td>
                                <td align="center" class="tdline"  style=" background-color:#eee" > {{number_format($totalcant,0,',','.')}}</td>
                                <td align="right"  class="tdline"  >$  {{ number_format($tprecioventa,2,',','.') }}</td>
                                <td align="right"  class="tdline"  >$  {{number_format($tbasesuma,2,',','.') }}    </td>
                                <td align="right"  class="tdline"  >$  {{number_format($costoxcantidad,2,',','.')}}</td>
                                <td align="right"  class="tdline"  >$  {{number_format($restaxcantidad,2,',','.')}}</td>
                                <td align="right"  class="tdline"  >
                                        @php
                                        if($costoxcantidad>0) echo number_format(($restaxcantidad/$costoxcantidad)*100,2,',','.');
                                        @endphp %
                                </td>
                            </tr>
                        </table>

                    </td>
                </tr>
            </table>

        </div>

        <div class="col-md-6 mt-3">
            <table width="100%" border="0" class=" table table-borderless table-centered align-middle table-nowrap mb-0 " style="  color:#333; ">
                <tr>
                    <td width="30%" height="53" align="center" class="titulo">
                        VENTA AGRUPADAS DE VENDEDORES <br />
                        DESDE  {{$fecha1}} HASTA {{$fecha2}}
                    </td>
                </tr>
                <tr>
                    <td width="30%" valign="top">
                        <table width="100%" border="0"   class="table table-borderless table-centered align-middle table-nowrap mb-0 " style="  color:#333; ">
                            <tr bgcolor="#eee">
                                <td width="50%" align="center" class="tdlineff" style="font-size:12px"> VENDEDOR </td>
                                <td width="25%" align="center" class="tdlineff" style="font-size:12px"> CANTIDAD </td>
                                <td width="25%" align="center" class="tdlineff"style="font-size:12px"> TOTAL    </td>
                            </tr>
                            @php
                                $tantos = $tcant   = $tventa   =0;
                            @endphp
                            @if(isset($resultsvend) and $resultsvend)
                                @foreach($resultsvend as $listavend)
                                    @php
                                        $tantos ++;
                                        $tcant           += $listavend->cant;
                                        $tventa          += $listavend->venta;
                                    @endphp
                                    <tr @php if(($tantos%2)==0){echo 'bgcolor="#eee"'; }else{echo 'bgcolor="#fff"';} @endphp>

                                        <td align="left"  class="tdline" >{{(isset($listavend->vendedor))? $listavend->vendedor : ''}}</td>
                                        <td align="center"class="tdline">{{ (isset($listavend->cant) )? number_format($listavend->cant,0,',','.')            : '' }} </td>
                                        <td align="right" class="tdline">{{ (isset($listavend->venta))? number_format($listavend->venta,2,',','.')  : '' }} </td>
                                    </tr>
                                @endforeach
                            @endif
                            <tr  >
                                <td align="right" class="titulo tdline"  >&nbsp; </td>
                                <td align="center"class="titulo tdline"  > {{$tcant}}</td>
                                <td align="right" class="titulo tdline"  > {{ number_format($tventa,2,',','.')}}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    </div>


@endsection
@section('scripts')

    <script src="{{ URL::asset('build/js/app.js') }}"></script>

    <script>
        @php if($tpesos == 0){ @endphp
        $('.ocultarcop').hide();
        @php }
                                 if($tpeso_tranf == 0){ @endphp
        $('.ocultarcopt').hide();
        @php }
                                if($teuros == 0){ @endphp
        $('.ocultareur').hide();
        @php }  @endphp
    </script>

@endsection
