{{-- Honeypot (audit Low): invisible to people and screen readers,
     bots that fill every field reveal themselves. The server
     rejects any submission where "website" is filled in. No
     external captcha service involved. --}}
<div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
    <label for="website">এই ঘরটি খালি রাখুন</label>
    <input id="website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
</div>
