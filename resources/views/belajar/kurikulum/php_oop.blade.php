@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-box-fill text-success me-2"></i>Pabrik Object OOP: <code>class</code> &rarr; <code>new Object()</code></h6>
                </div>
                <div class="card-body p-4">
                    <div class="code-box p-3 small mb-3">
                        <span class="token-keyword">namespace</span> App\Sekolah;<br><br>
                        <span class="token-keyword">class</span> <span class="token-class">AkunSiswa</span> {<br>
                        &nbsp;&nbsp;<span class="token-keyword">public string</span> <span class="token-var">$nama</span>;<br>
                        &nbsp;&nbsp;<span class="token-keyword">private int</span> <span class="token-var">$poin</span> = 0;<br><br>
                        &nbsp;&nbsp;<span class="token-keyword">public function</span> tambahPoin(<span class="token-keyword">int</span> <span class="token-var">$nilai</span>) {<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;<span class="token-var">$this</span>-&gt;poin += max(0, <span class="token-var">$nilai</span>);<br>
                        &nbsp;&nbsp;}<br>
                        }
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-7">
                            <input type="text" id="oopNama" class="form-control form-control-sm" value="Rizky" placeholder="Nama siswa...">
                        </div>
                        <div class="col-5">
                            <button type="button" class="btn btn-success btn-sm w-100 fw-bold" onclick="spawnOopObject()">
                                + new AkunSiswa()
                            </button>
                        </div>
                    </div>
                    <div class="small text-muted">Setiap kali menekan tombol, 1 Object mandiri tercetak di memory dengan datanya masing-masing!</div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-boxes text-primary me-2"></i>Visualisasi Instance Object &amp; Encapsulation</h6>
                    <span class="badge bg-primary" id="oopCountBadge">1 Object</span>
                </div>
                <div class="card-body p-4">
                    <div id="oopObjectsGrid" class="row g-3 mb-3"></div>
                    <div class="alert alert-primary border-0 small mb-0">
                        <strong>Kenapa Wajib Paham OOP Sebelum Laravel?</strong>
                        Di Laravel: <code>class Item extends Model</code> memakai <em>Inheritance</em> (pewarisan), <code>use App\Models\Item;</code> memakai <em>Namespace</em>, dan <code>$item->stok</code> membaca properti sebuah <em>Object</em>!
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('belajar.kurikulum._footer')
</div>
@endsection

@push('scripts')
<script>
    let oopObjects = [{ id: 1, nama: 'Hanan', poin: 20 }];

    function spawnOopObject() {
        const nama = document.getElementById('oopNama').value.trim() || ('Siswa-' + (oopObjects.length + 1));
        oopObjects.push({ id: oopObjects.length + 1, nama, poin: 10 });
        renderOopObjects();
    }

    function addOopPoint(idx) {
        oopObjects[idx].poin += 15;
        renderOopObjects();
    }

    function renderOopObjects() {
        document.getElementById('oopCountBadge').textContent = `${oopObjects.length} Object`;
        document.getElementById('oopObjectsGrid').innerHTML = oopObjects.map((obj, idx) => `
            <div class="col-md-6">
                <div class="p-3 bg-light border rounded-3 shadow-xs h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-dark font-monospace">Object #${obj.id}</span>
                        <span class="badge bg-success font-monospace">private $poin = ${obj.poin}</span>
                    </div>
                    <div class="fw-bold small mb-2">public $nama = "${obj.nama}"</div>
                    <button type="button" class="btn btn-outline-primary btn-xs btn-sm py-0" onclick="addOopPoint(${idx})">
                        Panggil -&gt;tambahPoin(15)
                    </button>
                </div>
            </div>
        `).join('');
    }

    document.addEventListener('DOMContentLoaded', renderOopObjects);
</script>
@endpush
