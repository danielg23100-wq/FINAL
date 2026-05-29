<?php
require_once 'config/database.php';

$error_msg = "";
$success_msg = "";

// ── PROCESAR ENVÍO (INSERTAR / ACTUALIZAR) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $brand_id  = $_POST['brand_id'];
    $reference = trim($_POST['reference']);
    $model     = trim($_POST['model']);
    $year      = intval($_POST['year']);
    $price     = floatval($_POST['price']);
    $stock     = intval($_POST['stock']);
    $color     = trim($_POST['color']);
    $id        = isset($_POST['edit_id']) ? trim($_POST['edit_id']) : '';

    if (!empty($brand_id) && !empty($reference) && !empty($model)) {
        if (!empty($id)) {
            // UPDATE
            $query = "UPDATE vehicles SET brand_id=$1, reference=$2, model=$3, year=$4, price=$5, stock=$6, color=$7, updated_at=NOW() WHERE id=$8";
            $params = array($brand_id, $reference, $model, $year, $price, $stock, $color, $id);
            $result = pg_query_params($conn, $query, $params);
            if ($result) $success_msg = "Vehículo actualizado correctamente.";
            else $error_msg = "Error al actualizar el vehículo.";
        } else {
            // INSERT
            $query = "INSERT INTO vehicles (brand_id, reference, model, year, price, stock, color) VALUES ($1, $2, $3, $4, $5, $6, $7)";
            $params = array($brand_id, $reference, $model, $year, $price, $stock, $color);
            $result = pg_query_params($conn, $query, $params);
            if ($result) $success_msg = "Vehículo guardado de forma exitosa.";
            else $error_msg = "Error al guardar el vehículo.";
        }
    } else {
        $error_msg = "Por favor, complete todos los campos obligatorios.";
    }
}

// ── PROCESAR ELIMINACIÓN ──
if (isset($_GET['delete'])) {
    $id_del = $_GET['delete'];
    $result = pg_query_params($conn, "DELETE FROM vehicles WHERE id = $1", array($id_del));
    if ($result) $success_msg = "Vehículo eliminado.";
    else $error_msg = "Error al eliminar el vehículo.";
}

// ── CAPTURAR DATOS PARA EDICIÓN ──
$edit = ['id'=>'', 'brand_id'=>'', 'reference'=>'', 'model'=>'', 'year'=>'', 'price'=>'', 'stock'=>'', 'color'=>''];
if (isset($_GET['edit'])) {
    $res_edit = pg_query_params($conn, "SELECT * FROM vehicles WHERE id = $1", array($_GET['edit']));
    if ($row = pg_fetch_assoc($res_edit)) {
        $edit = $row;
    }
}

// ── CONSULTAS PARA RENDERIZAR LA VISTA ──
$brands_res = pg_query($conn, "SELECT id, name FROM brands ORDER BY name ASC");
$marcas = pg_fetch_all($brands_res) ?: [];

$vehicles_query = "SELECT v.*, b.name AS brand_name 
                   FROM vehicles v 
                   INNER JOIN brands b ON v.brand_id = b.id 
                   ORDER BY v.id DESC";
$vehicles_res = pg_query($conn, $vehicles_query);
$vehiculos = pg_fetch_all($vehicles_res) ?: [];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Vehículo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-100 min-h-screen p-6 flex justify-center items-start">
 
