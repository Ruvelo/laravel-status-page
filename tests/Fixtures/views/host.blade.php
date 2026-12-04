<!doctype html>
<html>
<head>
    <title>Host app</title>
    @stack('status-page-head')
</head>
<body>
    <header>HOST HEADER</header>
    @yield('main')
    <footer>HOST FOOTER <x-status-page::badge /></footer>
</body>
</html>
