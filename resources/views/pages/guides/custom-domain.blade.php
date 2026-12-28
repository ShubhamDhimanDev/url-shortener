@extends('layouts.public')

@section('title', 'How to use your own domain for short links')
@section('description', 'Set up short links on a domain you own, such as go.example.com: which address to pick, the two DNS records to add, and what to check if it fails.')

@php
    $host = parse_url(config('app.url'), PHP_URL_HOST);
    $questions = [
        ['q' => 'Will this change my main website or email?', 'a' => 'Not if you use a subdomain that is not in use yet, such as go.example.com. The new records apply to that name only, so your website and email keep working as before.'],
        ['q' => 'Do I have to buy a new domain?', 'a' => 'No. A subdomain of a domain you already own works, and adding one normally costs nothing at your DNS provider.'],
        ['q' => 'Is a custom domain part of the free plan?', 'a' => 'No, custom domains come with the paid plans.', 'link' => ['Compare the plans', route('pricing')]],
    ];
@endphp

@section('content')
<x-public.guide title="How to use your own domain for short links" updated="2026-12-28" :questions="$questions"
    lead="Add a subdomain such as go.example.com, create two DNS records and verify it. Your short links then carry your name instead of ours.">

    <h2>Pick the address</h2>
    <p>Use a short subdomain of a domain you own: <code>go.example.com</code>, <code>link.example.com</code> or <code>l.example.com</code>. It must not be in use for anything else.</p>
    <p>Avoid the bare domain (<code>example.com</code>) if a website already runs on it. All its visitors would come to us instead, and many DNS providers do not allow a CNAME record there.</p>

    <h2>Add the DNS records</h2>
    <p>In your account, open <strong>Domains</strong> and add the address. We show you a verification code. Then add these two records where you manage your domain's DNS:</p>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-line text-ink"><th scope="col" class="py-2 pr-4 font-semibold">Type</th><th scope="col" class="py-2 pr-4 font-semibold">Name</th><th scope="col" class="py-2 pr-4 font-semibold">Value</th><th scope="col" class="hidden py-2 font-semibold sm:table-cell">What it does</th></tr>
            </thead>
            <tbody>
                <tr class="border-b border-line"><td class="py-2 pr-4">CNAME</td><td class="py-2 pr-4"><code>go</code></td><td class="py-2 pr-4"><code>{{ $host }}</code></td><td class="hidden py-2 sm:table-cell">Sends visitors to us</td></tr>
                <tr><td class="py-2 pr-4">TXT</td><td class="py-2 pr-4"><code>_verify.go</code></td><td class="py-2 pr-4">Your verification code</td><td class="hidden py-2 sm:table-cell">Proves that the domain is yours</td></tr>
            </tbody>
        </table>
    </div>
    <p>Most providers add the rest of the domain to the name for you. If yours asks for the full name, enter <code>go.example.com</code> and <code>_verify.go.example.com</code>.</p>

    <h2>Verify it and create a link</h2>
    <ol>
        <li>Go back to <strong>Domains</strong> and choose <strong>Verify</strong>.</li>
        <li>We request an SSL certificate from Let's Encrypt, so that your links open over https.</li>
        <li>Create a link and select your domain. The result looks like <code>go.example.com/spring</code>.</li>
    </ol>
    <p>Only links made for your domain open on it. Nobody else's short link can pass itself off as yours.</p>

    <h2>If verification fails</h2>
    <ul>
        <li><strong>Wait and try again.</strong> New DNS records can take from minutes to a day to be visible everywhere.</li>
        <li><strong>Check the name of the TXT record.</strong> If it became <code>_verify.go.example.com.example.com</code>, your provider added the domain twice. Enter only <code>_verify.go</code>.</li>
        <li><strong>Copy the whole code</strong>, without quotes or spaces around it.</li>
    </ul>
</x-public.guide>
@endsection
