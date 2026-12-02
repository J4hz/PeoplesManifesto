<?php

use App\Http\Controllers\Agent;
use App\Http\Controllers\CampaignBackend;
use App\Http\Controllers\CampaignSite;
use App\Http\Controllers\Demo;
use App\Http\Controllers\OfficeSite;
use App\Http\Controllers\Webhooks;
use Illuminate\Support\Facades\Route;

/*
| The campaign platform: the candidate's public site, the campaign backend,
| the agent web app on election day, and the office site after a win.
*/

Route::get('/demo', Demo\GuideController::class)->name('demo');
Route::middleware('demo-only')->group(function () {
    Route::get('/demo/phone', [Demo\PhoneController::class, 'show'])->name('demo.phone');
    Route::post('/demo/phone/ussd', [Demo\PhoneController::class, 'ussd'])->middleware('throttle:phone-simulator')->name('demo.phone.ussd');
    Route::post('/demo/phone/sms', [Demo\PhoneController::class, 'sms'])->middleware('throttle:phone-simulator')->name('demo.phone.sms');
});

Route::prefix('c/{campaign}')->name('site.')->group(function () {
    Route::get('/', [CampaignSite\SiteController::class, 'home'])->name('home');
    Route::get('/about', [CampaignSite\SiteController::class, 'about'])->name('about');
    Route::get('/agenda', [CampaignSite\SiteController::class, 'agenda'])->name('agenda');
    Route::get('/privacy', [CampaignSite\SiteController::class, 'privacy'])->name('privacy');
    Route::get('/manifesto', [CampaignSite\IssueController::class, 'create'])->name('raise');
    Route::post('/manifesto', [CampaignSite\IssueController::class, 'store'])->middleware('throttle:campaign-forms')->name('raise.store');
    Route::get('/manifesto/thanks', [CampaignSite\IssueController::class, 'thanks'])->name('raise.thanks');
    Route::get('/join', [CampaignSite\JoinController::class, 'create'])->name('join');
    Route::post('/join', [CampaignSite\JoinController::class, 'store'])->middleware('throttle:campaign-forms')->name('join.store');
    Route::get('/donate', [CampaignSite\DonateController::class, 'create'])->name('donate');
    Route::post('/donate', [CampaignSite\DonateController::class, 'store'])->middleware('throttle:campaign-forms')->name('donate.store');
});

Route::prefix('o/{campaign}')->name('office.')->group(function () {
    Route::get('/', [OfficeSite\OfficeController::class, 'home'])->name('home');
    Route::get('/promises', [OfficeSite\OfficeController::class, 'promises'])->name('promises');
    Route::get('/issues', [OfficeSite\OfficeController::class, 'issues'])->name('issues');
});

Route::middleware(['auth:web', 'two-factor', 'can:campaign'])->prefix('campaign')->name('campaign.')->group(function () {
    Route::get('/', [CampaignBackend\OverviewController::class, 'index'])->name('overview');
    Route::get('/issues', [CampaignBackend\IssueController::class, 'index'])->name('issues');
    Route::get('/supporters', [CampaignBackend\PeopleController::class, 'index'])->name('people');
    Route::get('/groups', [CampaignBackend\GroupController::class, 'index'])->name('groups');
    Route::get('/messages', [CampaignBackend\MessageController::class, 'index'])->name('messages');
    Route::post('/messages', [CampaignBackend\MessageController::class, 'store'])->name('messages.store');
    Route::get('/agents', [CampaignBackend\AgentController::class, 'index'])->name('agents');
    Route::get('/consent', [CampaignBackend\ConsentController::class, 'index'])->name('consent');
    Route::get('/tally', [CampaignBackend\TallyController::class, 'index'])->name('tally');
    Route::get('/tally/stations/{station}', [CampaignBackend\TallyController::class, 'evidence'])->name('evidence');
    Route::get('/review', [CampaignBackend\ReviewController::class, 'index'])->name('review');
    Route::get('/review/{form}', [CampaignBackend\ReviewController::class, 'show'])->name('review.show');
    Route::post('/review/{form}', [CampaignBackend\ReviewController::class, 'store'])->name('review.store');
    Route::get('/payouts', [CampaignBackend\PayoutController::class, 'index'])->name('payouts');
    Route::post('/payouts/{payout}/retry', [CampaignBackend\PayoutController::class, 'retry'])->name('payouts.retry');
    Route::post('/payouts/{payout}/confirm', [CampaignBackend\PayoutController::class, 'confirm'])->middleware('demo-only')->name('payouts.confirm');
    Route::get('/handover', [CampaignBackend\HandoverController::class, 'show'])->name('handover');
    Route::post('/handover', [CampaignBackend\HandoverController::class, 'store'])->name('handover.store');
});

Route::middleware(['auth:web', 'two-factor', 'can:verify-forms'])->prefix('campaign/verify')->name('campaign.verify')->group(function () {
    Route::get('/', [CampaignBackend\VerifyController::class, 'next']);
    Route::post('/{form}', [CampaignBackend\VerifyController::class, 'store'])->name('.store');
    Route::get('/forms/{form}/photo', [CampaignBackend\VerifyController::class, 'photo'])->name('.photo');
});

Route::prefix('agent')->name('agent.')->group(function () {
    Route::middleware('guest:agent')->group(function () {
        Route::get('/sign-in', [Agent\SignInController::class, 'create'])->name('sign-in');
        Route::post('/sign-in', [Agent\SignInController::class, 'store'])->middleware('throttle:agent-code');
        Route::get('/sign-in/code', [Agent\SignInController::class, 'codeForm'])->name('sign-in.code');
        Route::post('/sign-in/code', [Agent\SignInController::class, 'verify'])->middleware('throttle:otp-verify');
    });

    Route::middleware('auth:agent')->group(function () {
        Route::get('/', [Agent\HomeController::class, 'index'])->name('home');
        Route::post('/sign-out', [Agent\SignInController::class, 'destroy'])->name('sign-out');
        Route::post('/check-in', [Agent\HomeController::class, 'checkIn'])->name('check-in');
        Route::post('/incidents', [Agent\HomeController::class, 'incident'])->name('incidents.store');
        Route::get('/form', [Agent\FormController::class, 'create'])->name('form');
        Route::post('/form', [Agent\FormController::class, 'store'])->name('form.store');
        Route::get('/tally', [Agent\TallyCentreController::class, 'index'])->name('tally');
        Route::post('/tally', [Agent\TallyCentreController::class, 'store'])->name('tally.store');
    });
});

Route::post('/webhooks/africastalking/{token}/ussd', [Webhooks\CampaignChannelsController::class, 'ussd'])
    ->middleware('throttle:ussd-inbound')
    ->name('webhooks.africastalking.ussd');
Route::post('/webhooks/africastalking/{token}/campaign-sms', [Webhooks\CampaignChannelsController::class, 'sms'])
    ->middleware('throttle:sms-inbound')
    ->name('webhooks.africastalking.campaign-sms');
Route::post('/webhooks/paystack', Webhooks\PaystackController::class)->name('webhooks.paystack');
