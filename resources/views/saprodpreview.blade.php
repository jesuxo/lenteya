<div class="accordion accordion-flush filter-accordion" style="max-height: 526px; overflow: auto">
    <div class="card-body border-bottom">
        <div>
            <p class="text-muted text-uppercase fs-13 mb-3">Previa creaci&oacute;n de productos</p>

            @php
                echo $cadena;
                $total = count($arr);
                $yaExisten = count($existentes ?? []);
                $porCrear = $total - $yaExisten;
            @endphp

            @if($yaExisten > 0)
                <div class="alert alert-warning py-2 px-3 mb-2" style="font-size:12px;">
                    <i class="ri-alert-line me-1"></i>
                    <strong>{{ $yaExisten }}</strong> producto(s) ya existen y no se crear&aacute;n.
                    Se crear&aacute;n <strong>{{ $porCrear }}</strong> de {{ $total }}.
                </div>
            @else
                <div class="alert alert-info py-2 px-3 mb-2" style="font-size:12px;">
                    Se crear&aacute;n <strong>{{ $total }}</strong> producto(s).
                </div>
            @endif

            <ul class="list-unstyled mb-0 filter-list" style="font-size: 12px;">
                <li style="font-size: 12px;">
                    <table border="0" width="100%" style="border: 1px solid #eee">
                        @foreach($arr as $index => $item)
                            @php
                            $existe = in_array($item, $existentes ?? []); @endphp
                            <tr {{ (($index % 2) == 0) ? 'bgcolor=#eeeeee' : '' }}
                                class="d-flex align-items-center"
                                @if($existe) style="background-color:#ffe6e6 !important;" @endif>
                                <td height="24px" class="flex-grow-1" width="5%">{{ $index + 1 }}</td>
                                <td class="flex-grow-1" width="92%">
                                    {{ $item }}
                                    @if($existe)
                                        <span class="badge bg-danger ms-1">Ya existe</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </li>
            </ul>
        </div>
    </div>
</div>
