<?php

/*
 * Only the rules this application actually uses are translated. A missing key
 * falls back to English, so the list grows when a new rule is introduced —
 * see the validators in app/Http/Controllers.
 */
return [
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'boolean' => ':attribute harus bernilai ya atau tidak.',
    'integer' => ':attribute harus berupa angka.',
    'date' => ':attribute bukan tanggal yang sah.',
    'before_or_equal' => ':attribute harus berupa tanggal sebelum atau sama dengan :date.',
    'unique' => ':attribute sudah digunakan.',
    'exists' => ':attribute yang dipilih tidak sah.',
    'file' => ':attribute harus berupa berkas.',
    'mimes' => ':attribute harus berjenis: :values.',
    'mimetypes' => ':attribute harus berjenis: :values.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'email' => ':attribute harus berupa alamat surel yang sah.',

    'max' => [
        'array' => ':attribute tidak boleh lebih dari :max item.',
        'file' => ':attribute tidak boleh lebih besar dari :max kilobita.',
        'numeric' => ':attribute tidak boleh lebih besar dari :max.',
        'string' => ':attribute tidak boleh lebih dari :max karakter.',
    ],

    'min' => [
        'array' => ':attribute minimal :min item.',
        'file' => ':attribute minimal :min kilobita.',
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
     * Without these the field name lands in the middle of an Indonesian
     * sentence in English.
     */
    'attributes' => [
        'username' => 'Nama pengguna',
        'password' => 'Kata sandi',
        'name' => 'Nama',
        'role_id' => 'Peran',
        'title' => 'Judul',
        'record_date' => 'Tanggal arsip dokumen',
        'template_revision' => 'Revisi formulir',
        'proyek' => 'Proyek',
        'file' => 'Berkas',
        'template' => 'Formulir template',
        'sop_code' => 'Kode SOP',
        'sop_name' => 'Nama SOP',
        'form_code' => 'Kode formulir',
        'form_name' => 'Nama formulir',
        'current_revision' => 'Revisi',
        'department' => 'Departemen',
        'effective_date' => 'Tanggal berlaku',
        'revision' => 'Revisi',
        'sop_codes' => 'Kode SOP',
        'q' => 'Kata kunci',
    ],
];
