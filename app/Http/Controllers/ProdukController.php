<?php

namespace App\Http\Controllers;

use App\Models\ProdukModel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProdukController extends Controller
{
    public function index()
    {
        $produks = ProdukModel::withCount('produksis')
            ->orderBy('nama_produk', 'asc')
            ->get();

        return view('produk.index', compact('produks'));
    }

    public function create()
    {
        $kodeOtomatis = $this->generateKodeProduk();
        return view('produk.create', compact('kodeOtomatis'));
    }

    private function generateKodeProduk(): string
    {
        $last = ProdukModel::orderBy('kode_produk', 'desc')->first();
        $nextNumber = 1;

        if ($last && preg_match('/(\d+)$/', $last->kode_produk, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return 'PRD-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_produk' => 'required|string|max:100|unique:produks,nama_produk',
            'harga_jual'  => 'nullable|numeric|min:0',
            'keterangan'  => 'nullable|string',
        ], [
            'nama_produk.unique' => 'Nama jenis roti sudah terdaftar.',
        ]);

        ProdukModel::create([
            'kode_produk'       => $this->generateKodeProduk(),
            'nama_produk'       => $request->nama_produk,
            'porsi_per_batch'   => 1,
            'biaya_operasional' => 0,
            'harga_jual'        => $request->harga_jual ?? 0,
            'keterangan'        => $request->keterangan,
        ]);

        return redirect()->route('produk.index')->with('success', 'Jenis roti baru berhasil ditambahkan ke katalog.');
    }

    public function show(ProdukModel $produk)
    {
        $produk->load('produksiHasils.produksi');
        return view('produk.show', compact('produk'));
    }

    public function edit(ProdukModel $produk)
    {
        return view('produk.edit', compact('produk'));
    }

    public function update(Request $request, ProdukModel $produk)
    {
        $request->validate([
            'nama_produk' => ['required', 'string', 'max:100', Rule::unique('produks', 'nama_produk')->ignore($produk->id_produk, 'id_produk')],
            'harga_jual'  => 'nullable|numeric|min:0',
            'keterangan'  => 'nullable|string',
        ], [
            'nama_produk.unique' => 'Nama jenis roti sudah terdaftar.',
        ]);

        $produk->update([
            'nama_produk' => $request->nama_produk,
            'harga_jual'  => $request->harga_jual ?? 0,
            'keterangan'  => $request->keterangan,
        ]);

        return redirect()->route('produk.index')->with('success', 'Data jenis roti berhasil diperbarui.');
    }

    public function destroy(ProdukModel $produk)
    {
        if ($produk->produksis()->exists()) {
            return redirect()->route('produk.index')->with('error', 'Jenis roti tidak dapat dihapus karena sudah tercatat dalam riwayat transaksi produksi.');
        }

        $produk->delete();
        return redirect()->route('produk.index')->with('success', 'Jenis roti berhasil dihapus.');
    }
}