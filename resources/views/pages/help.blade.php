@extends('layouts.public')

@section('title', 'Help with short links, domains and analytics')
@section('description', 'How to shorten a link, connect your own domain, read click analytics, make a QR code, work with a team, and what to do when a link does not open.')

@php
    $host  = parse_url(config('app.url'), PHP_URL_HOST);
    $topics = [
        'links'     => 'How to shorten a link',
        'domains'   => 'How to connect your own domain',
        'analytics' => 'How to read the analytics',
        'qr-codes'  => 'How to make a QR code',
        'previews'  => 'How to change a link\'s preview',
        'teams'     => 'How to work with a team',
        'account'   => 'How to manage your account',
        'redirects' => 'Redirects and search engines',
        'problems'  => 'Why a link does not work',
    ];
@endphp

@section('content')
<div class="shell">
    <x-public.page-header eyebrow="Help" title="How can we help?" lead="Short guides to the main tasks. If yours is not here, write to us.">
        <a href="{{ route('guides') }}" class="btn btn-dark">Read the guides</a>
        <a href="{{ route('contact') }}" class="btn btn-light">Contact us <x-ui.icon name="arrow_outward" /></a>
    </x-public.page-header>

    <div class="panel grid gap-10 lg:grid-cols-[15rem_1fr] lg:gap-16">
        <aside>
            <nav class="lg:sticky lg:top-28" aria-labelledby="toc-heading">
                <h2 id="toc-heading" class="text-sm font-semibold">Topics</h2>
                <ul class="mt-2 text-sm">
                    @foreach ($topics as $id => $heading)
                        <li><a href="#{{ $id }}" class="inline-block py-1 pointer-coarse:py-2 hover:text-accent">{{ $heading }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </aside>

        <div class="min-w-0">
            <section class="prose-glass" id="links">
                <h2 class="!mt-0">How to shorten a link</h2>
                <ol>
                    <li>Sign in, open <strong>Links</strong> and create a new link.</li>
                    <li>Paste the long address. A title is optional and only helps you find the link later.</li>
                    <li>Type a slug if you want a readable ending, such as <code>{{ $host }}/spring-sale</code>. Leave it empty and we generate one.</li>
                    <li>Add an expiry date, a password or UTM values if you need them, then create the link.</li>
                </ol>
                <p>Slugs are shared by everyone who uses the service, so a common word may already be taken. Capital letters count: <code>Sale</code> and <code>sale</code> can be different links.</p>
            </section>

            <section class="prose-glass mt-10" id="domains">
                <h2>How to connect your own domain</h2>
                <p>A subdomain such as <code>go.example.com</code> works best, because your main website stays where it is.</p>
                <ol>
                    <li>Open <strong>Domains</strong> and add the domain. We show you a verification code.</li>
                    <li>Where you manage the domain's DNS, add a CNAME record that points it to <code>{{ $host }}</code>.</li>
                    <li>Add a TXT record with the code as its value. Its name is your domain with <code>_verify.</code> in front, for example <code>_verify.go.example.com</code>.</li>
                    <li>Come back and choose <strong>Verify</strong>. DNS changes can take a while to spread, so try again later if it fails.</li>
                </ol>
                <p>Custom domains are part of the paid plans. Once yours is verified, we request an SSL certificate for the domain, and you can select it when you create a link. The guide to <a href="{{ route('guides.custom-domain') }}">using your own domain</a> shows the records in full and what to check if verification fails.</p>
            </section>

            <section class="prose-glass mt-10" id="analytics">
                <h2>How to read the analytics</h2>
                <p>Open a link to see its clicks, or its analytics page to pick a date range.</p>
                <ul>
                    <li><strong>Total clicks</strong> counts every visit we recorded, without the bots we recognise.</li>
                    <li><strong>Unique clicks</strong> counts a visitor once per link per day.</li>
                    <li><strong>Countries</strong> are worked out from the IP address, so they are approximate.</li>
                    <li><strong>Direct</strong> means that the browser did not say which page the visitor came from.</li>
                </ul>
                <p>New clicks can take around ten minutes to show. Browsers may remember where a link leads and skip us on a repeat visit, so the real number of repeat visits can be higher.</p>
            </section>

            <section class="prose-glass mt-10" id="qr-codes">
                <h2>How to make a QR code</h2>
                <p>QR codes are part of the paid plans. Open a link, go to its QR code, choose the colours, size and format, and generate it. Then download the file. Someone who scans the code opens your short link, so the scan is counted as a click.</p>
                <p>Test the code with your phone before you print it. Dark on light is the easiest to scan. There are more tips in the guide to <a href="{{ route('guides.qr-code') }}">QR codes you can change later</a>.</p>
            </section>

            <section class="prose-glass mt-10" id="previews">
                <h2>How to change a link's preview</h2>
                <p>Create or edit a link and fill in the title, description and image under <strong>Preview when shared</strong>. Apps such as WhatsApp and Facebook then show those. Leave them empty to show the preview of the page the link opens. The guide to <a href="{{ route('guides.link-previews') }}">link previews</a> covers image sizes and previews that do not update.</p>
            </section>

            <section class="prose-glass mt-10" id="teams">
                <h2>How to work with a team</h2>
                <p>Every account starts as an individual one. To work with others, open <strong>Teams</strong> and choose <strong>Upgrade to a team</strong>. If you have links or domains, you can move them to the team in the same step.</p>
                <p>Links and domains you add while you are in the team belong to the team, and every member can see and change them.</p>
                <p>To add someone, open the team's settings and enter their email address. They get an email with a link to join. If they have no account yet, they create one with that address first.</p>
            </section>

            <section class="prose-glass mt-10" id="account">
                <h2>How to manage your account</h2>
                <p>On your profile page you can change your name, email address and password, or delete your account. If you forgot your password, use the <a href="{{ route('password.request') }}">password reset page</a>.</p>
                <p>Links you leave active keep redirecting after you delete your account. Delete them first if you want them to stop.</p>
            </section>

            <section class="prose-glass mt-10" id="redirects">
                <h2>Redirects and search engines</h2>
                <p>Short links use a temporary redirect (HTTP status 302), so you can change the destination at any time and later clicks go to the new address. If you add a Meta Pixel or Google tag, the visitor passes through a short page that loads the script first.</p>
                <p>For your own website's search ranking, link to the full address wherever you can, and use short links for messages, social posts and print.</p>
            </section>

            <section class="prose-glass mt-10" id="problems">
                <h2>Why a link does not work</h2>
                <ul>
                    <li><strong>"Page not found":</strong> the slug is misspelled or the link was deleted. Check capital letters too.</li>
                    <li><strong>"This link is no longer available":</strong> the owner paused the link, or it reached its expiry date.</li>
                    <li><strong>"We blocked this link":</strong> the link or its website was marked as harmful. If it is your link and this is a mistake, open <strong>Support</strong> in your account and ask us to check it.</li>
                    <li><strong>It asks for a password:</strong> only the person who sent you the link can give it to you.</li>
                </ul>
                <p>If a short link led you to something harmful, please <a href="{{ route('contact', ['topic' => 'abuse']) }}">report it</a>.</p>
            </section>
        </div>
    </div>
</div>
@endsection
