<?php
// Kelas Tailwind yang dipakai ulang di semua halaman (tema gelap + aksen indigo).
const BTN        = 'inline-flex items-center rounded-md bg-indigo-500 px-3 py-1.5 text-sm font-medium text-white hover:bg-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-300';
const BTN_LIGHT  = 'inline-flex items-center rounded-md border border-slate-600 px-3 py-1.5 text-sm font-medium text-slate-200 hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-300';
const BTN_DANGER = 'inline-flex items-center rounded-md bg-rose-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-300';
const INPUT      = 'rounded-md border border-slate-600 bg-slate-900 px-3 py-2 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-400';
const CARD       = 'rounded-xl border border-slate-700 bg-slate-800 p-5';
const TH         = 'bg-slate-700 px-4 py-2 text-left text-xs font-semibold text-slate-300';
const TD         = 'border-t border-slate-700 px-4 py-3 align-middle';

function pageHead(string $title): void { ?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?> - Perpustakaan Mini</title>
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<style>input,select{color-scheme:dark}select option{background:#0f172a;color:#f1f5f9}</style>
</head>
<?php }