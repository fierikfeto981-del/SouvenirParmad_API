@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h1 class="h3 fw-bold">Implementasi REST API Produk</h1>
    <p class="text-secondary">Data di halaman ini diambil dan diubah lewat <code>/api/products</code>.</p>

    <form id="filter" class="row g-2 mb-3">
        <div class="col-md-6"><input class="form-control" name="q" placeholder="Cari nama produk"></div>
        <div class="col-md-4">
            <select class="form-select" name="category">
                <option value="">Semua kategori</option>
                @foreach (array_keys(\App\Models\Product::CATEGORIES) as $category)
                    <option>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-brand">GET</button></div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>ID</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
    </div>

    <h2 class="h5 mt-4">Tambah produk (POST)</h2>
    <form id="create" class="row g-2">
        <div class="col-md-6"><input class="form-control" id="email" type="email" placeholder="Email admin" required></div>
        <div class="col-md-6"><input class="form-control" id="password" type="password" placeholder="Password admin" required></div>
        <div class="col-md-4"><input class="form-control" name="name" placeholder="Nama produk" required></div>
        <div class="col-md-3">
            <select class="form-select" name="category">
                @foreach (array_keys(\App\Models\Product::CATEGORIES) as $category)
                    <option>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><input class="form-control" name="price" type="number" min="0" placeholder="Harga" required></div>
        <div class="col-md-1"><input class="form-control" name="stock" type="number" min="0" placeholder="Stok" required></div>
        <div class="col-md-2 d-grid"><button class="btn btn-brand">POST</button></div>
    </form>

    <h2 class="h5 mt-4">Response API</h2>
    <div class="fw-semibold mb-1" id="status"></div>
    <pre class="border rounded p-3" id="response" style="max-height: 360px; overflow: auto;"></pre>
</div>
@endsection

@push('scripts')
<script>
const $ = (id) => document.getElementById(id);

async function api(method, url, body) {
    const headers = { Accept: 'application/json' };
    if (method !== 'GET') {
        headers['Content-Type'] = 'application/json';
        headers.Authorization = 'Basic ' + btoa($('email').value + ':' + $('password').value);
    }
    const res = await fetch(url, { method, headers, body: body && JSON.stringify(body) });
    const json = await res.json();
    $('status').textContent = `${method} ${url} → ${res.status}`;
    $('response').textContent = JSON.stringify(json, null, 2);
    return { ok: res.ok, json };
}

async function load() {
    const params = new URLSearchParams(new FormData($('filter')));
    const { ok, json } = await api('GET', '/api/products?' + params);
    if (!ok) return;

    $('rows').replaceChildren(...json.data.map((p) => {
        const tr = document.createElement('tr');
        for (const value of [p.id, p.name, p.category, 'Rp ' + p.price.toLocaleString('id-ID'), p.stock]) {
            tr.insertCell().textContent = value;
        }
        const button = document.createElement('button');
        button.className = 'btn btn-sm btn-outline-danger';
        button.textContent = 'DELETE';
        button.onclick = async () => {
            if (!$('email').reportValidity() || !$('password').reportValidity()) return;
            if (!confirm(`Hapus ${p.name}?`)) return;
            const result = await api('DELETE', '/api/products/' + p.id);
            if (result.ok) tr.remove();
        };
        tr.insertCell().append(button);
        return tr;
    }));
}

$('filter').onsubmit = (e) => { e.preventDefault(); load(); };

$('create').onsubmit = async (e) => {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(e.target));
    const { ok } = await api('POST', '/api/products', body);
    if (ok) {
        const shown = [$('status').textContent, $('response').textContent];
        await load();
        [$('status').textContent, $('response').textContent] = shown;
    }
};

load();
</script>
@endpush