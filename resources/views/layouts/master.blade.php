<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-layout="vertical" data-topbar="light" data-sidebar="light"
    data-sidebar-size="lg" data-sidebar-image="none" data-preloader="disable" data-body-image="none">

<head>
    <meta charset="utf-8">
    <title>@yield('title') |   SISDATO - Sistema dado para todos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta content="SISDATO - Sistema dado para todos" name="description">
    <meta content="Themesbrand" name="author">
    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ URL::asset('build/images/favicon.ico') }}">

    <script
        src="https://code.jquery.com/jquery-3.7.0.min.js"
        integrity="sha256-2Pmvv0kuTBOenSvLm6bvfBSSHrUJ+3A7x6P5Ebd07/g="
        crossorigin="anonymous"></script>

    <!-- head css -->
    @include('layouts.head-css')
    <style>

        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type=number] {
            -moz-appearance: textfield;
        }
    </style>
    <script>
        function formato_campo(fld,e,t) {
//alert(e);
            tecla=(document.all) ? e.keyCode : e.which;

            if(tecla==13) return;
            if(tecla==241) return;
            var aux = aux2 = '';
            var i = j = 0;

            if(t==1)
                var strCheck = '0123456789';
            if(t==2)
                var strCheck = 'AaBbCcDdEeFfGgHhIiJjKkLlÑñNnMmOoPpQqRrSsTtUuVvWwXxYyZzáÁéÉíÍóÓúÚ ';
            if(t==3)
                var strCheck = '0123456789-ext';
            if(t==4)
                var strCheck = '0123456789,';
            if(t==5)
                var strCheck = '0123456789.-';
            if(t==6)
                var strCheck = 'AaBbCcDdEeFfGgHhIiJjKkLlÑñNnMmOoPpQqRrSsTtUuVvWwXxYyZzáÁéÉíÍóÓúÚ 0123456789-';
            if(t==7)
                var strCheck = 'AaBbCcDdEeFfGgHhIiJjKkLlNnMmOoPpQqRrSsTtUuVvWwXxYyZz0123456789';
            if(t==8)
                var strCheck = 'ABCDEFGHIJKLNMOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
            if(t==9)
                var strCheck = 'AaBbCcDdEeFfGgHhIiJjKkLlNnÑñMmOoPpQqRrSsTtUuVvWwXxYyZz0123456789:.()/,\-*_\ \'"\\';
            if(t==10)
                var strCheck = 'sS0123456789';
            if(t==11)
                var strCheck = '0123456789:';
            if(t==12)
                var strCheck = '0123456789-';
            if(t==13)
                var strCheck = '0123456789/';
            if(t==14)
                var strCheck = 'VE.0123456789-';
            if(t==15)
                var strCheck = 'AaBbCcDdEeFfGgHhIiJjKkLlÑñNnMmOoPpQqRrSsTtUuVvWwXxYyZz@.0123456789-_';
            if(t==16)
                var strCheck = ':0123456789';
            if(t==17)
                var strCheck = '.0123456789';
            if(t==18)
                var strCheck = '0123456789:ampAMP';
            if(t==19)
                var strCheck = '0123456789*';
            if(t==20)
                var strCheck = 'VvEeXxPpJjGg-0123456789';
            if(t==21)
                var strCheck = 'VvEe0123456789';
            if(t==22)
                var strCheck = '0123456789*Aa';

            if(navigator.appName != "Microsoft Internet Explorer")
                var whichCode = e.which;
            else
                var whichCode = e.keyCode;

            if (whichCode == 16) return false;					//shift
            if (whichCode == 0) return true;
            if (whichCode == 8) return true; 					// Enter
            if (whichCode == 9) return true; 					// Tab
            if (whichCode == 13) return true; 					// Enter
            //if (whichCode == 46) return true;
            key = String.fromCharCode(whichCode);
            // Consigue el valor del codigo de tecla...

            if (strCheck.indexOf(key) == -1) return false; 		// no es una tecla valida
//	fld.value += aux2.charAt(i);
        };
        function tabular(e,obj)
        {

            var numerito,i;
            tecla=(document.all) ? e.keyCode : e.which;

            //|| tecla==0
            if(tecla==13 || tecla==40 || tecla==38 ){
                frm=obj.form;



                for(i=0;i<frm.elements.length;i++)

                    if(frm.elements[i]==obj)
                    {
                        /// if (i==frm.elements.length-1)

                        break
                    }

                if(tecla==13 || tecla==40){
                    numerito=i+1;
                }else{
                    numerito=i-1;
                }

                if (frm.elements[numerito].disabled ==true || frm.elements[numerito].readOnly ==true  || frm.elements[numerito].type =='hidden'){
                    //console.log(frm.elements[numerito].name);
                    tabular(e,frm.elements[numerito]);
                }
                else {
                    frm.elements[numerito].focus();
                    frm.elements[numerito].select();
                }
            }else{ return; }
            return false;
        }
    </script>
</head>

<body>

    <!-- Begin page -->
    <div id="layout-wrapper">
        <!-- top tagbar -->
        @include('layouts.top-tagbar')
        <!-- topbar -->
        @include('layouts.topbar')
        @include('layouts.sidebar')

        <div class="main-content">

            <div class="page-content"  >
                <div class="container-fluid">
                    @yield('content')
                </div>
            </div>

            @include('layouts.footer')
        </div>

    </div>
    @include('layouts.customizer')
    @include('layouts.vendor-scripts')

</body>

</html>
