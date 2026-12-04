<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Http\Controllers\Manage;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Ruvelo\StatusPage\Http\Controllers\Controller;
use Ruvelo\StatusPage\Models\Subscriber;
use Ruvelo\StatusPage\StatusPage;

class SubscriberController extends Controller
{
    public function index(): View
    {
        abort_unless(StatusPage::subscriptionsEnabled(), 404);

        return view('status-page::manage.subscribers', [
            'subscribers' => Subscriber::query()->latest()->paginate(50),
            'confirmed' => Subscriber::query()->confirmed()->count(),
        ]);
    }

    public function destroy(Subscriber $subscriber): RedirectResponse
    {
        StatusPage::unsubscribe($subscriber);

        return $this->done('status-page.manage.subscribers', [], __('status-page::status.manage.subscriber_removed'));
    }
}
