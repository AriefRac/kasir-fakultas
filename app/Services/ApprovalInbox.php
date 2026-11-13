<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\OpnameStatus;
use App\Enums\PayoutPeriodStatus;
use App\Enums\RefundStatus;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\BankAccountCorrection;
use App\Models\PayoutPeriod;
use App\Models\Refund;
use App\Models\SettingChangeRequest;
use App\Models\StockOpname;
use App\Models\UnfundedClaim;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Kotak persetujuan Dosen (SCR-21): semua yang menunggu keputusan Dosen.
 */
class ApprovalInbox
{
    /**
     * @return array<string, Collection<int, mixed>>
     */
    public function all(): array
    {
        return [
            'refund' => Refund::query()->with(['transaction', 'requester', 'items.transactionItem'])->where('status', RefundStatus::Requested)->oldest()->get(),
            'payout' => PayoutPeriod::query()->with('submitter')->where('status', PayoutPeriodStatus::Submitted)->oldest('submitted_at')->get(),
            'unfunded' => UnfundedClaim::query()->with(['transaction.payments', 'proposer'])->where('status', ClaimStatus::Proposed)->oldest()->get(),
            'markup' => SettingChangeRequest::query()->with('requester')->where('status', RequestStatus::Requested)->oldest()->get(),
            'opname' => StockOpname::query()->with(['showcase', 'counter', 'lines.placement.product'])->where('status', OpnameStatus::Submitted)->where('counter_role', Role::Admin)->oldest()->get(),
            'account' => User::query()->with('approver')->where('role', Role::Dosen)->where('status', UserStatus::PendingApproval)->oldest()->get(),
            'bank' => BankAccountCorrection::query()->with(['payout.supplier', 'payout.period', 'requester'])->where('status', RequestStatus::Requested)->oldest()->get(),
        ];
    }

    public function count(): int
    {
        return Refund::query()->where('status', RefundStatus::Requested)->count()
            + PayoutPeriod::query()->where('status', PayoutPeriodStatus::Submitted)->count()
            + UnfundedClaim::query()->where('status', ClaimStatus::Proposed)->count()
            + SettingChangeRequest::query()->where('status', RequestStatus::Requested)->count()
            + StockOpname::query()->where('status', OpnameStatus::Submitted)->where('counter_role', Role::Admin)->count()
            + User::query()->where('role', Role::Dosen)->where('status', UserStatus::PendingApproval)->count()
            + BankAccountCorrection::query()->where('status', RequestStatus::Requested)->count();
    }
}
