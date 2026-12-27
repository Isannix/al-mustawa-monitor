<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SimDateController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        if (! config('app.allow_sim_date')) {
            abort(403);
        }

        $data = $request->validate([
            'sim_date' => ['required', 'date_format:Y-m-d'],
        ]);

        session(['sim_date' => $data['sim_date']]);

        return back()->with('toast', 'Tanggal aktif diubah ke ' . $data['sim_date']);
    }
}
