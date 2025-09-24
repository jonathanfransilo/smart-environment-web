<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Waste;
use App\Models\PocketSize;
use App\Models\WastePricing;
use Illuminate\Http\Request;

class WasteController extends Controller
{
    public function index()
    {
        $wastePricings = WastePricing::with(['waste', 'size'])->latest()->paginate(10);
        return view('admin.wastes.index', compact('wastePricings'));
    }

    public function create()
    {
        $wastes = Waste::all();
        $sizes = PocketSize::all();
        return view('admin.wastes.create', compact('wastes', 'sizes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'waste_id' => 'required|exists:wastes,id',
            'pocket_size_id' => 'required|exists:pocket_sizes,id',
            'price' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
        ]);

        WastePricing::updateOrCreate(
            [
                'waste_id' => $request->waste_id,
                'pocket_size_id' => $request->pocket_size_id,
                'effective_from' => $request->effective_from,
            ],
            ['price' => $request->price]
        );

        return redirect()->route('admin.wastes.index')->with('success', 'Harga sampah berhasil disimpan.');
    }

    public function edit(WastePricing $waste)
    {
        $wastes = Waste::all();
        $sizes = PocketSize::all();
        return view('admin.wastes.edit', compact('waste', 'wastes', 'sizes'));
    }

    public function update(Request $request, WastePricing $waste)
    {
        $request->validate([
            'waste_id' => 'required|exists:wastes,id',
            'pocket_size_id' => 'required|exists:pocket_sizes,id',
            'price' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
        ]);

        $waste->update($request->all());

        return redirect()->route('admin.wastes.index')->with('success', 'Harga sampah berhasil diperbarui.');
    }

    public function destroy(WastePricing $waste)
    {
        $waste->delete();
        return redirect()->route('admin.wastes.index')->with('success', 'Harga sampah berhasil dihapus.');
    }

    public function storeWaste(Request $request)
    {
        $request->validate([
            'category' => 'required|in:organic,inorganic',
            'code' => 'nullable|string|max:255',
        ]);

        Waste::create($request->only('category', 'code'));

        return back()->with('success', 'Jenis sampah berhasil ditambahkan.');
    }

    public function storeSize(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        PocketSize::create($request->only('name', 'description'));

        return back()->with('success', 'Ukuran kantong berhasil ditambahkan.');
    }
}
