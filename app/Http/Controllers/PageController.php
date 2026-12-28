<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Notifications\Contact\ContactMessageNotification;
use App\Support\PublicPlans;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class PageController extends Controller
{
    public function pricing(): View
    {
        return view('pages.pricing', ['plans' => PublicPlans::all()]);
    }

    public function contact(Request $request): View
    {
        $topic = $request->query('topic');

        return view('pages.contact', [
            'topics'        => ContactRequest::TOPICS,
            'selectedTopic' => is_string($topic) && isset(ContactRequest::TOPICS[$topic]) ? $topic : 'question',
        ]);
    }

    public function sendContact(ContactRequest $request): RedirectResponse
    {
        // Hidden field that only bots fill in. They get the normal answer, but nothing is sent.
        if (! $request->filled('website')) {
            $data = $request->validated();

            Notification::route('mail', config('site.contact_email'))->notify(new ContactMessageNotification(
                name:    $data['name'],
                email:   $data['email'],
                topic:   ContactRequest::TOPICS[$data['topic']],
                message: $data['message'],
                link:    $data['link'] ?? null,
            ));
        }

        return redirect()->route('contact')->with('success', 'Thank you. Your message is on its way to us.');
    }
}
