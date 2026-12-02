{{-- Filled in by the "locate" component in app.js when the phone shares its position. --}}
<input type="hidden" name="latitude" data-lat>
<input type="hidden" name="longitude" data-lng>
<p class="small muted" data-locate-status>Finding your location...</p>
@if (config('civic.demo.enabled'))
    <label class="checkbox small">
        <input type="checkbox" name="demo_at_station" value="1" checked>
        <span>Demo: pretend this phone is at the station</span>
    </label>
@endif
