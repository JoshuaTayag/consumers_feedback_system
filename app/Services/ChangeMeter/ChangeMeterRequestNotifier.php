<?php

namespace App\Services\ChangeMeter;

use App\Enums\SmsTemplate;
use App\Models\ChangeMeterRequest;
use App\Notifications\ChangeMeterCompletedNotification;
use App\Services\M360SmsService;
use App\Services\SmsTemplateRenderer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Sends the consumer SMS / email for a change meter request.
 *
 * Call it only after the database changes are committed. A failed message is
 * logged and never undoes or blocks the saved record.
 */
class ChangeMeterRequestNotifier
{
    public function requestReceived(ChangeMeterRequest $changeMeterRequest): void
    {
        $this->sendSms($changeMeterRequest, SmsTemplate::RequestReceived, [
            'CONTROL_NO' => $changeMeterRequest->control_no,
            'ACCOUNT_NO' => $changeMeterRequest->account_number,
            'ACCOUNT_NAME' => $changeMeterRequest->full_name,
            'ADDRESS' => $changeMeterRequest->address,
            'REQUEST_DATE' => $changeMeterRequest->created_at?->format('F j, Y'),
        ]);
    }

    public function dispatched(ChangeMeterRequest $changeMeterRequest): void
    {
        $this->sendSms($changeMeterRequest, SmsTemplate::FieldPersonnelDispatched, [
            'CONTROL_NO' => $changeMeterRequest->control_no,
            'ACCOUNT_NO' => $changeMeterRequest->account_number,
            'ACCOUNT_NAME' => $changeMeterRequest->full_name,
            'ADDRESS' => $changeMeterRequest->address,
            'DISPATCH_DATE' => $changeMeterRequest->dispatched_date?->format('F j, Y'),
            'CM_CREW' => $changeMeterRequest->crew_full_name,
            'REQUEST_DATE' => $changeMeterRequest->created_at?->format('F j, Y'),
        ]);
    }

    public function completed(ChangeMeterRequest $changeMeterRequest): void
    {
        if (! empty($changeMeterRequest->email)) {
            try {
                Notification::route('mail', $changeMeterRequest->email)
                    ->notify(new ChangeMeterCompletedNotification($changeMeterRequest));
            } catch (Throwable $exception) {
                $this->logFailure('email', $changeMeterRequest, $exception);
            }
        }

        $this->sendSms($changeMeterRequest, SmsTemplate::RequestCompleted, [
            'CONTROL_NO' => $changeMeterRequest->control_no,
            'ACCOUNT_NO' => $changeMeterRequest->account_number,
            'ACCOUNT_NAME' => $changeMeterRequest->full_name,
            'ADDRESS' => $changeMeterRequest->address,
            'ACKNOWLEDGE_BY' => $changeMeterRequest->customerSignature->signatory_name ?? 'NONE',
            'COMPLETION_DATE' => $changeMeterRequest->date_time_acted?->format('F j, Y h:i A'),
        ]);
    }

    public function notCompleted(ChangeMeterRequest $changeMeterRequest): void
    {
        $this->sendSms($changeMeterRequest, SmsTemplate::RequestNotCompleted, [
            'CONTROL_NO' => $changeMeterRequest->control_no,
            'ACCOUNT_NO' => $changeMeterRequest->account_number,
            'ACCOUNT_NAME' => $changeMeterRequest->full_name,
            'ADDRESS' => $changeMeterRequest->address,
            'DATE_ACTED' => $changeMeterRequest->date_time_acted?->format('F j, Y h:i A'),
            'REASON' => $changeMeterRequest->crew_remarks ?? 'No reason provided',
        ]);
    }

    private function sendSms(ChangeMeterRequest $changeMeterRequest, SmsTemplate $template, array $templateData): void
    {
        if (! $changeMeterRequest->contact_no) {
            return;
        }

        try {
            app(M360SmsService::class)->sendTemplate(
                to: [$changeMeterRequest->contact_no],
                template: $template,
                data: $templateData,
                renderer: app(SmsTemplateRenderer::class),
            );
        } catch (Throwable $exception) {
            $this->logFailure('SMS '.$template->name, $changeMeterRequest, $exception);
        }
    }

    private function logFailure(string $channel, ChangeMeterRequest $changeMeterRequest, Throwable $exception): void
    {
        Log::error("Change meter request {$channel} notification failed", [
            'change_meter_request_id' => $changeMeterRequest->id,
            'control_no' => $changeMeterRequest->control_no,
            'error' => $exception->getMessage(),
        ]);
    }
}
