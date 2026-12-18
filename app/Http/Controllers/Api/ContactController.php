<?php

namespace App\Http\Controllers\Api;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ContactRequest;
use App\Mail\NewContactMessage;
use App\Models\Message;
use App\Models\Page;
use App\Models\User;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    public function store(ContactRequest $request, SiteSettingService $siteSettings): JsonResponse
    {
        abort_unless($this->formIsOpen(), 403, 'The contact form is switched off at the moment.');

        // Bots get the same answer as people, so they don't learn that the trap exists.
        if (! $request->isSpam()) {
            $message = Message::query()->create($request->safe()->except(ContactRequest::SPAM_TRAP_FIELD));
            $this->alertOwner($message, $siteSettings);
        }

        return response()->json(['message' => 'Message sent successfully.'], 201);
    }

    /**
     * Sent during this request, on purpose: the site has no queue. The message is already
     * saved, so a failed email is only logged and the visitor still sees a success.
     */
    private function alertOwner(Message $message, SiteSettingService $siteSettings): void
    {
        $owner = User::query()->oldest('id')->first();

        if ($owner === null) {
            return;
        }

        try {
            Mail::to($owner->email)->send(new NewContactMessage($message, $siteSettings->siteName()));
        } catch (Throwable $exception) {
            Log::error('The new message email could not be sent.', [
                'message_id' => $message->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function formIsOpen(): bool
    {
        $contactPage = Page::query()
            ->where('type', PageType::Contact)
            ->where('is_published', true)
            ->first();

        return $contactPage !== null && ($contactPage->content['form_enabled'] ?? true);
    }
}
