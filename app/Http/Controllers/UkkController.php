<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Portfolio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UkkController extends Controller
{
    /**
     * Materi & Panduan Ujikom / UKK RPL 2026/2027
     */
    public function panduan()
    {
        $portfolios = collect();
        $logs = collect();
        $stats = [
            'total_umkm' => 3,
            'aktif' => 2,
            'draft' => 1,
            'total_logs' => 5,
        ];

        try {
            if (Portfolio::count() > 0) {
                $portfolios = Portfolio::with('products')->latest()->get();
                $logs = ActivityLog::latest('created_at')->take(5)->get();
                $stats = [
                    'total_umkm' => Portfolio::count(),
                    'aktif' => Portfolio::where('status', 'published')->count(),
                    'draft' => Portfolio::where('status', 'draft')->count(),
                    'total_logs' => ActivityLog::count(),
                ];
            }
        } catch (\Throwable) {
            // Tetap tampilkan panduan UKK meski tabel portofolio tidak dimigrasi
        }

        return view('belajar.ukk.panduan', compact('portfolios', 'logs', 'stats'));
    }

    /**
     * Halaman Uji Kompetensi Interaktif (5 Skenario Uji Wajib UKK)
     */
    public function ujiKompetensi()
    {
        return view('belajar.ukk.uji_kompetensi');
    }

    /**
     * API Simulator Pemeriksa Ketersediaan Slug untuk Panduan & Uji UKK
     */
    public function checkSlug(Request $request): JsonResponse
    {
        $slug = Str::slug((string) $request->query('slug', ''));
        $currentId = $request->query('current_id');

        if ($slug === '') {
            return response()->json([
                'available' => false,
                'slug' => '',
                'message' => 'Slug tidak boleh kosong!',
                'status' => 'empty',
            ]);
        }

        $exists = false;
        try {
            $query = Portfolio::where('slug', $slug);
            if ($currentId) {
                $query->where('id', '!=', $currentId);
            }
            $existing = $query->first();
            $exists = (bool) $existing;
            $existingOwner = $existing?->nama_usaha ?? 'UMKM Terdaftar';
        } catch (\Throwable) {
            // Simulasi slug terpakai untuk kebutuhan lab panduan tanpa DB portofolio
            $exists = in_array($slug, ['kue-enak-bu-sri', 'kopi-senja-majalengka', 'batik-nusantara'], true);
            $existingOwner = 'Kue Enak Bu Sri';
        }

        if ($exists) {
            return response()->json([
                'available' => false,
                'slug' => $slug,
                'existing_owner' => $existingOwner,
                'message' => "Slug '/umkm/{$slug}' sudah terdaftar!",
                'suggestions' => [
                    $slug . '-2',
                    $slug . '-' . date('Y'),
                    $slug . '-official',
                ],
                'status' => 'duplicate',
            ]);
        }

        return response()->json([
            'available' => true,
            'slug' => $slug,
            'message' => "Slug '/umkm/{$slug}' tersedia dan siap dipakai.",
            'suggestions' => [],
            'status' => 'available',
        ]);
    }
}
