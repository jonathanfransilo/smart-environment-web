<div x-data="crud({
  title: @json($title ?? 'Data'),
  endpoint: @json($endpoint),
  columns: @json($columns),
  filters: @json($filters ?? new \stdClass()),
  createFields: @json($createFields ?? new \stdClass()),
  canCreate: @json($canCreate ?? true),
  canEdit: @json($canEdit ?? true),
  canDelete: @json($canDelete ?? true),
})" x-init="init()" class="space-y-4">
  <div class="flex items-center justify-between">
    <h2 class="text-xl font-semibold" x-text="title"></h2>
    <template x-if="canCreate">
      <button @click="openCreate()" class="btn btn-primary">Tambah</button>
    </template>
  </div>

  <div class="flex gap-2 flex-wrap">
    <template x-for="(cfg, name) in filters" :key="name">
      <div>
        <label class="text-xs text-gray-500" x-text="cfg.label"></label>
        <input type="text" class="input input-bordered input-sm" :placeholder="cfg.placeholder || ''" x-model="cfg.value" @input.debounce.400ms="reload()" />
      </div>
    </template>
  </div>

  <div class="overflow-x-auto border rounded">
    <table class="min-w-full text-sm">
      <thead>
        <tr class="bg-gray-50">
          <template x-for="col in columns" :key="col.key">
            <th class="px-3 py-2 text-left font-medium text-gray-600" x-text="col.label"></th>
          </template>
          <th class="px-3 py-2"></th>
        </tr>
      </thead>
      <tbody>
        <template x-if="loading">
          <tr><td class="px-3 py-4 text-center text-gray-500" :colspan="columns.length+1">Loading...</td></tr>
        </template>
        <template x-for="row in rows" :key="row.id">
          <tr class="border-t">
            <template x-for="col in columns" :key="col.key">
              <td class="px-3 py-2" x-text="resolve(row, col.key)"></td>
            </template>
            <td class="px-3 py-2 text-right space-x-2">
              <template x-if="canEdit"><button class="btn btn-xs" @click="openEdit(row)">Edit</button></template>
              <template x-if="canDelete"><button class="btn btn-xs btn-error" @click="remove(row)">Hapus</button></template>
            </td>
          </tr>
        </template>
        <template x-if="!loading && rows.length === 0">
          <tr><td class="px-3 py-4 text-center text-gray-500" :colspan="columns.length+1">No data</td></tr>
        </template>
      </tbody>
    </table>
  </div>

  <div class="flex items-center justify-between">
    <div class="text-xs text-gray-500">Page <span x-text="meta.current_page"></span> / <span x-text="meta.last_page"></span> — Total <span x-text="meta.total"></span></div>
    <div class="space-x-2">
      <button class="btn btn-sm" :disabled="meta.current_page<=1" @click="go(meta.current_page-1)">Prev</button>
      <button class="btn btn-sm" :disabled="meta.current_page>=meta.last_page" @click="go(meta.current_page+1)">Next</button>
    </div>
  </div>

  <!-- Modal -->
  <div x-show="modalOpen" class="fixed inset-0 bg-black/30 flex items-center justify-center" style="display:none">
    <div class="bg-white rounded shadow p-4 w-full max-w-lg">
      <h3 class="font-semibold mb-3" x-text="modalTitle"></h3>
      <div class="space-y-3">
        <template x-for="(cfg, name) in form" :key="name">
          <div>
            <label class="block text-xs text-gray-500 mb-1" x-text="cfg.label"></label>
            <input :type="cfg.type||'text'" class="input input-bordered w-full" x-model="cfg.value" :placeholder="cfg.placeholder||''"/>
            <p class="text-xs text-red-600 mt-1" x-text="errors[name]"></p>
          </div>
        </template>
      </div>
      <div class="mt-4 flex justify-end gap-2">
        <button class="btn" @click="closeModal()">Batal</button>
        <button class="btn btn-primary" @click="submit()" x-text="saving ? 'Menyimpan...' : 'Simpan'" :disabled="saving"></button>
      </div>
    </div>
  </div>
</div>

@push('body:end')
<script>
  function crud(cfg){
    return {
      title: cfg.title,
      endpoint: cfg.endpoint,
      columns: cfg.columns,
      filters: cfg.filters,
      createFields: cfg.createFields,
      canCreate: cfg.canCreate,
      canEdit: cfg.canEdit,
      canDelete: cfg.canDelete,
      rows: [], meta: {current_page:1,last_page:1,total:0}, loading: false,
      modalOpen: false, modalTitle: '', form: {}, editingId: null, errors:{}, saving:false,
      resolve(obj, path){ return path.split('.').reduce((o,k)=>o?.[k], obj) ?? ''; },
      headers(){
        const h = {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'};
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (csrf) h['X-CSRF-TOKEN'] = csrf;
        if (window.APP?.token) h['Authorization'] = 'Bearer '+window.APP.token;
        return h;
      },
      qs(){ const f = {}; Object.entries(this.filters).forEach(([k,v])=>{ if((v.value||'').trim()!==''){ f['filter['+k+']']=v.value } }); return new URLSearchParams({...f}).toString(); },
      async init(){ await this.reload(); this.form = JSON.parse(JSON.stringify(this.createFields)); },
  async reload(page=1){ this.loading=true; try { const q=this.qs(); const url=`${window.APP.apiBase}/${this.endpoint}?page[size]=10&page=${page}${q?('&'+q):''}`; const r=await fetch(url,{headers:this.headers(), credentials:'same-origin'}); const j=await r.json(); this.rows=j.data||[]; this.meta=j.meta||{current_page:1,last_page:1,total:0}; } finally { this.loading=false; } },
      go(p){ this.reload(p); },
      openCreate(){ this.modalTitle='Tambah'; this.editingId=null; this.errors={}; this.form = JSON.parse(JSON.stringify(this.createFields)); this.modalOpen=true; },
      openEdit(row){ this.modalTitle='Ubah'; this.editingId=row.id; this.errors={}; this.form = Object.fromEntries(Object.entries(this.createFields).map(([k,cfg])=>[k,{...cfg,value:row[k]??''}])); this.modalOpen=true; },
      closeModal(){ this.modalOpen=false; },
  async submit(){ this.saving=true; this.errors={}; try { const payload=Object.fromEntries(Object.entries(this.form).map(([k,cfg])=>[k,cfg.value])); const method=this.editingId? 'PUT':'POST'; const url = `${window.APP.apiBase}/${this.endpoint}${this.editingId?('/'+this.editingId):''}`; const r=await fetch(url,{method, headers:this.headers(), credentials:'same-origin', body: JSON.stringify(payload)}); const j=await r.json(); if(!j.success){ this.errors = (j.errors?.details)||{}; return; } this.modalOpen=false; await this.reload(this.meta.current_page); } finally { this.saving=false; } },
  async remove(row){ if(!confirm('Hapus data ini?')) return; await fetch(`${window.APP.apiBase}/${this.endpoint}/${row.id}`,{method:'DELETE',headers:this.headers(), credentials:'same-origin'}); await this.reload(this.meta.current_page); }
    }
  }
</script>
@endpush
