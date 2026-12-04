<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Ruvelo\StatusPage\Models\Subscriber;
use Ruvelo\StatusPage\StatusPage;

/**
 * Email subscriptions. Confirming and unsubscribing go through a signed
 * link to a page with a button, so a mail scanner opening the link
 * changes nothing.
 */
class SubscriberController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(StatusPage::subscriptionsEnabled(), 404);

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        // Hidden field people never see: a bot fills it in.
        if (filled($request->input('website'))) {
            return redirect()->route('status-page.index');
        }

        StatusPage::subscribe((string) $data['email']);

        // The same answer whether the address was new or not.
        return redirect()->to(route('status-page.index').'#subscribe')
            ->with('status-page.status', __('status-page::status.subscribe.check_inbox'));
    }

    public function showConfirm(Subscriber $subscriber): View
    {
        abort_unless(StatusPage::subscriptionsEnabled(), 404);

        return view('status-page::subscriber', ['subscriber' => $subscriber, 'action' => 'confirm']);
    }

    public function confirm(Subscriber $subscriber): RedirectResponse
    {
        abort_unless(StatusPage::subscriptionsEnabled(), 404);

        StatusPage::confirm($subscriber);

        return redirect()->route('status-page.index')->with('status-page.status', __('status-page::status.subscribe.confirmed'));
    }

    public function showUnsubscribe(Subscriber $subscriber): View
    {
        return view('status-page::subscriber', ['subscriber' => $subscriber, 'action' => 'unsubscribe']);
    }

    public function unsubscribe(Subscriber $subscriber): RedirectResponse
    {
        StatusPage::unsubscribe($subscriber);

        return redirect()->route('status-page.index')->with('status-page.status', __('status-page::status.subscribe.unsubscribed'));
    }
}
