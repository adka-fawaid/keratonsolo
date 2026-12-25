<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DailyOperationalCost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OperationalCostController extends Controller
{
    public function index(): View
    {
        return view('admin.costs', ['costs' => DailyOperationalCost::query()->with('creator')->latest('expense_date')->paginate(35)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $cost = DailyOperationalCost::query()->create($data + ['expense_type' => 'lunch', 'created_by' => $request->user()->id]);
            AuditLog::query()->create([
                'user_id' => $request->user()->id, 'action' => 'operational_cost.created', 'model_type' => DailyOperationalCost::class, 'model_id' => $cost->id,
                'new_values' => $cost->toArray(), 'description' => 'Biaya uang makan dicatat.',
            ]);
        });

        return back()->with('success', 'Biaya uang makan berhasil dicatat.');
    }
}
