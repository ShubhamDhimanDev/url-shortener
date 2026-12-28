@extends('layouts.public')

@section('title', 'How to change the preview a link shows when you share it')
@section('description', 'Choose the title, description and image that WhatsApp, Facebook, X and LinkedIn show for your link, and fix a preview that shows the old picture.')

@php
    $questions = [
        ['q' => 'Can I set a preview for a page that is not mine?', 'a' => 'Yes, the preview belongs to your short link and not to the page. It has to describe the page honestly: links that mislead people are against our terms.', 'link' => ['Read the terms', route('terms')]],
        ['q' => 'Does the preview change where the link leads?', 'a' => 'No. Only the app that draws the preview reads it. People who tap the link go to your destination.'],
        ['q' => 'Does a preview help the page rank in Google?', 'a' => 'No. Search engines follow the short link to the destination and judge that page. A good preview helps people decide to tap the link.'],
    ];
@endphp

@section('content')
<x-public.guide title="How to change the preview a link shows when you share it" updated="2026-12-28" :questions="$questions"
    lead="Set a title, description and image on your short link. Apps such as WhatsApp, Facebook, X and LinkedIn show those instead of the ones from the page it opens.">

    <h2>Where a preview comes from</h2>
    <p>When you paste a link, the app visits it and reads a few hidden tags, called Open Graph tags, for the title, description and image. If the page has none, or the wrong ones, you get a bare link or a random picture. On your own website you can fix the tags. For any other page, a short link lets you choose the preview yourself.</p>

    <h2>Set the preview</h2>
    <ol>
        <li>Create a short link, or edit one you have.</li>
        <li>Under <strong>Preview when shared</strong>, write a title. About 60 characters fit.</li>
        <li>Write a description of one or two sentences. Some apps leave it out, so put what matters in the title.</li>
        <li>Upload an image or enter its address, and check the example beside the fields.</li>
    </ol>
    <p>If you leave all three empty, apps show the preview of the page the link opens.</p>

    <h2>Choose an image that works everywhere</h2>
    <ul>
        <li>Use 1200 × 630 pixels. Most apps show this shape without cutting it.</li>
        <li>Keep faces, logos and text near the middle, because some apps crop to a square.</li>
        <li>Use large text or none. On a phone the picture is only a few centimetres wide.</li>
        <li>Stay under 2 MB, as JPG, PNG, WebP or GIF. JPG and PNG are the safest choice.</li>
    </ul>

    <h2>If the old preview still shows</h2>
    <p>Apps keep a copy of the preview for a while. Facebook and LinkedIn have tools that fetch it again: enter your short link in the <a href="https://developers.facebook.com/tools/debug/">Sharing Debugger</a> or the <a href="https://www.linkedin.com/post-inspector/">Post Inspector</a>. For other apps, the quickest way is to make a new short link and share that one. Messages you have already sent keep their old preview.</p>
</x-public.guide>
@endsection
