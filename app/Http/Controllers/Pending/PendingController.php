<?php

namespace App\Http\Controllers\Pending;

use App\Exceptions\Pending\PendingActionRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pending\ApprovePendingRequest;
use App\Http\Requests\Pending\DisapprovePendingRequest;
use App\Models\Pending;
use App\Services\Pending\PendingApprovalService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PendingController extends Controller
{
    public function __construct(private readonly PendingApprovalService $pendingApprovalService)
    {
    }

    public function index(Request $request)
    {
        $pendings = Pending::forRecipient(auth()->id())
            ->when($request->filled('search'), fn ($query) => $this->applySearch($query, $request->input('search')))
            ->when($request->filled('status') && $request->input('status') !== 'all', function ($query) use ($request) {
                (string) $request->input('status') === (string) Pending::STATUS_PENDING
                    ? $query->waiting()
                    : $query->where('status', $request->input('status'));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $pendingSummaries = $this->pendingApprovalService->summaries($pendings->getCollection());
        $formTransactions = $this->pendingApprovalService->transactionsCompletedThroughForm();

        return view('pending.index', compact('pendings', 'pendingSummaries', 'formTransactions'));
    }

    /** Old search URL: keeps working by forwarding to the list. */
    public function search(Request $request)
    {
        return redirect()->route('pending.index', $request->only(['search', 'status']));
    }

    public function approve(ApprovePendingRequest $request)
    {
        return $this->respondTo(
            $request,
            fn () => $this->pendingApprovalService->approve((int) $request->validated('pending_id'), $request->user()),
            'Transaction approved successfully.',
            'Failed to approve the transaction. Please try again.',
        );
    }

    public function disapprove(DisapprovePendingRequest $request)
    {
        return $this->respondTo(
            $request,
            fn () => $this->pendingApprovalService->disapprove((int) $request->validated('pending_id'), $request->user(), $request->validated('remarks')),
            'Transaction disapproved successfully.',
            'Failed to disapprove the transaction. Please try again.',
        );
    }

    public function getStatistics(): JsonResponse
    {
        $countsByStatus = Pending::forRecipient(auth()->id())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $waitingCount = $countsByStatus->filter(fn ($total, $status) => $status === '' || (int) $status === Pending::STATUS_PENDING)->sum();

        return response()->json([
            'success' => true,
            'data' => [
                'total' => (int) $countsByStatus->sum(),
                'pending' => (int) $waitingCount,
                'approved' => (int) ($countsByStatus[Pending::STATUS_APPROVED] ?? 0),
                'disapproved' => (int) ($countsByStatus[Pending::STATUS_DISAPPROVED] ?? 0),
            ],
        ]);
    }

    public function showDetails(Pending $pending)
    {
        abort_unless((int) $pending->recipient_user_id === (int) auth()->id(), 403, 'You are not authorized to view this transaction.');

        $details = $this->pendingApprovalService->details($pending);

        return view($details['view'], ['pending' => $pending] + $details['data']);
    }

    private function applySearch($query, string $searchTerm): void
    {
        $query->where(function ($searchQuery) use ($searchTerm) {
            $searchQuery->where('transaction', 'LIKE', "%{$searchTerm}%")
                ->orWhere('table_name', 'LIKE', "%{$searchTerm}%");

            // Typing a status word also matches that status.
            if (stripos('disapproved', $searchTerm) !== false) {
                $searchQuery->orWhere('status', Pending::STATUS_DISAPPROVED);
            } elseif (stripos('approved', $searchTerm) !== false) {
                $searchQuery->orWhere('status', Pending::STATUS_APPROVED);
            } elseif (stripos('pending', $searchTerm) !== false) {
                $searchQuery->orWhere(fn ($waitingQuery) => $waitingQuery->waiting());
            }
        });
    }

    private function respondTo(Request $request, Closure $action, string $successMessage, string $failureMessage)
    {
        try {
            $pending = $action();
        } catch (PendingActionRefused $refusal) {
            return $this->reply($request, false, $refusal->getMessage(), $refusal->httpStatus);
        } catch (Throwable $exception) {
            Log::error('Pending approval action failed', ['pending_id' => $request->input('pending_id'), 'exception' => $exception]);

            return $this->reply($request, false, $failureMessage, 500);
        }

        return $this->reply($request, true, $successMessage, 200, $pending);
    }

    private function reply(Request $request, bool $success, string $message, int $httpStatus, ?Pending $pending = null)
    {
        if ($request->expectsJson()) {
            return response()->json(array_filter([
                'success' => $success,
                'message' => $message,
                'data' => $pending,
            ], fn ($value) => $value !== null), $httpStatus);
        }

        return redirect()->route('pending.index')->with($success ? 'success' : 'error', $message);
    }
}
