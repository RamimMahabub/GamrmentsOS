<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/png" href="{{ asset(config('brand.logo', 'images/fahim-product-logo.png')) }}">
    <title>Workspace unavailable | {{ config('brand.name', 'Fahim Product') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #efeff2; color: #202124; font: 16px/1.6 "Segoe UI", Arial, sans-serif; }
        main { width: 100%; max-width: 480px; padding: 32px; background: #fff; border: 1px solid #dedee5; border-radius: 16px; }
        .brand-row { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
        .brand-row img { width: 44px; height: 44px; object-fit: contain; border-radius: 8px; border: 1px solid #dedee5; padding: 4px; background: #fff; }
        .brand { margin: 0; color: #16181f; font-weight: 700; font-size: 18px; line-height: 1.2; }
        .tagline { margin: 2px 0 0; font-size: 12px; color: #686a74; }
        h1 { margin: 0 0 12px; font-size: 24px; line-height: 1.25; }
        p { color: #686a74; margin: 0 0 12px; }
        a { display: inline-block; margin-top: 8px; padding: 10px 18px; border-radius: 8px; background: #526500; color: #fff; text-decoration: none; font-weight: 600; }
        a:focus-visible { outline: 3px solid #526500; outline-offset: 4px; }
        .contact { margin-top: 24px; padding-top: 14px; border-top: 1px solid #ececf0; font-size: 12px; color: #686a74; line-height: 1.5; }
    </style>
</head>
<body>
    <main>
        <div class="brand-row">
            <img src="{{ asset(config('brand.logo', 'images/fahim-product-logo.png')) }}" alt="{{ config('brand.name', 'Fahim Product') }}">
            <div>
                <p class="brand">{{ config('brand.name', 'Fahim Product') }}</p>
                <p class="tagline">{{ config('brand.tagline', 'All Kinds of Hosiery Goods Manufacturer & Whole Seller') }}</p>
            </div>
        </div>
        <h1>Workspace temporarily unavailable</h1>
        <p>We couldn’t connect to the database. Please try again shortly.</p>
        <a href="{{ url()->current() }}">Try again</a>
        <div class="contact">
            {{ config('brand.address', '15/1 No. Nayamati, Narayanganj, Bangladesh') }}<br>
            Tel: {{ config('brand.telephone', '02-7645341') }} &middot; Mobile: {{ config('brand.mobile', '+880 1712-268900') }}
        </div>
    </main>
</body>
</html>
