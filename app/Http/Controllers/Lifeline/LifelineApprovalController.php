<?php

namespace App\Http\Controllers\Lifeline;

use App\Http\Controllers\Controller;
use App\Models\Lifeline;
use App\Services\Lifeline\LifelineApprovalException;
use App\Services\Lifeline\LifelineApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Approving and un-tagging lifelines. Each one writes the account's lifeline flag to Billing.
 */
class LifelineApprovalController extends Controller
{
    public function __construct(private readonly LifelineApprovalService $lifelineApprovalService)
    {
        $this->middleware('permission:lifeline-approve', ['except' => ['pendingList']]);
        $this->middleware(LifelineController::LIST_PERMISSIONS, ['only' => ['pendingList']]);
    }

    /** The old approval page: pending applications are now approved from the list. */
    public function pendingList(): RedirectResponse
    {
        return redirect()->route('lifeline.index', ['status' => Lifeline::STATUS_PENDING]);
    }

    public function approve(Lifeline $lifeline): RedirectResponse
    {
        return $this->runApproval(function () use ($lifeline) {
            $this->lifelineApprovalService->approve($lifeline, (int) Auth::id());

            return "Lifeline {$lifeline->control_no} approved.";
        });
    }

    public function approveSelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lifeline_ids' => ['required', 'array', 'min:1'],
            'lifeline_ids.*' => ['integer'],
        ], ['lifeline_ids.required' => 'Select at least one pending application to approve.']);

        return $this->runApproval(fn () => $this->approvalSummary(
            $this->lifelineApprovalService->approveMany(Lifeline::pending()->whereIn('id', $validated['lifeline_ids'])->orderBy('id')->get(), (int) Auth::id())
        ));
    }

    /** "Upload": approves every pending application. */
    public function approveAllPending(): RedirectResponse
    {
        return $this->runApproval(fn () => $this->approvalSummary(
            $this->lifelineApprovalService->approveMany(Lifeline::pending()->orderBy('id')->get(), (int) Auth::id())
        ));
    }

    public function untag(Lifeline $lifeline): RedirectResponse
    {
        return $this->runApproval(function () use ($lifeline) {
            $this->lifelineApprovalService->untag($lifeline);

            return "Lifeline {$lifeline->control_no} un-tagged.";
        });
    }

    /**
     * Runs an approval action and turns its result or failure into a flash message.
     * The action returns a success message, or a finished redirect.
     */
    private function runApproval(callable $approvalAction): RedirectResponse
    {
        try {
            $approvalOutcome = $approvalAction();

            return $approvalOutcome instanceof RedirectResponse ? $approvalOutcome : back()->withSuccess($approvalOutcome);
        } catch (LifelineApprovalException $approvalException) {
            return back()->withError($approvalException->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return back()->withError('Billing could not be updated. Please try again or contact the administrator.');
        }
    }

    /**
     * Success when everything was approved; a warning listing the skipped ones otherwise.
     *
     * @param  array{approved: int, skipped: list<string>}  $approvalResult
     */
    private function approvalSummary(array $approvalResult): RedirectResponse
    {
        $summary = "{$approvalResult['approved']} lifeline application(s) approved.";

        if ($approvalResult['skipped'] === []) {
            return back()->withSuccess($summary);
        }

        return back()->withWarning($summary.' Not approved because the account was not found in Billing: '.implode(', ', $approvalResult['skipped']).'.');
    }
}
