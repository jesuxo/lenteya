@extends('layouts.master')
@section('title')
  Productos
@endsection
@section('css')
    <style>
        #clearall{
            text-decoration: none !important;
        }
        .error {

            border: 2px solid red !important;
            background-color: #ffe6e6 !important;
        }

        .error:focus {
            outline: none;
            border-color: #ff0000;
            box-shadow: 0 0 5px rgba(255, 0, 0, 0.5);
        }
    </style>
@endsection
@section('content')

    <x-breadcrumb title="Listado de productos" pagetitle="Productos" />

    <div class="row">
        <div class="col-xl-4 col-lg-4">
            <div class="mb-2">
                <a href="/productos/create" class="btn btn-success" id="addproduct-btn" style="width: 100%">
                    <i class="ri-add-line align-bottom me-1"></i> Agregar producto individualmente
                </a>
            </div>
            <div class="card overflow-hidden" id="saprodpreview">
                <div class="accordion accordion-flush filter-accordion">
                    <div class="card-body border-bottom">
                        <div>
                            <p class="text-muted text-uppercase fs-13 mb-3">Lista de instancias</p>
                            <ul class="list-unstyled mb-0 ">
                                @foreach($instancias as $instancia)
                                    <li>
                                        <div href="#" class="d-flex  align-items-center">

                                            <div class="flex-grow-1" >
                                                <a href="/saprod/export/{{$instancia->codalte}}">
                                                    <i class="bi bi-download" style="margin-right: 10px;"></i>
                                                </a>
                                                <span class="mb-0 listname" style=" font-size: 12px; padding-left: {{($instancia->nivel-1)*14}}px">  {{$instancia->label}}</span>
                                            </div>
                                            <div class="flex-shrink-0 ms-2">
                                                @php
                                                    $prods = count($instancia->productos);
                                                @endphp
                                                @if($prods)
                                                    <span class="badge bg-light text-muted">{{$prods}}</span>
                                                @endif
                                            </div>
                                            @if($instancia->nivel>2)
                                                <div class="flex-shrink-0 ms-2 ">
                                                    <a href="/productos/{{$instancia->codinst}}/tab1" class="badge bg-light text-muted">
                                                        <i class="bi bi-arrows-angle-expand"></i>
                                                    </a>
                                                </div>
                                                <div class="flex-shrink-0 ms-2 ">
                                                    <a href="/productos/{{$instancia->codinst}}/tab3" class="badge bg-light text-muted">
                                                        <i class="bi bi-currency-dollar"></i>
                                                    </a>
                                                </div>
                                            @endif

                                        </div>
                                    </li>
                                @endforeach

                            </ul>
                        </div>
                    </div>

                    @if(Auth::user() and auth()->user()->type == 'admin')
                        <div class="card-body border-bottom">
                            <p class="text-muted text-uppercase fs-13 m b-4">Actualizar Precios</p>

                            <div id="product-price-range" data-slider-color="info"></div>
                            <div class="formCost d-flex gap-2 align-items-center mt-3">

                                <form action="{{ url('saprod/update') }}" method="POST" enctype="multipart/form-data">
                                    @csrf

                                    <div class="input-group">
                                        <input type="file" name="import_file" class="form-control" />
                                        <button type="submit" class="btn btn-primary">Actualizar</button>
                                    </div>

                                </form>
                            </div>
                        </div>
                    @endif


                </div>
            </div>
        </div>
        <!-- end col -->
        @if(isset($selected))
            <div class="col-xxl-8">

                <div class="card">
                    <div class="card-header">

                        <div class="d-flex align-items-center">
                            <h5 class="card-title mb-0 flex-grow-1">
                                @if($tab != 'tab3' and $tab != 'tab33')
                                    Crear items autom&aacute;ticos para {{$selected->descrip}}
                                @else
                                    Datos de costo y precios para {{$selected->descrip}}
                                @endif
                            </h5>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center flex-wrap gap-3 mb-2">

                            <ul class="nav nav-pills flex-grow-1 mb-0" role="tablist">

                                @if($tab != 'tab3' and $tab != 'tab33')
                                <li class="nav-item ">
                                    <a class="nav-link {{ ($tab == 'tab1')? 'active': '' }}"   href="/productos/{{$ins}}/tab1" role="tab">
                                        TERMINADOS
                                    </a>
                                </li>
                                <li class="nav-item " >
                                    <a class="nav-link {{ ($tab == 'tab2')? 'active': '' }}"   href="/productos/{{$ins}}/tab2" role="tab">
                                        SEMITERMINADOS
                                    </a>
                                </li>
                                @endif
                                @if($tab == 'tab3' or $tab == 'tab33')
                                        <li class="nav-item ">
                                            <a class="nav-link {{ ($tab == 'tab3')? 'active': '' }}"   href="/productos/{{$ins}}/tab3" role="tab">
                                                TERMINADOS
                                            </a>
                                        </li>
                                        <li class="nav-item " >
                                            <a class="nav-link {{ ($tab == 'tab33')? 'active': '' }}"   href="/productos/{{$ins}}/tab33" role="tab">
                                                SEMITERMINADOS
                                            </a>
                                        </li>
                                @endif
                            </ul>


                        </div>
                        <!-- Tab panes -->

                        <div class="tab-content">

                            @if(session('success'))
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    {{ session('success') }}
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            @endif
                            @if(session('error'))
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    {{ session('error') }}
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            @endif

                            @if($tab == 'tab1')
                                <form name="form2" id="form2" class="tablelist-form"   action="/productos/{{$ins}}/{{$tab}}"
                                      onsubmit="return checkSubmitTerminados()" method="POST"
                                      autocomplete="off" method="get">
                                    @csrf
                                    @method('get')
                                    <input type="hidden" name="creartermiandos" value="1">
                                    <div class="tab-pane active"   role="tabpanel">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="table-responsive table-card mb-1">
                                                    <div class="row p-2" onclick="$('#submitterminado').hide();">
                                                        <div id="alert-error-msg" class="d-none alert alert-danger py-2"></div>

                                                        <div class="col-lg-2 align-self-center">Descripci&oacute;n</div>
                                                        <div class="col-lg-10">
                                                            <div class="mb-2">
                                                                <label for="descripterminado" class="form-label"></label>
                                                                <input type="text" id="descripterminado" value="" name="descripterminado" class="form-control"
                                                                       placeholder="" required  onKeyPress="return (tabular(event,this) || formato_campo(this,event,9))">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-2 align-self-center mb-2">Ojo</div>
                                                        <div class="col-sm-10 mb-2">


                                                            <input name="ojo" type="radio" value="Izquierdo" class=" btn-check" id="option5" autocomplete="off" >
                                                            <label class="btn ojos" for="option5">Izquierdo</label>

                                                            <input name="ojo" type="radio" value="Derecho" class=" btn-check"  id="option6" autocomplete="off">
                                                            <label class="btn ojos" for="option6">Derecho</label>


                                                            <input name="ojo" type="radio" value="Ambos" class=" btn-check" id="option8" autocomplete="off">
                                                            <label class="btn ojos" for="option8">Ambos</label>


                                                        </div>
                                                        <div class="col-lg-2 align-self-center">Esfera</div>
                                                        <div class="col-lg-1 align-self-center">Desde</div>
                                                        <div class="col-lg-2">
                                                            <div class="mb-2">
                                                                <input type="number" name="desdeesfera" id="desdeesfera"  onfocus="$(this).select()"  class="form-control" value="0" step="0.01" min="-10" max="10" placeholder="Ej: -4.00"
                                                                       onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-1 align-self-center">Hasta</div>
                                                        <div class="col-lg-2">
                                                            <div class="mb-2">
                                                                <input type="number" name="hastaesfera" id="hastaesfera"  onfocus="$(this).select()"value="0" class="form-control" placeholder="Ej: 4.00" step="0.01" min="-10" max="10"
                                                                       onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4"></div>
                                                        <div class="col-lg-2 align-self-center">Clindro</div>
                                                        <div class="col-lg-1 align-self-center">Desde</div>
                                                        <div class="col-lg-2">
                                                            <div class="mb-2">
                                                                <input type="number" name="desdecilindro"  id="desdecilindro"  onfocus="$(this).select()" class="form-control" value="0" placeholder="Ej: -2.00" step="0.01" min="-2" max="0"
                                                                       onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-1 align-self-center">Hasta</div>
                                                        <div class="col-lg-2">
                                                            <div class="mb-2">
                                                                <input type="number" name="hastacilindro"  id="hastacilindro"   onfocus="$(this).select()" value="0" class="form-control" placeholder="Ej: -0.25" step="0.01" min="-2" max="0"
                                                                       onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4"></div>

                                                        <div class="col-lg-2 align-self-center">Adici&oacute;n</div>
                                                        <div class="col-lg-1 align-self-center">Desde</div>
                                                        <div class="col-lg-2">
                                                            <div class="mb-2">
                                                                <input type="number" name="desdeadicion" id="desdeadicion"   onfocus="$(this).select()" class="form-control" value="0" placeholder="Ej: 1" step="0.01" min="1" max="3"
                                                                       onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-1 align-self-center">Hasta</div>
                                                        <div class="col-lg-2">
                                                            <div class="mb-2">
                                                                <input type="number" name="hastaadicion"  id="hastaadicion"  onfocus="$(this).select()" value="0" class="form-control" placeholder="Ej: 3"
                                                                       onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4"></div>
                                                        <div class="col-lg-2 align-self-center">Costo</div>
                                                        <div class="col-lg-3">
                                                            <div class="mb-2">
                                                                <input type="number" name="costoterminado" id="costoterminado" onfocus="$(this).select()"  class="form-control" value="" placeholder="0.00"
                                                                       onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))"   required>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-1 align-self-center">Precio</div>
                                                        <div class="col-lg-5">
                                                            <div class="mb-2">
                                                                <input type="text" name="precioterminado" id="precioterminado"  onfocus="$(this).select()" value="" class="form-control" placeholder="0.00"
                                                                       onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))"    required>
                                                            </div>
                                                        </div>

                                                        <div class="col-lg-2 align-self-center">Marca</div>
                                                        <div class="col-lg-3">
                                                            <div class="mb-2">
                                                                <input type="text" name="marcaterminado" id="marcaterminado" onfocus="$(this).select()"  class="form-control" value=""
                                                                       onKeyPress="return (tabular(event,this) || formato_campo(this,event,9))"   required>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-3 align-self-center">Este producto es Exento?</div>
                                                        <div class="col-lg-3">
                                                            <div class="form-check form-switch form-switch-lg mt-2" dir="ltr">
                                                                <input type="checkbox" class="form-check-input" id="esexento" name="esexento"  value="1">
                                                                <label class="form-check-label" for="esexento"></label>
                                                            </div>
                                                        </div>

                                                        <input type="hidden" name="previewflag" id="previewflag" value="0">

                                                    </div>

                                                    <div class="col-lg-6 mt-2">
                                                        <button type="button" onclick="$('#form2').submit()"
                                                                class="btn btn-warning"> Vista Previa </button>

                                                        <button type="button" id="submitterminado" onclick="$('#previewflag').val(1); $('#form2').submit()"
                                                                class="btn btn-success" style="display: none"> Crear </button>
                                                    </div>


                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            @endif


                            @if($tab == 'tab2')
                                    <form name="form2" id="form2" class="tablelist-form"   action="/productos/{{$ins}}/{{$tab}}"
                                          onsubmit="return checkSubmitSemiTerminados()" method="POST"
                                          autocomplete="off" method="get">
                                        @csrf
                                        @method('get')
                                        <input type="hidden" name="crearsemitermiandos" value="1">
                                        <div class="tab-pane active"   role="tabpanel">
                                            <div class="card">
                                                <div class="card-body">
                                                    <div class="table-responsive table-card mb-1">
                                                        <div class="row p-2" onclick="$('#submitsemiterminado').hide();">
                                                            <div id="alert-error-msg" class="d-none alert alert-danger py-2"></div>

                                                            <div class="col-lg-2 align-self-center">Descripci&oacute;n</div>
                                                            <div class="col-lg-10">
                                                                <div class="mb-2">
                                                                    <label for="descripsemiterminado" class="form-label"></label>
                                                                    <input type="text" id="descripsemiterminado" value="" name="descripsemiterminado" class="form-control"
                                                                           placeholder="" required  onKeyPress="return (tabular(event,this) || formato_campo(this,event,9))">
                                                                </div>
                                                            </div>
                                                            <div class="col-lg-2 align-self-center mb-2">Ojo</div>
                                                            <div class="col-sm-10 mb-2">


                                                                <input name="ojo" type="radio" value="Izquierdo" class=" btn-check" id="option5" autocomplete="off" >
                                                                <label class="btn ojos" for="option5">Izquierdo</label>

                                                                <input name="ojo" type="radio" value="Derecho" class=" btn-check"  id="option6" autocomplete="off">
                                                                <label class="btn ojos" for="option6">Derecho</label>


                                                                <input name="ojo" type="radio" value="Ambos" class=" btn-check" id="option8" autocomplete="off">
                                                                <label class="btn ojos" for="option8">Ambos</label>


                                                            </div>
                                                            <div class="col-lg-2 align-self-center">Base</div>
                                                            <div class="col-lg-1 align-self-center">Desde</div>
                                                            <div class="col-lg-2">
                                                                <div class="mb-2">
                                                                    <input type="number" name="desdebase" id="desdebase"  onfocus="$(this).select()"  class="form-control" value="0" step="1" min="0" max="10" placeholder="Ej: 0"
                                                                           onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                                </div>
                                                            </div>
                                                            <div class="col-lg-1 align-self-center">Hasta</div>
                                                            <div class="col-lg-2">
                                                                <div class="mb-2">
                                                                    <input type="number" name="hastabase" id="hastabase"  onfocus="$(this).select()"value="0" class="form-control" placeholder="Ej: 8" step="1" min="1" max="10"
                                                                           onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                                </div>
                                                            </div>
                                                            <div class="col-lg-4"></div>

                                                            <div class="col-lg-2 align-self-center">Adici&oacute;n</div>
                                                            <div class="col-lg-1 align-self-center">Desde</div>
                                                            <div class="col-lg-2">
                                                                <div class="mb-2">
                                                                    <input type="number" name="desdeadicion" id="desdeadicion"   onfocus="$(this).select()" class="form-control" value="0" placeholder="Ej: 1" step="0.01" min="1" max="3"
                                                                           onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                                </div>
                                                            </div>
                                                            <div class="col-lg-1 align-self-center">Hasta</div>
                                                            <div class="col-lg-2">
                                                                <div class="mb-2">
                                                                    <input type="number" name="hastaadicion"  id="hastaadicion"  onfocus="$(this).select()" value="0" class="form-control" placeholder="Ej: 3"
                                                                           onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                                </div>
                                                            </div>
                                                            <div class="col-lg-4"></div>
                                                            <div class="col-lg-2 align-self-center">Costo</div>
                                                            <div class="col-lg-3">
                                                                <div class="mb-2">
                                                                    <input type="number" name="costosemiterminado" id="costosemiterminado" onfocus="$(this).select()"  class="form-control" value="" placeholder="0.00"
                                                                           onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))"   required>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg-1 align-self-center">Precio</div>
                                                            <div class="col-lg-5">
                                                                <div class="mb-2">
                                                                    <input type="text" name="preciosemiterminado" id="preciosemiterminado"  onfocus="$(this).select()" value="" class="form-control" placeholder="0.00"
                                                                           onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))"    required>
                                                                </div>
                                                            </div>

                                                            <div class="col-lg-2 align-self-center">Marca</div>
                                                            <div class="col-lg-3">
                                                                <div class="mb-2">
                                                                    <input type="text" name="marcasemiterminado" id="marcasemiterminado" onfocus="$(this).select()"  class="form-control" value=""
                                                                           onKeyPress="return (tabular(event,this) || formato_campo(this,event,9))"   required>
                                                                </div>
                                                            </div>
                                                            <div class="col-lg-3 align-self-center">Este producto es Exento?</div>
                                                            <div class="col-lg-3">
                                                                <div class="form-check form-switch form-switch-lg mt-2" dir="ltr">
                                                                    <input type="checkbox" class="form-check-input" id="esexento" name="esexento"  value="1">
                                                                    <label class="form-check-label" for="esexento"></label>
                                                                </div>
                                                            </div>

                                                            <input type="hidden" name="previewflag" id="previewflag" value="0">

                                                        </div>

                                                        <div class="col-lg-6 mt-2">
                                                            <button type="button" onclick="$('#form2').submit()"
                                                                    class="btn btn-warning"> Vista Previa </button>

                                                            <button type="button" id="submitsemiterminado" onclick="$('#previewflag').val(1); $('#form2').submit()"
                                                                    class="btn btn-success" style="display: none"> Crear Semiterminados </button>
                                                        </div>


                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                            @endif

                            @if($tab == 'tab3' or   $tab == 'tab33')
                                    <form name="form2" id="form2" class="tablelist-form"   action="/productos/{{$ins}}/{{$tab}}"
                                          onsubmit="return checkSubmitActualizar()" method="POST"
                                          autocomplete="off" method="get">
                                        @csrf
                                        @method('get')
                                        <input type="hidden" name="actualizarinstancia" value="1">

                                        <input type="hidden" name="tabmaterial" value="{{$tab}}">

                                        @if(session('success'))
                                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                                {{ session('success') }}
                                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                            </div>
                                            @php
                                                session('success','');
                                            @endphp
                                        @endif

                                        @if(session('error'))
                                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                                {{ session('error') }}
                                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                            </div>
                                            @php
                                                session('error','');
                                            @endphp
                                        @endif

                                        <div class="tab-pane active"   role="tabpanel">
                                            <div class="card">
                                                <div class="card-body">
                                                    <div class="table-responsive table-card mb-1">
                                                        <div class="row p-2" >

                                                            <div class="col-lg-2 align-self-center mb-2">Informaci&oacute;n</div>

                                                            <div class="col-lg-1 align-self-center">Costo</div>
                                                            <div class="col-lg-2">
                                                                <div class="mb-2">
                                                                    <input type="number" name="costoinstancia" id="costoinstancia"  onfocus="$(this).select()"  class="form-control" value="{{ ($costoinstancia + 0) }}"
                                                                           onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                                </div>
                                                            </div>
                                                            <div class="col-lg-1 align-self-center">Precio</div>
                                                            <div class="col-lg-2">
                                                                <div class="mb-2">
                                                                    <input type="number" name="precioinstancia" id="precioinstancia"  onfocus="$(this).select()" value="{{ ($precioinstancia + 0) }}" class="form-control"
                                                                           onKeyPress="return (tabular(event,this) || formato_campo(this,event,5))">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="col-lg-6 mt-2">

                                                            <button type="button" id="actualizarinstancia" onclick="  $('#form2').submit()"
                                                                    class="btn btn-success"  > Actualizar </button>
                                                        </div>


                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                            @endif

                        </div>

                    </div>
                </div>

        </div>
        @endif
    </div>


