<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;

class BelajarController extends Controller
{
    /**
     * Dashboard Portal Pembelajaran & Simulator
     */
    public function index()
    {
        return view('belajar.index');
    }

    /**
     * Modul 1: Peta Interaktif Struktur Folder
     */
    public function modul1()
    {
        return view('belajar.modul1');
    }

    /**
     * Modul 2: Simulator Alur MVC (Request Pipeline Animation)
     */
    public function modul2()
    {
        return view('belajar.modul2');
    }

    /**
     * Modul 3: Blade Templating Studio
     */
    public function modul3()
    {
        return view('belajar.modul3');
    }

    /**
     * Modul 4: Database & Migration Architect
     */
    public function modul4()
    {
        $items = $this->safeSampleItems();
        return view('belajar.modul4', compact('items'));
    }

    /**
     * Modul 5: Eloquent ORM & Form CSRF Inspector
     */
    public function modul5()
    {
        $items = $this->safeSampleItems();
        return view('belajar.modul5', compact('items'));
    }

    protected function safeSampleItems()
    {
        try {
            $items = Item::all();
            if ($items->isNotEmpty()) {
                return $items;
            }
        } catch (\Throwable) {
            // Fallback bila tabel items belum dibuat di database target
        }

        return collect([
            (object) ['id' => 1, 'kode_barang' => 'LAB-001', 'nama_barang' => 'Router Mikrotik RB951', 'kategori' => 'Jaringan', 'stok' => 8, 'kondisi' => 'Baik', 'created_at' => now(), 'updated_at' => now()],
            (object) ['id' => 2, 'kode_barang' => 'LAB-002', 'nama_barang' => 'Proyektor Epson EB-X500', 'kategori' => 'Multimedia', 'stok' => 3, 'kondisi' => 'Baik', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Modul 6: CRUD Complete & Form Validation Lab
     */
    public function modul6()
    {
        return view('belajar.modul6');
    }

    /**
     * Materi Lanjutan: Hub Silabus 7 Arsitektur & Konsep Inti Laravel
     */
    public function materiLanjutan()
    {
        return view('belajar.lanjutan.index');
    }

    public function lanjutanTopik1()
    {
        return view('belajar.lanjutan.topik1_slug');
    }

    public function lanjutanTopik2()
    {
        return view('belajar.lanjutan.topik2_n1');
    }

    public function lanjutanTopik3()
    {
        return view('belajar.lanjutan.topik3_storage');
    }

    public function lanjutanTopik4()
    {
        return view('belajar.lanjutan.topik4_transaction');
    }

    public function lanjutanTopik5()
    {
        return view('belajar.lanjutan.topik5_accessors');
    }

    public function lanjutanTopik6()
    {
        return view('belajar.lanjutan.topik6_observers');
    }

    public function lanjutanTopik7()
    {
        return view('belajar.lanjutan.topik7_middleware');
    }
}
