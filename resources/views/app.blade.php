<html>
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{--@vite(['resources/js/v2.ts', "resources/js/pages/{$page['component']}.vue"])--}}
        @vite(['resources/js/v2.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased tracking-normal leading-normal bg-background text-foreground">
        @inertia
    </body>
</html>
