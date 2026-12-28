@extends('layouts.public')

@section('title', 'How to track clicks on a link')
@section('description', 'Count who opens a link you share: make a short link per channel, read total and unique clicks, and see why the numbers differ from Google Analytics.')

@php
    $questions = [
        ['q' => 'Can I see who clicked my link?', 'a' => 'You see counts, countries, devices, browsers and the sites that sent people. You do not see names or email addresses.'],
        ['q' => 'Can I track a link to a website that is not mine?', 'a' => 'Yes. The click is counted when someone opens your short link, before they reach the website, so nothing has to be installed there.'],
        ['q' => 'Is click tracking part of the free plan?', 'a' => 'Yes. Every plan includes click analytics with bot filtering.', 'link' => ['Compare the plans', route('pricing')]],
    ];
@endphp

@section('content')
<x-public.guide title="How to track clicks on a link" updated="2026-12-28" :questions="$questions"
    lead="Share a short link instead of the long address. Each time someone opens it, the click is counted before they are sent on.">

    <h2>Make one link per place you share it</h2>
    <p>Shorten the address once for each channel and give every link a slug that tells you where it was used:</p>
    <ul>
        <li><code>/sale-email</code> for the newsletter</li>
        <li><code>/sale-insta</code> for your Instagram profile</li>
        <li><code>/sale-flyer</code> for the printed flyer</li>
    </ul>
    <p>All three can lead to the same page. This is more reliable than looking at referring sites, because messaging apps, email apps and QR codes usually do not say where a visitor came from. Those visits show up as "Direct".</p>

    <h2>What the numbers mean</h2>
    <ul>
        <li><strong>Clicks</strong> counts every visit we recorded, without the bots we recognise. Use it to see how much a link is used.</li>
        <li><strong>Unique clicks</strong> counts the same visitor once per link per day. Use it to compare how many people two links reached.</li>
        <li><strong>Countries</strong> come from the IP address. A visitor on a VPN or some mobile networks can appear in the wrong country.</li>
        <li><strong>Referrers</strong> are the sites that had your link on them, when the browser tells us.</li>
    </ul>
    <p>New clicks can take around ten minutes to show.</p>

    <h2>Why Google Analytics shows a different number</h2>
    <p>The two tools count at different moments. We count when the short link is opened. Google Analytics counts when your page has loaded and its script runs. Some people leave before that, block the script or decline cookies, so Analytics usually shows fewer visits.</p>
    <p>To see your links inside Analytics, fill in the <strong>UTM</strong> fields when you create the link. Source, medium and campaign are added to the destination address, and Analytics groups the visits by them.</p>

    <h2>Tell people what you collect</h2>
    <p>Clicks include IP addresses, which are personal data in many countries. If you use short links for a business, mention link tracking in your privacy policy. Ours <a href="{{ route('privacy') }}#visitor-data">lists what is recorded for each click</a>.</p>
</x-public.guide>
@endsection
