{{-- Loads the link owner's trackers, then sends the visitor on. --}}
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex">
<title>Redirecting…</title>
@if ($link->meta_pixel_id)
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', {{ Js::from($link->meta_pixel_id) }});fbq('track', 'PageView');
</script>
@endif
@if ($link->google_tag_id)
<script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($link->google_tag_id) }}"></script>
<script>
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}
gtag('js',new Date());gtag('config',{{ Js::from($link->google_tag_id) }});
</script>
@endif
<noscript><meta http-equiv="refresh" content="0;url={{ $destination }}"></noscript>
</head>
<body>
{{-- Js::from and not {{ }}: a script does not decode "&amp;", which would damage the address. --}}
<script>window.location.replace({{ Js::from($destination) }});</script>
<p>Redirecting… <a href="{{ $destination }}">Click here</a> if not redirected automatically.</p>
</body>
</html>
