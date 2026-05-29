<?php
// ══════════════════════════════════════════════════════
//  CONFIGURACIÓN DE CONEXIÓN — Supabase (PostgreSQL)
// ══════════════════════════════════════════════════════

$SUPA_HOST     = 'aws-0-us-west-2.pooler.supabase.com';
$SUPA_DBNAME   = 'postgres';
$SUPA_USERNAME = 'postgres.jhklctlcgozmkrerafxd';
$SUPA_PASSWORD = 'unicesmagQQ';
$SUPA_PORT     = '6543';

// sslmode=require es obligatorio para Supabase Transaction Pooler (puerto 6543)
$connection_string = "host={$SUPA_HOST} port={$SUPA_PORT} dbname={$SUPA_DBNAME} user={$SUPA_USERNAME} password={$SUPA_PASSWORD} sslmode=require";

$conn = @pg_connect($connection_string);

if (!$conn) {
    $pg_error = pg_last_error();  // captura el error real antes de morir
    http_response_code(500);
    die('<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script></head>
    <body class="bg-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white border border-red-200 rounded-2xl shadow p-8 max-w-lg w-full text-center space-y-3">
        <div class="text-red-500 text-4xl">&#9888;</div>
        <h2 class="text-lg font-bold text-red-700">Error de conexión a Supabase</h2>
        <p class="text-sm text-slate-600">No se pudo establecer la conexión con la base de datos.</p>
        <code class="block bg-red-50 border border-red-100 text-red-800 text-xs rounded-lg p-3 text-left break-all">'
        . htmlspecialchars($pg_error) .
        '</code>
        <p class="text-xs text-slate-400">Revisa las credenciales en <strong>config/database.php</strong></p>
    </div></body></html>');
}