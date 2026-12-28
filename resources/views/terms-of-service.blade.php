@extends('layouts.public')

@section('title', 'Terms of Service')
@section('description', 'The terms for using ' . config('app.name') . ': accounts, acceptable use, plans, and what happens when an account ends.')

@php
    $email    = config('site.contact_email');
    $operator = config('site.operator');
    $sections = [
        'agreement'      => 'Agreeing to these terms',
        'service'        => 'What the service does',
        'account'        => 'Your account',
        'acceptable-use' => 'Acceptable use',
        'plans'          => 'Plans and payment',
        'content'        => 'Your content',
        'our-content'    => 'Our content',
        'ending'         => 'Ending an account',
        'disclaimers'    => 'No warranty',
        'liability'      => 'Limit of liability',
        'indemnity'      => 'Claims caused by your use',
        'law'            => 'Law and disputes',
        'changes'        => 'Changes to these terms',
        'contact'        => 'Contact',
    ];
@endphp

@section('content')
<x-legal-page title="Terms of Service" updated="28 December 2026" :sections="$sections">
    <x-slot:intro>
        These are the terms for using {{ config('app.name') }}. Please read them before you create an account.
    </x-slot:intro>

    <section class="prose-glass mt-10" id="agreement">
        <h2>Agreeing to these terms</h2>
        <p>{{ config('app.name') }} is run by <a href="{{ $operator['url'] }}">{{ $operator['name'] }}</a>, an individual software developer based in {{ $operator['country'] }} ("we", "us"). By creating an account or using the service, you agree to these terms and to our <a href="{{ route('privacy') }}">Privacy Policy</a>. If you do not agree, please do not use the service.</p>
        <p>If you use the service for a company or another organisation, you confirm that you may accept these terms on its behalf.</p>
    </section>

    <section class="prose-glass mt-10" id="service">
        <h2>What the service does</h2>
        <p>You can create short links that redirect to an address you choose, see click analytics for them, make QR codes, connect your own domains and share a workspace with a team. The <a href="{{ route('features') }}">features page</a> describes what is available.</p>
        <p>We may change, add or remove features, and the service may be unavailable at times. We do not promise a level of uptime.</p>
    </section>

    <section class="prose-glass mt-10" id="account">
        <h2>Your account</h2>
        <ul>
            <li>You must be at least 13 years old, or older if the law where you live requires it, and able to enter into a contract.</li>
            <li>Give correct details when you sign up, and keep them up to date.</li>
            <li>Keep your password to yourself. You are responsible for what happens under your account.</li>
            <li>If you think someone else has used your account, write to <a href="mailto:{{ $email }}">{{ $email }}</a> straight away.</li>
            <li>Do not open several accounts to get around the limits of a plan.</li>
        </ul>
    </section>

    <section class="prose-glass mt-10" id="acceptable-use">
        <h2>Acceptable use</h2>
        <p>Do not create short links that lead to, promote or help with:</p>
        <ul>
            <li>sexual abuse or exploitation of children;</li>
            <li>phishing, fraud, identity theft or other deception;</li>
            <li>malware or other harmful code;</li>
            <li>spam or unsolicited bulk messages;</li>
            <li>hatred or violence against people;</li>
            <li>illegal gambling, or the illegal sale of drugs or weapons;</li>
            <li>content that infringes someone else's copyright or trademark;</li>
            <li>anything else that is against the law.</li>
        </ul>
        <p>Do not try to break into the service, overload it, collect data from it in bulk without our written permission, or use scripts to go past the limits of your plan.</p>
        <p>We may disable a link or suspend an account that breaks these rules, without notice, and may report it to the authorities. To report a link, use the <a href="{{ route('contact', ['topic' => 'abuse']) }}">contact form</a>.</p>
    </section>

    <section class="prose-glass mt-10" id="plans">
        <h2>Plans and payment</h2>
        <p>The <a href="{{ route('pricing') }}">pricing page</a> lists the current plans, their limits and any trial period. All prices are per month in the currency shown.</p>
        <p>Online payment is not open yet. You can start a paid plan without giving payment details, and nothing is charged. A trial does not turn into a charge by itself. When payment opens, we will show the price, any tax and the refund terms before you pay, and you will have to agree to them first.</p>
        <p>You can cancel a paid plan at any time on the billing page. If you reach your plan's monthly link limit, you cannot create more links until the next calendar month or until you change plan. We do not charge for going over a limit.</p>
    </section>

    <section class="prose-glass mt-10" id="content">
        <h2>Your content</h2>
        <p>The addresses, titles and other content you add stay yours. You allow us to store, process and display them so that we can run the service. You confirm that you have the right to use them and that they do not break these terms.</p>
    </section>

    <section class="prose-glass mt-10" id="our-content">
        <h2>Our content</h2>
        <p>The design, code and texts of the service belong to us or to the people who licensed them to us. You may use the service under these terms, but you may not copy or resell it. If you send us an idea or feedback, we may use it without owing you anything.</p>
    </section>

    <section class="prose-glass mt-10" id="ending">
        <h2>Ending an account</h2>
        <p>You can delete your account on your profile page at any time. Links you leave active keep redirecting afterwards, so delete them first if you want them to stop. The <a href="{{ route('privacy') }}#retention">Privacy Policy</a> explains what happens to your data.</p>
        <p>We may suspend or close your account if you break these terms, misuse the service or put it at risk. You then lose access to your links and their analytics, and we may turn the links off.</p>
    </section>

    <section class="prose-glass mt-10" id="disclaimers">
        <h2>No warranty</h2>
        <p>The service is provided "as is" and "as available". As far as the law allows, we give no warranty of any kind, including that it will be uninterrupted, free of errors, secure or fit for a particular purpose. Analytics are estimates: locations are approximate, repeat visits may not be counted, and no bot filter catches everything.</p>
        <p>We do not control or endorse the sites that short links lead to.</p>
    </section>

    <section class="prose-glass mt-10" id="liability">
        <h2>Limit of liability</h2>
        <p>As far as the law allows, we are not liable for indirect or consequential loss, or for lost profit, data, goodwill or business, that comes from using the service.</p>
        <p>Our total liability for all claims about the service is limited to the amount you paid us in the 12 months before the claim, or ₹1,000, whichever is higher. Nothing in these terms limits a liability that the law does not allow us to limit.</p>
    </section>

    <section class="prose-glass mt-10" id="indemnity">
        <h2>Claims caused by your use</h2>
        <p>If someone makes a claim against us because of your links, your content or your breach of these terms, you agree to cover the losses and reasonable legal costs that result.</p>
    </section>

    <section class="prose-glass mt-10" id="law">
        <h2>Law and disputes</h2>
        <p>The laws of India apply to these terms, and the courts of India decide any dispute. Please write to us first, so that we can try to settle it. We will do our best to resolve it within 30 days.</p>
    </section>

    <section class="prose-glass mt-10" id="changes">
        <h2>Changes to these terms</h2>
        <p>We may change these terms. We then update the date at the top of the page. If a change matters to account holders, we email them at least 14 days before it takes effect. If you keep using the service after that date, the new terms apply to you.</p>
    </section>

    <section class="prose-glass mt-10" id="contact">
        <h2>Contact</h2>
        <p>{{ $operator['name'] }}, {{ $operator['country'] }}. Email: <a href="mailto:{{ $email }}">{{ $email }}</a>. You can also use the <a href="{{ route('contact') }}">contact form</a>.</p>
    </section>
</x-legal-page>
@endsection
