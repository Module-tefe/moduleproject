@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-sliders text-info me-2"></i>Builder Widget Tree Flutter (Dart)</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-2 mb-3 small">
                        <div class="col-6">
                            <label class="form-label fw-bold">Judul AppBar:</label>
                            <input type="text" id="flTitle" class="form-control form-control-sm" value="Katalog Eskul SMK" oninput="renderFlutter()">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">Warna Tema:</label>
                            <select id="flColor" class="form-select form-select-sm" onchange="renderFlutter()">
                                <option value="#0284c7">Colors.lightBlue</option>
                                <option value="#4f46e5">Colors.indigo</option>
                                <option value="#059669">Colors.emerald</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-check form-switch mb-3 small">
                        <input class="form-check-input" type="checkbox" id="flFab" checked onchange="renderFlutter()">
                        <label class="form-check-label fw-semibold" for="flFab">Tampilkan FloatingActionButton (+ Tambah)</label>
                    </div>
                    <pre id="flutterDartCode" class="code-box p-3 small mb-0"></pre>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-phone-fill text-primary me-2"></i>Preview Layar HP &amp; Simulasi Fetch JSON API</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="incrementFlutterCounter()">
                        + Simulasi setState()
                    </button>
                </div>
                <div class="card-body p-4 d-flex flex-column align-items-center">
                    <div class="border border-4 border-dark rounded-4 overflow-hidden shadow w-100" style="max-width: 280px; background: #f8fafc;">
                        <div id="flPhoneBar" class="text-white px-3 py-2 fw-bold small d-flex justify-content-between align-items-center">
                            <span id="flPhoneTitle">Katalog Eskul SMK</span>
                            <i class="bi bi-wifi"></i>
                        </div>
                        <div class="p-3 position-relative" style="min-height: 220px;">
                            <div class="bg-white border rounded-3 p-2 mb-2 shadow-xs small">
                                <div class="fw-bold text-dark">Card Widget #1</div>
                                <div class="text-muted">Data JSON dari Backend Laravel: <strong id="flStateCount" class="text-primary">0</strong> item dimuat</div>
                            </div>
                            <div class="bg-white border rounded-3 p-2 shadow-xs small">
                                <div class="fw-bold text-dark">ListView.builder()</div>
                                <div class="text-muted">Render widget efisien untuk daftar panjang.</div>
                            </div>
                            <button type="button" id="flPhoneFab" onclick="incrementFlutterCounter()" class="btn rounded-circle text-white shadow position-absolute" style="bottom: 14px; right: 14px; width: 42px; height: 42px;">
                                +
                            </button>
                        </div>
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
    let flCounter = 3;

    function incrementFlutterCounter() {
        flCounter++;
        renderFlutter();
    }

    function renderFlutter() {
        const title = document.getElementById('flTitle').value || 'Aplikasi Flutter';
        const color = document.getElementById('flColor').value;
        const showFab = document.getElementById('flFab').checked;

        document.getElementById('flPhoneTitle').textContent = title;
        document.getElementById('flPhoneBar').style.backgroundColor = color;
        document.getElementById('flStateCount').textContent = flCounter;

        const fabEl = document.getElementById('flPhoneFab');
        fabEl.style.backgroundColor = color;
        fabEl.classList.toggle('d-none', !showFab);

        document.getElementById('flutterDartCode').textContent =
`Scaffold(
  appBar: AppBar(title: Text('${title}')),
  body: Column(
    children: [
      Card(child: Text('Total Item JSON: ${flCounter}')),
    ],
  ),${showFab ? `
  floatingActionButton: FloatingActionButton(
    onPressed: () => setState(() => itemCount++),
    child: Icon(Icons.add),
  ),` : ''}
);`;
    }

    document.addEventListener('DOMContentLoaded', renderFlutter);
</script>
@endpush
