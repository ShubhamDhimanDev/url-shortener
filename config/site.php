<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public Contact Details
    |--------------------------------------------------------------------------
    |
    | Shown on the public pages. The contact form is delivered to this address.
    |
    */

    'contact_email' => env('CONTACT_EMAIL', 'support@insanedev.in'),

    // Who runs the service, as named on the About page and in the legal pages.
    'operator' => [
        'name'    => 'Shubham Dhiman',
        'url'     => 'https://insanedev.in',
        'country' => 'India',

        // The name that insanedev.in gives this person in its own structured data, so that
        // search engines see one person and not two.
        'id'       => 'https://insanedev.in/#person',
        'profiles' => ['https://github.com/ShubhamDhimanDev', 'https://www.linkedin.com/in/shubham-dhiman-dev'],
    ],

    // Proves to Google Search Console that the site is ours. Google checks it again from time to time, so keep it.
    'google_site_verification' => 'y3Zj_9NrQavGTwbN8xB4asu9MtIrTJ5WyVuScP3xfNU',

];
