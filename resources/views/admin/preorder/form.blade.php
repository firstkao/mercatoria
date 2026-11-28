@extends('admin.layouts.admin')

@php($isEditing = isset($preorderPage))

@section('title', $isEditing ? 'Edit Halaman Preorder' : 'Buat Halaman Preorder')

@section('content')
    <div class="mx-auto max-w-6xl">
        <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-ink/45">Konten</p>
        <h1 style="margin:8px 0 0; font-size:24px; line-height:30px; font-weight:700; color:#26222f;">Pre-order Builder</h1>
        <p class="mt-1 text-sm text-ink/55">Satu halaman tetap: <span class="font-mono text-ink/70">/preorder-baru</span></p>

        <form method="POST" action="{{ $isEditing ? route('office.preorder.update', $preorderPage) : route('office.preorder.store') }}" id="preorder-form" class="mt-6" novalidate>
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            {{-- Top bar ala Elementor --}}
            <div class="flex flex-wrap items-center gap-2 rounded-t-xl border border-rule bg-white px-3 py-2">
                <span class="font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-ink/60">Builder</span>

                <div class="ml-auto flex flex-wrap items-center gap-1.5">
                    <button type="button" data-action="undo" title="Undo"
                            class="rounded-md border border-rule px-2.5 py-1.5 text-xs font-semibold text-ink disabled:opacity-40">↶</button>
                    <button type="button" data-action="redo" title="Redo"
                            class="rounded-md border border-rule px-2.5 py-1.5 text-xs font-semibold text-ink disabled:opacity-40">↷</button>

                    <span class="mx-1 h-5 w-px bg-rule"></span>

                    <button type="button" data-device="desktop" aria-pressed="true" title="Desktop"
                            class="rounded-md border border-rule px-2.5 py-1.5 text-xs font-semibold text-ink is-on">Desktop</button>
                    <button type="button" data-device="tablet" aria-pressed="false" title="Tablet"
                            class="rounded-md border border-rule px-2.5 py-1.5 text-xs font-semibold text-ink">Tablet</button>
                    <button type="button" data-device="mobile" aria-pressed="false" title="Mobile"
                            class="rounded-md border border-rule px-2.5 py-1.5 text-xs font-semibold text-ink">Mobile</button>

                    <span class="mx-1 h-5 w-px bg-rule"></span>

                    <button type="button" data-action="media"
                            class="rounded-md border border-rule px-3 py-1.5 text-xs font-semibold text-ink">Gambar / Media</button>
                    <button type="button" data-action="preview"
                            class="rounded-md border border-rule px-3 py-1.5 text-xs font-semibold text-ink">Preview</button>
                    <button type="button" data-action="save"
                            class="rounded-md bg-black px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.12em] text-white">Simpan</button>
                </div>
            </div>

            {{-- Grid 3 kolom: Blocks | Kanvas | Styles --}}
            <div class="grid border border-t-0 border-rule bg-white lg:grid-cols-[220px_minmax(0,1fr)_280px]">
                <aside class="border-b border-rule bg-paper p-2 lg:border-b-0 lg:border-r">
                    <p class="mb-2 px-1 font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-ink/60">Blocks</p>
                    <div id="gjs-blocks" class="max-h-[720px] overflow-y-auto"></div>
                </aside>

                <main class="min-w-0">
                    <div id="gjs" style="height:720px"
                         data-upload-url="{{ route('office.preorder.assets') }}"
                         data-csrf="{{ csrf_token() }}"></div>
                </main>

                <aside class="border-t border-rule p-3 lg:border-t-0 lg:border-l">
                    <p class="mb-2 font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-ink/60">Pengaturan Blok</p>
                    <div id="gjs-styles" class="min-h-[200px]"></div>

                    <div class="mt-4 space-y-3 border-t border-rule pt-4">
                        <div>
                            <label class="block font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-ink/70">Meta Deskripsi</label>
                            <textarea name="meta_description" rows="2" maxlength="300" class="mt-1.5 w-full rounded-lg border border-rule px-3 py-2 text-sm text-ink">{{ old('meta_description', $preorderPage->meta_description ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="block font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-ink/70">Status</label>
                            <select name="status" required class="mt-1.5 w-full rounded-lg border border-rule px-3 py-2 text-sm text-ink">
                                <option value="draft" @selected(old('status', $preorderPage->status ?? 'draft') === 'draft')>Draft</option>
                                <option value="publish" @selected(old('status', $preorderPage->status ?? 'publish') === 'publish')>Publish</option>
                            </select>
                        </div>
                    </div>
                </aside>
            </div>

            <input type="hidden" name="content" id="content-field" value="{{ old('content', $preorderPage->content ?? '') }}">
        </form>
    </div>

    <dialog id="preview-dialog" class="m-auto w-[calc(100%-2rem)] max-w-4xl max-h-[90vh] overflow-y-auto rounded-2xl border border-rule p-0 shadow-2xl backdrop:bg-black/50">
        <div class="p-6">
            <p class="font-mono text-[11px] font-medium uppercase tracking-[0.16em] text-ink">Preview</p>
            <div id="preview-body" class="mt-4 max-h-[70vh] overflow-y-auto rounded-lg border border-rule bg-white p-6 text-sm leading-relaxed text-ink"></div>
            <div class="mt-4 flex justify-end">
                <button type="button" onclick="document.getElementById('preview-dialog').close()" class="rounded-lg border border-rule px-5 py-2 text-xs font-semibold text-ink">Tutup</button>
            </div>
        </div>
    </dialog>

    @vite('resources/js/cms-editor.js')
@endsection
