<?php
require_once 'config/database.php';

$error_msg   = "";
$success_msg = "";

// ── PROCESAR ENVÍO DE FORMULARIO (INSERTAR / ACTUALIZAR) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $name       = trim($_POST['brand_name']);
    $country_id = trim($_POST['country_id']);
    $id         = isset($_POST['edit_id']) ? trim($_POST['edit_id']) : '';

    if (!empty($name) && !empty($country_id)) {
        if (!empty($id)) {
            $query  = "UPDATE brands SET name=$1, country_id=$2, updated_at=NOW() WHERE id=$3";
            $result = pg_query_params($conn, $query, [$name, $country_id, $id]);
            $success_msg = $result ? "Marca actualizada correctamente." : "";
            $error_msg   = $result ? "" : "Error al actualizar: " . pg_last_error($conn);
        } else {
            $query  = "INSERT INTO brands (name, country_id) VALUES ($1, $2)";
            $result = pg_query_params($conn, $query, [$name, $country_id]);
            $success_msg = $result ? "Marca registrada exitosamente." : "";
            $error_msg   = $result ? "" : "Error al registrar: " . pg_last_error($conn);
        }
    } else {
        $error_msg = "Todos los campos con (*) son obligatorios.";
    }
}

// ── PROCESAR ELIMINACIÓN ──
if (isset($_GET['delete'])) {
    $result = pg_query_params($conn, "DELETE FROM brands WHERE id=$1", [$_GET['delete']]);
    $success_msg = $result ? "Marca eliminada correctamente." : "";
    $error_msg   = $result ? "" : "Error al eliminar (verifique si tiene vehículos asociados): " . pg_last_error($conn);
}

// ── CAPTURAR DATOS PARA EDICIÓN ──
$edit_id = $edit_name = $edit_country_id = "";
if (isset($_GET['edit'])) {
    $res_edit = pg_query_params($conn, "SELECT * FROM brands WHERE id=$1", [$_GET['edit']]);
    if ($row = pg_fetch_assoc($res_edit)) {
        $edit_id         = $row['id'];
        $edit_name       = $row['name'];
        $edit_country_id = $row['country_id'];
    }
}

// ── DATOS PARA SELECTORES Y TABLA ──
$res_countries = pg_query($conn, "SELECT id, name FROM countries ORDER BY name ASC");
$paises        = pg_fetch_all($res_countries) ?: [];

