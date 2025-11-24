<!DOCTYPE html>

<html>
<head>
    <title>Laravel + Vue</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <!-- <div id="app">
        <example-component></example-component>
    </div> -->
    <div id="app">
        
        @yield('content')
    </div>
</body>
</html>