<?php

namespace App\Http\Controllers;

use App\Enums\CreditMovement;
use App\Http\Requests\Workspace\WalletHistoryRequest;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(WalletHistoryRequest $request): View
    {
        $wallet = $request->user()->wallet;
        $type = $request->validated('type');
        $history = $wallet?->transactions()->with('booking:id,learner_id,tutor_id,skill_title');
        if ($type) {
            $history?->where('type', $type);
        }

        return view('workspace.wallet', [
            'wallet' => $wallet,
            'type' => $type,
            'earned' => (int) $wallet?->transactions()->where('type', CreditMovement::SettlementCredit)->sum('available_delta_minutes'),
            'spent' => (int) $wallet?->transactions()->where('type', CreditMovement::SettlementDebit)
                ->selectRaw('SUM(-reserved_delta_minutes - available_delta_minutes) AS spent')->value('spent'),
            'transactions' => $history?->latest('created_at')->latest('id')->paginate(15)->appends($request->validated()),
        ]);
    }
}