<div class="w-full max-w-4xl bg-white rounded-2xl shadow-md border border-slate-200 overflow-hidden">
 
    <div class="bg-[#003870] px-5 py-4 flex justify-between items-center text-white">
        <div class="flex items-center gap-3">
            <div class="bg-white/20 p-2 rounded-lg"><i class="fa-solid fa-truck-pickup text-lg"></i></div>
            <div>
                <h1 class="text-lg font-bold leading-tight">Registrar Vehículo</h1>
                <p class="text-xs text-blue-200">Inventario general de automóviles</p>
            </div>
        </div>
        <div class="flex gap-2 text-xs">
            <a href="countries.php" class="bg-white/15 border border-white/20 px-3 py-1.5 rounded-lg hover:bg-white/25 transition flex items-center gap-1"><i class="fa-solid fa-earth-americas text-[10px]"></i> Países</a>
            <a href="brands.php" class="bg-white/15 border border-white/20 px-3 py-1.5 rounded-lg hover:bg-white/25 transition flex items-center gap-1"><i class="fa-solid fa-car text-[10px]"></i> Marcas</a>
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
            <span class="absolute -top-3 left-4 bg-white border border-slate-200 px-3 py-0.5 rounded-full text-[#003870] font-semibold text-xs tracking-wide">Características de la Unidad</span>
 
            <form action="vehicles.php" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="edit_id" value="<?php echo $edit['id']; ?>">
 
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Marca *</label>
                        <select name="brand_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                            <option value="">Seleccione marca</option>
                            <?php foreach($marcas as $m): ?>
                                <option value="<?php echo $m['id']; ?>" <?php echo ($m['id'] == $edit['brand_id']) ? 'selected' : ''; ?>><?php echo $m['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Referencia *</label>
                        <input type="text" name="reference" value="<?php echo $edit['reference']; ?>" placeholder="Ej: Hilux o Civic" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Modelo/Versión *</label>
                        <input type="text" name="model" value="<?php echo $edit['model']; ?>" placeholder="Ej: 2.4 D/C 4x4" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                    </div>
                </div>
 
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Año *</label>
                        <input type="number" name="year" value="<?php echo $edit['year']; ?>" placeholder="Ej: 2024" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Precio *</label>
                        <input type="number" step="0.01" name="price" value="<?php echo $edit['price']; ?>" placeholder="Valor unitario" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Stock inicial *</label>
                        <input type="number" name="stock" value="<?php echo $edit['stock']; ?>" placeholder="Cantidad" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Color *</label>
                        <input type="text" name="color" value="<?php echo $edit['color']; ?>" placeholder="Ej: Blanco Perlado" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                    </div>
                </div>

                <?php if(!empty($edit['id'])): ?>
                    <div class="p-2 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-700 flex items-center justify-between">
                        <span><i class="fa-solid fa-pen-to-square mr-1"></i>Editando vehículo ID: <?php echo $edit['id']; ?></span>
                        <a href="vehicles.php" class="underline font-bold">Cancelar edición</a>
                    </div>
                <?php endif; ?>
 
                <div class="flex justify-end gap-3 pt-2">
                    <a href="vehicles.php" class="px-4 py-2 border border-slate-300 rounded-lg text-sm text-slate-600 hover:bg-slate-100 transition"><i class="fa-solid fa-xmark mr-1"></i>Cancelar</a>
                    <button type="submit" class="px-5 py-2 bg-[#002855] hover:bg-[#003870] text-white rounded-lg text-sm flex items-center gap-2 transition shadow-sm">
                        <i class="fa-regular fa-floppy-disk"></i>
                        <span><?php echo !empty($edit['id']) ? 'Actualizar' : 'Guardar Unidad'; ?></span>
                    </button>
                </div>
            </form>
        </div>
 
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#003870] flex items-center gap-2"><i class="fa-solid fa-list text-xs"></i> Unidades en Inventario</h2>
                <span class="bg-blue-100 text-blue-700 text-xs font-semibold px-2 py-0.5 rounded-full"><?php echo count($vehiculos); ?> registros</span>
            </div>
 
            <div class="border border-slate-200 rounded-xl overflow-hidden shadow-sm text-sm">
                <table class="w-full">
                    <thead class="bg-slate-100 border-b border-slate-200 text-xs font-bold text-slate-600 text-center">
                        <tr>
                            <th class="py-2.5 px-3 border-r border-slate-200 w-12">ID</th>
                            <th class="py-2.5 px-3 border-r border-slate-200">Marca / Ref</th>
                            <th class="py-2.5 px-3 border-r border-slate-200">Versión</th>
                            <th class="py-2.5 px-3 border-r border-slate-200 w-16">Año</th>
                            <th class="py-2.5 px-3 border-r border-slate-200">Precio</th>
                            <th class="py-2.5 px-3 border-r border-slate-200 w-16">Stock</th>
                            <th class="py-2.5 px-3 border-r border-slate-200">Color</th>
                            <th class="py-2.5 px-3 w-20">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 text-center">
                        <?php if(empty($vehiculos)): ?>
                            <tr><td colspan="8" class="py-8 text-slate-400 text-xs">No hay vehículos registrados aún</td></tr>
                        <?php else: ?>
                            <?php foreach($vehiculos as $v): ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-2.5 px-3 border-r border-slate-100 font-mono text-xs text-slate-400"><?php echo $v['id']; ?></td>
                                    <td class="py-2.5 px-3 border-r border-slate-100 text-left font-semibold text-slate-800 pl-4">
                                        <?php echo $v['brand_name'] . ' ' . $v['reference']; ?>
                                    </td>
                                    <td class="py-2.5 px-3 border-r border-slate-100 text-slate-600 text-left pl-3"><?php echo $v['model']; ?></td>
                                    <td class="py-2.5 px-3 border-r border-slate-100 font-medium"><?php echo $v['year']; ?></td>
                                    <td class="py-2.5 px-3 border-r border-slate-100 font-semibold text-slate-700">$<?php echo number_format($v['price'], 2); ?></td>
                                    <td class="py-2.5 px-3 border-r border-slate-100">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold <?php echo $v['stock'] > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $v['stock']; ?> u
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 border-r border-slate-100 text-xs text-slate-500"><?php echo $v['color']; ?></td>
                                    <td class="py-2.5 px-3">
                                        <div class="flex justify-center gap-1">
                                            <a href="vehicles.php?edit=<?php echo $v['id']; ?>" class="w-6 h-6 flex items-center justify-center border border-blue-200 text-blue-600 rounded-md hover:bg-blue-50 transition" title="Editar"><i class="fa-solid fa-pen text-[9px]"></i></a>
                                            <a href="vehicles.php?delete=<?php echo $v['id']; ?>" onclick="return confirm('¿Eliminar esta unidad?')" class="w-6 h-6 flex items-center justify-center border border-red-200 text-red-500 rounded-md hover:bg-red-50 transition" title="Eliminar"><i class="fa-solid fa-trash-can text-[9px]"></i></a>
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