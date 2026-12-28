@extends('layouts.public')

@section('title', 'Privacy Policy')
@section('description', 'What ' . config('app.name') . ' records about account holders and about people who open short links, and what you can ask us to do with it.')

@php
    $email    = config('site.contact_email');
    $operator = config('site.operator');
    $sections = [
        'who-we-are'     => 'Who we are',
        'account-data'   => 'If you have an account',
        'visitor-data'   => 'If you open a short link',
        'contact-data'   => 'If you write to us',
        'use'            => 'What we use it for',
        'sharing'        => 'Who else receives it',
        'cookies'        => 'Cookies',
        'retention'      => 'How long we keep it',
        'security'       => 'How we protect it',
        'your-rights'    => 'What you can ask for',
        'children'       => 'Children',
        'changes'        => 'Changes to this policy',
        'contact'        => 'Contact',
    ];
@endphp

@section('content')
<x-legal-page title="Privacy Policy" updated="28 December 2026" :sections="$sections">
    <x-slot:intro>
        This page explains what {{ config('app.name') }} records, why, and who else sees it. It covers people with an account and people who open a short link.
    </x-slot:intro>

    <section class="prose-glass mt-10" id="who-we-are">
        <h2>Who we are</h2>
        <p>{{ config('app.name') }} is run by <a href="{{ $operator['url'] }}">{{ $operator['name'] }}</a>, an individual software developer based in {{ $operator['country'] }}. "We" and "us" on this page mean {{ $operator['name'] }}. For anything about your data, write to <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
    </section>

    <section class="prose-glass mt-10" id="account-data">
        <h2>If you have an account</h2>
        <p>We store what you give us and what the service needs to work:</p>
        <ul>
            <li><strong>Your profile:</strong> name, email address, password (stored only as a hash), and a picture, time zone and language if you add them.</li>
            <li><strong>Your links:</strong> destination addresses, slugs, titles, descriptions, passwords (stored only as a hash), expiry dates, UTM values, and Meta Pixel or Google tag IDs.</li>
            <li><strong>Your domains and QR codes:</strong> the domain names you add and the QR code settings you choose.</li>
            <li><strong>Your teams:</strong> team names, members and their roles, and the email addresses you invite.</li>
            <li><strong>Your plan:</strong> the plan you picked and its dates. We do not collect card or bank details, because online payment is not open yet.</li>
            <li><strong>Your session:</strong> the IP address and browser you are signed in with, and when you were last active.</li>
            <li><strong>Your activity:</strong> a log of what you do in your account and when, such as signing in or changing a link, a team or your email address. Other customers cannot see it. It does not hold your passwords or IP address.</li>
        </ul>
    </section>

    <section class="prose-glass mt-10" id="visitor-data">
        <h2>If you open a short link</h2>
        <p>When someone opens a short link, we record the visit so that the link's owner can see how it performs. For each visit we store:</p>
        <ul>
            <li>the date and time;</li>
            <li>your IP address, and an approximate location worked out from it (country, region, city and coordinates);</li>
            <li>your device type, browser and operating system;</li>
            <li>the page you came from, if your browser sends it, and any UTM values in the address;</li>
            <li>whether the visit looks like a bot, and whether it is your first visit to that link that day.</li>
        </ul>
        <p>Link owners see totals, such as clicks per country, browser or referring site. We do not show them your IP address.</p>
        <p>A link owner can add their own Meta Pixel or Google tag to a link. On those links a short page loads the Meta or Google script before sending you on. Meta or Google then receives data about your visit and may set cookies under its own policy.</p>
        <p>We do not check or control the site a short link leads to. That site has its own privacy policy.</p>
    </section>

    <section class="prose-glass mt-10" id="contact-data">
        <h2>If you write to us</h2>
        <p>The contact form sends us your name, email address, topic and message, and the link you report if there is one. We use them to answer you and to act on reports.</p>
        <p>If you send a support ticket from your account, we store the ticket and its messages with your account.</p>
    </section>

    <section class="prose-glass mt-10" id="use">
        <h2>What we use it for</h2>
        <ul>
            <li>To run the service: sign you in, redirect links, show click analytics and connect domains.</li>
            <li>To send the emails the service needs, such as address confirmation, password resets, team invitations and notices about your links or plan.</li>
            <li>To find spam, abuse and faults, for example with the activity log.</li>
            <li>To meet legal duties.</li>
        </ul>
        <p>We do not sell personal data, and we do not use it for advertising.</p>
    </section>

    <section class="prose-glass mt-10" id="sharing">
        <h2>Who else receives it</h2>
        <ul>
            <li><strong>IP lookup services.</strong> To turn an IP address into a location, our server sends the address to ip-api.com. If that service does not answer, it tries ip2location.io, ipinfo.io or geoPlugin instead.</li>
            <li><strong>Hosting and email providers.</strong> The companies that host our server and deliver our email handle data on our behalf.</li>
            <li><strong>Razorpay.</strong> If you start a paid plan, we send Razorpay your name and email address (for a team, the team's name and its owner's email address) to create a customer record. No payment is taken at this point. See the <a href="https://razorpay.com/privacy/" rel="noopener noreferrer" target="_blank">Razorpay privacy policy</a>.</li>
            <li><strong>Your team.</strong> Members of a team can see the team's links, their analytics, and each other's names and email addresses.</li>
            <li><strong>Let's Encrypt.</strong> When you connect a domain, its name is sent to Let's Encrypt to issue the certificate, and appears in public certificate logs.</li>
            <li><strong>Google Fonts.</strong> Our pages load an icon font from Google, so Google receives your IP address and browser details when you visit them. See the <a href="https://policies.google.com/privacy" rel="noopener noreferrer" target="_blank">Google privacy policy</a>.</li>
            <li><strong>Authorities.</strong> We hand over data when the law requires it.</li>
        </ul>
    </section>

    <section class="prose-glass mt-10" id="cookies">
        <h2>Cookies</h2>
        <p>We set only the cookies the service needs:</p>
        <ul>
            <li>a session cookie, which keeps you signed in and remembers that you unlocked a password-protected link;</li>
            <li>a security cookie (XSRF-TOKEN), which protects forms against forged requests;</li>
            <li>a "remember me" cookie, only if you choose to stay signed in.</li>
        </ul>
        <p>We set no advertising or analytics cookies of our own. Links with a Meta Pixel or Google tag are the exception described above.</p>
    </section>

    <section class="prose-glass mt-10" id="retention">
        <h2>How long we keep it</h2>
        <p>We keep account data, links and click records for as long as the service needs them. They are not deleted automatically after a fixed time.</p>
        <p>The activity log is the exception: its entries are deleted after {{ \App\Models\ActivityLog::KEEP_DAYS }} days, also if you delete your account before that.</p>
        <p>When you delete a link or your account, it is closed at once, but a hidden copy stays in our database until we erase it. Write to us if you want it erased sooner. We may keep records that the law requires us to keep.</p>
        <p>Links you leave active keep redirecting after you delete your account. Delete them first if you want them to stop.</p>
    </section>

    <section class="prose-glass mt-10" id="security">
        <h2>How we protect it</h2>
        <p>The site uses HTTPS, passwords are stored only as hashes, and access to other people's links and teams is checked on every request. No online service is completely secure. If you find a weakness, please write to <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
    </section>

    <section class="prose-glass mt-10" id="your-rights">
        <h2>What you can ask for</h2>
        <p>You can change your profile, delete your links and delete your account yourself. You can also ask us for a copy of the personal data we hold about you, to correct it, to erase it, or to stop using it for a purpose you object to. Depending on where you live, the law may give you further rights.</p>
        <p>Write to <a href="mailto:{{ $email }}">{{ $email }}</a> and we will answer within 30 days. We may need to check that the data is yours first.</p>
    </section>

    <section class="prose-glass mt-10" id="children">
        <h2>Children</h2>
        <p>The service is not meant for children under 13, and we do not knowingly let them create accounts. If a child has given us personal data, tell us and we will erase it.</p>
    </section>

    <section class="prose-glass mt-10" id="changes">
        <h2>Changes to this policy</h2>
        <p>When this policy changes, we update the date at the top of the page. If a change matters to account holders, we also email them before it takes effect.</p>
    </section>

    <section class="prose-glass mt-10" id="contact">
        <h2>Contact</h2>
        <p>{{ $operator['name'] }}, {{ $operator['country'] }}. Email: <a href="mailto:{{ $email }}">{{ $email }}</a>. You can also use the <a href="{{ route('contact', ['topic' => 'privacy']) }}">contact form</a>.</p>
    </section>
</x-legal-page>
@endsection
