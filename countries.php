<?php
require_once 'config/database.php';

$error_msg = "";
$success_msg = "";

// ── PROCESAR ENVÍO DE FORMULARIO (INSERTAR / ACTUALIZAR) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $name = trim($_POST['country_name']);
    $id = isset($_POST['edit_id']) ? trim($_POST['edit_id']) : '';

    if (!empty($name)) {
        if (!empty($id)) {
            // Modo Edición
            $query = "UPDATE countries SET name = $1, updated_at = NOW() WHERE id = $2";
            $result = pg_query_params($conn, $query, array($name, $id));
            if ($result) $success_msg = "País actualizado correctamente.";
            else $error_msg = "Error al actualizar el país.";
        } else {
            // Modo Inserción
            $query = "INSERT INTO countries (name) VALUES ($1)";
            $result = pg_query_params($conn, $query, array($name));
            if ($result) $success_msg = "País registrado exitosamente.";
            else $error_msg = "Error al registrar el país.";
        }
    }
}

// ── PROCESAR ELIMINACIÓN ──
if (isset($_GET['delete'])) {
    $id_del = $_GET['delete'];
    $query = "DELETE FROM countries WHERE id = $1";
    $result = pg_query_params($conn, $query, array($id_del));
    if ($result) $success_msg = "País eliminado de la base de datos.";
    else $error_msg = "Error al eliminar el país (Verifique si tiene marcas asociadas).";
}

// ── CAPTURAR DATOS PARA EDICIÓN ──
$edit_id = "";
$edit_name = "";
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $query = "SELECT * FROM countries WHERE id = $1";
    $res_edit = pg_query_params($conn, $query, array($id_edit));
    if ($row_edit = pg_fetch_assoc($res_edit)) {
        $edit_id = $row_edit['id'];
        $edit_name = $row_edit['name'];
    }
}

// ── LEER LISTA COMPLETA ──
$query_list = "SELECT * FROM countries ORDER BY id DESC";
$res_list = pg_query($conn, $query_list);
$paises = pg_fetch_all($res_list) ?: [];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar País</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-100 min-h-screen p-6 flex justify-center items-start">

<div class="w-full max-w-2xl bg-white rounded-2xl shadow-md border border-slate-200 overflow-hidden">

    <div class="bg-[#003870] px-5 py-4 flex justify-between items-center text-white">
        <div class="flex items-center gap-3">
            <div class="bg-white/20 p-2 rounded-lg">
                <i class="fa-solid fa-earth-americas text-lg"></i>
            </div>
            <div>
                <h1 class="text-lg font-bold leading-tight">Registrar País</h1>
                <p class="text-xs text-blue-200">Gestión de países disponibles</p>
            </div>
        </div>
        <div class="flex gap-2 text-xs">
            <a href="brands.php" class="bg-white/15 border border-white/20 px-3 py-1.5 rounded-lg hover:bg-white/25 transition flex items-center gap-1">
                <i class="fa-solid fa-car text-[10px]"></i> Marcas
            </a>
            <a href="vehicles.php" class="bg-white/15 border border-white/20 px-3 py-1.5 rounded-lg hover:bg-white/25 transition flex items-center gap-1">
                <i class="fa-solid fa-truck-pickup text-[10px]"></i> Vehículos
            </a>
        </div>
    </div>

    <div class="p-6 space-y-6">
        
        <?php if(!empty($success_msg)): ?>
            <div class="p-3 bg-emerald-100 border border-emerald-300 text-emerald-800 rounded-lg text-sm font-medium"><i class="fa-solid fa-circle-check mr-2"></i><?php echo $success_msg; ?></div>
        <?php endif; ?>
        <?php if(!empty($error_msg)): ?>
            <div class="p-3 bg-red-100 border border-red-300 text-red-800 rounded-lg text-sm font-medium"><i class="fa-solid fa-circle-xmark mr-2"></i><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <div class="border border-slate-200 rounded-xl p-5 relative pt-7 bg-slate-50/50">
            <span class="absolute -top-3 left-4 bg-white border border-slate-200 px-3 py-0.5 rounded-full text-[#003870] font-semibold text-xs tracking-wide">
                Información del País
            </span>

            <form action="countries.php" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Nombre del País <span class="text-red-500">*</span></label>
                    <input type="text" name="country_name" value="<?php echo $edit_name; ?>" placeholder="Ej: Japón" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-400 transition text-sm" required>
                </div>

                <?php if(!empty($edit_id)): ?>
                <div class="bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 text-xs text-amber-700 flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square"></i>
                    <span>Modo edición activo — modifica el nombre y guarda</span>
                    <a href="countries.php" class="ml-auto text-amber-600 hover:text-amber-800 font-semibold">Cancelar</a>
                </div>
                <?php endif; ?>

                <div class="flex justify-end gap-3 pt-1">
                    <a href="countries.php" class="px-4 py-2 border border-slate-300 rounded-lg text-sm text-slate-600 hover:bg-slate-100 transition flex items-center gap-2"><i class="fa-solid fa-xmark"></i> Cancelar</a>
                    <button type="submit" class="px-5 py-2 bg-[#002855] hover:bg-[#003870] text-white rounded-lg text-sm flex items-center gap-2 transition shadow-sm">
                        <i class="fa-regular fa-floppy-disk"></i>
                        <span><?php echo !empty($edit_id) ? 'Actualizar' : 'Guardar'; ?></span>
                    </button>
                </div>
            </form>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#003870] flex items-center gap-2"><i class="fa-solid fa-list text-xs"></i> Países Registrados</h2>
                <span class="bg-blue-100 text-blue-700 text-xs font-semibold px-2 py-0.5 rounded-full"><?php echo count($paises); ?> registros</span>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden shadow-sm text-sm">
                <table class="w-full">
                    <thead class="bg-slate-100 border-b border-slate-200 text-xs font-bold text-slate-600 text-center">
                        <tr>
                            <th class="py-2.5 px-4 border-r border-slate-200 w-16">ID</th>
                            <th class="py-2.5 px-4 border-r border-slate-200">Nombre</th>
                            <th class="py-2.5 px-4 border-r border-slate-200">Fecha Registro</th>
                            <th class="py-2.5 px-4 w-24">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 text-center">
                        <?php if(empty($paises)): ?>
                            <tr><td colspan="4" class="py-8 text-slate-400 text-xs">No hay países registrados aún</td></tr>
                        <?php else: ?>
                            <?php foreach($paises as $c): ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-2.5 px-4 border-r border-slate-100 text-xs text-slate-400 font-mono"><?php echo $c['id']; ?></td>
                                    <td class="py-2.5 px-4 border-r border-slate-100 font-semibold text-slate-800"><?php echo $c['name']; ?></td>
                                    <td class="py-2.5 px-4 border-r border-slate-100 text-xs text-slate-400"><?php echo date('d/m/Y H:i', strtotime($c['created_at'])); ?></td>
                                    <td class="py-2.5 px-4">
                                        <div class="flex justify-center gap-1.5">
                                            <a href="countries.php?edit=<?php echo $c['id']; ?>" class="w-7 h-7 flex items-center justify-center border border-blue-200 text-blue-600 rounded-lg hover:bg-blue-50 transition"><i class="fa-solid fa-pen text-[10px]"></i></a>
                                            <a href="countries.php?delete=<?php echo $c['id']; ?>" onclick="return confirm('¿Desea eliminar este país?')" class="w-7 h-7 flex items-center justify-center border border-red-200 text-red-500 rounded-lg hover:bg-red-50 transition"><i class="fa-solid fa-trash-can text-[10px]"></i></a>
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