$res_brands = pg_query($conn,
    "SELECT b.id, b.name AS brand_name, c.name AS country_name, b.created_at
     FROM brands b INNER JOIN countries c ON b.country_id = c.id
     ORDER BY b.id DESC");
$marcas = pg_fetch_all($res_brands) ?: [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Marca</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-100 min-h-screen p-6 flex justify-center items-start">

<div class="w-full max-w-2xl bg-white rounded-2xl shadow-md border border-slate-200 overflow-hidden">

    <!-- ── HEADER ── -->
    <div class="bg-[#003870] px-5 py-4 flex justify-between items-center text-white">
        <div class="flex items-center gap-3">
            <div class="bg-white/20 p-2 rounded-lg">
                <i class="fa-solid fa-car text-lg"></i>
            </div>
            <div>
                <h1 class="text-lg font-bold leading-tight">Registrar Marca</h1>
                <p class="text-xs text-blue-200">Gestión de marcas de vehículos</p>
            </div>
        </div>
        <div class="flex gap-2 text-xs">
            <a href="countries.php" class="bg-white/15 border border-white/20 px-3 py-1.5 rounded-lg hover:bg-white/25 transition flex items-center gap-1">
                <i class="fa-solid fa-earth-americas text-[10px]"></i> Países
            </a>
            <a href="vehicles.php" class="bg-white/15 border border-white/20 px-3 py-1.5 rounded-lg hover:bg-white/25 transition flex items-center gap-1">
                <i class="fa-solid fa-truck-pickup text-[10px]"></i> Vehículos
            </a>
        </div>
    </div>

    <div class="p-6 space-y-6">

        <!-- Alertas -->
        <?php if (!empty($success_msg)): ?>
            <div class="p-3 bg-emerald-100 border border-emerald-300 text-emerald-800 rounded-lg text-sm font-medium">
                <i class="fa-solid fa-circle-check mr-2"></i><?= $success_msg ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <div class="p-3 bg-red-100 border border-red-300 text-red-800 rounded-lg text-sm font-medium">
                <i class="fa-solid fa-circle-xmark mr-2"></i><?= $error_msg ?>
            </div>
        <?php endif; ?>

        <!-- ── FORMULARIO ── -->
        <div class="border border-slate-200 rounded-xl p-5 relative pt-7 bg-slate-50/50">
            <span class="absolute -top-3 left-4 bg-white border border-slate-200 px-3 py-0.5 rounded-full text-[#003870] font-semibold text-xs tracking-wide">
                Información de la Marca
            </span>

            <form action="brands.php" method="POST" class="space-y-4">
                <input type="hidden" name="action"  value="save">
                <input type="hidden" name="edit_id" value="<?= $edit_id ?>">

                <!-- Nombre de la marca — campo de TEXTO LIBRE -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Nombre de la Marca <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="brand_name"
                        value="<?= htmlspecialchars($edit_name) ?>"
                        placeholder="Ej: Toyota, Honda, Ford..."
                        class="w-full px-3 py-2.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-400 transition text-sm"
                        required
                        autocomplete="off"
                        list="marcas-sugeridas"
                    >
                    <!-- Sugerencias opcionales (datalist) -->
                    <datalist id="marcas-sugeridas">
                        <option value="Toyota"><option value="Honda"><option value="Ford">
                        <option value="Chevrolet"><option value="Nissan"><option value="Kia">
                        <option value="Hyundai"><option value="Mazda"><option value="Volkswagen">
                        <option value="BMW"><option value="Mercedes-Benz"><option value="Audi">
                        <option value="Suzuki"><option value="Mitsubishi"><option value="Renault">
                        <option value="Peugeot"><option value="Jeep"><option value="Dodge">
                    </datalist>
                    <p class="text-xs text-slate-400 mt-1"><i class="fa-solid fa-lightbulb mr-1"></i>Escribe libremente o elige una sugerencia</p>
                </div>

                <!-- País de origen -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        País de Origen <span class="text-red-500">*</span>
                    </label>
                    <?php if (empty($paises)): ?>
                        <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-700">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                            No hay países registrados. <a href="countries.php" class="underline font-bold">Registra uno primero</a>.
                        </div>
                        <input type="hidden" name="country_id" value="">
                    <?php else: ?>
                        <select name="country_id" required
                            class="w-full px-3 py-2.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-400 transition text-sm">
                            <option value="">— Seleccione un país —</option>
                            <?php foreach ($paises as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= ($p['id'] == $edit_country_id) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <!-- Aviso modo edición -->
                <?php if (!empty($edit_id)): ?>
                    <div class="bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 text-xs text-amber-700 flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Modo edición activo — modifica los datos y guarda</span>
                        <a href="brands.php" class="ml-auto text-amber-600 hover:text-amber-800 font-semibold">Cancelar</a>
                    </div>
                <?php endif; ?>

                <div class="flex justify-end gap-3 pt-1">
                    <a href="brands.php" class="px-4 py-2 border border-slate-300 rounded-lg text-sm text-slate-600 hover:bg-slate-100 transition flex items-center gap-2">
                        <i class="fa-solid fa-xmark"></i> Cancelar
                    </a>
                    <button type="submit"
                        class="px-5 py-2 bg-[#002855] hover:bg-[#003870] text-white rounded-lg text-sm flex items-center gap-2 transition shadow-sm">
                        <i class="fa-regular fa-floppy-disk"></i>
                        <span><?= !empty($edit_id) ? 'Actualizar' : 'Guardar' ?></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- ── TABLA DE MARCAS ── -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#003870] flex items-center gap-2">
                    <i class="fa-solid fa-list text-xs"></i> Marcas Registradas
                </h2>
                <span class="bg-blue-100 text-blue-700 text-xs font-semibold px-2 py-0.5 rounded-full">
                    <?= count($marcas) ?> registros
                </span>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden shadow-sm text-sm">
                <table class="w-full">
                    <thead class="bg-slate-100 border-b border-slate-200 text-xs font-bold text-slate-600 text-center">
                        <tr>
                            <th class="py-2.5 px-4 border-r border-slate-200 w-12">ID</th>
                            <th class="py-2.5 px-4 border-r border-slate-200">Marca</th>
                            <th class="py-2.5 px-4 border-r border-slate-200">País</th>
                            <th class="py-2.5 px-4 border-r border-slate-200">Fecha</th>
                            <th class="py-2.5 px-4 w-24">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 text-center">
                        <?php if (empty($marcas)): ?>
                            <tr>
                                <td colspan="5" class="py-8 text-slate-400 text-xs">No hay marcas registradas aún</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($marcas as $m): ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-2.5 px-4 border-r border-slate-100 font-mono text-xs text-slate-400"><?= $m['id'] ?></td>
                                    <td class="py-2.5 px-4 border-r border-slate-100 font-semibold text-slate-800 text-left"><?= htmlspecialchars($m['brand_name']) ?></td>
                                    <td class="py-2.5 px-4 border-r border-slate-100 text-slate-500"><?= htmlspecialchars($m['country_name']) ?></td>
                                    <td class="py-2.5 px-4 border-r border-slate-100 text-xs text-slate-400"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
                                    <td class="py-2.5 px-4">
                                        <div class="flex justify-center gap-1.5">
                                            <a href="brands.php?edit=<?= $m['id'] ?>"
                                               class="w-7 h-7 flex items-center justify-center border border-blue-200 text-blue-600 rounded-lg hover:bg-blue-50 transition" title="Editar">
                                                <i class="fa-solid fa-pen text-[10px]"></i>
                                            </a>
                                            <a href="brands.php?delete=<?= $m['id'] ?>"
                                               onclick="return confirm('¿Eliminar esta marca?')"
                                               class="w-7 h-7 flex items-center justify-center border border-red-200 text-red-500 rounded-lg hover:bg-red-50 transition" title="Eliminar">
                                                <i class="fa-solid fa-trash-can text-[10px]"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
</body>
</html>