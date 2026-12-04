<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Budget;
use App\Models\Contract;
use App\Models\Lhstp;
use App\Models\LhstpVersion;
use App\Models\PaymentRecord;
use App\Models\PurchaseRequest;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DashboardQueryService
{
    /**
     * Modules shown on the status cards with their lifecycle statuses.
     *
     * @var array<string, array{0: class-string, 1: array<int, string>}>
     */
    private const MODULES = [
        'purchase_request' => [PurchaseRequest::class, PurchaseRequest::STATUSES],
        'budget' => [Budget::class, Budget::STATUSES],
        'contract' => [Contract::class, Contract::STATUSES],
        'lhstp' => [Lhstp::class, Lhstp::STATUSES],
    ];

    public function __construct(
        private readonly ContractStatusService $contractStatus,
        private readonly PaymentStatusCalculator $payments,
    ) {}

    /**
     * @return array<string, array<string, int>>
     */
    public function documentCounts(): array
    {
        $this->contractStatus->syncAll();

        $counts = [];

        foreach (self::MODULES as $key => [$model, $statuses]) {
            $found = $model::query()
                ->select('status', DB::raw('count(*) as aggregate'))
                ->groupBy('status')
                ->pluck('aggregate', 'status');

            foreach ($statuses as $status) {
                $counts[$key][$status] = (int) ($found[$status] ?? 0);
            }
        }

        return $counts;
    }

    /**
     * Non archived contracts whose end date falls in the next 30 days.
     *
     * @return Collection<int, Contract>
     */
    public function endingContracts(int $days = 30): Collection
    {
        return Contract::query()
            ->with('vendor')
            ->notArchived()
            ->whereDate('end_date', '>=', today())
            ->whereDate('end_date', '<=', today()->addDays($days))
            ->orderBy('end_date')
            ->get();
    }

    /**
     * Sum the current versions of Final LHSTP records dated inside the period.
     *
     * @return array{count: int, total: string}
     */
    public function paymentSummary(DateTimeInterface $from, DateTimeInterface $to): array
    {
        $query = LhstpVersion::query()
            ->join('lhstps', 'lhstps.current_version_id', '=', 'lhstp_versions.id')
            ->where('lhstps.status', Lhstp::STATUS_FINAL)
            ->whereDate('lhstp_versions.lhstp_date', '>=', $from)
            ->whereDate('lhstp_versions.lhstp_date', '<=', $to);

        return [
            'count' => (int) (clone $query)->count('lhstp_versions.id'),
            'total' => number_format((float) $query->sum('lhstp_versions.total_payment'), 2, '.', ''),
        ];
    }

    public function confirmedPayments(DateTimeInterface $from, DateTimeInterface $to): string
    {
        return Money::sum(PaymentRecord::query()
            ->where('status', PaymentRecord::STATUS_CONFIRMED)
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->whereHas('contract')
            ->pluck('payment_amount')
            ->all());
    }

    public function totalOutstanding(): string
    {
        return $this->payments->totalOutstanding();
    }

    public function workQueue(int $limit = 5): array
    {
        return [
            'requests' => PurchaseRequest::query()->where('status', PurchaseRequest::STATUS_FINAL)
                ->whereDoesntHave('stageUpdates', fn ($query) => $query->where('stage', PrTrackingService::STAGES[4]))
                ->oldest('updated_at')->orderBy('id')->limit($limit)->get(),
            'lhstps' => Lhstp::query()->where('status', Lhstp::STATUS_DRAFT)
                ->oldest('updated_at')->orderBy('id')->limit($limit)->get(),
            'payments' => PaymentRecord::query()->where('status', PaymentRecord::STATUS_DRAFT)
                ->whereHas('contract')->with('contract')->oldest('payment_date')->orderBy('id')->limit($limit)->get(),
        ];
    }

    /**
     * @return Collection<int, ActivityLog>
     */
    public function recentActivity(int $limit = 8): Collection
    {
        return ActivityLog::query()
            ->with('user')
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