@endsection
@section('scripts')

    <script>

        $('.ojos').click(function (){
            $('.ojos').removeClass('error');
        });

        function checkSubmitSemiTerminados() {
            var campos = [
                '#costosemiterminado', '#preciosemiterminado', '#descripsemiterminado', '#marcasemiterminado'
            ];

            var alerta          = 0;
            var desdeadicion    = 0;
            var hastaadicion    = 0;
            var costosemiterminado  = 0;
            var preciosemiterminado = 0;
            var desdebase       = 0;
            var hastabase       = 0;
            var previewflag     = 0;
            var descripsemiterminado  = '';
            var vacios = [];

            $(campos.join(',')).each(function() {
                if (!$(this).val().trim()) {
                    vacios.push($(this).attr('name'));
                    $(this).addClass('error');
                } else {
                    $(this).removeClass('error');
                }
            });

            desdeadicion  = parseFloat($('#desdeadicion').val())  || 0;
            hastaadicion  = parseFloat($('#hastaadicion').val())  || 0;
            desdebase     = parseFloat($('#desdebase').val())   || 0;
            hastabase     = parseFloat($('#hastabase').val())   || 0;
            previewflag   = parseFloat($('#previewflag').val())   || 0;
            descripsemiterminado   = $('#descripsemiterminado').val();
            costosemiterminado     =parseFloat($('#costosemiterminado').val())   || 0;
            preciosemiterminado    =parseFloat($('#preciosemiterminado').val())  || 0;

            if (desdeadicion > hastaadicion) {
                $('#desdeadicion, #hastaadicion').addClass('error');  alerta =1;
            } else {
                $('#desdeadicion, #hastaadicion').removeClass('error');
            }

            if (desdebase > hastabase) {
                $('#desdebase, #hastabase').addClass('error'); alerta =1;
            } else {
                $('#desdebase, #hastabase').removeClass('error');
            }

            if(desdebase < 0){
                $('#desdebase').addClass('error'); alerta =1;
            }

            if(desdebase > 8){
                $('#desdebase').addClass('error'); alerta =1;
            }

            if(costosemiterminado > preciosemiterminado){
                $('#costosemiterminado').addClass('error'); alerta =1;
            }else {
                $('#costosemiterminado').removeClass('error');
            }

            if(desdeadicion !=0 || hastaadicion !=0){
                if(desdeadicion > 3 || desdeadicion  < 1){
                    $('#desdeadicion').addClass('error'); alerta =1;
                }

                if(hastaadicion > 3 || hastaadicion  < 1){
                    $('#hastaadicion').addClass('error'); alerta =1;
                }
            }

            var radioValue = $('input[name="ojo"]:checked').val();

            if (!radioValue) {
                $('.ojos').addClass('error');
                alerta = 1;
            } else {
                $('.ojos').removeClass('error');
            }


            if(previewflag == 0 && alerta != 1){
                $('#saprodpreview').html('<button class="btn btn-outline-primary btn-load"><span class="d-flex align-items-center"><span class="spinner-border flex-shrink-0" role="status"> <span class="visually-hidden"> Cargando...</span> </span> <span class="flex-grow-1 ms-2">Cargando... </span> </span> </button>');
                $.ajax({
                    type:'post',
                    data:{  hastaadicion: hastaadicion, hastabase: hastabase,
                        desdeadicion: desdeadicion, desdebase: desdebase,
                        descripsemiterminado: descripsemiterminado, ojo: radioValue, ins: {{(isset($ins) and $ins > 0)? $ins : 0}},
                        crearsemitermiandos: 1},
                    url:'/saprod/preview',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success:function(response) {
                        $('#saprodpreview').html(response);
                        $('#submitsemiterminado').show();
                    }
                });

            }

            if (vacios.length > 0 || alerta == 1 || previewflag == 0) {
                return false;
            }
            $('#saprodpreview').html('<button class="btn btn-outline-primary btn-load"><span class="d-flex align-items-center"><span class="spinner-border flex-shrink-0" role="status"> <span class="visually-hidden"> Creando productos...</span> </span> <span class="flex-grow-1 ms-2">Creando productos... </span> </span> </button>');
            return true;
        }

        function checkSubmitTerminados() {
            var campos = [
                '#costoterminado', '#precioterminado', '#descripterminado', '#marcaterminado'
            ];

            var alerta          = 0;
            var desdeadicion    = 0;
            var hastaadicion    = 0;
            var costoterminado  = 0;
            var precioterminado = 0;
            var desdeesfera     = 0;
            var hastaesfera     = 0;
            var desdecilindro   = 0;
            var hastacilindro   = 0;
            var previewflag     = 0;
            var descripterminado  = '';
            var vacios = [];

            $(campos.join(',')).each(function() {
                if (!$(this).val().trim()) {
                    vacios.push($(this).attr('name'));
                    $(this).addClass('error');
                } else {
                    $(this).removeClass('error');
                }
            });

            desdeadicion  = parseFloat($('#desdeadicion').val())  || 0;
            hastaadicion  = parseFloat($('#hastaadicion').val())  || 0;
            desdeesfera   = parseFloat($('#desdeesfera').val())   || 0;
            hastaesfera   = parseFloat($('#hastaesfera').val())   || 0;
            desdecilindro = parseFloat($('#desdecilindro').val()) || 0;
            hastacilindro = parseFloat($('#hastacilindro').val()) || 0;
            previewflag   = parseFloat($('#previewflag').val())   || 0;
            descripterminado   = $('#descripterminado').val();
            costoterminado     =parseFloat($('#costoterminado').val())   || 0;
            precioterminado    =parseFloat($('#precioterminado').val())  || 0;

            if (desdeadicion > hastaadicion) {
                $('#desdeadicion, #hastaadicion').addClass('error');  alerta =1;
            } else {
                $('#desdeadicion, #hastaadicion').removeClass('error');
            }

            if (desdeesfera > hastaesfera) {
                $('#desdeesfera, #hastaesfera').addClass('error'); alerta =1;
            } else {
                $('#desdeesfera, #hastaesfera').removeClass('error');
            }

            if (desdecilindro > hastacilindro) {
                $('#desdecilindro, #hastacilindro').addClass('error'); alerta =1;
            } else {
                $('#desdecilindro, #hastacilindro').removeClass('error');
                if(desdeesfera == 0 && desdecilindro>0){
                    $('#desdeesfera, #hastaesfera').addClass('error'); alerta =1;
                }
            }

            if(costoterminado > precioterminado){
                $('#costoterminado').addClass('error'); alerta =1;
            }

            if(desdeesfera < -5){
                $('#desdeesfera').addClass('error'); alerta =1;
            }

            if(hastaesfera > 6){
                $('#hastaesfera').addClass('error'); alerta =1;
            }

            if(hastaesfera != 0 && desdecilindro != 0){
                if(desdecilindro > 0){
                    $('#desdecilindro').addClass('error'); alerta =1;
                }

                if(hastacilindro > 0){
                    $('#hastacilindro').addClass('error'); alerta =1;
                }

            }

            if(desdeadicion !=0 || hastaadicion !=0){
                if(desdeadicion > 3 || desdeadicion  < 1){
                    $('#desdeadicion').addClass('error'); alerta =1;
                }

                if(hastaadicion > 3 || hastaadicion  < 1){
                    $('#hastaadicion').addClass('error'); alerta =1;
                }
            }
            var radioValue = $('input[name="ojo"]:checked').val();

            if (!radioValue) {
                $('.ojos').addClass('error');
                alerta = 1;
            } else {
                $('.ojos').removeClass('error');
            }


            if(previewflag == 0 && alerta != 1){
                $('#saprodpreview').html('<button class="btn btn-outline-primary btn-load"><span class="d-flex align-items-center"><span class="spinner-border flex-shrink-0" role="status"> <span class="visually-hidden"> Cargando...</span> </span> <span class="flex-grow-1 ms-2">Cargando... </span> </span> </button>');
               $.ajax({
                      type:'post',
                      data:{hastacilindro: hastacilindro, hastaadicion: hastaadicion, hastaesfera: hastaesfera,
                          desdecilindro: desdecilindro, desdeadicion: desdeadicion, desdeesfera: desdeesfera,
                          descripterminado: descripterminado, ojo: radioValue, ins: {{(isset($ins) and $ins > 0)? $ins : 0}},
                        creartermiandos: 1},
                    url:'/saprod/preview',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success:function(response) {
                        $('#saprodpreview').html(response);
                        $('#submitterminado').show();
                    }
                });

            }

            if (vacios.length > 0 || alerta == 1 || previewflag == 0) {
                return false;
            }
            $('#saprodpreview').html('<button class="btn btn-outline-primary btn-load"><span class="d-flex align-items-center"><span class="spinner-border flex-shrink-0" role="status"> <span class="visually-hidden"> Creando productos...</span> </span> <span class="flex-grow-1 ms-2">Creando productos... </span> </span> </button>');
            return true;
        }

        function checkSubmitActualizar() {
            var campos = [
                '#costoinstancia', '#precioinstancia'
            ];

            var alerta          = 0;
            var costoinstancia  = 0;
            var precioinstancia = 0;
            var vacios = [];

            $(campos.join(',')).each(function() {
                if (!$(this).val().trim()) {
                    vacios.push($(this).attr('name'));
                    $(this).addClass('error');
                } else {
                    $(this).removeClass('error');
                }
            });

            costoinstancia  = parseFloat($('#costoinstancia').val())   || 0;
            precioinstancia = parseFloat($('#precioinstancia').val())  || 0;

            if(costoinstancia > precioinstancia){
                $('#costoinstancia').addClass('error'); alerta =1;
            }

            if (vacios.length > 0 || alerta == 1  ) {
                return false;
            }
            $('#saprodpreview').html('<button class="btn btn-outline-primary btn-load"><span class="d-flex align-items-center"><span class="spinner-border flex-shrink-0" role="status"> <span class="visually-hidden"> Actualizando...</span> </span> <span class="flex-grow-1 ms-2">Actualizando... </span> </span> </button>');
            return true;
        }
    </script>
    <script src="{{ URL::asset('build/js/backend/product-list.init.js') }}?version={{rand(0,500)}}"></script>
    <!-- App js -->
    <script src="{{ URL::asset('build/js/app.js') }}"></script>
@endsection
