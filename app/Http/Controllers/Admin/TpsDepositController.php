<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TpsDeposit;
use App\Models\User;
use App\Models\GarbageDump;
use Illuminate\Http\Request;

class TpsDepositController extends Controller
{
    public function index(Request $request)
    {
        $query = TpsDeposit::with(['collector', 'garbageDump']);

        if ($request->has('collector_id') && $request->collector_id) {
            $query->where('collector_id', $request->collector_id);
        }

        if ($request->has('garbage_dump_id') && $request->garbage_dump_id) {
            $query->where('garbage_dump_id', $request->garbage_dump_id);
        }

        if ($request->has('start_date') && $request->start_date) {
            $query->whereDate('deposited_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->whereDate('deposited_at', '<=', $request->end_date);
        }

        $deposits = $query->latest('deposited_at')->paginate(10);

        // Get collectors (users with role 'collector')
        // We use try-catch or check if role exists to avoid errors if role doesn't exist yet
        try {
            $collectors = User::role('collector')->get();
        } catch (\Exception $e) {
            $collectors = collect([]);
        }
        
        $garbageDumps = GarbageDump::all();

        return view('admin.tps_deposits.index', compact('deposits', 'collectors', 'garbageDumps'));
    }
}
