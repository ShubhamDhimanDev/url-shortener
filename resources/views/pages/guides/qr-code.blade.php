@extends('layouts.public')

@section('title', 'How to make a QR code you can change later')
@section('description', 'Put a short link in your QR code, so you can change where it leads after printing and count the scans. With tips for size, colours and testing.')

@php
    $questions = [
        ['q' => 'Can I change a QR code after I print it?', 'a' => 'You cannot change the printed pattern, but you can change where it leads. The code holds your short link, so edit the destination of that link and the same print opens the new page.'],
        ['q' => 'Do the QR codes expire?', 'a' => 'A code works for as long as its short link does. It stops if you delete or pause the link, or if the link reaches an expiry date you set.'],
        ['q' => 'Are QR codes part of the free plan?', 'a' => 'No, QR codes come with the paid plans.', 'link' => ['Compare the plans', route('pricing')]],
    ];
@endphp

@section('content')
<x-public.guide title="How to make a QR code you can change later" updated="2026-12-28" :questions="$questions"
    lead="Make the QR code from a short link, not from the long address. You can then change the destination after printing, and count the scans.">

    <h2>Why the short link matters</h2>
    <p>A QR code is only a picture of some text, and that text can never change. If it holds the long address of your menu and the menu moves, you have to print again. If it holds a short link, you edit the link and the printed code keeps working.</p>
    <p>A short address also needs fewer squares. The pattern is coarser, so it is easier to scan when it is small or far away.</p>

    <h2>Make the code</h2>
    <ol>
        <li>Create a short link to the page. Use a separate link for the code, so that its clicks are only scans.</li>
        <li>Open the link and go to its <strong>QR code</strong>.</li>
        <li>Choose the colours, size and file type, and create it.</li>
        <li>Download the file. For print, take SVG, because it stays sharp at any size.</li>
    </ol>

    <h2>Before you print</h2>
    <ul>
        <li><strong>Keep the contrast high.</strong> Use a dark code on a light background. Many phones struggle with a light code on a dark one.</li>
        <li><strong>Leave an empty border</strong> about four squares wide around the code. Text or a photo that touches it can stop a scan.</li>
        <li><strong>Make it big enough.</strong> A common rule is a tenth of the distance: a poster read from two metres away needs a code of about 20 cm. Do not go below 2 cm.</li>
        <li><strong>Say what it opens.</strong> "Scan for the menu" gets more trust than a bare code. Print the short link below it for people who cannot scan.</li>
        <li><strong>Test the printed copy</strong> with more than one phone, in the light where it will hang.</li>
    </ul>

    <h2>See how many people scan it</h2>
    <p>A scan opens your short link, so it is counted like any other click, with the country and device. The guide on <a href="{{ route('guides.track-clicks') }}">tracking clicks</a> explains the numbers.</p>
</x-public.guide>
@endsection
