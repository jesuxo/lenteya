<div class="accordion accordion-flush filter-accordion" style="max-height: 526px; overflow: auto">
    <div class="card-body border-bottom">
        <div>
            <p class="text-muted text-uppercase fs-13 mb-3">Previa creaci&oacute;n de productos</p>
            <ul class="list-unstyled mb-0 filter-list" style="font-size: 12px;">
                <li style="font-size: 12px;">
                    <table border="0" width="100%" style="border: 1px solid #eee">
                        @foreach($arr as $index => $item)

                                <tr  {{(($index%2)==0)?'bgcolor=#eeeeee':''}}  class="d-flex  align-items-center">
                                    <td height="24px" class="flex-grow-1" width="5%" >{{$index+1}}</td>
                                    <td class="flex-grow-1" width="92%" >{{$item}}</td>
                                </tr>

                        @endforeach
                    </table>
                </li>
            </ul>
        </div>
    </div>
</div>
