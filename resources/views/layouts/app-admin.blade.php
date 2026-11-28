<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SudiCan')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F4FAF5] text-slate-700">

    <div class="flex min-h-screen">

        @include('layouts.Partial.sidebar-admin')

        <div class="flex flex-1 flex-col">
            <main class="flex-1 px-10 py-8">
                @yield('content')
            </main>
        </div>

    </div>

</body>

</html>
