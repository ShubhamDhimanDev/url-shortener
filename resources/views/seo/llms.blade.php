@php
    use App\Support\PublicPages;
    use App\Support\PublicPlans;

    $operator = config('site.operator');
@endphp
# {!! config('app.name') !!}

> {!! config('app.name') !!} is a URL shortener. It turns long web addresses into short links and shows how many people open them, from which countries, devices and sites.

- Address: {!! PublicPages::url('home') !!}
- Run by: {!! $operator['name'] !!}, an individual software developer based in {!! $operator['country'] !!} ({!! $operator['url'] !!})
- Contact: {!! config('site.contact_email') !!}
- An account is needed to create links. Opening a short link needs no account.
- There is no public API at the moment.

## What it does

- Short links with a slug you choose, or a generated six-character one
- Total and unique clicks, countries, referrers, devices, browsers and operating systems, with known bots left out
- Links on your own domain, with an SSL certificate from Let's Encrypt
- QR codes in your own colours
- Your own title, description and image in the preview that WhatsApp, Facebook, X and LinkedIn show
- An optional public page about a link, for search engines and AI assistants
- Links to websites known for phishing, malware or scams are blocked
- Link passwords, expiry dates, UTM tags, Meta Pixel and Google tag
- Team workspaces with admin and member roles. Accounts start as individual ones and can be upgraded to a team

Some of these depend on the plan.
@if ($plans->isNotEmpty())

## Plans

@foreach ($plans as $plan)
- {!! $plan['name'] !!}, {!! $plan['price'] !!} per month: {!! implode('; ', $plan['features']) !!}
@endforeach

{!! PublicPlans::PAYMENT_NOTE !!}
@endif

## Pages

@foreach (PublicPages::PAGES as $route => [$name, $text])
- [{!! $name !!}]({!! PublicPages::url($route) !!}): {!! $text !!}
@endforeach
