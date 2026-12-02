<x-layout.campaign-site :campaign="$campaign" title="How we use your information">
    <section class="b-wrap b-page-head">
        <h1 class="b-display b-page-title">How we use your information.</h1>
    </section>
    <section class="b-wrap b-prose">
        <p class="b-lead">The {{ $campaign->candidate_name }} campaign is the data controller for what you share here. The platform provider processes it for the campaign under a written agreement. Both are registered with the Office of the Data Protection Commissioner.</p>
        <h2>What we keep</h2>
        <p>The issue you describe, the topic and your polling centre. Your phone number only if you ticked one of the boxes, and a record of what you agreed to and when.</p>
        <h2>What each box means</h2>
        <p><strong>Office follow-up:</strong> if {{ $campaign->candidate_name }} wins, the issue and your number move to her office so it can update you. Without this box, only the issue moves, with no number.</p>
        <p><strong>WhatsApp group:</strong> you get an invite to a group of residents on the same issue. Other members can see your number.</p>
        <p><strong>Campaign news:</strong> about two SMS a week until polling day. Text STOP to {{ $campaign->sms_shortcode }} to stop.</p>
        <h2>How long</h2>
        <p>Supporter lists, campaign SMS lists and agent records are deleted after the period for election petitions ends. Issues carried to the office follow the office's own privacy notice.</p>
        <h2>Your rights</h2>
        <p>You can ask to see, correct or delete your information, or withdraw any consent, through the campaign office or by texting STOP. You can complain to the Office of the Data Protection Commissioner.</p>
        {{-- TODO: the campaign's registered name, ODPC registration number and contact email. --}}
    </section>
</x-layout.campaign-site>
