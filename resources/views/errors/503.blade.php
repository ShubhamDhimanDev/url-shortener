{{-- Stands alone on purpose: no built assets, database or session, any of which may be what is down. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Down for maintenance | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 1rem; color: #47475c; background: #e9e9f2; font: 1rem/1.5 'Instrument Sans Variable', ui-sans-serif, system-ui, sans-serif; }
        main { width: 100%; max-width: 26rem; padding: 2.25rem; border: 1px solid #fff; border-radius: 1rem; background: linear-gradient(150deg, #fbfbff, #f0f0fa); box-shadow: 0 28px 50px -20px rgb(72 66 130 / 0.38); }
        h1 { margin: 0; color: #11111f; font-size: 1.625rem; font-weight: 600; letter-spacing: -0.025em; line-height: 1.2; }
        p { margin: 0.5rem 0 1.75rem; }
        a { display: block; padding: 0.8rem 1.5rem; border-radius: 999px; color: #fff; background: linear-gradient(180deg, #1c1c30, #0a0a16); font-size: 0.9375rem; font-weight: 500; text-align: center; text-decoration: none; }
        a:focus-visible { outline: 2px solid #7040db; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <h1>Down for maintenance</h1>
        <p>The site is not available right now. Please try again in a few minutes.</p>
        <a href="{{ route('home') }}">Go to the home page</a>
    </main>
</body>
</html>
